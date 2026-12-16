<?php

defined('ABSPATH') || exit;

// Exception-Texte sind interne Logdaten; HTML-Escaping erfolgt erst an der UI-Grenze.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped
// Alle POST-Pfade laufen durch flzpu_assert_admin_request(); der Sniff erkennt die zentrale Nonce-Prüfung nicht.
// phpcs:disable WordPress.Security.NonceVerification.Missing

function flzpu_settings_page(): void
{
	try {
		flzpu_settings_page_content();
	} catch (Throwable $error) {
		flzpu_render_admin_error($error, 'Anzeigen der Probeunterrichts-Einstellungen');
	}
}

function flzpu_settings_page_content(): void
{
	flzpu_assert_admin_request();
	$flzpu_settings_notice = '';

	if (isset($_POST['settings'])) {
		$posted_settings = map_deep(wp_unslash($_POST['settings']), 'sanitize_text_field');
		flzlib_db_objects\FlzlibDbTransaction::run(
			static function () use ($posted_settings): void {
				FlzPuSetting::lock_capacity_limit();
				$participant_count = FlzPuParticipant::count_by();
				foreach ((array) $posted_settings as $id => $value) {
					$flzpu_setting = FlzPuSetting::get_by_id(absint($id));
					if (!$flzpu_setting instanceof FlzPuSetting) {
						throw new UnexpectedValueException('Eine zu speichernde Einstellung wurde nicht gefunden.');
					}
					if (!ctype_digit((string) $value)) {
						throw new UnexpectedValueException('Kapazitätseinstellungen müssen nichtnegative Ganzzahlen sein.');
					}
					$numeric_value = (int) $value;
					if ('MaxTeilnehmerGesamt' === $flzpu_setting->name && $numeric_value < $participant_count) {
						throw new UnexpectedValueException('Die Gesamtkapazität darf nicht unter der aktuellen Teilnehmerzahl liegen.');
					}
					if ('MaxTeilnehmerProSchule' === $flzpu_setting->name && ($numeric_value < 1 || $numeric_value > 10000)) {
						throw new UnexpectedValueException('Die Standardkapazität pro Grundschule muss zwischen 1 und 10000 liegen.');
					}
					$flzpu_setting->value = (string) $numeric_value;
					$flzpu_setting->save();
				}
			},
			'Speichern der Probeunterrichts-Einstellungen'
		);
		$flzpu_settings_notice = 'Einstellungen gespeichert.';
	}

	if (isset($_POST['flzpu_privacy_settings'])) {
		$flzpu_retention_enabled = isset($_POST['flzpu_retention_enabled']) ? 1 : 0;
		$flzpu_retention_months = isset($_POST['flzpu_retention_months'])
			? max(1, min(120, absint(wp_unslash($_POST['flzpu_retention_months']))))
			: 24;
		$flzpu_retention_enabled ? flzpu_schedule_privacy_cleanup() : flzpu_unschedule_privacy_cleanup();
		update_option('flzpu_retention_enabled', $flzpu_retention_enabled, false);
		update_option('flzpu_retention_months', $flzpu_retention_months, false);
		$flzpu_settings_notice = 'Datenschutz- und Aufbewahrungseinstellungen gespeichert.';
	}

	if (isset($_POST['flzpu_unconfirmed_release_settings'])) {
		$enabled = isset($_POST['flzpu_unconfirmed_release_enabled']) ? 1 : 0;
		$hours = isset($_POST['flzpu_unconfirmed_release_hours']) ? max(1, min(720, absint(wp_unslash($_POST['flzpu_unconfirmed_release_hours'])))) : 48;
		$warning = isset($_POST['flzpu_unconfirmed_warning_hours']) ? max(0, min($hours - 1, absint(wp_unslash($_POST['flzpu_unconfirmed_warning_hours'])))) : 24;
		$enabled ? flzpu_schedule_unconfirmed_release() : flzpu_unschedule_unconfirmed_release();
		update_option('flzpu_unconfirmed_release_enabled', $enabled, false);
		update_option('flzpu_unconfirmed_release_hours', $hours, false);
		update_option('flzpu_unconfirmed_warning_hours', $warning, false);
		$flzpu_settings_notice = 'Einstellungen für vorgemerkte Anmeldungen gespeichert.';
	}

	if (isset($_POST['flzpu_install_demo'])) {
		$created = flzpu_install_demo_content();
		$flzpu_settings_notice = sprintf(
			'Demo-Daten angelegt/aktualisiert: %d Grundschulen, %d Beispielanmeldungen.',
			$created['schools'],
			$created['participants']
		);
	}

	$flzpu_settings = FlzPuSetting::get_all_by();
	$flzpu_retention_enabled = (bool) get_option('flzpu_retention_enabled', 0);
	$flzpu_retention_months = flzpu_retention_months();
	$flzpu_unconfirmed_release_enabled = (bool) get_option('flzpu_unconfirmed_release_enabled', 0);
	$flzpu_unconfirmed_release_hours = flzpu_unconfirmed_release_hours();
	$flzpu_unconfirmed_warning_hours = flzpu_unconfirmed_warning_hours();
	$flzpu_privacy_deleted = isset($_GET['privacy_deleted']) ? absint(wp_unslash($_GET['privacy_deleted'])) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only \$_GET (Filter/Status) bzw. signierter Token-Link; Schreibzugriffe erfordern POST + Nonce.
	include dirname(__DIR__) . '/templates/settings.php';
}

