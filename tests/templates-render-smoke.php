<?php

declare(strict_types=1);

namespace {
	// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
	// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', __DIR__ . '/' );
	}

	final class FlzpuUiStub {
		public function notice( string $message, string $type ): string {
			return '<div class="notice notice-' . $type . '">' . $message . '</div>';
		}

		public function __call( string $method, array $args ): string {
			// Interpolierte Werte (z. B. Labels) wie die echte UI escapet
			// ausgeben, damit Escaping-Assertions greifen können.
			$parts = array( '<!--' . $method . '-->' );
			if ( isset( $args[0] ) && is_array( $args[0] ) ) {
				if ( isset( $args[0]['id'] ) ) {
					$parts[] = htmlspecialchars( (string) $args[0]['id'], ENT_QUOTES );
				}
				if ( isset( $args[0]['nonce'] ) ) {
					$parts[] = htmlspecialchars( (string) $args[0]['nonce'], ENT_QUOTES );
				}
				if ( isset( $args[0]['label'] ) ) {
					$parts[] = htmlspecialchars( (string) $args[0]['label'], ENT_QUOTES );
				}
				foreach ( (array) ( $args[0]['options'] ?? array() ) as $flzpu_option ) {
					if ( is_array( $flzpu_option ) && isset( $flzpu_option['label'] ) ) {
						$parts[] = htmlspecialchars( (string) $flzpu_option['label'], ENT_QUOTES );
					} elseif ( is_string( $flzpu_option ) ) {
						$parts[] = htmlspecialchars( $flzpu_option, ENT_QUOTES );
					}
				}
				foreach ( (array) ( $args[0]['cells'] ?? array() ) as $flzpu_cell ) {
					if ( ! is_array( $flzpu_cell ) ) {
						continue;
					}
					if ( isset( $flzpu_cell['view_html'] ) ) {
						$parts[] = (string) $flzpu_cell['view_html'];
					}
					if ( isset( $flzpu_cell['view'] ) ) {
						$parts[] = htmlspecialchars( (string) $flzpu_cell['view'], ENT_QUOTES );
					}
					if ( isset( $flzpu_cell['field']['label'] ) ) {
						$parts[] = htmlspecialchars( (string) $flzpu_cell['field']['label'], ENT_QUOTES );
					}
					if ( isset( $flzpu_cell['field']['value'] ) && is_scalar( $flzpu_cell['field']['value'] ) ) {
						$parts[] = htmlspecialchars( (string) $flzpu_cell['field']['value'], ENT_QUOTES );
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

		public static function count_by(): int {
			return 1;
		}
	}

	#[\AllowDynamicProperties]
	class FlzpuSchool {
		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
		}
	}

	final class FlzpuSetting {
		public static function get_value_by_name( string $name ): string {
			return 'MaxTeilnehmerGesamt' === $name ? '100' : '0';
		}
	}

	function flzlib_ui(): FlzpuUiStub {
		return new FlzpuUiStub();
	}

	function flzlib_ui_components_kses_allowed_html(): array {
		return array();
	}

	function add_action(): void {}
	function add_filter(): void {}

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

	function wp_nonce_url( string $url, string $action ): string {
		return $url . '&_wpnonce=test';
	}

	require dirname( __DIR__ ) . '/backend/settings.php';

	$school = new FlzpuSchool(
		array(
			'id'              => 7,
			'name'            => 'Grundschule <b>Alpha</b>',
			'capacity'        => 30,
			'available_seats' => 12,
		)
	);

	$participant = new FlzpuParticipant(
		array(
			'id'          => 42,
			'name'        => '<script>alert(1)</script>',
			'firstName'   => 'Mia',
			'email'       => 'mia@example.test',
			'class'       => '6a',
			'lunch'       => false,
			'status'      => 'active',
			'isConfirmed' => false,
			'school'      => $school,
			'created_at'  => '2026-11-01 08:00:00',
			'updated_at'  => '2026-11-02 08:00:00',
		)
	);

	// --- Template participants.php: Ausgabe-Escaping ---
	$flzpu_participants = array( $participant );
	$flzpu_schools = array( $school );
	$flzpu_participant_csv_notice = null;
	$flzpu_participant_csv_stage_ready = false;
	$flzpu_participant_csv_export_url = 'https://example.test/wp-admin/admin-post.php?action=flzpu_export_participants_csv';
	$flzpu_participant_search = '';
	$flzpu_participant_class_filter = '';
	$flzpu_participant_class_options = array( '6a' );
	$flzpu_participant_school_filter = 0;
	$flzpu_participant_school_filter_options = array();
	$flzpu_participant_status_filter = '';
	$flzpu_participant_status_options = array( 'active' );
	$flzpu_participant_orderby = 'name';
	$flzpu_participant_order = 'asc';
	$flzpu_participant_base_args = array( 'page' => 'flzpu_participants' );

	ob_start();
	include dirname( __DIR__ ) . '/templates/participants.php';
	$participants_html = (string) ob_get_clean();

	if ( str_contains( $participants_html, '<script>alert(1)</script>' ) ) {
		throw new RuntimeException( 'Der Teilnehmername wird im Template nicht escapet.' );
	}
	if ( ! str_contains( $participants_html, '&lt;script&gt;' ) ) {
		throw new RuntimeException( 'Der escapter Teilnehmername fehlt in der Ausgabe.' );
	}
	if ( str_contains( $participants_html, '<b>Alpha</b>' ) || ! str_contains( $participants_html, '&lt;b&gt;Alpha&lt;/b&gt;') ) {
		throw new RuntimeException( 'Der Schulname wird in den Optionen nicht escapet.' );
	}
	if ( ! str_contains( $participants_html, 'flzpu-participant-42' ) ) {
		throw new RuntimeException( 'Die Teilnehmer-Zeile fehlt in der Ausgabe.' );
	}

	// --- Template schools.php ---
	$flzpu_school_csv_notice = null;
	$flzpu_school_csv_stage_ready = false;
	$flzpu_school_csv_export_url = 'https://example.test/wp-admin/admin-post.php?action=flzpu_export_schools_csv';
	$flzpu_school_search = '';
	$flzpu_school_orderby = 'name';
	$flzpu_school_order = 'asc';
	$flzpu_school_base_args = array( 'page' => 'flzpu_schools' );

	ob_start();
	include dirname( __DIR__ ) . '/templates/schools.php';
	$schools_html = (string) ob_get_clean();

	if ( str_contains( $schools_html, '<b>Alpha</b>' ) || ! str_contains( $schools_html, '&lt;b&gt;Alpha&lt;/b&gt;') ) {
		throw new RuntimeException( 'Der Schulname wird im Schulen-Template nicht escapet.' );
	}
	if ( ! str_contains( $schools_html, 'flzpu-school-7' ) ) {
		throw new RuntimeException( 'Die Schul-Zeile fehlt in der Ausgabe.' );
	}

	// --- Template settings.php ---
	$setting = new stdClass();
	$setting->id = 'MaxTeilnehmerGesamt';
	$setting->name = 'MaxTeilnehmerGesamt';
	$setting->value = '100';
	$flzpu_settings = array( $setting );
	$flzpu_settings_notice = null;
	$flzpu_privacy_deleted = 0;
	$flzpu_retention_enabled = 1;
	$flzpu_retention_months = 24;
	$flzpu_unconfirmed_release_enabled = 1;
	$flzpu_unconfirmed_release_hours = 48;
	$flzpu_unconfirmed_warning_hours = 24;

	ob_start();
	include dirname( __DIR__ ) . '/templates/settings.php';
	$settings_html = (string) ob_get_clean();

	if ( ! str_contains( $settings_html, 'MaxTeilnehmerGesamt' ) ) {
		throw new RuntimeException( 'Das Einstellungs-Template rendert das Setting nicht.' );
	}
	if ( ! str_contains( $settings_html, 'flzpu_admin_action' ) ) {
		throw new RuntimeException( 'Das Einstellungs-Formular enthält keine Admin-Nonce.' );
	}

	echo "OK: flz_probeunterricht templates render smoke test\n";
}
