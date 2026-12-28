<?php

defined('ABSPATH') || exit;

// Exception-Texte sind interne Logdaten; HTML-Escaping erfolgt erst an der UI-Grenze.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped
// Alle POST-Pfade laufen durch flzpu_assert_admin_request(); der Sniff erkennt die zentrale Nonce-Prüfung nicht.
// phpcs:disable WordPress.Security.NonceVerification.Missing

function flzpu_schools_page(): void
{
	try {
		flzpu_schools_page_content();
	} catch (Throwable $error) {
		flzpu_render_admin_error($error, 'Anzeigen und Verarbeiten der Grundschulen');
	}
}

function flzpu_schools_page_content(): void
{
	flzpu_assert_admin_request();

	$flzpu_school_notices = flzpu_schools_handle_post();
	$flzpu_school_csv_notice = $flzpu_school_notices['csv'];
	$flzpu_school_csv_stage_ready = $flzpu_school_notices['csv_stage_ready'];

	$flzpu_schools = FlzpuSchool::get_all_by(order_by: 'name');
	$flzpu_school_csv_export_url = wp_nonce_url(
		admin_url('admin-post.php?action=flzpu_export_schools_csv'),
		'flzpu_export_schools_csv'
	);
	$flzpu_school_search = flzlib_ui_admin_filter_text('school_search');
	$flzpu_school_orderby = flzlib_ui_admin_orderby(array('name', 'capacity'), 'name');
	$flzpu_school_order = flzlib_ui_admin_order();
	$flzpu_school_base_args = flzpu_school_base_args($flzpu_school_search);
	if ($flzpu_school_search !== '') {
		$flzpu_schools = flzpu_filter_schools($flzpu_schools, $flzpu_school_search);
	}
	$flzpu_schools = flzpu_sort_schools($flzpu_schools, $flzpu_school_orderby, $flzpu_school_order);

	include dirname(__DIR__) . '/templates/schools.php';
}

/**
 * Führt die POST-Aktionen der Grundschulübersicht aus.
 *
 * @return array{csv: mixed, csv_stage_ready: bool} Hinweiswerte für das Template.
 */
function flzpu_schools_handle_post(): array
{
	$csv_notice = flzpu_process_schools_csv_file();
	$csv_stage_ready = FlzlibCsvImportStage::exists('flzpu:schools', get_current_user_id());

	if (isset($_POST['school_submit'])) {
		$name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
		$capacity = isset($_POST['capacity']) ? max(0, intval(wp_unslash($_POST['capacity']))) : 0;
		if ($name !== '') {
			$school_id = isset($_POST['school_id']) && $_POST['school_id'] !== ''
				? absint(wp_unslash($_POST['school_id']))
				: null;
			flzpu_save_school($school_id, $name, $capacity);
		}
	}

	if (isset($_POST['school_delete'])) {
		flzpu_delete_school(absint(wp_unslash($_POST['school_delete'])));
	}

	return array('csv' => $csv_notice, 'csv_stage_ready' => $csv_stage_ready);
}

/**
 * Speichert eine Grundschule mit Kapazitätsprüfung in einer Transaktion.
 */
function flzpu_save_school(?int $school_id, string $name, int $capacity): void
{
	flzlib_db_objects\FlzlibDbTransaction::run(
		static function () use ($school_id, $name, $capacity): void {
			FlzpuSetting::lock_capacity_limit();
			$flzpu_school = $school_id
				? FlzpuSchool::get_by_id_for_update($school_id)
				: new FlzpuSchool(array('name' => $name, 'capacity' => $capacity, 'available_seats' => $capacity));
			if (!$flzpu_school instanceof FlzpuSchool) {
				throw new UnexpectedValueException('Die zu speichernde Grundschule wurde nicht gefunden.');
			}
			$participants = $school_id ? FlzpuParticipant::count_by(array('school_id' => $school_id)) : 0;
			if ($capacity < $participants) {
				throw new UnexpectedValueException('Die Gesamtkapazität darf nicht unter der aktuellen Teilnehmerzahl liegen.');
			}
			$flzpu_school->name = $name;
			$flzpu_school->capacity = $capacity;
			$flzpu_school->available_seats = $capacity - $participants;
			$flzpu_school->save();
		},
		'Speichern einer Grundschule und ihrer Kapazität'
	);
}

