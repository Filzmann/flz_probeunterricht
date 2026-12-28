<?php

declare(strict_types=1);

namespace flzlib_db_objects {
	define( 'ABSPATH', __DIR__ . '/' );
require_once __DIR__ . '/flzlib-stubs.php';


	class FlzlibDbObject {}

	final class FlzlibDbObjectsException extends \Exception {
		public static function log_error( \Throwable $error, string $plugin, string $context ): void {}

		public static function operation( string $operation, string $plugin, \Throwable $previous ): self {
			return new self( $operation, 0, $previous );
		}
	}

	abstract class FlzlibKeyValueSetting extends FlzlibDbObject {
		public string $name;
		public string $value;
		public function __construct( array $data ) {
			if (method_exists(get_parent_class($this), '__construct')) {
				parent::__construct($data['id'] ?? null);
			}
			$this->name = $data['name'];
			$this->value = $data['value'];
		}
		public static function get_value_by_name( string $name ): string {
			$setting = static::get_by_fields(array('name' => function_exists('sanitize_text_field') ? sanitize_text_field($name) : $name));
			return $setting === null ? '' : (string) $setting->value;
		}
		protected function prepareDataForSaving(): array {
			return array('name' => $this->name, 'value' => $this->value);
		}
	}


	final class FlzlibDbTransaction {
		public static function run( callable $callback, string $operation ) {
			return $callback();
		}
	}
}

namespace {
	// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
	// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

	final class FlzpuBootstrapDie extends RuntimeException {}

	final class FlzpuBootstrapState {
		public static array $hooks = array();
		public static array $registered = array();
	}

	function add_action( string $hook, callable|string $callback, int $priority = 10, int $args = 1 ): void {
		FlzpuBootstrapState::$hooks[ $hook ][] = $callback;
	}

	function add_filter( string $hook, callable|string $callback, int $priority = 10, int $args = 1 ): void {
		FlzpuBootstrapState::$hooks[ $hook ][] = $callback;
	}

	function did_action( string $hook ): int {
		return 0;
	}

	function add_shortcode( string $tag, callable|string $callback ): void {
		FlzpuBootstrapState::$hooks[ 'shortcode_' . $tag ][] = $callback;
	}

	function register_activation_hook( string $file, callable|string $callback ): void {
		FlzpuBootstrapState::$registered['activation'] = $callback;
	}

	function register_deactivation_hook( string $file, callable|string $callback ): void {
		FlzpuBootstrapState::$registered['deactivation'] = $callback;
	}

	function wp_die( string $message ): never {
		throw new FlzpuBootstrapDie( $message );
	}

	function esc_html__( string $text, string $domain = 'default' ): string {
		return $text;
	}

	function plugin_dir_path( string $file ): string {
		return dirname( $file ) . '/';
	}

	function get_option( string $name, mixed $default = false ): mixed {
		return 'flzpu_db_version' === $name ? '2.4.0' : $default;
	}

	function flzlib_ui(): object {
		return new stdClass();
	}

	class FlzlibPerson extends \flzlib_db_objects\FlzlibDbObject {}

	$flzpu_deny_mode = 'deny' === ( getenv( 'FLZPU_TEST_MODE' ) ?: '' );

	if ( $flzpu_deny_mode ) {
		// Simuliert ein aktives, aber zu altes flzlib_db_objects eines anderen Plugins.
		define( 'FLZLIB_DB_OBJECTS_VERSION', '2.0.0' );
		define( 'FLZLIB_UI_COMPONENTS_VERSION', '0.1.11' );
	} else {
		define( 'FLZLIB_DB_OBJECTS_VERSION', '2.1.0' );
		define( 'FLZLIB_UI_COMPONENTS_VERSION', '0.1.11' );
	}

	require dirname( __DIR__ ) . '/flz_probeunterricht.php';

	if ( isset( FlzpuBootstrapState::$registered['activation'], FlzpuBootstrapState::$registered['deactivation'] ) ) {
		// Hooks wurden registriert.
	} else {
		throw new RuntimeException( 'Aktivierungs- und Deaktivierungs-Hooks fehlen.' );
	}

