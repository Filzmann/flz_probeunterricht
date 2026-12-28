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
		public static array $events = array();

		public static function run( callable $callback, string $operation ) {
			self::$events[] = 'transaction:' . $operation;
			return $callback();
		}
	}
}

namespace {
	// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
	// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

	final class FlzpuSchoolsPageState {
		public static array $schools = array();
		public static int $participant_count = 0;
		public static array $filters = array();
		public static string $orderby = 'name';
		public static string $order = 'asc';
		public static int $admin_asserts = 0;
	}

	final class FlzlibCsvImportStage {
		public static function exists( string $key, int $user_id ): bool {
			return false;
		}
	}

	final class FlzpuSchoolsUiStub {
		public function notice( string $message, string $type ): string {
			return '<div class="notice notice-' . $type . '">' . $message . '</div>';
		}

		public function __call( string $method, array $args ): string {
			$parts = array( '<!--' . $method . '-->' );
			if ( isset( $args[0] ) && is_array( $args[0] ) ) {
				foreach ( array( 'id', 'label', 'nonce' ) as $key ) {
					if ( isset( $args[0][ $key ] ) && is_scalar( $args[0][ $key ] ) ) {
						$parts[] = htmlspecialchars( (string) $args[0][ $key ], ENT_QUOTES );
					}
				}
				foreach ( (array) ( $args[0]['cells'] ?? array() ) as $flzpu_cell ) {
					if ( is_array( $flzpu_cell ) && isset( $flzpu_cell['view_html'] ) ) {
						$parts[] = (string) $flzpu_cell['view_html'];
					}
					if ( is_array( $flzpu_cell ) && isset( $flzpu_cell['view'] ) ) {
						$parts[] = htmlspecialchars( (string) $flzpu_cell['view'], ENT_QUOTES );
					}
				}
			}
			return implode( ' ', $parts );
		}
	}

	#[\AllowDynamicProperties]
	class FlzpuSchool {
		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}

		public static function get_all_by( string $order_by = '' ): array {
			return array_values( FlzpuSchoolsPageState::$schools );
		}

		public static function get_by_id_for_update( int $id ): ?self {
			return FlzpuSchoolsPageState::$schools[ $id ] ?? null;
		}

		public function save(): void {
			if ( empty( $this->id ) ) {
				$this->id = max( array_keys( FlzpuSchoolsPageState::$schools ) ?: array( 0 ) ) + 1;
			}
			FlzpuSchoolsPageState::$schools[ $this->id ] = $this;
		}

