<?php

declare(strict_types=1);

namespace {
	// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
	// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', __DIR__ . '/' );
	}

	final class FlzpuCsvPlanState {
		public static array $schools = array();
		public static array $participants = array();
	}

	#[\AllowDynamicProperties]
	class FlzpuSchool {
		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}

		public static function get_all_by( string $order_by = '' ): array {
			return array_values( FlzpuCsvPlanState::$schools );
		}

		public static function get_by_id_for_update( int $id ): ?self {
			return FlzpuCsvPlanState::$schools[ $id ] ?? null;
		}

		public function save(): void {
			FlzpuCsvPlanState::$schools[ $this->id ] = $this;
		}
	}

	#[\AllowDynamicProperties]
	class FlzpuParticipant {
		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}

		public static function get_all_by( string $order_by = '' ): array {
			return array_values( FlzpuCsvPlanState::$participants );
		}

		public static function get_by_id_for_update( int $id ): ?self {
			return FlzpuCsvPlanState::$participants[ $id ] ?? null;
		}

		public function save(): void {
			if ( empty( $this->id ) ) {
				$this->id = max( array_keys( FlzpuCsvPlanState::$participants ) ?: array( 0 ) ) + 1;
			}
			FlzpuCsvPlanState::$participants[ $this->id ] = $this;
		}

		public function delete(): void {
			unset( FlzpuCsvPlanState::$participants[ $this->id ] );
		}
	}

	function current_time( string $type ): string {
		return '2026-12-28 12:00:00';
	}

	function wp_unslash( mixed $value ): mixed {
		return $value;
	}

	require dirname( __DIR__ ) . '/backend/participants.php';

	// --- Setup ---
	$school = new FlzpuSchool( array( 'id' => 7, 'name' => 'Grundschule Alpha', 'capacity' => 2, 'available_seats' => 1 ) );
	FlzpuCsvPlanState::$schools = array( 7 => $school );
	$existing = new FlzpuParticipant(
		array(
			'id' => 42, 'name' => 'Mia', 'firstName' => 'Mia', 'email' => 'mia@example.test',
			'class' => '6a', 'lunch' => true, 'status' => 'active', 'isConfirmed' => true,
			'created_at' => '2026-11-01 08:00:00', 'record_uuid' => 'uuid-42', 'school' => $school,
		)
	);
	FlzpuCsvPlanState::$participants = array( 42 => $existing );

	// --- identity_key für Array und Objekt ---
	$row = array( 'name' => 'MIA', 'firstName' => 'Mia', 'email' => 'mia@example.test', 'created_at' => '2026-11-01 08:00:00' );
	if ( flzpu_participant_csv_identity_key( $row ) !== flzpu_participant_csv_identity_key( $existing ) ) {
		throw new RuntimeException( 'Der Identitäts-Schlüssel muss für Array und Objekt identisch sein.' );
	}

	// --- Allow: Plan mit Update (bestehend) + Neu + Missing ---
	$rows = array(
		array( 'school_name' => 'Grundschule Alpha', 'name' => 'Mia', 'firstName' => 'Mia', 'email' => 'mia@example.test', 'class' => '6a', 'lunch' => true, 'status' => 'active', 'isConfirmed' => true, 'created_at' => '2026-11-01 08:00:00', 'record_uuid' => 'uuid-42' ),
		array( 'school_name' => 'Grundschule Alpha', 'name' => 'Noah', 'firstName' => 'Noah', 'email' => 'noah@example.test', 'class' => '6b', 'lunch' => false, 'status' => 'pending', 'isConfirmed' => null, 'created_at' => '2026-11-02 08:00:00', 'record_uuid' => '' ),
	);
	$plan = flzpu_plan_participant_csv_import( $rows );
	if ( 1 !== $plan['updated'] || 1 !== $plan['created'] || array() !== $plan['missing_participants'] ) {
		throw new RuntimeException( 'Der Plan muss 1 Update und 1 Neu imprescindible sein.' );
	}

	// --- Missing participants: nicht in CSV enthaltene bestehende Teilnehmer ---
	$plan2 = flzpu_plan_participant_csv_import( array( $rows[1] ) );
	if ( 1 !== count( $plan2['missing_participants'] ) || 42 !== (int) $plan2['missing_participants'][0]->id ) {
		throw new RuntimeException( 'Der Plan muss den fehlenden Teilnehmer markieren.' );
	}

	// --- Deny: unbekannte Schule ---
	$flzpu_denied = false;
	try {
		flzpu_plan_participant_csv_import( array( array( 'school_name' => 'Unbekannt', 'name' => 'X', 'firstName' => 'X', 'email' => 'x@example.test', 'created_at' => '2026-11-01 08:00:00', 'record_uuid' => '' ) ) );
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = str_contains( $e->getMessage(), 'unbekannte Grundschule' );
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Eine unbekannte Schule in der CSV muss abgelehnt werden.' );
	}

	// --- Deny: Schulkapazität überschritten ---
	$flzpu_denied = false;
	try {
		flzpu_plan_participant_csv_import(
			array(
				array( 'school_name' => 'Grundschule Alpha', 'name' => 'A', 'firstName' => 'A', 'email' => 'a@example.test', 'created_at' => '2026-11-01 00:00:00', 'record_uuid' => '' ),
				array( 'school_name' => 'Grundschule Alpha', 'name' => 'B', 'firstName' => 'B', 'email' => 'b@example.test', 'created_at' => '2026-11-02 00:00:00', 'record_uuid' => '' ),
				array( 'school_name' => 'Grundschule Alpha', 'name' => 'C', 'firstName' => 'C', 'email' => 'c@example.test', 'created_at' => '2026-11-03 00:00:00', 'record_uuid' => '' ),
			)
		);
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = str_contains( $e->getMessage(), 'Kapazität' );
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Mehr Zeilen als Schulkapazität müssen abgelehnt werden.' );
	}

	// --- Deny: doppelter Identitäts-Schlüssel in Bestandsdaten ---
	FlzpuCsvPlanState::$participants[43] = new FlzpuParticipant(
		array( 'id' => 43, 'name' => 'Mia', 'firstName' => 'Mia', 'email' => 'mia@example.test', 'created_at' => '2026-11-01 08:00:00', 'record_uuid' => 'uuid-43' )
	);
	$flzpu_denied = false;
	try {
		flzpu_plan_participant_csv_import( $rows );
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = str_contains( $e->getMessage(), 'doppelten' );
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Doppelte Identitäts-Schlüssel im Bestand müssen abgelehnt werden.' );
	}
	unset( FlzpuCsvPlanState::$participants[43] );

	// --- Deny: record_uuid widerspricht Identitäts-Schlüssel ---
	FlzpuCsvPlanState::$participants[43] = new FlzpuParticipant(
		array( 'id' => 43, 'name' => 'Noah', 'firstName' => 'Noah', 'email' => 'noah@example.test', 'created_at' => '2026-11-02 08:00:00', 'record_uuid' => 'uuid-43' )
	);
	$flzpu_denied = false;
	try {
		// Identitäts-Schlüssel von Mia, aber record_uuid von Noah.
		flzpu_plan_participant_csv_import(
			array( array( 'school_name' => 'Grundschule Alpha', 'name' => 'Mia', 'firstName' => 'Mia', 'email' => 'mia@example.test', 'created_at' => '2026-11-01 08:00:00', 'record_uuid' => 'uuid-43' ) )
		);
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = str_contains( $e->getMessage(), 'widerspricht' );
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Eine widersprüchliche record_uuid muss abgelehnt werden.' );
	}
	unset( FlzpuCsvPlanState::$participants[43] );

	// --- requested deletions: Allow subset, Deny ungültig, Deny nicht im Plan ---
	$_POST = array( 'delete_missing_participants' => array( '42' ) );
	if ( array( 42 ) !== flzpu_requested_participant_csv_deletions( $plan2 ) ) {
		throw new RuntimeException( 'Die Löschauswahl muss gültige IDs aus dem Plan liefern.' );
	}
	$_POST = array( 'delete_missing_participants' => array( 'abc' ) );
	$flzpu_denied = false;
	try {
		flzpu_requested_participant_csv_deletions( $plan2 );
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = true;
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Nicht-numerische Lösch-IDs müssen abgelehnt werden.' );
	}
	$_POST = array( 'delete_missing_participants' => array( '999' ) );
	$flzpu_denied = false;
	try {
		flzpu_requested_participant_csv_deletions( $plan2 );
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = true;
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Lösch-IDs außerhalb des Plans müssen abgelehnt werden.' );
	}
	$_POST = array();

	// --- validate capacity: Allow und Deny global ---
	flzpu_validate_participant_csv_capacity( $plan, array(), 100 );
	$flzpu_denied = false;
	try {
		flzpu_validate_participant_csv_capacity( $plan, array(), 1 );
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = str_contains( $e->getMessage(), 'globale' );
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Globale Kapazität überschritten muss abgelehnt werden.' );
	}

	// --- Deny: Schulkapazität nach Nicht-Löschung ---
	$plan3 = flzpu_plan_participant_csv_import(
		array(
			array( 'school_name' => 'Grundschule Alpha', 'name' => 'Noah', 'firstName' => 'Noah', 'email' => 'noah@example.test', 'class' => '6b', 'lunch' => false, 'status' => 'pending', 'isConfirmed' => null, 'created_at' => '2026-11-02 08:00:00', 'record_uuid' => '' ),
			array( 'school_name' => 'Grundschule Alpha', 'name' => 'Lea', 'firstName' => 'Lea', 'email' => 'lea@example.test', 'class' => '6c', 'lunch' => true, 'status' => 'pending', 'isConfirmed' => null, 'created_at' => '2026-11-03 08:00:00', 'record_uuid' => '' ),
		)
	);
	// Mia (42) fehlt in der CSV → missing; ohne Löschung zählt sie mit → 3 > Kapazität 2.
	$flzpu_denied = false;
	try {
		flzpu_validate_participant_csv_capacity( $plan3, array(), 100 );
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = str_contains( $e->getMessage(), 'Grundschule' );
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Schulkapazität inkl. nicht gelöschter Missing-Teilnehmer muss abgelehnt werden.' );
	}
	flzpu_validate_participant_csv_capacity( $plan3, array( 42 ), 100 );

	// --- apply plan: Allow (Update + Neu + Missing-Löschung + Platz-Neuberechnung) ---
	flzpu_apply_participant_csv_import_plan( $plan3, array( 42 ) );
	if ( isset( FlzpuCsvPlanState::$participants[42] ) ) {
		throw new RuntimeException( 'Der zur Löschung ausgewählte Teilnehmer muss entfernt werden.' );
	}
	$flzpu_noah = null;
	$flzpu_lea = null;
	foreach ( FlzpuCsvPlanState::$participants as $p ) {
		if ( 'noah@example.test' === $p->email ) { $flzpu_noah = $p; }
		if ( 'lea@example.test' === $p->email ) { $flzpu_lea = $p; }
	}
	if ( null === $flzpu_noah || null === $flzpu_lea ) {
		throw new RuntimeException( 'Neue Teilnehmer müssen angelegt werden.' );
	}
	if ( false !== $flzpu_noah->isConfirmed ) {
		throw new RuntimeException( 'Neue Teilnehmer ohne Bestätigungszustand müssen unbestätigt angelegt werden.' );
	}
	if ( 0 !== (int) FlzpuCsvPlanState::$schools[7]->available_seats ) {
		throw new RuntimeException( 'Die freien Plätze müssen nach dem Import neu berechnet werden (2 belegt von 2).' );
	}

	// --- apply plan: Update mit isConfirmed=true räumt Token-Felder ---
	FlzpuCsvPlanState::$participants[50] = new FlzpuParticipant(
		array( 'id' => 50, 'name' => 'Alt', 'firstName' => 'Alt', 'email' => 'alt@example.test', 'created_at' => '2026-10-01 00:00:00', 'record_uuid' => 'uuid-50', 'isConfirmed' => false, 'activationToken' => 'tok', 'activationExpiration' => '2027-01-01 00:00:00', 'activationWarningSentAt' => '2026-12-01 00:00:00', 'school' => $school )
	);
	$plan4 = flzpu_plan_participant_csv_import(
		array( array( 'school_name' => 'Grundschule Alpha', 'name' => 'Alt', 'firstName' => 'Alt', 'email' => 'alt@example.test', 'class' => '6a', 'lunch' => true, 'status' => 'active', 'isConfirmed' => true, 'created_at' => '2026-10-01 00:00:00', 'record_uuid' => 'uuid-50' ) )
	);
	flzpu_apply_participant_csv_import_plan( $plan4, array() );
	$flzpu_updated = FlzpuCsvPlanState::$participants[50];
	if ( true !== $flzpu_updated->isConfirmed || null !== $flzpu_updated->activationToken || null !== $flzpu_updated->activationExpiration || null !== $flzpu_updated->activationWarningSentAt ) {
		throw new RuntimeException( 'Beim Bestätigen müssen Token und Ablauf geleert werden.' );
	}

	// --- Deny: apply mit fehlender Schule ---
	$broken_plan = $plan4;
	$broken_plan['schools'] = array( new FlzpuSchool( array( 'id' => 999, 'name' => 'Weg', 'capacity' => 5 ) ) );
	$flzpu_denied = false;
	try {
		flzpu_apply_participant_csv_import_plan( $broken_plan, array() );
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = str_contains( $e->getMessage(), 'Snapshot' );
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Eine fehlende Schule im Snapshot muss abgelehnt werden.' );
	}

	// --- Deny: apply mit fehlendem Update-Teilnehmer ---
	$broken_plan2 = $plan4;
	$broken_plan2['participants'][0]['existing'] = new FlzpuParticipant( array( 'id' => 999, 'name' => 'X' ) );
	$flzpu_denied = false;
	try {
		flzpu_apply_participant_csv_import_plan( $broken_plan2, array() );
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = str_contains( $e->getMessage(), 'aktualisierender' );
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Ein fehlender Update-Teilnehmer muss abgelehnt werden.' );
	}

	echo "OK: flz_probeunterricht participants csv plan smoke test\n";
}
