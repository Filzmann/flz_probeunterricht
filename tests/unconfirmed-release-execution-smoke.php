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

	final class FlzpuReleaseState {
		public static array $options = array();
		public static array $expiring = array();
		public static array $expired = array();
		public static array $deleted = array();
		public static array $mails = array();
		public static array $saved = array();
	}

	final class FlzpuParticipant {
		public int $id;
		public string $email;
		public ?string $activationWarningSentAt = null;
		public string $updated_at = '';

		public function __construct( int $id, string $email ) {
			$this->id = $id;
			$this->email = $email;
		}

		public static function find_pending_expiring_between( string $start, string $end ): array {
			return FlzpuReleaseState::$expiring;
		}

		public static function find_pending_expired( string $now ): array {
			return FlzpuReleaseState::$expired;
		}

		public function save(): int {
			FlzpuReleaseState::$saved[] = $this->id;
			return 1;
		}
	}

	final class FlzpuRegistrationService {
		public static function delete( FlzpuParticipant $participant ): void {
			FlzpuReleaseState::$deleted[] = $participant->id;
		}
	}

	function add_action(): void {}
	function get_option( string $name, mixed $default = false ): mixed {
		return FlzpuReleaseState::$options[ $name ] ?? $default;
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
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
	function sanitize_email( string $email ): string {
		return trim( $email );
	}
	function wp_mail( string $to, string $subject, string $message, array $headers = array() ): bool {
		FlzpuReleaseState::$mails[] = array( 'to' => $to, 'subject' => $subject );
		return true;
	}

	require dirname( __DIR__ ) . '/error-handling.php';
	require dirname( __DIR__ ) . '/includes/unconfirmed-release.php';

	// Stundenwerte werden begrenzt: Release 1..720, Warning 0..(Release-1).
	FlzpuReleaseState::$options = array( 'flzpu_unconfirmed_release_hours' => 9999, 'flzpu_unconfirmed_warning_hours' => 9999 );
	if ( 720 !== flzpu_unconfirmed_release_hours() || 719 !== flzpu_unconfirmed_warning_hours() ) {
		throw new RuntimeException( 'Die Freigabe-/Warnstunden werden nicht korrekt begrenzt.' );
	}
	FlzpuReleaseState::$options = array( 'flzpu_unconfirmed_release_hours' => 0, 'flzpu_unconfirmed_warning_hours' => 0 );
	if ( 1 !== flzpu_unconfirmed_release_hours() || 0 !== flzpu_unconfirmed_warning_hours() ) {
		throw new RuntimeException( 'Die Freigabe-/Warnstunden werden nicht auf die Untergrenzen begrenzt.' );
	}

	// Deaktiviert: kein Versand, keine Löschung.
	FlzpuReleaseState::$options = array( 'flzpu_unconfirmed_release_enabled' => 0 );
	FlzpuReleaseState::$expiring = array( new FlzpuParticipant( 1, 'a@example.test' ) );
	FlzpuReleaseState::$expired = array( new FlzpuParticipant( 2, 'b@example.test' ) );
	FlzpuReleaseState::$mails = array();
	FlzpuReleaseState::$deleted = array();
	FlzpuReleaseState::$saved = array();
	flzpu_run_unconfirmed_release();
	if ( array() !== FlzpuReleaseState::$mails || array() !== FlzpuReleaseState::$deleted || array() !== FlzpuReleaseState::$saved ) {
		throw new RuntimeException( 'Die Freigabe lief, obwohl sie deaktiviert ist.' );
	}

	// Aktiv: Warnung für bald ablaufende, Löschung + Mail für abgelaufene.
	FlzpuReleaseState::$options = array(
		'flzpu_unconfirmed_release_enabled' => 1,
		'flzpu_unconfirmed_release_hours'   => 48,
		'flzpu_unconfirmed_warning_hours'   => 24,
	);
	$expiring = new FlzpuParticipant( 1, 'a@example.test' );
	$expired  = new FlzpuParticipant( 2, 'b@example.test' );
	FlzpuReleaseState::$expiring = array( $expiring );
	FlzpuReleaseState::$expired = array( $expired );
	FlzpuReleaseState::$mails = array();
	FlzpuReleaseState::$deleted = array();
	FlzpuReleaseState::$saved = array();
	flzpu_run_unconfirmed_release();
	if ( array( 1 ) !== FlzpuReleaseState::$saved || '2026-12-28 12:00:00' !== $expiring->activationWarningSentAt ) {
		throw new RuntimeException( 'Die Warnung wurde nicht gesetzt und gespeichert.' );
	}
	if ( array( 2 ) !== FlzpuReleaseState::$deleted ) {
		throw new RuntimeException( 'Der abgelaufene Teilnehmer wurde nicht über den Service gelöscht.' );
	}
	if ( 2 !== count( FlzpuReleaseState::$mails ) ) {
		throw new RuntimeException( 'Es wurden nicht beide Benachrichtigungen versendet.' );
	}
	$subjects = array_column( FlzpuReleaseState::$mails, 'subject' );
	if ( ! in_array( 'Erinnerung: Probeunterricht bestätigen', $subjects, true )
		|| ! in_array( 'Probeunterrichtsvormerkung freigegeben', $subjects, true ) ) {
		throw new RuntimeException( 'Warn- und Freigabe-Mail haben falsche Betreffs.' );
	}

	// Mail mit ungültiger Adresse wird ohne Versand übersprungen.
	FlzpuReleaseState::$mails = array();
	flzpu_send_unconfirmed_release_mail( new FlzpuParticipant( 3, 'keine-mail' ), 'warning' );
	if ( array() !== FlzpuReleaseState::$mails ) {
		throw new RuntimeException( 'Eine Benachrichtigung mit ungültiger Adresse wurde versendet.' );
	}

	echo "OK: flz_probeunterricht unconfirmed release execution smoke test\n";
}