/**
 * Löscht eine unbelegte Grundschule in einer Transaktion.
 */
function flzpu_delete_school(int $school_id): void
{
	flzlib_db_objects\FlzlibDbTransaction::run(
		static function () use ($school_id): void {
			FlzpuSetting::lock_capacity_limit();
			$flzpu_school = FlzpuSchool::get_by_id_for_update($school_id);
			if (!$flzpu_school instanceof FlzpuSchool) {
				throw new UnexpectedValueException('Die zu löschende Grundschule wurde nicht gefunden.');
			}
			if (FlzpuParticipant::count_by(array('school_id' => $school_id)) > 0) {
				throw new UnexpectedValueException('Eine Grundschule mit zugeordneten Teilnehmenden kann nicht gelöscht werden.');
			}
			$flzpu_school->delete();
		},
		'Löschen einer unbelegten Grundschule'
	);
}

/**
 * Baut die Basis-URL-Parameter der Grundschulübersicht.
 *
 * @return array<string, string>
 */
function flzpu_school_base_args(string $search): array
{
	$base_args = array('page' => 'flzpu_schools');
	if ($search !== '') {
		$base_args['school_search'] = $search;
	}
	return $base_args;
}

/**
 * Filtert Grundschulen nach dem Suchbegriff im Namen.
 *
 * @param FlzpuSchool[] $schools Grundschulen.
 * @return FlzpuSchool[]
 */
function flzpu_filter_schools(array $schools, string $search): array
{
	return array_values(
		array_filter(
			$schools,
			static function (FlzpuSchool $school) use ($search): bool {
				return false !== stripos((string) $school->name, $search);
			}
		)
	);
}

/**
 * Sortiert Grundschulen nach der gewählten Spalte.
 *
 * @param FlzpuSchool[] $schools Grundschulen.
 * @return FlzpuSchool[]
 */
function flzpu_sort_schools(array $schools, string $orderby, string $order): array
{
	usort(
		$schools,
		static function (FlzpuSchool $left, FlzpuSchool $right) use ($orderby, $order): int {
			$values = array(
				'name'            => array((string) $left->name, (string) $right->name),
				'capacity' => array((int) $left->capacity, (int) $right->capacity),
			);

			$result = flzlib_ui_admin_compare($values[$orderby][0], $values[$orderby][1], $order);
			if (0 === $result) {
				return flzlib_ui_admin_compare((string) $left->name, (string) $right->name, 'asc');
			}

			return $result;
		}
	);
	return $schools;
}

/**
 * Sendet die Grundschulen nach expliziter Zugriffskontrolle direkt als CSV.
 */
function flzpu_export_schools_csv(): void
{
	flzpu_assert_csv_export_request('flzpu_export_schools_csv');

	try {
		$schools = FlzpuSchool::get_all_by(order_by: 'name');
		flzlib_db_objects_send_csv_download(
			FlzpuCsvContract::school_header(),
			FlzpuCsvContract::export_schools($schools),
			'schools.csv'
		);
	} catch (Throwable $error) {
		flzpu_log_error($error, 'Exportieren der Grundschulen');
		wp_die(esc_html__('Die Grundschul-CSV konnte nicht erstellt werden.', 'flz-probeunterricht'));
	}
}

