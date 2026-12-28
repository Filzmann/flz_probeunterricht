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

	final class FlzpuPrivacyDie extends RuntimeException {}

	final class WP_Error {
		public function __construct( public string $code = 'error' ) {}
	}

	final class FlzpuPrivacyState {
		public static array $options = array();
		public static array $hooks = array();
		public static array $scheduled_hooks = array();
		public static array $schedule_events = array();
		public static bool $schedule_result = true;
		public static bool $clear_result = true;
		public static array $deleted = array();
		public static bool $delete_fails = false;
		public static array $participants = array();
		public static array $expired = array();
		public static array $expiring = array();
		public static array $mails = array();
		public static bool $mail_ok = true;
		public static bool $can_flzpu = true;
		public static array $redirects = array();
	}

	#[\AllowDynamicProperties]
	class FlzpuParticipant {
		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}

		public static function get_all_by( array $where = array() ): array {
			if ( isset( $where['email'] ) ) {
				return array_values( array_filter( FlzpuPrivacyState::$participants, static fn( $p ) => $p->email === $where['email'] ) );
			}
			return array_values( FlzpuPrivacyState::$participants );
		}

		public static function find_expired( string $cutoff ): array {
			return FlzpuPrivacyState::$expired;
		}

		public static function find_pending_expiring_between( string $start, string $end ): array {
			return FlzpuPrivacyState::$expiring;
		}

		public static function find_pending_expired( string $now ): array {
			return FlzpuPrivacyState::$expired;
		}

		public function save(): void {}
	}

	final class FlzpuRegistrationService {
		public static function delete( FlzpuParticipant $participant ): void {
			if ( FlzpuPrivacyState::$delete_fails ) {
				throw new RuntimeException( 'Löschen fehlgeschlagen' );
			}
			FlzpuPrivacyState::$deleted[] = $participant->id;
		}
	}

	function add_action( string $hook, callable|string $callback ): void {
		FlzpuPrivacyState::$hooks[ $hook ][] = $callback;
	}

	function add_filter( string $hook, callable|string $callback ): void {
		FlzpuPrivacyState::$hooks[ $hook ][] = $callback;
	}

	function __( string $text, string $domain = 'default' ): string {
		return $text;
	}

	function esc_html__( string $text, string $domain = 'default' ): string {
		return $text;
	}

	function is_email( string $email ): bool {
		return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
	}

	function sanitize_email( string $email ): string {
		return strtolower( trim( $email ) );
	}

	function get_option( string $name, mixed $default = false ): mixed {
		return FlzpuPrivacyState::$options[ $name ] ?? $default;
	}

	function current_datetime(): DateTimeImmutable {
		return new DateTimeImmutable( '2026-12-28 12:00:00' );
	}

	function absint( mixed $value ): int {
		return abs( (int) $value );
	}

	function wp_next_scheduled( string $hook ): mixed {
		return in_array( $hook, FlzpuPrivacyState::$scheduled_hooks, true ) ? 123 : false;
	}

	function wp_schedule_event( int $timestamp, string $recurrence, string $hook, array $args = array(), bool $wp_error = false ): mixed {
		FlzpuPrivacyState::$schedule_events[] = array( $hook, $recurrence );
		if ( ! FlzpuPrivacyState::$schedule_result ) {
			return new WP_Error();
		}
		FlzpuPrivacyState::$scheduled_hooks[] = $hook;
		return true;
	}

	function is_wp_error( mixed $thing ): bool {
		return $thing instanceof WP_Error;
	}

	function wp_clear_scheduled_hook( string $hook, array $args = array(), bool $wp_error = false ): mixed {
		FlzpuPrivacyState::$scheduled_hooks = array_values( array_diff( FlzpuPrivacyState::$scheduled_hooks, array( $hook ) ) );
		return FlzpuPrivacyState::$clear_result ? 1 : new WP_Error();
	}

	function current_user_can( string $capability ): bool {
		return 'flzpu' === $capability && FlzpuPrivacyState::$can_flzpu;
	}

	function check_admin_referer( string $action ): void {}

	function wp_die( string $message ): never {
		throw new FlzpuPrivacyDie( $message );
	}

	function wp_safe_redirect( string $url ): bool {
		FlzpuPrivacyState::$redirects[] = $url;
		$flzpu_record = getenv( 'FLZPU_TEST_REDIRECT_LOG' );
		if ( $flzpu_record ) {
			file_put_contents( $flzpu_record, $url );
		}
		return true;
	}

	function admin_url( string $path = '' ): string {
		return 'https://example.test/wp-admin/' . $path;
	}

	function add_query_arg( array $args, string $url ): string {
		return $url . '&' . http_build_query( $args );
	}

	function wp_mail( string $to, string $subject, string $message, array $headers = array() ): bool {
		if ( FlzpuPrivacyState::$mail_ok ) {
			FlzpuPrivacyState::$mails[] = array( $to, $subject );
		}
		return FlzpuPrivacyState::$mail_ok;
	}

	function sanitize_text_field( string $value ): string {
		return trim( $value );
	}

	function wp_unslash( mixed $value ): mixed {
		return $value;
	}

	require dirname( __DIR__ ) . '/error-handling.php';
	require dirname( __DIR__ ) . '/includes/privacy.php';
	require dirname( __DIR__ ) . '/includes/unconfirmed-release.php';

	$flzpu_manual_mode = 'manual' === ( getenv( 'FLZPU_TEST_MODE' ) ?: '' );

	if ( $flzpu_manual_mode ) {
		// Subprozess: die manuelle Löschung endet in der Produktion mit exit.
		FlzpuPrivacyState::$options['flzpu_retention_enabled'] = 1;
		FlzpuPrivacyState::$expired = array(
			new FlzpuParticipant( array( 'id' => 42, 'email' => 'a@example.test' ) ),
		);
		$_POST = array( 'confirm_delete_expired_participants' => '1' );
		flzpu_handle_manual_privacy_cleanup();
		echo "NO-REDIRECT\n";
		exit( 1 );
	}

	// --- Hooks registriert ---
	foreach ( array( 'wp_privacy_personal_data_exporters', 'wp_privacy_personal_data_erasers', 'flzpu_daily_privacy_cleanup', 'admin_post_flzpu_delete_expired_participants', 'flzpu_hourly_unconfirmed_release' ) as $hook ) {
		if ( ! isset( FlzpuPrivacyState::$hooks[ $hook ] ) ) {
			throw new RuntimeException( 'Der Hook ' . $hook . ' wurde nicht registriert.' );
		}
	}

	// --- Exporter/Eraser registrieren ---
	$exporters = flzpu_register_privacy_exporter( array() );
	$erasers = flzpu_register_privacy_eraser( array() );
	if ( ! isset( $exporters['flz-probeunterricht'], $erasers['flz-probeunterricht'] ) ) {
		throw new RuntimeException( 'Privacy-Exporter und -Eraser müssen registriert werden.' );
	}

	// --- Exporter ---
	FlzpuPrivacyState::$participants = array(
		new FlzpuParticipant( array( 'id' => 42, 'name' => 'Mia', 'firstName' => 'Mia', 'class' => '6a', 'email' => 'mia@example.test', 'status' => 'active', 'created_at' => '2026-11-01 08:00:00' ) ),
	);
	$flzpu_export = flzpu_privacy_exporter( 'mia@example.test' );
	if ( 1 !== count( $flzpu_export['data'] ) || 'flzpu-participant-42' !== $flzpu_export['data'][0]['item_id'] || ! $flzpu_export['done'] ) {
		throw new RuntimeException( 'Der Exporter muss den Datensatz zur E-Mail liefern.' );
	}
	if ( array( 'data' => array(), 'done' => true ) !== flzpu_privacy_exporter( 'keine-mail' ) || array( 'data' => array(), 'done' => true ) !== flzpu_privacy_exporter( 'mia@example.test', 2 ) ) {
		throw new RuntimeException( 'Der Exporter muss ungültige E-Mails und Seite > 1 leer liefern.' );
	}

	// --- Eraser: Allow und Deny (Löschen schlägt fehl) ---
	$flzpu_erase = flzpu_privacy_eraser( 'mia@example.test' );
	if ( true !== $flzpu_erase['items_removed'] || array( 42 ) !== FlzpuPrivacyState::$deleted ) {
		throw new RuntimeException( 'Der Eraser muss den Datensatz löschen.' );
	}
	FlzpuPrivacyState::$delete_fails = true;
	$flzpu_erase = flzpu_privacy_eraser( 'mia@example.test' );
	if ( true !== $flzpu_erase['items_retained'] || 1 !== count( $flzpu_erase['messages'] ) ) {
		throw new RuntimeException( 'Der Eraser muss fehlgeschlagene Löschungen als retained melden.' );
	}
	FlzpuPrivacyState::$delete_fails = false;

	// --- Retention ---
	if ( 24 !== flzpu_retention_months() ) {
		throw new RuntimeException( 'Retention-Default muss 24 Monate sein.' );
	}
	FlzpuPrivacyState::$options['flzpu_retention_months'] = 9999;
	if ( 120 !== flzpu_retention_months() ) {
		throw new RuntimeException( 'Retention muss auf 120 Monate geclampt werden.' );
	}
	if ( ! str_contains( flzpu_retention_cutoff(), '2016-12-28 12:00:00' ) ) {
		throw new RuntimeException( 'Das Retention-Cutoff muss 120 Monate zurückliegen.' );
	}
	unset( FlzpuPrivacyState::$options['flzpu_retention_months'] );

	// --- Cron: schedule (allow/deny), unschedule ---
	flzpu_schedule_privacy_cleanup();
	if ( array( array( 'flzpu_daily_privacy_cleanup', 'daily' ) ) !== FlzpuPrivacyState::$schedule_events ) {
		throw new RuntimeException( 'Der Privacy-Cron muss einmal täglich eingeplant werden.' );
	}
	flzpu_schedule_privacy_cleanup();
	if ( 1 !== count( FlzpuPrivacyState::$schedule_events ) ) {
		throw new RuntimeException( 'Ein bereits eingeplanter Cron darf nicht doppelt werden.' );
	}
	FlzpuPrivacyState::$scheduled_hooks = array();
	FlzpuPrivacyState::$schedule_result = false;
	$flzpu_denied = false;
	try {
		flzpu_schedule_privacy_cleanup();
	} catch ( RuntimeException $e ) {
		$flzpu_denied = true;
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Ein fehlgeschlagenes Scheduling muss eine Exception werfen.' );
	}
	FlzpuPrivacyState::$schedule_result = true;
	FlzpuPrivacyState::$clear_result = false;
	$flzpu_denied = false;
	try {
		flzpu_unschedule_privacy_cleanup();
	} catch ( RuntimeException $e ) {
		$flzpu_denied = true;
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Ein WP_Error beim Unschedule muss eine Exception werfen.' );
	}
	FlzpuPrivacyState::$clear_result = true;
	flzpu_unschedule_privacy_cleanup();

	// --- Run cleanup: disabled / enabled ---
	FlzpuPrivacyState::$expired = array(
		new FlzpuParticipant( array( 'id' => 1, 'email' => 'a@example.test' ) ),
		new FlzpuParticipant( array( 'id' => 2, 'email' => 'b@example.test' ) ),
	);
	if ( 0 !== flzpu_run_privacy_cleanup() ) {
		throw new RuntimeException( 'Ohne aktivierte Retention darf nichts gelöscht werden.' );
	}
	FlzpuPrivacyState::$options['flzpu_retention_enabled'] = 1;
	FlzpuPrivacyState::$deleted = array();
	if ( 2 !== flzpu_run_privacy_cleanup() || array( 1, 2 ) !== FlzpuPrivacyState::$deleted ) {
		throw new RuntimeException( 'Mit aktivierter Retention müssen alle abgelaufenen Datensätze gelöscht werden.' );
	}

	// --- Manuelle Löschung: Deny ohne Cap, Deny ohne Bestätigung, Allow via Subprozess ---
	FlzpuPrivacyState::$can_flzpu = false;
	$flzpu_denied = false;
	try {
		flzpu_handle_manual_privacy_cleanup();
	} catch ( FlzpuPrivacyDie $e ) {
		$flzpu_denied = true;
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Die manuelle Löschung darf ohne Capability nicht laufen.' );
	}
	FlzpuPrivacyState::$can_flzpu = true;
	$_POST = array();
	$flzpu_denied = false;
	try {
		flzpu_handle_manual_privacy_cleanup();
	} catch ( FlzpuPrivacyDie $e ) {
		$flzpu_denied = true;
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Die manuelle Löschung braucht die ausdrückliche Bestätigung.' );
	}

	$flzpu_log = tempnam( sys_get_temp_dir(), 'flzpu_privacy_redirect_' );
	$flzpu_out = array();
	$flzpu_rc = 0;
	exec( 'FLZPU_TEST_MODE=manual FLZPU_TEST_REDIRECT_LOG=' . escapeshellarg( $flzpu_log ) . ' ' . escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' 2>/dev/null', $flzpu_out, $flzpu_rc );
	$flzpu_redirect = (string) file_get_contents( $flzpu_log );
	unlink( $flzpu_log );
	if ( 0 !== $flzpu_rc || ! str_contains( $flzpu_redirect, 'privacy_deleted=1' ) ) {
		throw new RuntimeException( 'Die manuelle Löschung muss nach Erfolg redirecten (rc=' . $flzpu_rc . ', url=' . $flzpu_redirect . ').' );
	}

	// --- Unconfirmed release: Stunden-Clamping ---
	if ( 48 !== flzpu_unconfirmed_release_hours() || 24 !== flzpu_unconfirmed_warning_hours() ) {
		throw new RuntimeException( 'Die Default-Stunden müssen 48/24 sein.' );
	}
	FlzpuPrivacyState::$options['flzpu_unconfirmed_release_hours'] = 9999;
	if ( 720 !== flzpu_unconfirmed_release_hours() || 24 !== flzpu_unconfirmed_warning_hours() ) {
		throw new RuntimeException( 'Die Stunden müssen auf 720 geclampt werden (Warnung bleibt 24).' );
	}
	FlzpuPrivacyState::$options['flzpu_unconfirmed_warning_hours'] = 9999;
	if ( 719 !== flzpu_unconfirmed_warning_hours() ) {
		throw new RuntimeException( 'Die Warnstunden müssen auf release_hours-1 geclampt werden.' );
	}
	unset( FlzpuPrivacyState::$options['flzpu_unconfirmed_release_hours'], FlzpuPrivacyState::$options['flzpu_unconfirmed_warning_hours'] );

	// --- Unconfirmed release: Mail ---
	$flzpu_p = new FlzpuParticipant( array( 'id' => 5, 'email' => 'ungültig' ) );
	flzpu_send_unconfirmed_release_mail( $flzpu_p, 'warning' );
	if ( array() !== FlzpuPrivacyState::$mails ) {
		throw new RuntimeException( 'Bei ungültiger E-Mail darf keine Mail versendet werden.' );
	}
	$flzpu_p = new FlzpuParticipant( array( 'id' => 5, 'email' => 'mia@example.test' ) );
	flzpu_send_unconfirmed_release_mail( $flzpu_p, 'warning' );
	flzpu_send_unconfirmed_release_mail( $flzpu_p, 'released' );
	if ( 2 !== count( FlzpuPrivacyState::$mails ) || ! str_contains( FlzpuPrivacyState::$mails[0][1], 'Erinnerung' ) || ! str_contains( FlzpuPrivacyState::$mails[1][1], 'freigegeben' ) ) {
		throw new RuntimeException( 'Warn- und Freigabe-Mail müssen mit Betreff versendet werden.' );
	}
	FlzpuPrivacyState::$mail_ok = false;
	$flzpu_denied = false;
	try {
		flzpu_send_unconfirmed_release_mail( $flzpu_p, 'warning' );
	} catch ( RuntimeException $e ) {
		$flzpu_denied = true;
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Ein Mail-Fehler muss eine Exception werfen.' );
	}
	FlzpuPrivacyState::$mail_ok = true;

	// --- Unconfirmed release: run disabled / enabled ---
	FlzpuPrivacyState::$deleted = array();
	flzpu_run_unconfirmed_release();
	if ( array() !== FlzpuPrivacyState::$deleted || 2 !== count( FlzpuPrivacyState::$mails ) ) {
		throw new RuntimeException( 'Ohne aktivierte Freigabe darf nichts passieren.' );
	}
	FlzpuPrivacyState::$options['flzpu_unconfirmed_release_enabled'] = 1;
	FlzpuPrivacyState::$expiring = array( new FlzpuParticipant( array( 'id' => 7, 'email' => 'warn@example.test' ) ) );
	FlzpuPrivacyState::$expired = array( new FlzpuParticipant( array( 'id' => 8, 'email' => 'del@example.test' ) ) );
	flzpu_run_unconfirmed_release();
	if ( array( 8 ) !== FlzpuPrivacyState::$deleted || 4 !== count( FlzpuPrivacyState::$mails ) ) {
		throw new RuntimeException( 'Die Freigabe muss Warnung mailen und abgelaufene Vormerkungen löschen + mailen.' );
	}

	echo "OK: flz_probeunterricht privacy lifecycle smoke test\n";
}
