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
}

namespace {
	// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
	// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

	if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
		define( 'MINUTE_IN_SECONDS', 60 );
	}

	final class FlzpuParticipantsPageState {
		public static array $participants = array();
		public static array $schools = array();
		public static array $service_calls = array();
		public static array $rendered_errors = array();
		public static int $admin_asserts = 0;
		public static array $filters = array();
		public static string $orderby = 'name';
		public static string $order = 'asc';
	}

	final class FlzlibCsvImportStage {
		public static function exists( string $key, int $user_id ): bool {
			return false;
		}

		public static function store( string $key, int $user_id, array $rows, string $proof, int $ttl ): void {}
	}

	final class FlzpuPageUiStub {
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
				foreach ( (array) ( $args[0]['options'] ?? array() ) as $flzpu_option ) {
					if ( is_array( $flzpu_option ) && isset( $flzpu_option['label'] ) ) {
						$parts[] = htmlspecialchars( (string) $flzpu_option['label'], ENT_QUOTES );
					} elseif ( is_string( $flzpu_option ) ) {
						$parts[] = htmlspecialchars( $flzpu_option, ENT_QUOTES );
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
	class FlzpuParticipant {
		public int|null $id = null;
		public string|null $name = null;
		public string|null $class = null;
		public bool|null $lunch = null;
		public object|null $school = null;
		public string|null $status = null;
		public bool $isConfirmed = false;
		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}

		public static function get_by_id( int $id ): ?self {
			return FlzpuParticipantsPageState::$participants[ $id ] ?? null;
		}

		public static function get_all_by( string $order_by = '' ): array {
			return array_values( FlzpuParticipantsPageState::$participants );
		}

		public static function count_by(): int {
			return count( FlzpuParticipantsPageState::$participants );
		}

		public function save(): void {
			if ( empty( $this->id ) ) {
				$this->id = max( array_keys( FlzpuParticipantsPageState::$participants ) ?: array( 0 ) ) + 1;
			}
			FlzpuParticipantsPageState::$participants[ $this->id ] = $this;
		}
	}

	class FlzpuSchool {
		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}

		public static function get_all_by( string $order_by = '' ): array {
			return array_values( FlzpuParticipantsPageState::$schools );
		}
	}

	class FlzpuSetting {
		public static function get_value_by_name( string $name ): string {
			return 'MaxTeilnehmerGesamt' === $name ? '100' : '30';
		}
	}

	final class FlzpuRegistrationService {
		public static function reset( int $seats ): void {
			FlzpuParticipantsPageState::$service_calls[] = array( 'reset', $seats );
		}

		public static function delete( FlzpuParticipant $participant ): void {
			FlzpuParticipantsPageState::$service_calls[] = array( 'delete', $participant->id );
			unset( FlzpuParticipantsPageState::$participants[ $participant->id ] );
		}

		public static function register( array $data ): FlzpuParticipant {
			FlzpuParticipantsPageState::$service_calls[] = array( 'register', $data );
			$participant = new FlzpuParticipant( $data );
			$participant->save();
			return $participant;
		}

		public static function update( FlzpuParticipant $participant, array $data ): void {
			FlzpuParticipantsPageState::$service_calls[] = array( 'update', $participant->id, $data );
		}
	}

	function flzlib_ui(): FlzpuPageUiStub {
		return new FlzpuPageUiStub();
	}

	function flzlib_ui_components_kses_allowed_html(): array {
		return array();
	}

	function current_user_can( string $capability ): bool {
		FlzpuParticipantsPageState::$admin_asserts++;
		return 'flzpu' === $capability;
	}

	function check_admin_referer( string $action ): void {
		if ( 'flzpu_admin_action' !== $action ) {
			throw new RuntimeException( 'Unerwartete Nonce-Action: ' . $action );
		}
	}

	function get_current_user_id(): int {
		return 1;
	}

	function current_time( string $type ): string {
		return '2026-12-28 12:00:00';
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

	function map_deep( mixed $value, callable $callback ): mixed {
		if ( is_array( $value ) ) {
			$result = array();
			foreach ( $value as $key => $item ) {
				$result[ $key ] = map_deep( $item, $callback );
			}
			return $result;
		}
		return $callback( $value );
	}

	function flzlib_ui_admin_filter_text( string $key ): string {
		return FlzpuParticipantsPageState::$filters[ $key ] ?? '';
	}

	function flzlib_ui_admin_orderby( array $allowed, string $default ): string {
		return FlzpuParticipantsPageState::$orderby;
	}

	function flzlib_ui_admin_order(): string {
		return FlzpuParticipantsPageState::$order;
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
	require dirname( __DIR__ ) . '/backend/participants.php';

	// --- Setup ---
	$school = new FlzpuSchool( array( 'id' => 7, 'name' => 'Grundschule Alpha', 'available_seats' => 12, 'capacity' => 30 ) );
	FlzpuParticipantsPageState::$schools = array( 7 => $school );
	FlzpuParticipantsPageState::$participants = array(
		42 => new FlzpuParticipant( array( 'id' => 42, 'name' => 'Mia', 'firstName' => 'Mia', 'email' => 'mia@example.test', 'class' => '6a', 'lunch' => true, 'status' => 'active', 'isConfirmed' => true, 'school' => $school ) ),
		43 => new FlzpuParticipant( array( 'id' => 43, 'name' => 'Noah', 'firstName' => 'Noah', 'email' => 'noah@example.test', 'class' => '6b', 'lunch' => false, 'status' => 'pending', 'isConfirmed' => false, 'school' => $school ) ),
	);
	$_GET = array();
	$_SERVER['REQUEST_METHOD'] = 'GET';
	$flzpu_log_count = 0;

	// --- Allow: Seite rendert mit Teilnehmern ---
	$_POST = array();
	ob_start();
	flzpu_participants_page();
	$html = (string) ob_get_clean();
	if ( ! str_contains( $html, 'flzpu-participant-42' ) || ! str_contains( $html, 'flzpu-participant-43' ) ) {
		throw new RuntimeException( 'Die Teilnehmerliste muss beide Teilnehmer rendern.' );
	}
	if ( array() !== flzlib_db_objects\FlzlibDbObjectsException::$logged ) {
		throw new RuntimeException( 'Beim Rendern ohne POST darf kein Fehler auftreten.' );
	}

	// --- Allow: Teilnehmer bestätigen ---
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array( 'participant_confirm' => '43' );
	ob_start();
	flzpu_participants_page();
	ob_get_clean();
	if ( true !== FlzpuParticipantsPageState::$participants[43]->isConfirmed || null !== FlzpuParticipantsPageState::$participants[43]->activationToken ) {
		throw new RuntimeException( 'participant_confirm muss isConfirmed setzen und den Token löschen.' );
	}

	// --- Deny: bereits bestätigter Teilnehmer ---
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array( 'participant_confirm' => '42' );
	ob_start();
	flzpu_participants_page();
	ob_get_clean();
	if ( $flzpu_log_count + 1 !== count( flzlib_db_objects\FlzlibDbObjectsException::$logged ) ) {
		throw new RuntimeException( 'Das erneute Bestätigen muss abgelehnt und protokolliert werden.' );
	}
	$flzpu_log_count++;

	// --- Allow: Teilnehmer löschen ---
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array( 'participant_delete' => '43' );
	ob_start();
	flzpu_participants_page();
	ob_get_clean();
	if ( isset( FlzpuParticipantsPageState::$participants[43] ) || ! in_array( array( 'delete', 43 ), FlzpuParticipantsPageState::$service_calls, true ) ) {
		throw new RuntimeException( 'participant_delete muss den Teilnehmer über den Service löschen.' );
	}

	// --- Deny: löschen einer unbekannten ID ---
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array( 'participant_delete' => '999' );
	ob_start();
	flzpu_participants_page();
	ob_get_clean();
	if ( $flzpu_log_count + 1 !== count( flzlib_db_objects\FlzlibDbObjectsException::$logged ) ) {
		throw new RuntimeException( 'Das Löschen einer unbekannten ID muss als Fehler gerendert werden.' );
	}
	$flzpu_log_count++;

	// --- Allow: Bulk-Aktion bestätigen ---
	FlzpuParticipantsPageState::$participants[43] = new FlzpuParticipant( array( 'id' => 43, 'name' => 'Noah', 'firstName' => 'Noah', 'email' => 'noah@example.test', 'class' => '6b', 'status' => 'pending', 'isConfirmed' => false, 'school' => $school ) );
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array(
		'participant_bulk_action' => 'confirm',
		'participant_bulk_ids'    => array( '43', '42', '0' ),
	);
	ob_start();
	flzpu_participants_page();
	ob_get_clean();
	if ( true !== FlzpuParticipantsPageState::$participants[43]->isConfirmed ) {
		throw new RuntimeException( 'Die Bulk-Bestätigung muss unbestätigte Teilnehmer bestätigen.' );
	}

	// --- Allow: Bulk-Löschen (nur unbestätigte Teilnehmer sind löschbar) ---
	FlzpuParticipantsPageState::$participants[43]->isConfirmed = false;
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array(
		'participant_bulk_action' => 'delete',
		'participant_bulk_ids'    => array( '43' ),
	);
	ob_start();
	flzpu_participants_page();
	ob_get_clean();
	if ( isset( FlzpuParticipantsPageState::$participants[43] ) ) {
		throw new RuntimeException( 'Die Bulk-Löschung muss den Teilnehmer entfernen.' );
	}

	// --- Allow: Reset ---
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array( 'reset_participants' => '1', 'available_seats' => '9' );
	ob_start();
	flzpu_participants_page();
	ob_get_clean();
	if ( ! in_array( array( 'reset', 9 ), FlzpuParticipantsPageState::$service_calls, true ) ) {
		throw new RuntimeException( 'reset_participants muss den Service mit den Plätzen aufrufen.' );
	}

	// --- Allow: neuer Teilnehmer speichern ---
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array( 'participant_save' => array( 'name' => 'Neu', 'firstName' => 'Neu', 'email' => 'neu@example.test', 'school_id' => '7', 'old_school_id' => '' ) );
	ob_start();
	flzpu_participants_page();
	ob_get_clean();
	$flzpu_register_calls = array_filter( FlzpuParticipantsPageState::$service_calls, static fn( $c ) => 'register' === $c[0] );
	if ( 1 !== count( $flzpu_register_calls ) ) {
		throw new RuntimeException( 'Ein neuer Teilnehmer muss über register() angelegt werden.' );
	}

	// --- Allow: bestehender Teilnehmer aktualisieren ---
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array( 'participant_save' => array( 'id' => '42', 'name' => 'Mia', 'school_id' => '7', 'old_school_id' => '7' ) );
	ob_start();
	flzpu_participants_page();
	ob_get_clean();
	$flzpu_update_calls = array_filter( FlzpuParticipantsPageState::$service_calls, static fn( $c ) => 'update' === $c[0] );
	if ( 1 !== count( $flzpu_update_calls ) ) {
		throw new RuntimeException( 'Ein bestehender Teilnehmer muss über update() gespeichert werden.' );
	}

	// --- Deny: speichern mit unbekannter ID ---
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array( 'participant_save' => array( 'id' => '999', 'name' => 'X' ) );
	ob_start();
	flzpu_participants_page();
	ob_get_clean();
	if ( $flzpu_log_count + 1 !== count( flzlib_db_objects\FlzlibDbObjectsException::$logged ) ) {
		throw new RuntimeException( 'Das Speichern einer unbekannten Teilnehmer-ID muss als Fehler gerendert werden.' );
	}
	$flzpu_log_count++;

	// --- flzpu_filter_participants ---
	$all = array_values( FlzpuParticipantsPageState::$participants );
	if ( count( flzpu_filter_participants( $all, 'mia', '', 0, '' ) ) !== 1 ) {
		throw new RuntimeException( 'Die Suche nach "mia" muss genau einen Teilnehmer liefern.' );
	}
	if ( count( flzpu_filter_participants( $all, '', '6a', 0, '' ) ) !== 1 ) {
		throw new RuntimeException( 'Der Klassenfilter muss greifen.' );
	}
	$flzpu_in_school_7 = count( array_filter( $all, static fn( $p ) => 7 === (int) ( $p->school?->id ?? 0 ) ) );
	if ( count( flzpu_filter_participants( $all, '', '', 7, '' ) ) !== $flzpu_in_school_7 || count( flzpu_filter_participants( $all, '', '', 8, '' ) ) !== 0 ) {
		throw new RuntimeException( 'Der Schulfilter muss greifen.' );
	}
	if ( count( flzpu_filter_participants( $all, '', '', 0, 'active' ) ) !== 1 ) {
		throw new RuntimeException( 'Der Statusfilter muss greifen.' );
	}

	// --- flzpu_sort_participants ---
	$sorted = $all;
	flzpu_sort_participants( $sorted, 'name', 'asc' );
	if ( $sorted[0]->name !== 'Mia' ) {
		throw new RuntimeException( 'Sortierung nach Name asc muss Mia zuerst liefern.' );
	}
	flzpu_sort_participants( $sorted, 'name', 'desc' );
	if ( $sorted[0]->name !== 'Neu' ) {
		throw new RuntimeException( 'Sortierung nach Name desc muss Neu zuerst liefern.' );
	}
	flzpu_sort_participants( $sorted, 'email', 'asc' );
	if ( $sorted[0]->email > $sorted[1]->email ) {
		throw new RuntimeException( 'Sortierung nach E-Mail asc muss aufsteigend sein.' );
	}

	if ( FlzpuParticipantsPageState::$admin_asserts < 9 ) {
		throw new RuntimeException( 'flzpu_assert_admin_request muss bei jedem Seitenaufruf laufen.' );
	}

	echo "OK: flz_probeunterricht backend participants page smoke test\n";
}