/** @return array{type:string,message:string}|null */
function flzpu_process_schools_csv_file(): ?array
{
	try {
		$is_import = isset($_POST['submit_csv']);
		$is_confirmation = isset($_POST['confirm_school_csv_import']);
		if (!$is_import && !$is_confirmation) {
			return null;
		}

		if ($is_import) {
			$school_rows = FlzpuCsvContract::parse_schools(
				flzlib_db_objects_read_uploaded_csv('schools-csv', 'Importieren der Grundschul-CSV-Datei', false)
			);
			$plan = flzpu_plan_school_csv_import($school_rows);
			$proof = flzpu_school_csv_proof_hash($school_rows);
			FlzlibCsvImportStage::store('flzpu:schools', get_current_user_id(), $school_rows, $proof, 15 * MINUTE_IN_SECONDS);

			return array(
				'type' => 'success',
				'message' => sprintf('Dry-Run erfolgreich: %d Grundschulen können sicher übernommen werden.', count($plan)),
			);
		}

		$stage = FlzlibCsvImportStage::consume('flzpu:schools', get_current_user_id());
		if (!is_array($stage)) {
			throw new UnexpectedValueException('Der geprüfte CSV-Stand ist abgelaufen. Bitte führen Sie den Dry-Run erneut aus.');
		}
		$school_rows = $stage['rows'];
		$proof = $stage['proof'];
		$plan = flzpu_plan_school_csv_import($school_rows);
		flzlib_db_objects\FlzlibDbTransaction::run(
			static function () use ($plan, $proof, $school_rows): void {
				FlzpuSetting::lock_capacity_limit();
				if (!hash_equals($proof, flzpu_school_csv_proof_hash($school_rows))) {
					throw new UnexpectedValueException('Der Grundschulbestand hat sich seit dem Dry-Run verändert.');
				}
				foreach ($plan as $item) {
					$school = $item['school'] instanceof FlzpuSchool
						? FlzpuSchool::get_by_id_for_update((int) $item['school']->id)
						: new FlzpuSchool(array('name' => $item['name'], 'record_uuid' => $item['record_uuid'] ?: null));
					if (!$school instanceof FlzpuSchool) {
						throw new UnexpectedValueException('Eine zu importierende Grundschule wurde nicht gefunden.');
					}
					$school->name = $item['name'];
					$school->capacity = $item['capacity'];
					$school->available_seats = $item['capacity'] - $item['participants'];
					$school->save();
				}
			},
			'Importieren des versionierten Grundschul-Snapshots'
		);
		FlzlibCsvImportStage::discard('flzpu:schools', get_current_user_id());

		return array('type' => 'success', 'message' => 'Die Grundschul-CSV wurde vollständig importiert.');
	} catch (Throwable $error) {
		flzpu_log_error($error, 'Prüfen oder Importieren der Grundschul-CSV-Datei');

		return array(
			'type' => 'error',
			'message' => $error instanceof UnexpectedValueException
				? $error->getMessage()
				: 'Die Grundschul-CSV konnte nicht sicher verarbeitet werden.',
		);
	}
}

/** @param array<int,array{name:string,capacity:int}> $rows */
function flzpu_plan_school_csv_import(array $rows): array
{
	$plan = array();
	foreach ($rows as $row) {
		$uuid = $row['record_uuid'] ?? '';
		$school = $uuid !== '' ? FlzpuSchool::get_by_fields(array('record_uuid' => $uuid)) : FlzpuSchool::get_by_name($row['name']);
		$school_by_name = FlzpuSchool::get_by_name($row['name']);
		if ($uuid !== '' && $school_by_name instanceof FlzpuSchool && (!$school instanceof FlzpuSchool || $school_by_name->id !== $school->id)) {
			throw new UnexpectedValueException('Die Datensatz-ID widerspricht einer vorhandenen Grundschule mit demselben Namen.');
		}
		$participants = $school instanceof FlzpuSchool
			? FlzpuParticipant::count_by(array('school_id' => (int) $school->id))
			: 0;
		if ($row['capacity'] < $participants) {
			throw new UnexpectedValueException('Die Kapazität der Grundschule „' . $row['name'] . '“ liegt unter ihrer aktuellen Teilnehmerzahl.');
		}
		$plan[] = array(
			'name' => $row['name'],
			'record_uuid' => $uuid,
			'capacity' => $row['capacity'],
			'participants' => $participants,
			'school' => $school,
		);
	}

	return $plan;
}

/** @param array<int,array{name:string,capacity:int}> $rows */
function flzpu_school_csv_proof_hash(array $rows): string
{
	$current = array_map(
		static fn(FlzpuSchool $school): array => array(
			'id' => (int) $school->id,
			'record_uuid' => (string) $school->record_uuid,
			'name' => (string) $school->name,
			'capacity' => (int) $school->capacity,
			'available' => (int) $school->available_seats,
			'participants' => FlzpuParticipant::count_by(array('school_id' => (int) $school->id)),
		),
		FlzpuSchool::get_all_by(order_by: 'id')
	);

	return hash('sha256', serialize(array($rows, $current)));
}

function flzpu_school_csv_proof_key(): string
{
	return 'flzpu_school_csv_proof_' . get_current_user_id();
}
