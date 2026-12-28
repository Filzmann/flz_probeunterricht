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

	final class FlzpuFrontendState {
		public static array $registered = array();
		public static bool $nonce_valid = false;
		public static array $mails_sent = array();
	}

	final class FlzpuUiStub {
		public function notice( string $message, string $type ): string {
			return '<div class="notice notice-' . $type . '">' . $message . '</div>';
		}

		public function __call( string $method, array $args ): string {
			return '<!-- ' . $method . ' -->';
		}
	}

	final class FlzpuRegistrationService {
		public static function register( array $data ): FlzpuParticipantStub {
			FlzpuFrontendState::$registered[] = $data;
			return new FlzpuParticipantStub();
		}
	}

	final class FlzpuParticipantStub {
		public function send_activation_email(): void {
			FlzpuFrontendState::$mails_sent[] = 'activation';
		}
	}

	final class FlzpuParticipant {
		public static function count_by(): int {
			return count( FlzpuFrontendState::$registered );
		}
	}

	final class FlzpuSetting {
		public static function get_value_by_name( string $name ): int {
			return 'MaxTeilnehmerGesamt' === $name ? 100 : 0;
		}
	}

	final class FlzpuSchool {
		public static function get_all_by( array $where = array(), string $order_by = '', string $order = '' ): array {
			return array();
		}
	}

	function flzlib_ui(): FlzpuUiStub {
		return new FlzpuUiStub();
	}

	function flzlib_ui_components_kses_allowed_html(): array {
		return array();
	}

	function add_action(): void {}
	function add_shortcode(): void {}
	function has_shortcode(): bool {
		return false;
	}
	function has_block(): bool {
		return false;
	}

	function shortcode_atts( array $defaults, array $atts ): array {
		return array_merge( $defaults, $atts );
	}

	function wp_verify_nonce( string $nonce, string $action ): bool {
		return FlzpuFrontendState::$nonce_valid && 'flzpu_register_participant' === $action;
	}

	function sanitize_text_field( mixed $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	function wp_unslash( mixed $value ): mixed {
		return $value;
	}

	function map_deep( mixed $value, callable $callback ): mixed {
		if ( is_array( $value ) ) {
			return array_map( static fn( $item ) => map_deep( $item, $callback ), $value );
		}
		return $callback( $value );
	}

	function absint( mixed $value ): int {
		return abs( (int) $value );
	}

	function get_permalink( int $id ): string {
		return 'https://example.test/?p=' . $id;
	}

	function wp_safe_redirect( string $url ): bool {
		return true;
	}

	function plugin_dir_path( string $file ): string {
		return dirname( $file ) . '/';
	}

	function wp_kses_post( string $value ): string {
		return $value;
	}

	function wp_kses( string $value, array $allowed ): string {
		return $value;
	}

	function esc_html( string $value ): string {
		return $value;
	}

	function esc_html__( string $text, string $domain = 'default' ): string {
		return $text;
	}

	function __( string $text, string $domain = 'default' ): string {
		return $text;
	}

	require dirname( __DIR__ ) . '/error-handling.php';
	require dirname( __DIR__ ) . '/frontend.php';

	$valid_post = array(
		'participant' => array(
			'name'      => 'Beispiel',
			'firstName' => 'Mia',
			'email'     => 'mia@example.test',
			'class'     => '6a',
			'school_id' => '7',
		),
	);

	// Deny: POST ohne Nonce — keine Registrierung, generische Fehlermeldung.
	$_POST = $valid_post;
	$_SERVER['REQUEST_METHOD'] = 'POST';
	FlzpuFrontendState::$nonce_valid = false;
	FlzpuFrontendState::$registered = array();
	FlzpuFrontendState::$mails_sent = array();
	$out = flzpu_probeunterricht_form( array() );
	if ( array() !== FlzpuFrontendState::$registered ) {
		throw new RuntimeException( 'Ein POST ohne gültige Nonce hat trotzdem eine Registrierung ausgelöst.' );
	}
	if ( array() !== FlzpuFrontendState::$mails_sent ) {
		throw new RuntimeException( 'Ein POST ohne gültige Nonce hat eine Aktivierungs-E-Mail versendet.' );
	}
	if ( ! str_contains( $out, 'technischen Fehler' ) || str_contains( $out, 'Nonce' ) ) {
		throw new RuntimeException( 'Die Deny-Antwort leaked interne Details oder ist unverständlich.' );
	}

	// Deny: POST mit Nonce, aber Teilnehmerdaten sind kein Array.
	$_POST = array( 'participant' => 'manipuliert', 'flzpu_nonce' => 'x' );
	FlzpuFrontendState::$nonce_valid = true;
	FlzpuFrontendState::$registered = array();
	$out = flzpu_probeunterricht_form( array() );
	if ( array() !== FlzpuFrontendState::$registered ) {
		throw new RuntimeException( 'Ein POST mit manipulierten Teilnehmerdaten hat eine Registrierung ausgelöst.' );
	}

	// Allow: POST mit gültiger Nonce und gültigen Daten registriert und meldet Erfolg.
	$_POST = $valid_post + array( 'flzpu_nonce' => 'gueltig' );
	FlzpuFrontendState::$nonce_valid = true;
	FlzpuFrontendState::$registered = array();
	FlzpuFrontendState::$mails_sent = array();
	$out = flzpu_probeunterricht_form( array() );
	if ( 1 !== count( FlzpuFrontendState::$registered ) ) {
		throw new RuntimeException( 'Ein POST mit gültiger Nonce hat nicht registriert.' );
	}
	if ( array( 'activation' ) !== FlzpuFrontendState::$mails_sent ) {
		throw new RuntimeException( 'Nach erfolgreicher Registrierung wurde keine Aktivierungs-E-Mail versendet.' );
	}
	if ( ! str_contains( $out, 'Danke, die Anmeldung' ) ) {
		throw new RuntimeException( 'Die Erfolgsmeldung nach der Registrierung fehlt.' );
	}
	if ( 7 !== (int) FlzpuFrontendState::$registered[0]['school_id'] ) {
		throw new RuntimeException( 'Die Schul-ID wurde nicht als Integer an den Service übergeben.' );
	}

	echo "OK: flz_probeunterricht frontend registration security smoke test\n";
}
