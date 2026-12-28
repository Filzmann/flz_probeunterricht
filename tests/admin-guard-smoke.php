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

	final class FlzpuGuardDie extends RuntimeException {
		public string $title;

		public function __construct( string $message, string $title = '' ) {
			parent::__construct( $message );
			$this->title = $title;
		}
	}

	final class FlzpuGuardState {
		public static bool $can_flzpu = true;
		public static array $valid_nonces = array();
		public static array $referer_checks = array();
	}

	function current_user_can( string $capability ): bool {
		return 'flzpu' === $capability && FlzpuGuardState::$can_flzpu;
	}

	function wp_die( string $message, string $title = '', array $arguments = array() ): never {
		throw new FlzpuGuardDie( $message, $title );
	}

	function check_admin_referer( string $action ): void {
		FlzpuGuardState::$referer_checks[] = $action;
		if ( ! in_array( $action, FlzpuGuardState::$valid_nonces, true ) ) {
			throw new FlzpuGuardDie( 'Nonce-Prüfung fehlgeschlagen.', 'Nonce' );
		}
	}

	function sanitize_key( string $key ): string {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
	}

	function wp_unslash( mixed $value ): mixed {
		return $value;
	}

	function esc_html__( string $text, string $domain = 'default' ): string {
		return $text;
	}

	require dirname( __DIR__ ) . '/error-handling.php';

	// Allow: Admin mit Capability, GET ohne Nonce-Pflicht.
	FlzpuGuardState::$can_flzpu = true;
	$_SERVER['REQUEST_METHOD'] = 'GET';
	flzpu_assert_admin_request();
	if ( array() !== FlzpuGuardState::$referer_checks ) {
		throw new RuntimeException( 'Ein GET-Request darf keine Nonce-Prüfung auslösen.' );
	}

	// Allow: Admin mit Capability, POST mit gültiger Nonce.
	FlzpuGuardState::$valid_nonces = array( 'flzpu_admin_action' );
	$_SERVER['REQUEST_METHOD'] = 'POST';
	flzpu_assert_admin_request();
	if ( array( 'flzpu_admin_action' ) !== FlzpuGuardState::$referer_checks ) {
		throw new RuntimeException( 'Ein POST-Request muss die Admin-Nonce prüfen.' );
	}

	// Deny: fehlende Capability, auch mit gültiger Nonce und POST.
	FlzpuGuardState::$can_flzpu = false;
	try {
		flzpu_assert_admin_request();
		throw new RuntimeException( 'Ein Request ohne Capability wurde nicht abgewiesen.' );
	} catch ( FlzpuGuardDie $die ) {
		if ( ! str_contains( $die->getMessage(), 'Keine Berechtigung' ) ) {
			throw new RuntimeException( 'Der Capability-Deny liefert keine sichere Fehlermeldung.' );
		}
	}
	if ( array( 'flzpu_admin_action' ) !== FlzpuGuardState::$referer_checks ) {
		throw new RuntimeException( 'Der Capability-Deny darf nicht erst die Nonce erreicht haben.' );
	}

	// Deny: Capability vorhanden, aber POST mit ungültiger Nonce.
	FlzpuGuardState::$can_flzpu = true;
	FlzpuGuardState::$valid_nonces = array();
	try {
		flzpu_assert_admin_request();
		throw new RuntimeException( 'Ein POST mit ungültiger Nonce wurde nicht abgewiesen.' );
	} catch ( FlzpuGuardDie $die ) {
		// Erwarteter Deny-Fall.
	}

	// CSV-Export-Guard: Nonce wird immer geprüft, auch bei GET.
	FlzpuGuardState::$referer_checks = array();
	FlzpuGuardState::$can_flzpu = false;
	try {
		flzpu_assert_csv_export_request( 'flzpu_export_participants' );
		throw new RuntimeException( 'Ein CSV-Export ohne Capability wurde nicht abgewiesen.' );
	} catch ( FlzpuGuardDie $die ) {
		// Erwarteter Deny-Fall.
	}
	if ( array() !== FlzpuGuardState::$referer_checks ) {
		throw new RuntimeException( 'Der Capability-Deny des CSV-Exports darf nicht erst die Nonce erreicht haben.' );
	}

	FlzpuGuardState::$can_flzpu = true;
	$_SERVER['REQUEST_METHOD'] = 'GET';
	try {
		flzpu_assert_csv_export_request( 'flzpu_export_participants' );
		throw new RuntimeException( 'Ein CSV-Export mit ungültiger Nonce wurde nicht abgewiesen.' );
	} catch ( FlzpuGuardDie $die ) {
		// Erwarteter Deny-Fall.
	}
	if ( array( 'flzpu_export_participants' ) !== FlzpuGuardState::$referer_checks ) {
		throw new RuntimeException( 'Der CSV-Export-Guard muss die Export-Nonce auch bei GET prüfen.' );
	}

	FlzpuGuardState::$valid_nonces = array( 'flzpu_export_participants' );
	flzpu_assert_csv_export_request( 'flzpu_export_participants' );

	// Fehlerpfad: flzpu_render_admin_error loggt und gibt eine generische Meldung aus.
	flzlib_db_objects\FlzlibDbObjectsException::$logged = array();
	ob_start();
	flzpu_render_admin_error( new RuntimeException( 'internes Detail' ), 'Testkontext' );
	$notice = (string) ob_get_clean();
	if ( array( 'flz_probeunterricht:Testkontext' ) !== flzlib_db_objects\FlzlibDbObjectsException::$logged ) {
		throw new RuntimeException( 'Der Admin-Fehlerpfad protokolliert den Fehler nicht.' );
	}
	if ( str_contains( $notice, 'internes Detail' ) || ! str_contains( $notice, 'Serverprotokoll' ) ) {
		throw new RuntimeException( 'Die Admin-Fehlermeldung leaked interne Details oder ist unverständlich.' );
	}

	echo "OK: flz_probeunterricht admin guard smoke test\n";
}
