<?php

declare(strict_types=1);

namespace flzlib_db_objects {
	define( 'ABSPATH', __DIR__ . '/' );
require_once __DIR__ . '/flzlib-stubs.php';


	class FlzlibDbObject {
		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->$key = $value;
			}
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

	final class WP_Role {
		public array $added_caps = array();

		public function add_cap( string $cap ): void {
			$this->added_caps[] = $cap;
		}
	}

	final class FlzpuActivationState {
		public static array $roles = array();
		public static ?WP_Role $administrator = null;
		public static array $options = array();
		public static array $scheduled = array();
		public static array $unscheduled = array();
		public static int $migrator_calls = 0;
	}

	class FlzlibPerson extends \flzlib_db_objects\FlzlibDbObject {}

	final class FlzpuSchemaMigrator {
		public static function maybe_upgrade(): void {
			FlzpuActivationState::$migrator_calls++;
		}
	}

	function add_role( string $role, string $display_name, array $capabilities ): void {
		FlzpuActivationState::$roles[ $role ] = array(
			'display_name' => $display_name,
			'capabilities' => $capabilities,
		);
	}

	function get_role( string $role ): ?WP_Role {
		if ( 'administrator' === $role ) {
			return FlzpuActivationState::$administrator;
		}
		return null;
	}

	function add_option( string $name, mixed $value ): void {
		// Wie in WordPress: bestehende Optionen werden nicht überschrieben.
		if ( ! array_key_exists( $name, FlzpuActivationState::$options ) ) {
			FlzpuActivationState::$options[ $name ] = $value;
		}
	}

	function get_option( string $name, mixed $default = false ): mixed {
		return FlzpuActivationState::$options[ $name ] ?? $default;
	}

	function flzpu_schedule_privacy_cleanup(): void {
		FlzpuActivationState::$scheduled[] = 'privacy_cleanup';
	}

	function flzpu_schedule_unconfirmed_release(): void {
		FlzpuActivationState::$scheduled[] = 'unconfirmed_release';
	}

	function flzpu_unschedule_privacy_cleanup(): void {
		FlzpuActivationState::$unscheduled[] = 'privacy_cleanup';
	}

	function flzpu_unschedule_unconfirmed_release(): void {
		FlzpuActivationState::$unscheduled[] = 'unconfirmed_release';
	}

	require dirname( __DIR__ ) . '/error-handling.php';
	require dirname( __DIR__ ) . '/activate-deactivate.php';

	// --- Allow: Aktivierung mit vorhandener Administratorrolle ---
	FlzpuActivationState::$administrator = new WP_Role();
	flzpu_probeunterricht_activate();

	if ( 1 !== FlzpuActivationState::$migrator_calls ) {
		throw new RuntimeException( 'Der Schema-Migrator wurde bei der Aktivierung nicht aufgerufen.' );
	}
	if ( ! isset( FlzpuActivationState::$roles['flzpu_editor'] ) || array( 'flzpu' => true ) !== FlzpuActivationState::$roles['flzpu_editor']['capabilities'] ) {
		throw new RuntimeException( 'Die Rolle flzpu_editor wurde nicht mit der Capability flzpu angelegt.' );
	}
	if ( array( 'flzpu' ) !== FlzpuActivationState::$administrator->added_caps ) {
		throw new RuntimeException( 'Der Administratorrolle fehlt die Capability flzpu.' );
	}
	foreach ( array( 'flzpu_retention_enabled', 'flzpu_retention_months', 'flzpu_unconfirmed_release_enabled', 'flzpu_unconfirmed_release_hours', 'flzpu_unconfirmed_warning_hours' ) as $option_name ) {
		if ( ! array_key_exists( $option_name, FlzpuActivationState::$options ) ) {
			throw new RuntimeException( 'Die Default-Option ' . $option_name . ' wurde nicht gesetzt.' );
		}
	}
	if ( array() !== FlzpuActivationState::$scheduled ) {
		throw new RuntimeException( 'Bei deaktivierten Default-Optionen darf kein Cron-Job eingeplant werden.' );
	}

	// --- Allow: Re-Aktivierung mit aktivierten Cron-Optionen plant die Jobs ---
	FlzpuActivationState::$options['flzpu_retention_enabled'] = 1;
	FlzpuActivationState::$options['flzpu_unconfirmed_release_enabled'] = 1;
	FlzpuActivationState::$scheduled = array();
	flzpu_probeunterricht_activate();
	if ( array( 'privacy_cleanup', 'unconfirmed_release' ) !== FlzpuActivationState::$scheduled ) {
		throw new RuntimeException( 'Bei aktivierten Optionen müssen beide Cron-Jobs eingeplant werden.' );
	}

	// --- Deny: Aktivierung ohne Administratorrolle schlägt fehl ---
	FlzpuActivationState::$administrator = null;
	$flzpu_denied = false;
	try {
		flzpu_probeunterricht_activate();
	} catch ( flzlib_db_objects\FlzlibDbObjectsException $error ) {
		$flzpu_denied = true;
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'Die Aktivierung darf ohne Administratorrolle nicht durchlaufen.' );
	}

	// --- Deaktivierung entfernt beide Cron-Jobs ---
	FlzpuActivationState::$unscheduled = array();
	flzpu_probeunterricht_deactivate();
	if ( array( 'privacy_cleanup', 'unconfirmed_release' ) !== FlzpuActivationState::$unscheduled ) {
		throw new RuntimeException( 'Die Deaktivierung muss beide Cron-Jobs abmelden.' );
	}

	echo "OK: flz_probeunterricht activation lifecycle smoke test\n";
}
