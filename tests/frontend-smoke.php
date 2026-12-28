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

	final class FlzpuFrontendDie extends RuntimeException {
		public string $title;

		public function __construct( string $message, string $title = '' ) {
			parent::__construct( $message );
			$this->title = $title;
		}
	}

	final class FlzpuFrontendState {
		public static bool $nonce_valid = true;
		public static array $registered = array();
		public static int $participant_count = 0;
		public static bool $mail_ok = true;
		public static array $redirects = array();
		public static array $blocks = array();
		public static int $asset_enqueues = 0;
		public static ?object $activation_participant = null;
	}

	final class FlzpuFrontendUiStub {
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
			}
			return implode( ' ', $parts );
		}
	}

	final class FlzpuFrontendParticipant {
		public string $email = 'kind@example.test';
		public int $id = 42;
		public array $activated_with = array();

		public function send_activation_email(): void {
			if ( ! FlzpuFrontendState::$mail_ok ) {
				throw new RuntimeException( 'wp_mail fehlgeschlagen' );
			}
		}

		public function activate( string $token ): string {
			$this->activated_with[] = $token;
			return '<div class="notice notice-success">aktiviert</div>';
		}
	}

	final class FlzpuRegistrationService {
		public static function register( array $data ): FlzpuFrontendParticipant {
			FlzpuFrontendState::$registered[] = $data;
			return new FlzpuFrontendParticipant();
		}
	}

	class FlzpuParticipant {
		public array $activated_with = array();

		public static function count_by(): int {
			return FlzpuFrontendState::$participant_count;
		}

		public static function get_by_id( int $id ): ?self {
			return FlzpuFrontendState::$activation_participant;
		}

		public function activate( string $token ): string {
			$this->activated_with[] = $token;
			return '<div class="notice notice-success">aktiviert</div>';
		}
	}

	final class FlzpuSetting {
		public static function get_value_by_name( string $name ): string {
			return 'MaxTeilnehmerGesamt' === $name ? '100' : '0';
		}
	}

	final class FlzpuSchool {
		public static function get_all_by( string $order_by = '' ): array {
			$school = new stdClass();
			$school->id = 7;
			$school->name = 'Grundschule Alpha';
			$school->available_seats = 12;
			return array( $school );
		}
	}

	function flzlib_ui(): FlzpuFrontendUiStub {
		return new FlzpuFrontendUiStub();
	}

	function flzlib_ui_components_kses_allowed_html(): array {
		return array();
	}

	function flzlib_ui_components_enqueue_assets(): void {
		FlzpuFrontendState::$asset_enqueues++;
	}

	function flzlib_ui_register_shortcode_block( array $args ): void {
		FlzpuFrontendState::$blocks[] = $args;
	}

	function add_action(): void {}
	function add_shortcode(): void {}

	function shortcode_atts( array $defaults, array $atts ): array {
		return array_merge( $defaults, array_intersect_key( $atts, $defaults ) );
	}

	function wp_verify_nonce( string $nonce, string $action ): bool {
		return FlzpuFrontendState::$nonce_valid;
	}

	function sanitize_text_field( string $value ): string {
		return trim( $value );
	}

	function wp_unslash( mixed $value ): mixed {
		return $value;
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

	function absint( mixed $value ): int {
		return abs( (int) $value );
	}

	function get_permalink( int $id ): string {
		return 'https://example.test/danke/';
	}

	function wp_safe_redirect( string $url ): bool {
		FlzpuFrontendState::$redirects[] = $url;
		$flzpu_record = getenv( 'FLZPU_TEST_REDIRECT_LOG' );
		if ( $flzpu_record ) {
			file_put_contents( $flzpu_record, $url );
		}
		return true;
	}

	function wp_kses_post( string $value ): string {
		return $value;
	}

	function wp_kses( string $value, array $allowed ): string {
		return $value;
	}

	function esc_html( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES );
	}

	function esc_html__( string $text, string $domain = 'default' ): string {
		return $text;
	}

	function __( string $text, string $domain = 'default' ): string {
		return $text;
	}

	function plugin_dir_path( string $file ): string {
		return dirname( $file ) . '/';
	}

	function has_shortcode( string $content, string $tag ): bool {
		return str_contains( $content, '[' . $tag . ']' );
	}

	function has_block( string $block_name, string $content ): bool {
		return str_contains( $content, $block_name );
	}

	function wp_die( string $message, string $title = '', array $args = array() ): never {
		throw new FlzpuFrontendDie( $message, $title );
	}

	require dirname( __DIR__ ) . '/error-handling.php';
	require dirname( __DIR__ ) . '/frontend.php';

	$flzpu_danke_mode = 'danke' === ( getenv( 'FLZPU_TEST_MODE' ) ?: '' );

	if ( $flzpu_danke_mode ) {
		// Subprozess: die Danke-Weiterleitung endet in der Produktion mit exit.
		$_POST = array(
			'flzpu_nonce' => 'ok',
			'participant' => array( 'name' => 'Mia', 'school_id' => '7' ),
		);
		flzpu_probeunterricht_form( array( 'danke' => '5' ) );
		echo "NO-REDIRECT\n";
		exit( 1 );
	}

	// --- Allow: Formular ohne POST rendert das Template ---
	$_POST = array();
	$_GET = array();
	$html = flzpu_probeunterricht_form( array() );
	if ( ! str_contains( $html, '<!--form_start-->' ) || ! str_contains( $html, 'Grundschule Alpha' ) ) {
		throw new RuntimeException( 'Das Formular-Template wird ohne POST nicht gerendert.' );
	}
	if ( ! str_contains( $html, 'von maximal 100' ) ) {
		throw new RuntimeException( 'Die Zähler-Ausgabe im Formular fehlt.' );
	}

	// --- Deny: POST ohne Nonce ---
	$_POST = array( 'participant' => array( 'name' => 'Mia' ) );
	$html = flzpu_probeunterricht_form( array() );
	if ( ! str_contains( $html, 'technischen Fehlers' ) || array() !== FlzpuFrontendState::$registered ) {
		throw new RuntimeException( 'Ein POST ohne Nonce darf nicht registrieren und muss einen Fehler melden.' );
	}

	// --- Deny: POST mit ungültiger Nonce ---
	FlzpuFrontendState::$nonce_valid = false;
	$_POST = array(
		'flzpu_nonce' => 'falsch',
		'participant' => array( 'name' => 'Mia' ),
	);
	$html = flzpu_probeunterricht_form( array() );
	if ( array() !== FlzpuFrontendState::$registered || ! str_contains( $html, 'technischen Fehlers' ) ) {
		throw new RuntimeException( 'Ein POST mit ungültiger Nonce darf nicht registrieren.' );
	}
	FlzpuFrontendState::$nonce_valid = true;

	// --- Allow: gültige Anmeldung mit E-Mail-Versand ---
	$_POST = array(
		'flzpu_nonce' => 'ok',
		'participant' => array( 'name' => 'Mia', 'firstName' => 'Mia', 'email' => 'm@example.test', 'school_id' => '7' ),
	);
	$html = flzpu_probeunterricht_form( array() );
	if ( 1 !== count( FlzpuFrontendState::$registered ) || ! str_contains( $html, 'Aktivierungs-E-Mail wurden versendet' ) ) {
		throw new RuntimeException( 'Die gültige Anmeldung muss gespeichert und bestätigt werden.' );
	}
	if ( 7 !== (int) FlzpuFrontendState::$registered[0]['school_id'] ) {
		throw new RuntimeException( 'Die school_id muss als Ganzzahl übergeben werden.' );
	}

	// --- Allow: Anmeldung gespeichert, aber E-Mail fehlgeschlagen ---
	FlzpuFrontendState::$mail_ok = false;
	$html = flzpu_probeunterricht_form( array() );
	if ( 2 !== count( FlzpuFrontendState::$registered ) || ! str_contains( $html, 'nicht versendet werden' ) ) {
		throw new RuntimeException( 'Bei Mail-Fehler muss die Anmeldung gespeichert, aber ein Fehler gemeldet werden.' );
	}
	FlzpuFrontendState::$mail_ok = true;

	// --- Allow: Danke-Weiterleitung (Subprozess wegen exit) ---
	$flzpu_log = tempnam( sys_get_temp_dir(), 'flzpu_redirect_' );
	$flzpu_out = array();
	$flzpu_rc = 0;
	exec( 'FLZPU_TEST_MODE=danke FLZPU_TEST_REDIRECT_LOG=' . escapeshellarg( $flzpu_log ) . ' ' . escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' 2>/dev/null', $flzpu_out, $flzpu_rc );
	$flzpu_redirect = (string) file_get_contents( $flzpu_log );
	unlink( $flzpu_log );
	if ( 0 !== $flzpu_rc || 'https://example.test/danke/' !== $flzpu_redirect ) {
		throw new RuntimeException( 'Die Danke-Weiterleitung muss nach erfolgreicher Anmeldung erfolgen (rc=' . $flzpu_rc . ', redirect=' . $flzpu_redirect . ').' );
	}

	// --- handle_activation_request: ohne Parameter kein Eingriff ---
	$_GET = array();
	flzpu_handle_activation_request();

	// --- Deny: Aktivierungslink ohne gültige ID ---
	$_GET = array( 'flzpu_activate' => '1', 'id' => '999', 'token' => 'x' );
	FlzpuFrontendState::$activation_participant = null;
	$flzpu_message = '';
	try {
		flzpu_handle_activation_request();
	} catch ( FlzpuFrontendDie $die ) {
		$flzpu_message = $die->getMessage();
	}
	if ( ! str_contains( $flzpu_message, 'ungültig' ) ) {
		throw new RuntimeException( 'Ein Aktivierungslink mit unbekannter ID muss als ungültig gemeldet werden.' );
	}

	// --- Allow: gültiger Aktivierungslink ---
	$flzpu_participant = new FlzpuParticipant();
	FlzpuFrontendState::$activation_participant = $flzpu_participant;
	$_GET = array( 'flzpu_activate' => '1', 'id' => '42', 'token' => 'token123' );
	$flzpu_message = '';
	try {
		flzpu_handle_activation_request();
	} catch ( FlzpuFrontendDie $die ) {
		$flzpu_message = $die->getMessage();
	}
	if ( array( 'token123' ) !== $flzpu_participant->activated_with || ! str_contains( $flzpu_message, 'aktiviert' ) ) {
		throw new RuntimeException( 'Ein gültiger Aktivierungslink muss activate() mit dem Token aufrufen.' );
	}

	// --- flzpu_register_blocks ---
	flzpu_register_blocks();
	if ( 1 !== count( FlzpuFrontendState::$blocks ) || 'flz/probeunterricht' !== FlzpuFrontendState::$blocks[0]['name'] ) {
		throw new RuntimeException( 'Der Shortcode-Block muss registriert werden.' );
	}

	// --- Frontend-Assets nur mit Shortcode/Block im Content ---
	$GLOBALS['post'] = (object) array( 'post_content' => 'irrelevant' );
	flzpu_maybe_enqueue_frontend_ui_assets();
	if ( 0 !== FlzpuFrontendState::$asset_enqueues ) {
		throw new RuntimeException( 'Ohne Shortcode im Content dürfen keine Assets geladen werden.' );
	}
	$GLOBALS['post'] = (object) array( 'post_content' => '[flzpu]' );
	flzpu_maybe_enqueue_frontend_ui_assets();
	if ( 1 !== FlzpuFrontendState::$asset_enqueues ) {
		throw new RuntimeException( 'Mit flzpu-Shortcode müssen die Assets geladen werden.' );
	}

	echo "OK: flz_probeunterricht frontend smoke test\n";
}