	if ( $flzpu_deny_mode ) {
		// --- Deny: zu alte flzlib-Versionen ---
		if ( flzpu_dependencies_available() ) {
			throw new RuntimeException( 'Bei zu alter flzlib-Version dürfen die Abhängigkeiten nicht als verfügbar gelten.' );
		}
		if ( true === flzpu_bootstrap() ) {
			throw new RuntimeException( 'Bootstrap muss ohne verfügbare Abhängigkeiten false liefern.' );
		}
		if ( ! in_array( 'flzpu_dependency_notice', (array) ( FlzpuBootstrapState::$hooks['admin_notices'] ?? array() ), true ) ) {
			throw new RuntimeException( 'Ohne Abhängigkeiten muss der admin_notices-Hinweis registriert werden.' );
		}
		$flzpu_denied = false;
		try {
			flzpu_activate();
		} catch ( FlzpuBootstrapDie $error ) {
			$flzpu_denied = true;
		}
		if ( ! $flzpu_denied ) {
			throw new RuntimeException( 'flzpu_activate muss ohne Abhängigkeiten per wp_die abbrechen.' );
		}
		flzpu_deactivate();
		ob_start();
		flzpu_dependency_notice();
		$notice = (string) ob_get_clean();
		if ( ! str_contains( $notice, 'flzlib_db_objects' ) ) {
			throw new RuntimeException( 'Die Abhängigkeits-Notiz muss die fehlenden Bibliotheken nennen.' );
		}
		echo "OK: flz_probeunterricht bootstrap deny smoke test\n";
	} else {
		// --- Allow: aktuelle Abhängigkeiten ---
		if ( ! flzpu_dependencies_available() ) {
			throw new RuntimeException( 'Bei aktuellen flzlib-Versionen müssen die Abhängigkeiten als verfügbar gelten.' );
		}
		if ( true !== flzpu_bootstrap() ) {
			throw new RuntimeException( 'Bootstrap muss mit verfügbaren Abhängigkeiten true liefern.' );
		}
		if ( true !== flzpu_bootstrap() ) {
			throw new RuntimeException( 'Ein zweiter Bootstrap-Aufruf muss idempotent true liefern.' );
		}
		foreach ( array( 'flzpu_probeunterricht_activate', 'flzpu_probeunterricht_deactivate', 'flzpu_probeunterricht_menu', 'flzpu_register_rest_routes' ) as $flzpu_fn ) {
			if ( ! function_exists( $flzpu_fn ) ) {
				throw new RuntimeException( 'Bootstrap muss ' . $flzpu_fn . ' laden.' );
			}
		}
		if ( ! class_exists( 'FlzpuParticipant' ) || ! class_exists( 'FlzpuSchemaMigrator' ) ) {
			throw new RuntimeException( 'Bootstrap muss die Fachklassen laden.' );
		}

		// Abhängigkeits-Notiz rendert einen sichtbaren Admin-Hinweis.
		ob_start();
		flzpu_dependency_notice();
		$flzpu_notice = (string) ob_get_clean();
		if ( ! str_contains( $flzpu_notice, 'flzlib_db_objects' ) ) {
			throw new RuntimeException( 'Die Abhängigkeits-Notiz muss die Bibliotheken nennen.' );
		}

		// Deny-Pfad in einem Subprozess (Definitionen sind pro Prozess fix).
		$flzpu_cmd = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ );
		$flzpu_out = array();
		$flzpu_rc = 0;
		exec( 'FLZPU_TEST_MODE=deny ' . $flzpu_cmd . ' 2>/dev/null', $flzpu_out, $flzpu_rc );
		if ( 0 !== $flzpu_rc || ! str_contains( implode( "\n", $flzpu_out ), 'OK: flz_probeunterricht bootstrap deny smoke test' ) ) {
			throw new RuntimeException( 'Der Deny-Subprozess ist fehlgeschlagen: ' . implode( "\n", $flzpu_out ) );
		}

		echo "OK: flz_probeunterricht bootstrap smoke test\n";
	}
}
