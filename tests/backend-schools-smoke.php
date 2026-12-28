<?php

declare(strict_types=1);

namespace flzlib_db_objects {
	define( 'ABSPATH', __DIR__ . '/' );
require_once __DIR__ . '/flzlib-stubs.php';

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

	if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
		define( 'MINUTE_IN_SECONDS', 60 );
	}

	final class FlzlibCsvImportStage {
		public static function exists( string $key, int $user_id ): bool {
			return false;
		}
	}

	final class FlzpuUiStub {
		public function notice( string $message, string $type ): string {
			return '<div class="notice notice-' . $type . '">' . $message . '</div>';
		}

		public function __call( string $method, array $args ): string {
			return '<!-- ' . $method . ' -->';
		}
	}

	final class FlzpuSetting {
		public static function lock_capacity_limit(): int {
			return 100;
		}
	}

	final class FlzpuSchool {
		public static array $schools = array();
		public static int $next_id = 1;
		public ?int $id = null;
		public string $name = '';
		public int $capacity = 0;
		public int $available_seats = 0;
		public ?string $record_uuid = null;

		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->{$key} = $value;
			}
		}

		public static function get_all_by( array $where = array(), string $order_by = '', string $order = '' ): array {
			$schools = array_values( self::$schools );
			usort( $schools, static fn( self $a, self $b ) => ( $a->id ?? 0 ) <=> ( $b->id ?? 0 ) );
			return $schools;
		}

		public static function get_by_id_for_update( int $id ): ?self {
			return self::$schools[ $id ] ?? null;
		}

		public static function get_by_name( string $name ): ?self {
			foreach ( self::$schools as $school ) {
				if ( $school->name === $name ) {
					return $school;
				}
			}
			return null;
		}

		public static function get_by_fields( array $fields ): ?self {
			foreach ( self::$schools as $school ) {
				if ( isset( $fields['record_uuid'] ) && $school->record_uuid === $fields['record_uuid'] ) {
					return $school;
				}
			}
			return null;
		}

		public function save(): int {
			if ( null === $this->id ) {
				$this->id = self::$next_id++;
			}
			self::$schools[ $this->id ] = $this;
			return 1;
		}

		public function delete(): int {
			unset( self::$schools[ $this->id ] );
			return 1;
		}
	}

	final class FlzpuParticipant {
		public static array $counts = array();

		public static function count_by( array $where = array() ): int {
			return self::$counts[ (int) ( $where['school_id'] ?? 0 ) ] ?? 0;
		}
	}

	function flzlib_ui(): FlzpuUiStub {
		return new FlzpuUiStub();
	}

	function flzlib_ui_components_kses_allowed_html(): array {
		return array();
	}

	function flzlib_ui_admin_compare( mixed $left, mixed $right, string $order ): int {
		$result = $left <=> $right;
		return 'desc' === strtolower( $order ) ? -$result : $result;
	}

	function flzlib_ui_admin_filter_text( string $key ): string {
		return '';
	}

	function flzlib_ui_admin_orderby( array $allowed, string $default ): string {
		return $default;
	}

	function flzlib_ui_admin_order(): string {
		return 'asc';
	}

	function current_user_can( string $capability ): bool {
		return true;
	}

	function check_admin_referer(): void {}

	function sanitize_key( string $key ): string {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
	}

	function sanitize_text_field( mixed $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	function wp_unslash( mixed $value ): mixed {
		return $value;
	}

	function absint( mixed $value ): int {
		return abs( (int) $value );
	}

	function wp_nonce_url( string $url, string $action ): string {
		return $url . '&_wpnonce=test';
	}

	function admin_url( string $path = '' ): string {
		return 'https://example.test/wp-admin/' . $path;
	}

	function get_current_user_id(): int {
		return 1;
	}

	function esc_html__( string $text, string $domain = 'default' ): string {
		return $text;
	}

	function esc_html( string $text ): string {
		return $text;
	}

	function esc_attr( string $text ): string {
		return $text;
	}

	function wp_kses( string $value, array $allowed ): string {
		return $value;
	}

	require dirname( __DIR__ ) . '/error-handling.php';
	require dirname( __DIR__ ) . '/backend/schools.php';

	function school_row( string $name, int $capacity, string $uuid = '' ): array {
		return array( 'name' => $name, 'capacity' => $capacity, 'record_uuid' => $uuid );
	}

	// --- Plan: Allow und Deny ---
	FlzpuSchool::$schools = array();
	FlzpuSchool::$next_id = 1;
	$existing = new FlzpuSchool( array( 'name' => 'Grundschule Alpha', 'capacity' => 10, 'available_seats' => 8, 'record_uuid' => 'uuid-a' ) );
	$existing->save();
	FlzpuParticipant::$counts = array( (int) $existing->id => 2 );

	$plan = flzpu_plan_school_csv_import( array(
		school_row( 'Grundschule Alpha', 12, 'uuid-a' ), // Update per UUID
		school_row( 'Grundschule Beta', 5 ),             // Neu per Name
	) );
	if ( 2 !== count( $plan ) || 12 !== $plan[0]['capacity'] || 2 !== $plan[0]['participants'] || ! $plan[0]['school'] instanceof FlzpuSchool || $plan[1]['school'] !== null ) {
		throw new RuntimeException( 'Der Schul-CSV-Plan löst Update/Neu nicht korrekt auf.' );
	}

	// Deny: Kapazität unter aktueller Teilnehmerzahl.
	try {
		flzpu_plan_school_csv_import( array( school_row( 'Grundschule Alpha', 1, 'uuid-a' ) ) );
		throw new RuntimeException( 'Eine Kapazität unter der Teilnehmerzahl wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// Deny: UUID widerspricht vorhandener Schule mit gleichem Namen.
	try {
		flzpu_plan_school_csv_import( array( school_row( 'Grundschule Alpha', 10, 'uuid-andere' ) ) );
		throw new RuntimeException( 'Eine widersprüchliche Schul-Datensatz-ID wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// Proof-Hash: deterministisch und sensitiv.
	$h1 = flzpu_school_csv_proof_hash( array( school_row( 'Grundschule Alpha', 10 ) ) );
	$h2 = flzpu_school_csv_proof_hash( array( school_row( 'Grundschule Alpha', 10 ) ) );
	$h3 = flzpu_school_csv_proof_hash( array( school_row( 'Grundschule Alpha', 11 ) ) );
	if ( $h1 !== $h2 || $h1 === $h3 ) {
		throw new RuntimeException( 'Der Schul-Proof-Hash ist nicht deterministisch/sensitiv.' );
	}

	// --- Seiten-POST: Schule anlegen ---
	$_SERVER['REQUEST_METHOD'] = 'POST';
	FlzpuSchool::$schools = array();
	FlzpuSchool::$next_id = 1;
	FlzpuParticipant::$counts = array();
	$_POST = array( 'school_submit' => '1', 'name' => 'Neue Schule', 'capacity' => '7' );
	ob_start();
	flzpu_schools_page_content();
	ob_end_clean();
	$created = FlzpuSchool::get_by_name( 'Neue Schule' );
	if ( null === $created || 7 !== $created->capacity || 7 !== $created->available_seats ) {
		throw new RuntimeException( 'Eine neue Schule wurde nicht mit korrekter Kapazität/Platzbilanz angelegt.' );
	}

	// Allow: Update mit ausreichender Kapazität setzt available_seats neu.
	FlzpuParticipant::$counts = array( (int) $created->id => 3 );
	$_POST = array( 'school_submit' => '1', 'school_id' => (string) $created->id, 'name' => 'Neue Schule', 'capacity' => '10' );
	ob_start();
	flzpu_schools_page_content();
	ob_end_clean();
	if ( 7 !== FlzpuSchool::get_by_id_for_update( (int) $created->id )->available_seats ) {
		throw new RuntimeException( 'Das Update hat available_seats nicht auf capacity - teilnehmer gesetzt.' );
	}

	// Deny: Kapazität unter Teilnehmerzahl.
	try {
		$_POST = array( 'school_submit' => '1', 'school_id' => (string) $created->id, 'name' => 'Neue Schule', 'capacity' => '2' );
		flzpu_schools_page_content();
		throw new RuntimeException( 'Eine Kapazität unter der Teilnehmerzahl wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// Deny: Update einer unbekannten Schul-ID.
	try {
		$_POST = array( 'school_submit' => '1', 'school_id' => '999', 'name' => 'Ghost', 'capacity' => '5' );
		flzpu_schools_page_content();
		throw new RuntimeException( 'Ein Update einer unbekannten Schule wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// Leerer Name: keine Aktion.
	$_POST = array( 'school_submit' => '1', 'name' => '  ', 'capacity' => '5' );
	ob_start();
	flzpu_schools_page_content();
	ob_end_clean();
	if ( 1 !== count( FlzpuSchool::$schools ) ) {
		throw new RuntimeException( 'Ein leerer Schulname legte trotzdem eine Schule an.' );
	}

	// Deny: Löschen einer Schule mit Teilnehmenden.
	try {
		$_POST = array( 'school_delete' => (string) $created->id );
		flzpu_schools_page_content();
		throw new RuntimeException( 'Das Löschen einer belegten Schule wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// Deny: Löschen einer unbekannten Schul-ID.
	try {
		$_POST = array( 'school_delete' => '999' );
		flzpu_schools_page_content();
		throw new RuntimeException( 'Das Löschen einer unbekannten Schule wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// Allow: Löschen einer unbelegten Schule.
	FlzpuParticipant::$counts = array();
	$_POST = array( 'school_delete' => (string) $created->id );
	ob_start();
	flzpu_schools_page_content();
	ob_end_clean();
	if ( null !== FlzpuSchool::get_by_name( 'Neue Schule' ) ) {
		throw new RuntimeException( 'Eine unbelegte Schule wurde nicht gelöscht.' );
	}

	echo "OK: flz_probeunterricht backend schools smoke test\n";
}
