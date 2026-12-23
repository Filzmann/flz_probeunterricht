<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Exception-Texte sind interne Diagnosedaten; Escaping erfolgt erst an der UI-Grenze.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

/**
 * Atomare Anwendungsgrenze für Teilnehmer- und Platzänderungen.
 */
final class FlzpuRegistrationService
{
	/** @param array<string,mixed> $data Bereits am Request-Rand bereinigte Daten. */
	public static function register(array $data): FlzpuParticipant
	{
		self::assert_participant_data($data);

		return flzlib_db_objects\FlzlibDbTransaction::run(
			static function () use ($data): FlzpuParticipant {
				$now = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
				$maximum = FlzpuSetting::lock_capacity_limit();
				if ($maximum <= FlzpuParticipant::count_by()) {
					throw new UnexpectedValueException('Die maximale Teilnehmerzahl ist bereits erreicht.');
				}

				$school = FlzpuSchool::get_by_id_for_update((int) $data['school_id']);
				if (!$school instanceof FlzpuSchool) {
					throw new UnexpectedValueException('Die ausgewählte Grundschule wurde nicht gefunden.');
				}

				$participant = new FlzpuParticipant(array(
					'name'      => (string) $data['name'],
					'firstName' => (string) $data['firstName'],
					'email'     => (string) $data['email'],
					'class'     => (string) $data['class'],
					'lunch'     => !empty($data['lunch']),
					'school'    => $school,
					'status'    => 'active',
					'isConfirmed' => false,
					'created_at'=> $now,
					'updated_at'=> $now,
				));
				$school->claim_seat();
				$participant->save();

				return $participant;
			},
			'Reservieren eines Probeunterrichtsplatzes'
		);
	}

	/** @param array<string,mixed> $data Bereits am Request-Rand bereinigte Daten. */
	public static function update(FlzpuParticipant $participant, array $data): FlzpuParticipant
	{
		self::assert_participant_data($data);
		if (empty($participant->id)) {
			throw new UnexpectedValueException('Der zu aktualisierende Teilnehmer wurde nicht gefunden.');
		}

		return flzlib_db_objects\FlzlibDbTransaction::run(
			static function () use ($participant, $data): FlzpuParticipant {
				FlzpuSetting::lock_capacity_limit();
				$current = FlzpuParticipant::get_by_id_for_update((int) $participant->id);
				if (!$current instanceof FlzpuParticipant || !$current->school instanceof FlzpuSchool) {
					throw new UnexpectedValueException('Der zu aktualisierende Teilnehmer wurde nicht gefunden.');
				}

				$new_school_id = (int) $data['school_id'];
				$old_school_id = (int) $current->school->id;
				if ($new_school_id !== $old_school_id) {
					$school_ids = array($new_school_id, $old_school_id);
					sort($school_ids, SORT_NUMERIC);
					$locked_schools = array();
					foreach ($school_ids as $school_id) {
						$locked_schools[$school_id] = FlzpuSchool::get_by_id_for_update($school_id);
					}
					$new_school = $locked_schools[$new_school_id] ?? null;
					$old_school = $locked_schools[$old_school_id] ?? null;
					if (!$new_school instanceof FlzpuSchool || !$old_school instanceof FlzpuSchool) {
						throw new UnexpectedValueException('Eine Grundschule der Platzumbuchung wurde nicht gefunden.');
					}
					$new_school->claim_seat();
					$old_school->release_seat();
					$current->school = $new_school;
				}

				$current->name = (string) $data['name'];
				$current->firstName = (string) $data['firstName'];
				$current->email = (string) $data['email'];
				$current->class = (string) $data['class'];
				$current->lunch = !empty($data['lunch']);
				$current->updated_at = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
				$current->save();

				return $current;
			},
			'Aktualisieren eines Probeunterrichtsteilnehmenden und seiner Platzbilanz'
		);
	}

	public static function delete(FlzpuParticipant $participant): void
	{
		if (empty($participant->id)) {
			throw new UnexpectedValueException('Der zu löschende Teilnehmer wurde nicht gefunden.');
		}

		flzlib_db_objects\FlzlibDbTransaction::run(
			static function () use ($participant): void {
				FlzpuSetting::lock_capacity_limit();
				$current = FlzpuParticipant::get_by_id_for_update((int) $participant->id);
				if (!$current instanceof FlzpuParticipant || !$current->school instanceof FlzpuSchool) {
					throw new UnexpectedValueException('Der zu löschende Teilnehmer wurde nicht gefunden.');
				}
				$school = FlzpuSchool::get_by_id_for_update((int) $current->school->id);
				if (!$school instanceof FlzpuSchool) {
					throw new UnexpectedValueException('Die Grundschule des Teilnehmenden wurde nicht gefunden.');
				}
				$current->delete();
				$school->release_seat();
			},
			'Löschen eines Probeunterrichtsteilnehmenden und Freigeben seines Platzes'
		);
	}

	public static function reset(int $new_available_seats): void
	{
		$new_available_seats = max(0, $new_available_seats);
		flzlib_db_objects\FlzlibDbTransaction::run(
			static function () use ($new_available_seats): void {
				FlzpuSetting::lock_capacity_limit();
				foreach (FlzpuParticipant::get_all_by() as $participant) {
					if ($participant instanceof FlzpuParticipant) {
						$participant->delete();
					}
				}
				foreach (FlzpuSchool::get_all_by() as $school) {
					if ($school instanceof FlzpuSchool) {
						$school->capacity = $new_available_seats;
						$school->available_seats = $new_available_seats;
						$school->save();
					}
				}
			},
			'Leeren der Probeunterrichtsteilnehmenden und Zurücksetzen der Platzbilanz'
		);
	}

	/** @param array<string,mixed> $data */
	private static function assert_participant_data(array $data): void
	{
		foreach (array('name', 'firstName', 'email', 'class', 'school_id') as $required) {
			if (!isset($data[$required]) || '' === trim((string) $data[$required])) {
				throw new UnexpectedValueException('Ein erforderliches Teilnehmerfeld fehlt: ' . $required . '.');
			}
		}
		foreach (array('name' => 255, 'firstName' => 255, 'email' => 255, 'class' => 32) as $field => $maximum) {
			if (strlen(trim((string) $data[$field])) > $maximum) {
				throw new UnexpectedValueException('Ein Teilnehmerfeld überschreitet die erlaubte Länge: ' . $field . '.');
			}
		}
		if (!is_email((string) $data['email'])) {
			throw new UnexpectedValueException('Die Eltern-E-Mail-Adresse ist ungültig.');
		}
		if ((int) $data['school_id'] <= 0) {
			throw new UnexpectedValueException('Die ausgewählte Grundschule ist ungültig.');
		}
		if (!preg_match('/^[\p{L}\p{N} ._-]+$/u', (string) $data['class'])) {
			throw new UnexpectedValueException('Die Klassenangabe enthält ungültige Zeichen.');
		}
	}
}
