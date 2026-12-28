<?php

declare(strict_types=1);

namespace flzlib_db_objects {
	define( 'ABSPATH', __DIR__ . '/' );
require_once __DIR__ . '/flzlib-stubs.php';


	final class FlzlibDbObjectsException extends \Exception {
		public static array $logged = array();

		public static function log_error( \Throwable $error, string $plugin, string $context ): void {
			self::$logged[] = $plugin . ':' . $context;
		}

		public static function operation( string $operation, string $plugin, \Throwable $previous ): self {
			return new self( $operation, 0, $previous );
		}
	}

	final class FlzlibDbTransaction {
		public static function run( callable $callback, string $operation ) {
			return $callback();
		}
	}
}

namespace {
	// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
	// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

	if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
		define( 'MINUTE_IN_SECONDS', 60 );
	}

	final class FlzpuSchoolsCsvState {
		public static array $schools = array();
		public static int $participant_count = 0;
		public static array $staged = array();
		public static array $stored = array();
		public static array $discarded = array();
		public static array $uploaded_csv = array();
	}

	#[\AllowDynamicProperties]
	class FlzpuSchool {
		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}

		public static function get_all_by( string $order_by = '' ): array {
			return array_values( FlzpuSchoolsCsvState::$schools );
		}

		public static function get_by_name( string $name ): ?self {
			foreach ( FlzpuSchoolsCsvState::$schools as $school ) {
				if ( $school->name === $name ) {
					return $school;
				}
			}
			return null;
		}

		public static function get_by_fields( array $fields ): ?self {
			foreach ( FlzpuSchoolsCsvState::$schools as $school ) {
				$match = true;
				foreach ( $fields as $key => $value ) {
					if ( ( $school->$key ?? null ) !== $value ) {
						$match = false;
						break;
					}
				}
				if ( $match ) {
					return $school;
				}
			}
			return null;
		}

		public static function get_by_id_for_update( int $id ): ?self {
			return FlzpuSchoolsCsvState::$schools[ $id ] ?? null;
		}

		public function save(): void {
			if ( empty( $this->id ) ) {
				$this->id = max( array_keys( FlzpuSchoolsCsvState::$schools ) ?: array( 0 ) ) + 1;
			}
			FlzpuSchoolsCsvState::$schools[ $this->id ] = $this;
		}
	}

	class FlzpuParticipant {
		public static function count_by( array $where = array() ): int {
			return FlzpuSchoolsCsvState::$participant_count;
		}
	}

	class FlzpuSetting {
		public static function lock_capacity_limit(): int {
			return 100;
		}
	}

	final class FlzpuCsvContract {
		public static function parse_schools( array $rows ): array {
			return $rows;
		}
	}

	final class FlzlibCsvImportStage {
		public static function store( string $key, int $user_id, array $rows, string $proof, int $ttl ): void {
			FlzpuSchoolsCsvState::$stored[] = array( $key, $rows, $proof );
		}

		public static function consume( string $key, int $user_id ): mixed {
			return FlzpuSchoolsCsvState::$staged[ $key ] ?? null;
		}

		public static function discard( string $key, int $user_id ): void {
			FlzpuSchoolsCsvState::$discarded[] = $key;
		}
	}

	function flzlib_db_objects_read_uploaded_csv( string $field, string $operation, bool $required ): array {
		return FlzpuSchoolsCsvState::$uploaded_csv;
	}

	function get_current_user_id(): int {
		return 1;
	}

	function sanitize_text_field( string $value ): string {
		return trim( $value );
	}

	require dirname( __DIR__ ) . '/error-handling.php';
	require dirname( __DIR__ ) . '/backend/schools.php';

	// --- Setup ---
	FlzpuSchoolsCsvState::$schools = array(
		7 => new FlzpuSchool( array( 'id' => 7, 'name' => 'Grundschule Alpha', 'capacity' => 30, 'available_seats' => 12, 'record_uuid' => 'uuid-7' ) ),
	);

	// --- Kein POST: kein Import ---
	$_POST = array();
	if ( null !== flzpu_process_schools_csv_file() ) {
		throw new RuntimeException( 'Ohne POST darf kein CSV-Import laufen.' );
	}

	// --- plan: Allow (Update per Name, Neu) ---
	$plan = flzpu_plan_school_csv_import(
		array(
			array( 'name' => 'Grundschule Alpha', 'capacity' => 40, 'record_uuid' => 'uuid-7' ),
			array( 'name' => 'Grundschule Neu', 'capacity' => 25, 'record_uuid' => '' ),
		)
	);
	if ( 2 !== count( $plan ) || ! $plan[0]['school'] instanceof FlzpuSchool || null !== $plan[1]['school'] ) {
		throw new RuntimeException( 'Der Plan muss bestehende Schule per UUID/Name finden und neue als null markieren.' );
	}
	if ( 40 !== $plan[0]['capacity'] || 0 !== $plan[0]['participants'] ) {
		throw new RuntimeException( 'Der Plan muss Kapazität und Teilnehmerzahl übernehmen.' );
	}

	// --- Deny: Kapazität unter Teilnehmerzahl ---
	FlzpuSchoolsCsvState::$participant_count = 50;
	$flzpu_denied = false;
	try {
		flzpu_plan_school_csv_import( array( array( 'name' => 'Grundschule Alpha', 'capacity' => 10, 'record_uuid' => 'uuid-7' ) ) );
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = str_contains( $e->getMessage(), 'Teilnehmerzahl' );
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Kapazität unter Teilnehmerzahl muss abgelehnt werden.' );
	}
	FlzpuSchoolsCsvState::$participant_count = 0;

	// --- Deny: record_uuid widerspricht vorhandenem Namen ---
	FlzpuSchoolsCsvState::$schools[8] = new FlzpuSchool( array( 'id' => 8, 'name' => 'Grundschule Beta', 'capacity' => 20, 'available_seats' => 20, 'record_uuid' => 'uuid-8' ) );
	$flzpu_denied = false;
	try {
		flzpu_plan_school_csv_import( array( array( 'name' => 'Grundschule Beta', 'capacity' => 20, 'record_uuid' => 'uuid-7' ) ) );
	} catch ( UnexpectedValueException $e ) {
		$flzpu_denied = str_contains( $e->getMessage(), 'widerspricht' );
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Widersprüchliche record_uuid muss abgelehnt werden.' );
	}
	unset( FlzpuSchoolsCsvState::$schools[8] );

	// --- proof hash / key ---
	$flzpu_proof = flzpu_school_csv_proof_hash( array( array( 'name' => 'X', 'capacity' => 1 ) ) );
	if ( 64 !== strlen( $flzpu_proof ) || 'flzpu_school_csv_proof_1' !== flzpu_school_csv_proof_key() ) {
		throw new RuntimeException( 'Proof-Hash und -Key müssen geliefert werden.' );
	}

	// --- process: Dry-Run-Import ---
	$_POST = array( 'submit_csv' => '1' );
	FlzpuSchoolsCsvState::$uploaded_csv = array( array( 'name' => 'Grundschule Alpha', 'capacity' => 35, 'record_uuid' => 'uuid-7' ) );
	$flzpu_notice = flzpu_process_schools_csv_file();
	if ( null === $flzpu_notice || 'success' !== $flzpu_notice['type'] || ! str_contains( $flzpu_notice['message'], '1 Grundschulen' ) ) {
		throw new RuntimeException( 'Der Dry-Run muss eine Erfolgsmeldung liefern.' );
	}
	if ( 1 !== count( FlzpuSchoolsCsvState::$stored ) ) {
		throw new RuntimeException( 'Der Dry-Run muss den Stand stagen.' );
	}

	// --- process: Confirm mit gültigem Stage ---
	$_POST = array( 'confirm_school_csv_import' => '1' );
	FlzpuSchoolsCsvState::$staged = array(
		'flzpu:schools' => array(
			'rows'  => array( array( 'name' => 'Grundschule Alpha', 'capacity' => 33, 'record_uuid' => 'uuid-7' ) ),
			'proof' => flzpu_school_csv_proof_hash( array( array( 'name' => 'Grundschule Alpha', 'capacity' => 33, 'record_uuid' => 'uuid-7' ) ) ),
		),
	);
	$flzpu_notice = flzpu_process_schools_csv_file();
	if ( null === $flzpu_notice || 'success' !== $flzpu_notice['type'] || ! str_contains( $flzpu_notice['message'], 'vollständig importiert' ) ) {
		throw new RuntimeException( 'Der Confirm-Import muss erfolgreich sein.' );
	}
	if ( 33 !== FlzpuSchoolsCsvState::$schools[7]->capacity || array( 'flzpu:schools' ) !== FlzpuSchoolsCsvState::$discarded ) {
		throw new RuntimeException( 'Der Import muss die Kapazität speichern und den Stage verwerfen.' );
	}

	// --- Deny: abgelaufener Stage ---
	FlzpuSchoolsCsvState::$staged = array();
	$flzpu_notice = flzpu_process_schools_csv_file();
	if ( null === $flzpu_notice || 'error' !== $flzpu_notice['type'] || ! str_contains( $flzpu_notice['message'], 'abgelaufen' ) ) {
		throw new RuntimeException( 'Ein abgelaufener Stage muss als Fehler gemeldet werden.' );
	}

	// --- Deny: Proof-Mismatch ---
	FlzpuSchoolsCsvState::$staged = array(
		'flzpu:schools' => array(
			'rows'  => array( array( 'name' => 'Grundschule Alpha', 'capacity' => 33, 'record_uuid' => 'uuid-7' ) ),
			'proof' => 'falsch',
		),
	);
	$flzpu_notice = flzpu_process_schools_csv_file();
	if ( null === $flzpu_notice || 'error' !== $flzpu_notice['type'] || ! str_contains( $flzpu_notice['message'], 'verändert' ) ) {
		throw new RuntimeException( 'Ein Proof-Mismatch muss als Fehler gemeldet werden.' );
	}

	echo "OK: flz_probeunterricht schools csv plan smoke test\n";
}