/**
 * Returns the UI Components field contract for a persisted capacity setting.
 *
 * @return array<string,int|string>
 */
function flzpu_setting_input_args(string $name, string $value): array
{
	$args = array(
		'type'  => 'number',
		'value' => $value,
		'min'   => 0,
	);

	if ('MaxTeilnehmerProSchule' === $name) {
		$args['min'] = 1;
		$args['max'] = 10000;
	}

	return $args;
}

/**
 * Legt kleine, klar erkennbare Demo-Daten für lokale Tests an.
 *
 * Vorhandene Schulen werden bevorzugt genutzt. Demo-Teilnehmer*innen werden
 * anhand ihrer example.test-Adressen wiederverwendet statt dupliziert.
 *
 * @return array{schools:int,participants:int}
 */
function flzpu_install_demo_content(): array
{
	$result = array(
		'schools'      => 0,
		'participants' => 0,
	);

	flzlib_db_objects\FlzlibDbTransaction::run(
		static function () use (&$result): void {
			$maximum = FlzPuSetting::lock_capacity_limit();
			$schools = flzpu_ensure_demo_schools(3, $result);
			$demo_participants = array(
				array('name' => 'Demo-Kind', 'firstName' => 'Mia', 'email' => 'demo.probeunterricht.mia@example.test', 'class' => '6a', 'lunch' => true, 'status' => 'active'),
				array('name' => 'Demo-Schüler', 'firstName' => 'Noah', 'email' => 'demo.probeunterricht.noah@example.test', 'class' => '6b', 'lunch' => false, 'status' => 'pending'),
				array('name' => 'Demo-Test', 'firstName' => 'Lea', 'email' => 'demo.probeunterricht.lea@example.test', 'class' => '6c', 'lunch' => true, 'status' => 'active'),
			);

			foreach ($demo_participants as $index => $participant_data) {
				$participant = FlzPuParticipant::get_by_email($participant_data['email']);
				if ($participant instanceof FlzPuParticipant) {
					continue;
				}
				if (FlzPuParticipant::count_by() >= $maximum) {
					throw new UnexpectedValueException('Die Demo-Daten würden die globale Probeunterrichtskapazität überschreiten.');
				}

				$school = FlzPuSchool::get_by_id_for_update((int) $schools[$index % count($schools)]->id);
				if (!$school instanceof FlzPuSchool) {
					throw new UnexpectedValueException('Eine Demo-Grundschule wurde nicht gefunden.');
				}
				if ($school->available_seats === null || $school->available_seats <= 0) {
					$school->capacity = max(1, (int) FlzPuSetting::get_value_by_name('MaxTeilnehmerProSchule'));
					$school->available_seats = $school->capacity;
					$school->save();
				}
				$school->claim_seat();
				$participant_data['school'] = $school;
				$participant_data['activationExpiration'] = null;
				$participant_data['activationToken'] = null;
				$participant_data['isConfirmed'] = true;
				$participant_data['created_at'] = current_time('mysql');
				$participant_data['updated_at'] = current_time('mysql');
				(new FlzPuParticipant($participant_data))->save();
				$result['participants']++;
			}
		},
		'Anlegen von Probeunterricht-Demo-Daten'
	);

	return $result;
}

/**
 * @param array{schools:int,participants:int} $result
 * @return array<int,FlzPuSchool>
 */
function flzpu_ensure_demo_schools(int $needed, array &$result): array
{
	$schools = FlzPuSchool::get_all_by(order_by: 'name');
	$schools = array_values(array_filter($schools, static fn($school): bool => $school instanceof FlzPuSchool));

	foreach (FlzPuSchool::example_schools as $school_name) {
		if (count($schools) >= $needed) {
			break;
		}
		if (FlzPuSchool::get_by_name($school_name) instanceof FlzPuSchool) {
			continue;
		}

		$school = new FlzPuSchool(
			array(
				'name'            => $school_name,
				'available_seats' => max(1, (int) FlzPuSetting::get_value_by_name('MaxTeilnehmerProSchule')),
			)
		);
		$school->save();
		$schools[] = $school;
		$result['schools']++;
	}

	if (empty($schools)) {
		throw new UnexpectedValueException('Für Demo-Daten konnte keine Grundschule gefunden oder angelegt werden.');
	}

	return array_slice($schools, 0, $needed);
}