		public function delete(): void {
			unset( FlzpuSchoolsPageState::$schools[ $this->id ] );
		}
	}

	class FlzpuParticipant {
		public static function count_by( array $where = array() ): int {
			return FlzpuSchoolsPageState::$participant_count;
		}
	}

	class FlzpuSetting {
		public static function lock_capacity_limit(): int {
			return 100;
		}
	}

	function flzlib_ui(): FlzpuSchoolsUiStub {
		return new FlzpuSchoolsUiStub();
	}

	function flzlib_ui_components_kses_allowed_html(): array {
		return array();
	}

	function current_user_can( string $capability ): bool {
		FlzpuSchoolsPageState::$admin_asserts++;
		return 'flzpu' === $capability;
	}

	function check_admin_referer( string $action ): void {}

	function get_current_user_id(): int {
		return 1;
	}

	function wp_unslash( mixed $value ): mixed {
		return $value;
	}

	function sanitize_text_field( string $value ): string {
		return trim( $value );
	}

	function sanitize_key( string $key ): string {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
	}

	function absint( mixed $value ): int {
		return abs( (int) $value );
	}

	function flzlib_ui_admin_filter_text( string $key ): string {
		return FlzpuSchoolsPageState::$filters[ $key ] ?? '';
	}

	function flzlib_ui_admin_orderby( array $allowed, string $default ): string {
		return FlzpuSchoolsPageState::$orderby;
	}

	function flzlib_ui_admin_order(): string {
		return FlzpuSchoolsPageState::$order;
	}

	function flzlib_ui_admin_compare( mixed $left, mixed $right, string $order ): int {
		$result = $left <=> $right;
		return 'desc' === $order ? -$result : $result;
	}

	function wp_nonce_url( string $url, string $action ): string {
		return $url . '&_wpnonce=test';
	}

	function admin_url( string $path = '' ): string {
		return 'https://example.test/wp-admin/' . $path;
	}

	function esc_html( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES );
	}

	function esc_attr( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES );
	}

	function esc_html__( string $text, string $domain = 'default' ): string {
		return $text;
	}

	function __( string $text, string $domain = 'default' ): string {
		return $text;
	}

	function wp_kses( string $value, array $allowed ): string {
		return $value;
	}

	function wp_die( string $message ): never {
		throw new RuntimeException( $message );
	}

	require dirname( __DIR__ ) . '/error-handling.php';
	require dirname( __DIR__ ) . '/backend/schools.php';

	// --- Setup ---
	FlzpuSchoolsPageState::$schools = array(
		7 => new FlzpuSchool( array( 'id' => 7, 'name' => 'Grundschule Alpha', 'capacity' => 30, 'available_seats' => 12 ) ),
		8 => new FlzpuSchool( array( 'id' => 8, 'name' => 'Grundschule Beta', 'capacity' => 20, 'available_seats' => 20 ) ),
	);
	$_GET = array();
	$_SERVER['REQUEST_METHOD'] = 'GET';
	$flzpu_log_count = 0;

	// --- Allow: Seite rendert ---
	$_POST = array();
	ob_start();
	flzpu_schools_page();
	$html = (string) ob_get_clean();
	if ( ! str_contains( $html, 'flzpu-school-7' ) || ! str_contains( $html, 'flzpu-school-8' ) ) {
		throw new RuntimeException( 'Die Schulseite muss beide Schulen rendern.' );
	}
	if ( array() !== flzlib_db_objects\FlzlibDbObjectsException::$logged ) {
		throw new RuntimeException( 'Beim Rendern ohne POST darf kein Fehler protokolliert werden.' );
	}

	// --- Allow: neue Schule anlegen ---
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array( 'school_submit' => '1', 'name' => 'Grundschule Gamma', 'capacity' => '25' );
	ob_start();
	flzpu_schools_page();
	ob_get_clean();
	$flzpu_new = FlzpuSchool::get_by_id_for_update( 9 );
	if ( null === $flzpu_new || 'Grundschule Gamma' !== $flzpu_new->name || 25 !== $flzpu_new->capacity || 25 !== $flzpu_new->available_seats ) {
		throw new RuntimeException( 'Eine neue Schule muss mit Kapazität und freien Plätzen angelegt werden.' );
	}

	// --- Allow: bestehende Schule aktualisieren ---
	$_POST = array( 'school_submit' => '1', 'school_id' => '8', 'name' => 'Grundschule Beta', 'capacity' => '40' );
	ob_start();
	flzpu_schools_page();
	ob_get_clean();
	$flzpu_updated = FlzpuSchool::get_by_id_for_update( 8 );
	if ( 40 !== $flzpu_updated->capacity || 40 !== $flzpu_updated->available_seats ) {
		throw new RuntimeException( 'Beim Aktualisieren müssen Kapazität und freie Plätze neu berechnet werden.' );
	}

	// --- Deny: Kapazität unter Teilnehmerzahl ---
	FlzpuSchoolsPageState::$participant_count = 50;
	$_POST = array( 'school_submit' => '1', 'school_id' => '8', 'name' => 'Grundschule Beta', 'capacity' => '10' );
	ob_start();
	flzpu_schools_page();
	ob_get_clean();
	if ( $flzpu_log_count + 1 !== count( flzlib_db_objects\FlzlibDbObjectsException::$logged ) ) {
		throw new RuntimeException( 'Kapazität unter Teilnehmerzahl muss abgelehnt und protokolliert werden.' );
	}
	$flzpu_log_count++;
	if ( 40 !== FlzpuSchool::get_by_id_for_update( 8 )->capacity ) {
		throw new RuntimeException( 'Die abgelehnte Kapazität darf nicht gespeichert werden.' );
	}
	FlzpuSchoolsPageState::$participant_count = 0;

	// --- Deny: unbekannte Schul-ID ---
	$_POST = array( 'school_submit' => '1', 'school_id' => '999', 'name' => 'X', 'capacity' => '5' );
	ob_start();
	flzpu_schools_page();
	ob_get_clean();
	if ( $flzpu_log_count + 1 !== count( flzlib_db_objects\FlzlibDbObjectsException::$logged ) ) {
		throw new RuntimeException( 'Unbekannte Schul-ID muss abgelehnt werden.' );
	}
	$flzpu_log_count++;

	// --- Allow: leerer Name ist ein No-Op ---
	$_POST = array( 'school_submit' => '1', 'name' => '  ', 'capacity' => '5' );
	ob_start();
	flzpu_schools_page();
	ob_get_clean();
	if ( $flzpu_log_count !== count( flzlib_db_objects\FlzlibDbObjectsException::$logged ) ) {
		throw new RuntimeException( 'Ein leerer Schulname darf weder speichern noch fehlschlagen.' );
	}

	// --- Deny: Schule mit Teilnehmern löschen ---
	FlzpuSchoolsPageState::$participant_count = 3;
	$_POST = array( 'school_delete' => '7' );
	ob_start();
	flzpu_schools_page();
	ob_get_clean();
	if ( $flzpu_log_count + 1 !== count( flzlib_db_objects\FlzlibDbObjectsException::$logged ) || null === FlzpuSchool::get_by_id_for_update( 7 ) ) {
		throw new RuntimeException( 'Eine belegte Schule darf nicht gelöscht werden.' );
	}
	$flzpu_log_count++;

	// --- Allow: unbelegte Schule löschen ---
	FlzpuSchoolsPageState::$participant_count = 0;
	$_POST = array( 'school_delete' => '8' );
	ob_start();
	flzpu_schools_page();
	ob_get_clean();
	if ( null !== FlzpuSchool::get_by_id_for_update( 8 ) ) {
		throw new RuntimeException( 'Eine unbelegte Schule muss gelöscht werden.' );
	}

	// --- Deny: unbekannte Schule löschen ---
	$_POST = array( 'school_delete' => '999' );
	ob_start();
	flzpu_schools_page();
	ob_get_clean();
	if ( $flzpu_log_count + 1 !== count( flzlib_db_objects\FlzlibDbObjectsException::$logged ) ) {
		throw new RuntimeException( 'Das Löschen einer unbekannten Schule muss abgelehnt werden.' );
	}
	$flzpu_log_count++;

	// --- Allow: Suchfilter ---
	$_SERVER['REQUEST_METHOD'] = 'GET';
	$_POST = array();
	FlzpuSchoolsPageState::$filters = array( 'school_search' => 'alpha' );
	ob_start();
	flzpu_schools_page();
	$html = (string) ob_get_clean();
	if ( ! str_contains( $html, 'flzpu-school-7' ) || str_contains( $html, 'flzpu-school-9' ) ) {
		throw new RuntimeException( 'Der Suchfilter muss nur passende Schulen anzeigen.' );
	}
	FlzpuSchoolsPageState::$filters = array();

	if ( FlzpuSchoolsPageState::$admin_asserts < 8 ) {
		throw new RuntimeException( 'flzpu_assert_admin_request muss bei jedem Seitenaufruf laufen.' );
	}

	echo "OK: flz_probeunterricht backend schools page smoke test\n";
}
