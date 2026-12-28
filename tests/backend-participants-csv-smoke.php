<?php

declare(strict_types=1);

namespace flzlib_db_objects {
	define( 'ABSPATH', __DIR__ . '/' );
	final class FlzlibDbTransaction {
		public static array $events = array();

		public static function run( callable $callback, string $operation ) {
			self::$events[] = 'transaction:' . $operation;
			return $callback();
		}
	}

	final class FlzlibDbObjectsException extends \Exception {
		public static array $logged = array();

		public static function log_error( \Throwable $error, string $plugin, string $context ): void {
			self::$logged[] = $plugin . ':' . $context;
		}

		public static function operation( string $operation, string $plugin, \Throwable $previous ): self {
			return new self( $operation, 0, $previous );
		}
	}
}

namespace {
	// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
	// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

	final class FlzpuSetting {
		public static int $maximum = 100;

		public static function lock_capacity_limit(): int {
			return self::$maximum;
		}
	}

	final class FlzpuSchool {
		public static array $schools = array();
		public int $id;
		public string $name;
		public int $capacity;
		public int $available_seats;

		public function __construct( int $id, string $name, int $capacity ) {
			$this->id = $id;
			$this->name = $name;
			$this->capacity = $capacity;
			$this->available_seats = $capacity;
			self::$schools[ $id ] = $this;
		}

		public static function get_all_by( array $where = array(), string $order_by = '', string $order = '' ): array {
			$schools = array_values( self::$schools );
			usort( $schools, static fn( self $a, self $b ) => $a->id <=> $b->id );
			return $schools;
		}

		public static function get_by_id_for_update( int $id ): ?self {
			return self::$schools[ $id ] ?? null;
		}

		public function save(): int {
			return 1;
		}
	}

