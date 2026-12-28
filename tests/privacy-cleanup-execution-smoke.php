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

	if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
		define( 'HOUR_IN_SECONDS', 3600 );
	}

	final class FlzpuPrivacyState {
		public static array $options = array();
		public static bool $can_flzpu = true;
		public static array $valid_nonces = array( 'flzpu_delete_expired_participants' );
		public static array $expired = array();
		public static array $deleted = array();
		public static array $redirects = array();
	}

	final class FlzpuPrivacyDie extends RuntimeException {}

	final class FlzpuParticipant {
		public int $id;
		public string $name = '';
		public string $firstName = '';
		public string $class = '';
		public string $email = '';
		public ?object $school = null;
		public string $status = 'active';
		public string $created_at = '2026-01-01 10:00:00';

		public function __construct( int $id, string $email ) {
			$this->id = $id;
			$this->email = $email;
		}

		public static function get_all_by( array $where = array() ): array {
			if ( isset( $where['email'] ) ) {
				return array_values( array_filter(
					array( new self( 1, 'mia@example.test' ), new self( 2, 'other@example.test' ) ),
					static fn( self $p ) => $p->email === $where['email']
				) );
			}
			return array();
		}

		public static function find_expired( string $cutoff ): array {
			return FlzpuPrivacyState::$expired;
		}
	}

	final class FlzpuRegistrationService {
		public static function delete( FlzpuParticipant $participant ): void {
			FlzpuPrivacyState::$deleted[] = $participant->id;
		}
	}

	function add_filter(): void {}
	function add_action(): void {}
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
	function sanitize_email( string $email ): string {
		return trim( $email );
	}
	function get_option( string $name, mixed $default = false ): mixed {
		return FlzpuPrivacyState::$options[ $name ] ?? $default;
	}
	function absint( mixed $value ): int {
		return abs( (int) $value );
	}
	function current_datetime(): DateTimeImmutable {
		return new DateTimeImmutable( '2026-12-28 12:00:00' );
	}
	function wp_next_scheduled(): mixed {
		return false;
	}
	function wp_schedule_event(): mixed {
		return true;
	}
	function wp_clear_scheduled_hook(): mixed {
		return 1;
	}
	function is_wp_error( mixed $thing ): bool {
		return false;
	}
	function current_user_can( string $capability ): bool {
		return 'flzpu' === $capability && FlzpuPrivacyState::$can_flzpu;
	}
	function wp_die( string $message, string $title = '', array $arguments = array() ): never {
		throw new FlzpuPrivacyDie( $message );
	}
	function check_admin_referer( string $action ): void {
		if ( ! in_array( $action, FlzpuPrivacyState::$valid_nonces, true ) ) {
			throw new FlzpuPrivacyDie( 'Nonce-Prüfung fehlgeschlagen.' );
		}
	}
	function sanitize_text_field( mixed $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
	function wp_unslash( mixed $value ): mixed {
		return $value;
	}
	function admin_url( string $path = '' ): string {
		return 'https://example.test/wp-admin/' . $path;
	}
	function add_query_arg( array $args, string $url ): string {
		return $url . '?' . http_build_query( $args );
	}
	function wp_safe_redirect( string $url ): bool {
		FlzpuPrivacyState::$redirects[] = $url;
		return true;
	}
	function __( string $text, string $domain = 'default' ): string {
		return $text;
	}
	function esc_html__( string $text, string $domain = 'default' ): string {
		return $text;
	}

	require dirname( __DIR__ ) . '/error-handling.php';
	require dirname( __DIR__ ) . '/includes/privacy.php';

	// Retention wird auf 1..120 Monate begrenzt, Default 24.
	FlzpuPrivacyState::$options = array( 'flzpu_retention_months' => 999 );
	if ( 120 !== flzpu_retention_months() ) {
		throw new RuntimeException( 'Die Aufbewahrungsfrist wird nicht auf 120 Monate begrenzt.' );
	}
	FlzpuPrivacyState::$options = array( 'flzpu_retention_months' => 0 );
	if ( 1 !== flzpu_retention_months() ) {
		throw new RuntimeException( 'Die Aufbewahrungsfrist wird nicht auf mindestens 1 Monat begrenzt.' );
	}
	FlzpuPrivacyState::$options = array();
	if ( 24 !== flzpu_retention_months() ) {
		throw new RuntimeException( 'Die Default-Aufbewahrungsfrist ist nicht 24 Monate.' );
	}
	if ( '2024-12-28 12:00:00' !== flzpu_retention_cutoff() ) {
		throw new RuntimeException( 'Der Retention-Cutoff wird nicht korrekt aus dem Monatswert abgeleitet.' );
	}

	// Cleanup deaktiviert: keine Löschung.
	FlzpuPrivacyState::$options = array( 'flzpu_retention_enabled' => 0 );
	FlzpuPrivacyState::$expired = array( new FlzpuParticipant( 5, 'alt@example.test' ) );
	FlzpuPrivacyState::$deleted = array();
	if ( 0 !== flzpu_run_privacy_cleanup() || array() !== FlzpuPrivacyState::$deleted ) {
		throw new RuntimeException( 'Der Privacy-Cleanup lief, obwohl er deaktiviert ist.' );
	}

	// Cleanup aktiv: nur abgelaufene Teilnehmer werden über den Service gelöscht.
	FlzpuPrivacyState::$options = array( 'flzpu_retention_enabled' => 1 );
	FlzpuPrivacyState::$expired = array( new FlzpuParticipant( 5, 'a@example.test' ), new FlzpuParticipant( 6, 'b@example.test' ) );
	FlzpuPrivacyState::$deleted = array();
	if ( 2 !== flzpu_delete_expired_participants() || array( 5, 6 ) !== FlzpuPrivacyState::$deleted ) {
		throw new RuntimeException( 'Es wurden nicht genau die abgelaufenen Teilnehmer gelöscht.' );
	}

	// Manueller Cleanup: Deny ohne Capability.
	FlzpuPrivacyState::$can_flzpu = false;
	try {
		flzpu_handle_manual_privacy_cleanup();
		throw new RuntimeException( 'Der manuelle Cleanup ohne Capability wurde nicht abgewiesen.' );
	} catch ( FlzpuPrivacyDie $die ) {
		if ( ! str_contains( $die->getMessage(), 'Keine Berechtigung' ) ) {
			throw new RuntimeException( 'Der Capability-Deny liefert keine sichere Fehlermeldung.' );
		}
	}

	// Deny: Capability vorhanden, aber ohne ausdrückliche Löschbestätigung.
	FlzpuPrivacyState::$can_flzpu = true;
	$_POST = array();
	try {
		flzpu_handle_manual_privacy_cleanup();
		throw new RuntimeException( 'Der manuelle Cleanup ohne Bestätigung wurde nicht abgewiesen.' );
	} catch ( FlzpuPrivacyDie $die ) {
		if ( ! str_contains( $die->getMessage(), 'Löschbestätigung' ) ) {
			throw new RuntimeException( 'Der Deny ohne Bestätigung liefert keine verständliche Meldung.' );
		}
	}

	// Exporter: nur Daten der anfragenden E-Mail, nur Seite 1.
	$export = flzpu_privacy_exporter( 'mia@example.test' );
	if ( 1 !== count( $export['data'] ) || ! $export['done'] ) {
		throw new RuntimeException( 'Der Privacy-Exporter liefert nicht genau die eigenen Datensätze.' );
	}
	if ( 'flzpu-participant-1' !== $export['data'][0]['item_id'] ) {
		throw new RuntimeException( 'Der Privacy-Exporter liefert den falschen Datensatz.' );
	}
	if ( array() !== flzpu_privacy_exporter( 'mia@example.test', 2 )['data'] || array() !== flzpu_privacy_exporter( 'keine-mail' )['data'] ) {
		throw new RuntimeException( 'Der Privacy-Exporter ignoriert Seiten-/E-Mail-Validierung.' );
	}

	// Eraser: löscht über den sicheren Service-Pfad, meldet items_removed.
	FlzpuPrivacyState::$deleted = array();
	$erase = flzpu_privacy_eraser( 'mia@example.test' );
	if ( true !== $erase['items_removed'] || array( 1 ) !== FlzpuPrivacyState::$deleted ) {
		throw new RuntimeException( 'Der Privacy-Eraser löscht nicht über den Service oder meldet falsch.' );
	}
	$erase_invalid = flzpu_privacy_eraser( 'keine-mail' );
	if ( false !== $erase_invalid['items_removed'] || ! $erase_invalid['done'] ) {
		throw new RuntimeException( 'Der Privacy-Eraser verarbeitet ungültige E-Mail-Adressen.' );
	}

	if ( getenv( 'TAGORE_PRIVACY_ALLOW_CASE' ) ) {
		// Allow-Subprozess: Capability + Nonce + Bestätigung löscht und leitet
		// weiter. Der Handler beendet den Request nach dem Redirect mit exit —
		// ein exit im Hauptprozess würde den phpcov-Report des Coverage-Jobs
		// verlieren, daher läuft dieser Fall in einem eigenen Subprozess.
		$_POST = array( 'confirm_delete_expired_participants' => '1' );
		FlzpuPrivacyState::$expired = array( new FlzpuParticipant( 7, 'c@example.test' ) );
		FlzpuPrivacyState::$deleted = array();
		FlzpuPrivacyState::$redirects = array();
		register_shutdown_function( static function (): void {
			if ( array( 7 ) !== FlzpuPrivacyState::$deleted ) {
				echo "FAIL: Der manuelle Cleanup hat nicht genau den abgelaufenen Teilnehmer gelöscht.\n";
				exit( 1 );
			}
			if ( 1 !== count( FlzpuPrivacyState::$redirects ) || ! str_contains( FlzpuPrivacyState::$redirects[0], 'privacy_deleted=1' ) ) {
				echo "FAIL: Der manuelle Cleanup hat nicht mit Löschanzahl weitergeleitet.\n";
				exit( 1 );
			}
			echo "OK: allow-case\n";
		} );
		flzpu_handle_manual_privacy_cleanup();
		exit( 1 );
	}

	// Allow-Fall (manueller Cleanup) im Subprozess ausführen und assertieren.
	$subprocess_output = array();
	$subprocess_code = 0;
	exec(
		'TAGORE_PRIVACY_ALLOW_CASE=1 ' . escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' 2>&1',
		$subprocess_output,
		$subprocess_code
	);
	if ( 0 !== $subprocess_code || ! in_array( 'OK: allow-case', $subprocess_output, true ) ) {
		throw new RuntimeException( 'Der manuelle Cleanup mit gültiger Autorisierung schlug fehl: ' . implode( "\n", $subprocess_output ) );
	}

	echo "OK: flz_probeunterricht privacy cleanup execution smoke test\n";
}
