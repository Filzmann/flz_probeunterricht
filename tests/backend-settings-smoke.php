<?php

declare(strict_types=1);

namespace flzlib_db_objects {
	define( 'ABSPATH', __DIR__ . '/' );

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

	final class FlzpuSettingsState {
		public static array $options = array();
		public static array $scheduled = array();
		public static array $unscheduled = array();
		public static int $admin_asserts = 0;
		public static array $rendered_errors = array();
		public static int $participant_count = 2;
		public static array $settings_store = array();
		public static array $schools_store = array();
		public static int $next_school_id = 1;
		public static int $next_setting_id = 1;
		public static array $participants_store = array();
	}

	final class FlzpuUiStub {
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
			}
			return implode( ' ', $parts );
		}
	}

	class FlzpuSetting {
		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}

		public static function seed( string $name, string $value ): void {
			$setting = new self(
				array(
					'id'    => FlzpuSettingsState::$next_setting_id++,
					'name'  => $name,
					'value' => $value,
				)
			);
			FlzpuSettingsState::$settings_store[ $setting->id ] = $setting;
		}

		public static function lock_capacity_limit(): int {
			return (int) self::get_value_by_name( 'MaxTeilnehmerGesamt' );
		}

		public static function get_value_by_name( string $name ): string {
			foreach ( FlzpuSettingsState::$settings_store as $setting ) {
				if ( $setting->name === $name ) {
					return (string) $setting->value;
				}
			}
			return '0';
		}

		public static function get_by_id( int $id ): ?self {
			return FlzpuSettingsState::$settings_store[ $id ] ?? null;
		}

		public static function get_all_by(): array {
			return array_values( FlzpuSettingsState::$settings_store );
		}

		public function save(): void {
			if ( empty( $this->id ) ) {
				$this->id = FlzpuSettingsState::$next_setting_id++;
			}
			FlzpuSettingsState::$settings_store[ $this->id ] = $this;
		}
	}

	class FlzpuParticipant {
		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}

		public static function count_by(): int {
			return FlzpuSettingsState::$participant_count;
		}

		public static function get_by_email( string $email ): ?self {
			return FlzpuSettingsState::$participants_store[ $email ] ?? null;
		}

		public function save(): void {
			FlzpuSettingsState::$participants_store[ $this->email ] = $this;
		}
	}

	class FlzpuSchool {
		public const example_schools = array( 'Demo-Grundschule' );

		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}

		public static function get_all_by( string $order_by = '' ): array {
			return array_values( FlzpuSettingsState::$schools_store );
		}

		public static function get_by_name( string $name ): ?self {
			foreach ( FlzpuSettingsState::$schools_store as $school ) {
				if ( $school->name === $name ) {
					return $school;
				}
			}
			return null;
		}

		public static function get_by_id_for_update( int $id ): ?self {
			return FlzpuSettingsState::$schools_store[ $id ] ?? null;
		}

		public function claim_seat(): void {
			$this->available_seats = (int) $this->available_seats - 1;
			$this->save();
		}

		public function save(): void {
			if ( empty( $this->id ) ) {
				$this->id = FlzpuSettingsState::$next_school_id++;
			}
			FlzpuSettingsState::$schools_store[ $this->id ] = $this;
		}
	}

	function flzlib_ui(): FlzpuUiStub {
		return new FlzpuUiStub();
	}

	function flzlib_ui_components_kses_allowed_html(): array {
		return array();
	}

	function flzpu_assert_admin_request(): void {
		FlzpuSettingsState::$admin_asserts++;
	}

	function flzpu_render_admin_error( Throwable $error, string $context ): void {
		FlzpuSettingsState::$rendered_errors[] = $context . ':' . $error->getMessage();
	}

	function map_deep( array $values, callable $callback ): array {
		$result = array();
		foreach ( $values as $key => $value ) {
			$result[ $key ] = is_array( $value ) ? map_deep( $value, $callback ) : $callback( $value );
		}
		return $result;
	}

	function wp_unslash( mixed $value ): mixed {
		return $value;
	}

	function sanitize_text_field( string $value ): string {
		return trim( $value );
	}

	function absint( mixed $value ): int {
		return abs( (int) $value );
	}

	function update_option( string $name, mixed $value, mixed $autoload = null ): void {
		FlzpuSettingsState::$options[ $name ] = $value;
	}

	function get_option( string $name, mixed $default = false ): mixed {
		return FlzpuSettingsState::$options[ $name ] ?? $default;
	}

	function current_time( string $type ): string {
		return '2026-12-28 12:00:00';
	}

	function flzpu_schedule_privacy_cleanup(): void {
		FlzpuSettingsState::$scheduled[] = 'privacy_cleanup';
	}

	function flzpu_unschedule_privacy_cleanup(): void {
		FlzpuSettingsState::$unscheduled[] = 'privacy_cleanup';
	}

	function flzpu_schedule_unconfirmed_release(): void {
		FlzpuSettingsState::$scheduled[] = 'unconfirmed_release';
	}

	function flzpu_unschedule_unconfirmed_release(): void {
		FlzpuSettingsState::$unscheduled[] = 'unconfirmed_release';
	}

	function flzpu_retention_months(): int {
		return (int) get_option( 'flzpu_retention_months', 24 );
	}

	function flzpu_unconfirmed_release_hours(): int {
		return (int) get_option( 'flzpu_unconfirmed_release_hours', 48 );
	}

	function flzpu_unconfirmed_release_warning_hours(): int {
		return (int) get_option( 'flzpu_unconfirmed_release_warning_hours', 24 );
	}

	function flzpu_unconfirmed_warning_hours(): int {
		return flzpu_unconfirmed_release_warning_hours();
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

	function admin_url( string $path = '' ): string {
		return 'https://example.test/wp-admin/' . $path;
	}

	require dirname( __DIR__ ) . '/backend/settings.php';

	// --- Setup: zwei Kapazitäts-Settings ---
	FlzpuSetting::seed( 'MaxTeilnehmerGesamt', '100' );
	FlzpuSetting::seed( 'MaxTeilnehmerProSchule', '30' );

	// --- Allow: gültige Kapazitätseinstellungen werden gespeichert ---
	$_POST = array( 'settings' => array( '1' => '150', '2' => '40' ) );
	$_GET = array();
	ob_start();
	flzpu_settings_page();
	$flzpu_html = (string) ob_get_clean();
	if ( ! str_contains( $flzpu_html, 'Einstellungen gespeichert.' ) ) {
		throw new RuntimeException( 'Die Erfolgsmeldung nach dem Speichern fehlt.' );
	}
	if ( '150' !== FlzpuSetting::get_value_by_name( 'MaxTeilnehmerGesamt' ) || '40' !== FlzpuSetting::get_value_by_name( 'MaxTeilnehmerProSchule' ) ) {
		throw new RuntimeException( 'Die gültigen Einstellungen wurden nicht persistiert.' );
	}
	if ( array() !== FlzpuSettingsState::$rendered_errors ) {
		throw new RuntimeException( 'Beim gültigen Speichern darf kein Fehler gerendert werden.' );
	}

	// --- Deny: nicht-numerischer Wert wird abgelehnt und nichts gespeichert ---
	$_POST = array( 'settings' => array( '1' => 'abc' ) );
	ob_start();
	flzpu_settings_page();
	ob_get_clean();
	if ( '150' !== FlzpuSetting::get_value_by_name( 'MaxTeilnehmerGesamt' ) ) {
		throw new RuntimeException( 'Ein ungültiger Wert darf nicht gespeichert werden.' );
	}
	if ( 1 !== count( FlzpuSettingsState::$rendered_errors ) || ! str_contains( FlzpuSettingsState::$rendered_errors[0], 'Ganzzahlen' ) ) {
		throw new RuntimeException( 'Der Deny-Fall (nicht-numerisch) muss als Fehler gerendert werden.' );
	}

	// --- Deny: Gesamtkapazität unter Teilnehmerzahl ---
	FlzpuSettingsState::$participant_count = 200;
	$_POST = array( 'settings' => array( '1' => '50' ) );
	ob_start();
	flzpu_settings_page();
	ob_get_clean();
	if ( '150' !== FlzpuSetting::get_value_by_name( 'MaxTeilnehmerGesamt' ) ) {
		throw new RuntimeException( 'Eine Gesamtkapazität unter der Teilnehmerzahl darf nicht gespeichert werden.' );
	}

	// --- Deny: Pro-Schule-Kapazität außerhalb 1..10000 ---
	FlzpuSettingsState::$participant_count = 2;
	$_POST = array( 'settings' => array( '2' => '0' ) );
	ob_start();
	flzpu_settings_page();
	ob_get_clean();
	if ( '40' !== FlzpuSetting::get_value_by_name( 'MaxTeilnehmerProSchule' ) ) {
		throw new RuntimeException( 'Eine Pro-Schule-Kapazität von 0 darf nicht gespeichert werden.' );
	}

	// --- Deny: unbekannte Setting-ID ---
	$_POST = array( 'settings' => array( '999' => '5' ) );
	ob_start();
	flzpu_settings_page();
	ob_get_clean();
	if ( 4 !== count( FlzpuSettingsState::$rendered_errors ) ) {
		throw new RuntimeException( 'Eine unbekannte Setting-ID muss als Fehler gerendert werden.' );
	}

	// --- Allow: Datenschutzeinstellungen aktivieren planen den Cron ---
	$_POST = array(
		'flzpu_privacy_settings' => '1',
		'flzpu_retention_enabled' => '1',
		'flzpu_retention_months'  => '9999',
	);
	ob_start();
	flzpu_settings_page();
	$flzpu_html = (string) ob_get_clean();
	if ( ! str_contains( $flzpu_html, 'Datenschutz- und Aufbewahrungseinstellungen gespeichert.' ) ) {
		throw new RuntimeException( 'Die Erfolgsmeldung der Datenschutzeinstellungen fehlt.' );
	}
	if ( 1 !== (int) FlzpuSettingsState::$options['flzpu_retention_enabled'] || 120 !== (int) FlzpuSettingsState::$options['flzpu_retention_months'] ) {
		throw new RuntimeException( 'Retention-Optionen wurden falsch übernommen (Clamping auf 120 erwartet).' );
	}
	if ( ! in_array( 'privacy_cleanup', FlzpuSettingsState::$scheduled, true ) ) {
		throw new RuntimeException( 'Bei aktivierter Retention muss der Privacy-Cron eingeplant werden.' );
	}

	// --- Deny-Pfad: Retention deaktiviert meldet den Cron ab ---
	FlzpuSettingsState::$scheduled = array();
	$_POST = array( 'flzpu_privacy_settings' => '1' );
	ob_start();
	flzpu_settings_page();
	ob_get_clean();
	if ( 0 !== (int) FlzpuSettingsState::$options['flzpu_retention_enabled'] || ! in_array( 'privacy_cleanup', FlzpuSettingsState::$unscheduled, true ) ) {
		throw new RuntimeException( 'Bei deaktivierter Retention muss der Privacy-Cron abgemeldet werden.' );
	}

	// --- Allow: Vormerkungs-Freigabe mit Clamping ---
	$_POST = array(
		'flzpu_unconfirmed_release_settings'   => '1',
		'flzpu_unconfirmed_release_enabled' => '1',
		'flzpu_unconfirmed_release_hours'     => '9999',
		'flzpu_unconfirmed_warning_hours' => '9999',
	);
	ob_start();
	flzpu_settings_page();
	$flzpu_html = (string) ob_get_clean();
	if ( ! str_contains( $flzpu_html, 'vorgemerkte Anmeldungen gespeichert' ) ) {
		throw new RuntimeException( 'Die Erfolgsmeldung der Vormerkungseinstellungen fehlt.' );
	}
	if ( 720 !== (int) FlzpuSettingsState::$options['flzpu_unconfirmed_release_hours'] || 719 !== (int) FlzpuSettingsState::$options['flzpu_unconfirmed_warning_hours'] ) {
		throw new RuntimeException( 'Vormerkungsstunden müssen auf 720/719 geclampt werden.' );
	}
	if ( ! in_array( 'unconfirmed_release', FlzpuSettingsState::$scheduled, true ) ) {
		throw new RuntimeException( 'Bei aktivierter Freigabe muss der Cron eingeplant werden.' );
	}

	// --- Allow: Demo-Daten anlegen, zweiter Lauf ohne Duplikate ---
	$_POST = array( 'flzpu_install_demo' => '1' );
	ob_start();
	flzpu_settings_page();
	$flzpu_html = (string) ob_get_clean();
	if ( ! str_contains( $flzpu_html, 'Demo-Daten angelegt/aktualisiert: 1 Grundschulen, 3 Beispielanmeldungen.' ) ) {
		throw new RuntimeException( 'Die Demo-Daten-Meldung ist falsch: ' . $flzpu_html );
	}
	ob_start();
	flzpu_settings_page();
	$flzpu_html = (string) ob_get_clean();
	if ( ! str_contains( $flzpu_html, 'Demo-Daten angelegt/aktualisiert: 0 Grundschulen, 0 Beispielanmeldungen.' ) ) {
		throw new RuntimeException( 'Ein zweiter Demo-Lauf darf keine Duplikate anlegen.' );
	}

	// --- Deny: Demo-Daten über Gesamtkapazität ---
	FlzpuSetting::get_by_id( 1 )->value = '2';
	FlzpuSettingsState::$participants_store = array();
	FlzpuSettingsState::$participant_count = 2;
	$_POST = array( 'flzpu_install_demo' => '1' );
	ob_start();
	flzpu_settings_page();
	ob_get_clean();
	$flzpu_last_error = end( FlzpuSettingsState::$rendered_errors );
	if ( ! str_contains( (string) $flzpu_last_error, 'berschreiten' ) ) {
		throw new RuntimeException( 'Demo-Daten über der Gesamtkapazität müssen abgelehnt werden.' );
	}

	if ( FlzpuSettingsState::$admin_asserts < 7 ) {
		throw new RuntimeException( 'flzpu_assert_admin_request wurde nicht bei jedem Seitenaufruf ausgeführt.' );
	}

	echo "OK: flz_probeunterricht backend settings smoke test\n";
}