	final class FlzpuParticipant {
		public static array $records = array();
		public static int $next_id = 1;
		public ?int $id = null;
		public ?FlzpuSchool $school = null;
		public string $name = '';
		public string $firstName = '';
		public string $email = '';
		public string $class = '';
		public bool $lunch = false;
		public string $status = 'active';
		public bool $isConfirmed = false;
		public ?string $record_uuid = null;
		public ?string $activationToken = null;
		public ?string $activationExpiration = null;
		public ?string $activationWarningSentAt = null;
		public string $created_at = '';
		public string $updated_at = '';

		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->{$key} = $value;
			}
		}

		public static function get_all_by( array $where = array(), string $order_by = '', string $order = '' ): array {
			$records = array_values( self::$records );
			usort( $records, static fn( self $a, self $b ) => ( $a->id ?? 0 ) <=> ( $b->id ?? 0 ) );
			return $records;
		}

		public static function get_by_id( int $id ): ?self {
			return self::$records[ $id ] ?? null;
		}

		public static function get_by_id_for_update( int $id ): ?self {
			return self::$records[ $id ] ?? null;
		}

		public function save(): int {
			if ( null === $this->id ) {
				$this->id = self::$next_id++;
			}
			self::$records[ $this->id ] = $this;
			return 1;
		}

		public function delete(): int {
			unset( self::$records[ $this->id ] );
			return 1;
		}
	}

	final class FlzpuRegistrationService {
		public static array $calls = array();

		public static function register( array $data ): FlzpuParticipant {
			self::$calls[] = array( 'register', $data );
			$participant = new FlzpuParticipant( $data );
			$participant->save();
			return $participant;
		}

		public static function update( FlzpuParticipant $participant, array $data ): FlzpuParticipant {
			self::$calls[] = array( 'update', $participant->id, $data );
			return $participant;
		}
	}

	function flzlib_ui_admin_compare( mixed $left, mixed $right, string $order ): int {
		$result = $left <=> $right;
		return 'desc' === strtolower( $order ) ? -$result : $result;
	}

	function current_time( string $type ): string {
		return '2026-12-28 12:00:00';
	}

	function absint( mixed $value ): int {
		return abs( (int) $value );
	}

	function wp_unslash( mixed $value ): mixed {
		return $value;
	}

	function get_current_user_id(): int {
		return 1;
	}

	require dirname( __DIR__ ) . '/error-handling.php';
	require dirname( __DIR__ ) . '/backend/participants.php';

	function csv_row( string $name, string $first_name, string $email, string $school, string $uuid = '', ?bool $confirmed = null ): array {
		return array(
			'name'         => $name,
			'firstName'    => $first_name,
			'email'        => $email,
			'class'        => '6a',
			'lunch'        => false,
			'status'       => 'active',
			'isConfirmed'  => $confirmed,
			'created_at'   => '2026-11-01 08:00:00',
			'record_uuid'  => $uuid,
			'school_name'  => $school,
		);
	}

	$school_a = new FlzpuSchool( 1, 'Grundschule Alpha', 2 );
	$school_b = new FlzpuSchool( 2, 'Grundschule Beta', 5 );

	// --- Plan: Negativfälle ---
	try {
		flzpu_plan_participant_csv_import( array( csv_row( 'Kind', 'Eins', 'e@example.test', 'Unbekannte Schule' ) ) );
		throw new RuntimeException( 'Eine CSV mit unbekannter Grundschule wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	try {
		flzpu_plan_participant_csv_import( array(
			csv_row( 'Kind', 'Eins', 'e1@example.test', 'Grundschule Alpha' ),
			csv_row( 'Kind', 'Zwei', 'e2@example.test', 'Grundschule Alpha' ),
			csv_row( 'Kind', 'Drei', 'e3@example.test', 'Grundschule Alpha' ),
		) );
		throw new RuntimeException( 'Eine CSV, die die Schulkapazität überschreitet, wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// Doppelter Abgleichsschlüssel im Bestand wird abgelehnt.
	FlzpuParticipant::$records = array();
	$p1 = new FlzpuParticipant( array( 'name' => 'Dup', 'firstName' => 'A', 'email' => 'd@example.test', 'created_at' => '2026-11-01 08:00:00', 'school' => $school_a ) );
	$p1->save();
	$p2 = new FlzpuParticipant( array( 'name' => 'Dup', 'firstName' => 'A', 'email' => 'd@example.test', 'created_at' => '2026-11-01 08:00:00', 'school' => $school_a ) );
	$p2->save();
	try {
		flzpu_plan_participant_csv_import( array() );
		throw new RuntimeException( 'Ein doppelter Abgleichsschlüssel im Bestand wurde nicht erkannt.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// UUID widerspricht vorhandenem Datensatz mit anderem Schlüssel.
	FlzpuParticipant::$records = array();
	FlzpuParticipant::$next_id = 1;
	$existing = new FlzpuParticipant( array( 'name' => 'Alt', 'firstName' => 'A', 'email' => 'alt@example.test', 'created_at' => '2026-11-01 08:00:00', 'school' => $school_a, 'record_uuid' => 'uuid-1' ) );
	$existing->save();
	// Gleicher Abgleichsschlüssel, aber abweichende UUID -> widersprüchlich.
	try {
		flzpu_plan_participant_csv_import( array( csv_row( 'Alt', 'A', 'alt@example.test', 'Grundschule Alpha', 'uuid-2' ) ) );
		throw new RuntimeException( 'Eine widersprüchliche Datensatz-ID wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// --- Plan: Allow — Update + Create + Missing ---
	$plan = flzpu_plan_participant_csv_import( array(
		csv_row( 'Alt', 'A', 'alt@example.test', 'Grundschule Alpha', 'uuid-1' ),
		csv_row( 'Neu', 'B', 'neu@example.test', 'Grundschule Beta' ),
	) );
	if ( 1 !== $plan['updated'] || 1 !== $plan['created'] || 0 !== count( $plan['missing_participants'] ) ) {
		throw new RuntimeException( 'Der Import-Plan zählt Update/Neu nicht korrekt.' );
	}

	// --- Kapazitäts-Validierung: Negativfälle ---
	FlzpuSetting::$maximum = 1; // final_count = 2 > 1
	try {
		flzpu_validate_participant_csv_capacity( $plan, array(), FlzpuSetting::$maximum );
		throw new RuntimeException( 'Ein Import über der globalen Kapazität wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}
	FlzpuSetting::$maximum = 100;
	// Alpha-Kapazität ist 2 — der Plan erzwingt das bereits (siehe Deny oben);
	// für Validate direkt mit manuellem Plan prüfen:
	$plan_manual = array(
		'participants'        => array(),
		'school_counts'       => array( 1 => 3 ),
		'schools'             => array( $school_a, $school_b ),
		'updated'             => 0,
		'created'             => 0,
		'missing_participants' => array(),
	);
	try {
		flzpu_validate_participant_csv_capacity( $plan_manual, array(), 100 );
		throw new RuntimeException( 'Ein Import über der Schulkapazität wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// --- Lösch-Auswahl: Negativfälle ---
	$plan_missing = array( 'missing_participants' => array( $existing ) );
	$_POST = array( 'delete_missing_participants' => 'kein-array' );
	try {
		flzpu_requested_participant_csv_deletions( $plan_missing );
		throw new RuntimeException( 'Eine nicht-array Löschauswahl wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}
	$_POST = array( 'delete_missing_participants' => array( 'abc' ) );
	try {
		flzpu_requested_participant_csv_deletions( $plan_missing );
		throw new RuntimeException( 'Eine ungültige Teilnehmer-ID in der Löschauswahl wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}
	$_POST = array( 'delete_missing_participants' => array( '999' ) ); // nicht im Plan
	try {
		flzpu_requested_participant_csv_deletions( $plan_missing );
		throw new RuntimeException( 'Eine Löschauswahl außerhalb des Plans wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}
	$_POST = array( 'delete_missing_participants' => array( (string) $existing->id, (string) $existing->id ) );
	if ( array( (int) $existing->id ) !== flzpu_requested_participant_csv_deletions( $plan_missing ) ) {
		throw new RuntimeException( 'Die gültige Löschauswahl wurde nicht dedupliziert.' );
	}
	$_POST = array();

	// --- Apply: Allow — erstellt neu, aktualisiert, löscht markierte, setzt Platzbilanz ---
	FlzpuParticipant::$records = array();
	FlzpuParticipant::$next_id = 1;
	$old = new FlzpuParticipant( array( 'name' => 'Alt', 'firstName' => 'A', 'email' => 'alt@example.test', 'created_at' => '2026-11-01 08:00:00', 'school' => $school_a, 'record_uuid' => 'uuid-9', 'isConfirmed' => true, 'activationToken' => 'tok' ) );
	$old->save();
	$stale = new FlzpuParticipant( array( 'name' => 'Weg', 'firstName' => 'S', 'email' => 'weg@example.test', 'created_at' => '2026-10-01 08:00:00', 'school' => $school_b ) );
	$stale->save();

	$plan = flzpu_plan_participant_csv_import( array(
		csv_row( 'Alt', 'A', 'alt@example.test', 'Grundschule Alpha', 'uuid-9', true ),
		csv_row( 'Neu', 'B', 'neu@example.test', 'Grundschule Beta', '', null ),
	) );
	flzpu_apply_participant_csv_import_plan( $plan, array( (int) $stale->id ) );

	if ( null !== FlzpuParticipant::get_by_id( (int) $stale->id ) ) {
		throw new RuntimeException( 'Der zur Löschung markierte Teilnehmer wurde nicht gelöscht.' );
	}
	if ( 2 !== count( FlzpuParticipant::$records ) ) {
		throw new RuntimeException( 'Nach dem Import stimmt die Teilnehmerzahl nicht.' );
	}
	$updated = FlzpuParticipant::get_by_id( (int) $old->id );
	if ( null === $updated || null !== $updated->activationToken || false === $updated->isConfirmed ) {
		throw new RuntimeException( 'Bestätigte Datensätze müssen Aktivierungsfelder verlieren und bestätigt bleiben.' );
	}
	$created = null;
	foreach ( FlzpuParticipant::$records as $record ) {
		if ( 'neu@example.test' === $record->email ) {
			$created = $record;
		}
	}
	if ( null === $created || true === $created->isConfirmed ) {
		throw new RuntimeException( 'Neue Datensätze ohne Bestätigungszustand müssen unbestätigt angelegt werden.' );
	}
	// Platzbilanz: Alpha 1 belegt (Kapazität 2 -> 1 frei), Beta 1 belegt (Kapazität 5 -> 4 frei).
	if ( 1 !== $school_a->available_seats || 4 !== $school_b->available_seats ) {
		throw new RuntimeException( 'Die Platzbilanz wurde nach dem Import nicht neu berechnet.' );
	}

	// --- Proof-Hash: deterministisch und eingabe-sensitiv ---
	$hash1 = flzpu_participant_csv_proof_hash( array( csv_row( 'X', 'Y', 'x@example.test', 'Grundschule Alpha' ) ) );
	$hash2 = flzpu_participant_csv_proof_hash( array( csv_row( 'X', 'Y', 'x@example.test', 'Grundschule Alpha' ) ) );
	$hash3 = flzpu_participant_csv_proof_hash( array( csv_row( 'Z', 'Y', 'z@example.test', 'Grundschule Alpha' ) ) );
	if ( $hash1 !== $hash2 || $hash1 === $hash3 ) {
		throw new RuntimeException( 'Der Proof-Hash ist nicht deterministisch/sensitiv.' );
	}

	// --- Save-from-POST: Allow + Deny ---
	FlzpuRegistrationService::$calls = array();
	FlzpuParticipant::$records = array();
	FlzpuParticipant::$next_id = 1;
	flzpu_save_participant_from_post( array( 'name' => 'N', 'firstName' => 'F', 'email' => 'n@example.test', 'class' => '6a', 'school_id' => '2' ) );
	if ( 1 !== count( FlzpuRegistrationService::$calls ) || 'register' !== FlzpuRegistrationService::$calls[0][0] || 2 !== (int) FlzpuRegistrationService::$calls[0][1]['school_id'] ) {
		throw new RuntimeException( 'Ein neuer Teilnehmer wird nicht über register angelegt.' );
	}
	FlzpuRegistrationService::$calls = array();
	$saved = new FlzpuParticipant( array( 'name' => 'Alt', 'firstName' => 'A', 'email' => 'a@example.test', 'class' => '6a', 'school' => $school_a ) );
	$saved->save();
	flzpu_save_participant_from_post( array( 'id' => (string) $saved->id, 'name' => 'Alt2', 'firstName' => 'A', 'email' => 'a@example.test', 'class' => '6b', 'school_id' => '2', 'old_school_id' => '1' ) );
	if ( 1 !== count( FlzpuRegistrationService::$calls ) || 'update' !== FlzpuRegistrationService::$calls[0][0] ) {
		throw new RuntimeException( 'Ein bestehender Teilnehmer wird nicht über update bearbeitet.' );
	}
	try {
		flzpu_save_participant_from_post( array( 'id' => '999', 'name' => 'X', 'firstName' => 'Y', 'email' => 'x@example.test', 'class' => '6a', 'school_id' => '1' ) );
		throw new RuntimeException( 'Ein POST mit unbekannter Teilnehmer-ID wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// --- Filter und Sortierung ---
	FlzpuParticipant::$records = array();
	FlzpuParticipant::$next_id = 1;
	$a = new FlzpuParticipant( array( 'name' => 'Zerbst', 'firstName' => 'A', 'email' => 'a@example.test', 'class' => '6a', 'school' => $school_a, 'status' => 'active' ) );
	$a->save();
	$b = new FlzpuParticipant( array( 'name' => 'Alpha', 'firstName' => 'B', 'email' => 'b@example.test', 'class' => '6b', 'school' => $school_b, 'status' => 'inactive' ) );
	$b->save();
	$all = FlzpuParticipant::get_all_by();
	if ( 1 !== count( flzpu_filter_participants( $all, 'zer', '', 0, '' ) ) ) {
		throw new RuntimeException( 'Die Suche filtert nicht case-insensitive.' );
	}
	if ( 1 !== count( flzpu_filter_participants( $all, '', '6b', 0, '' ) ) ) {
		throw new RuntimeException( 'Der Klassenfilter funktioniert nicht.' );
	}
	if ( 1 !== count( flzpu_filter_participants( $all, '', '', 2, '' ) ) ) {
		throw new RuntimeException( 'Der Schulfilter funktioniert nicht.' );
	}
	if ( 1 !== count( flzpu_filter_participants( $all, '', '', 0, 'inactive' ) ) ) {
		throw new RuntimeException( 'Der Statusfilter funktioniert nicht.' );
	}
	if ( 2 !== count( flzpu_filter_participants( $all, '', '', 0, '' ) ) ) {
		throw new RuntimeException( 'Leere Filter müssen alle Datensätze liefern.' );
	}
	$sorted = $all;
	flzpu_sort_participants( $sorted, 'name', 'asc' );
	if ( 'Alpha' !== $sorted[0]->name || 'Zerbst' !== $sorted[1]->name ) {
		throw new RuntimeException( 'Sortierung nach Name aufsteigend ist falsch.' );
	}
	flzpu_sort_participants( $sorted, 'name', 'desc' );
	if ( 'Zerbst' !== $sorted[0]->name ) {
		throw new RuntimeException( 'Sortierung nach Name absteigend ist falsch.' );
	}

	echo "OK: flz_probeunterricht backend participants CSV and actions smoke test\n";
}
