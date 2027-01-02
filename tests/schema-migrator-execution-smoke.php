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

	if ( ! defined( 'FLZPU_DB_VERSION' ) ) {
		define( 'FLZPU_DB_VERSION', '2.4.0' );
	}

	/**
	 * Minimaler $wpdb-Fake: bildet Tabellen, Spalten, Indexe, Optionen und
	 * Usermeta als Arrays ab und protokolliert DDL/DML.
	 */
	final class FlzpuFakeWpdb {
		public string $prefix = 'wp_';
		public string $options = 'wp_options';
		public string $usermeta = 'wp_usermeta';
		public array $tables = array();
		public array $columns = array();
		public array $indexes = array();
		public array $rows = array();
		public array $queries = array();
		public array $option_autoload = array();

		public function esc_like( string $text ): string {
			return $text;
		}

		public function prepare( string $query, mixed ...$args ): string {
			$pos = 0;
			return preg_replace_callback(
				'/%[isd]/',
				static function ( array $m ) use ( &$pos, $args ) {
					$arg = $args[ $pos++ ] ?? '';
					return match ( $m[0] ) {
						'%i' => (string) $arg,
						'%d' => (string) (int) $arg,
						default => "'" . $arg . "'",
					};
				},
				$query
			);
		}

		public function get_var( string $sql ): mixed {
			if ( preg_match( "/SHOW TABLES LIKE '([^']+)'/", $sql, $m ) ) {
				return in_array( $m[1], $this->tables, true ) ? $m[1] : null;
			}
			if ( preg_match( '/SHOW COLUMNS FROM (\S+) LIKE \'([^\']+)\'/', $sql, $m ) ) {
				return in_array( $m[2], $this->columns[ $m[1] ] ?? array(), true ) ? $m[2] : null;
			}
			if ( preg_match( '/SHOW INDEX FROM (\S+) WHERE Key_name = \'([^\']+)\'/', $sql, $m ) ) {
				return in_array( $m[2], $this->indexes[ $m[1] ] ?? array(), true ) ? $m[2] : null;
			}
			if ( preg_match( "/SELECT autoload FROM wp_options WHERE option_name = '([^']+)'/", $sql, $m ) ) {
				return $this->option_autoload[ $m[1] ] ?? 'yes';
			}
			if ( preg_match( '/SELECT COUNT\(\*\) FROM (\S+)/', $sql, $m ) ) {
				return count( $this->rows[ $m[1] ] ?? array() );
			}
			return null;
		}

		public function get_col( string $sql ): array {
			if ( str_contains( $sql, 'FROM wp_options' ) && str_contains( $sql, 'flz_pu_' ) ) {
				$found = array();
				foreach ( array_keys( FlzpuTestState::$options ) as $name ) {
					if ( str_starts_with( $name, 'flz_pu_' ) ) {
						$found[] = $name;
					}
				}
				return $found;
			}
			return array();
		}

		public function get_results( string $sql ): array {
			if ( preg_match( '/SELECT id FROM (\S+) WHERE record_uuid/', $sql, $m ) ) {
				$out = array();
				foreach ( $this->rows[ $m[1] ] ?? array() as $id => $row ) {
					if ( empty( $row['record_uuid'] ) ) {
						$out[] = (object) array( 'id' => $id );
					}
				}
				return $out;
			}
			if ( str_contains( $sql, 'FROM wp_usermeta' ) ) {
				return $this->rows['wp_usermeta'] ?? array();
			}
			if ( preg_match( '/SELECT name, value FROM (\S+)/', $sql, $m ) ) {
				return $this->rows[ $m[1] ] ?? array();
			}
			if ( preg_match( '/SELECT name, available_seats FROM (\S+)/', $sql, $m ) ) {
				return $this->rows[ $m[1] ] ?? array();
			}
			return array();
		}

		public function query( string $sql ): int|false {
			$this->queries[] = $sql;
			if ( preg_match( '/RENAME TABLE (\S+) TO (\S+)/', $sql, $m ) ) {
				if ( ! in_array( $m[1], $this->tables, true ) || in_array( $m[2], $this->tables, true ) ) {
					return false;
				}
				$this->tables = array_values( array_diff( $this->tables, array( $m[1] ) ) );
				$this->tables[] = $m[2];
				foreach ( array( 'columns', 'indexes', 'rows' ) as $store ) {
					if ( isset( $this->{$store}[ $m[1] ] ) ) {
						$this->{$store}[ $m[2] ] = $this->{$store}[ $m[1] ];
						unset( $this->{$store}[ $m[1] ] );
					}
				}
				return 1;
			}
			if ( preg_match( '/ALTER TABLE (\S+) ADD record_uuid/', $sql, $m ) ) {
				$this->columns[ $m[1] ][] = 'record_uuid';
				return 1;
			}
			if ( preg_match( '/ALTER TABLE (\S+) ADD UNIQUE KEY record_uuid/', $sql, $m ) ) {
				$this->indexes[ $m[1] ][] = 'record_uuid';
				return 1;
			}
			if ( preg_match( '/UPDATE (\S+) SET record_uuid = \'[^\']+\' WHERE id = (\d+)/', $sql, $m ) ) {
				$this->rows[ $m[1] ][ (int) $m[2] ]['record_uuid'] = 'uuid';
				return 1;
			}
			if ( str_starts_with( $sql, 'INSERT INTO' ) ) {
				return count( $this->rows['wp_flzpuparticipants'] ?? array() );
			}
			return 1;
		}

		public function update( string $table, array $data, array $where ): int {
			$this->queries[] = 'UPDATE-META ' . $table;
			$id = (int) ( $where['umeta_id'] ?? 0 );
			if ( isset( $this->rows[ $table ][ $id ] ) ) {
				$this->rows[ $table ][ $id ] = (object) array_merge( (array) $this->rows[ $table ][ $id ], $data );
				return 1;
			}
			return 0;
		}
	}

	final class FlzpuTestState {
		public static array $options = array();
		public static array $created_tables = array();
		public static array $participant_counts = array();
	}

	final class FlzpuSchool {
		public ?int $id = null;
		public string $name = '';
		public int $capacity = 0;
		public int $available_seats = 0;
		public static array $records = array();

		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->{$key} = $value;
			}
		}

		public static function create_table(): void {
			FlzpuTestState::$created_tables[] = 'flzpu_schools';
		}

		public static function get_all_by(): array {
			return array_values( self::$records );
		}

		public static function get_by_name( string $name ): ?self {
			foreach ( self::$records as $school ) {
				if ( $school->name === $name ) {
					return $school;
				}
			}
			return null;
		}

		public function save(): int {
			$this->id ??= count( self::$records ) + 1;
			self::$records[ $this->id ] = $this;
			return 1;
		}
	}

	final class FlzpuParticipant {
		public static function create_table(): void {
			FlzpuTestState::$created_tables[] = 'flzpu_participants';
		}

		public static function count_by( array $where = array() ): int {
			return FlzpuTestState::$participant_counts[ (int) ( $where['school_id'] ?? 0 ) ] ?? 0;
		}
	}

	final class FlzpuSetting {
		public static array $records = array();

		public static function create_table(): void {
			FlzpuTestState::$created_tables[] = 'flzpu_settings';
		}

		public static function get_by_fields( array $fields ): ?self {
			foreach ( self::$records as $setting ) {
				if ( ( $setting->name ?? '' ) === ( $fields['name'] ?? null ) ) {
					return $setting;
				}
			}
			return null;
		}

		public function save(): int {
			self::$records[] = $this;
			return 1;
		}
	}

	function get_option( string $name, mixed $default = false ): mixed {
		return FlzpuTestState::$options[ $name ] ?? $default;
	}

	function update_option( string $name, mixed $value, mixed $autoload = null ): bool {
		FlzpuTestState::$options[ $name ] = $value;
		return true;
	}

	function delete_option( string $name ): bool {
		unset( FlzpuTestState::$options[ $name ] );
		return true;
	}

	function esc_sql( mixed $value ): mixed {
		return $value;
	}

	function wp_generate_uuid4(): string {
		return 'uuid-' . random_int( 1, 100000 );
	}

	function maybe_unserialize( mixed $value ): mixed {
		return is_string( $value ) ? ( str_starts_with( $value, 'a:' ) ? unserialize( $value ) : $value ) : $value;
	}

	function maybe_serialize( mixed $value ): mixed {
		return is_array( $value ) ? serialize( $value ) : $value;
	}

	function current_time( string $type ): string {
		return '2026-12-28 12:00:00';
	}

	require dirname( __DIR__ ) . '/includes/class-flz-pu-schema-migrator.php';

	function fresh_db(): FlzpuFakeWpdb {
		$db = new FlzpuFakeWpdb();
		$GLOBALS['wpdb'] = $db;
		return $db;
	}

	function reset_state(): void {
		FlzpuTestState::$options = array();
		FlzpuTestState::$created_tables = array();
		FlzpuTestState::$participant_counts = array();
		FlzpuSchool::$records = array();
		FlzpuSetting::$records = array();
	}

	// 1) Frische Installation: legt Tabellen an, setzt Version, zweiter Lauf ist No-Op.
	reset_state();
	$db = fresh_db();
	FlzpuSchemaMigrator::maybe_upgrade();
	if ( array( 'flzpu_schools', 'flzpu_participants', 'flzpu_settings' ) !== FlzpuTestState::$created_tables ) {
		throw new RuntimeException( 'Die Frischeinstallation legt nicht alle Tabellen an.' );
	}
	if ( FLZPU_DB_VERSION !== ( FlzpuTestState::$options['flzpu_db_version'] ?? null ) ) {
		throw new RuntimeException( 'Die DB-Version wird nach der Installation nicht gesetzt.' );
	}
	$queries_before = count( $db->queries );
	FlzpuSchemaMigrator::maybe_upgrade();
	if ( count( $db->queries ) !== $queries_before ) {
		throw new RuntimeException( 'maybe_upgrade ist nicht idempotent (erneuter Lauf ohne Version Aenderung).' );
	}

	// 2) Bereits aktuelle Version: kein Legacy-Rename auch bei vorhandenen Legacy-Tabellen.
	reset_state();
	$db = fresh_db();
	FlzpuTestState::$options['flzpu_db_version'] = FLZPU_DB_VERSION;
	$db->tables = array( 'wp_flz_pu_schools' );
	FlzpuSchemaMigrator::maybe_upgrade();
	if ( in_array( 'wp_flzpu_schools', $db->tables, true ) ) {
		throw new RuntimeException( 'Bei aktueller Version darf kein Legacy-Rename laufen.' );
	}

	// 3) Upgrade von 2.3.0 mit Legacy-Tabellen/Optionen/Rolle/Cron/Usermeta.
	reset_state();
	$db = fresh_db();
	FlzpuTestState::$options = array(
		'flzpu_db_version' => '2.2.0',
		'flz_pu_legacy_setting' => 'alt',
		'flzpu_legacy_setting' => 'neu',
		'wp_user_roles' => array(
			'administrator' => array( 'capabilities' => array( 'flz_pu' => true ) ),
			'flz_pu_editor' => array( 'capabilities' => array( 'flz_pu' => true ) ),
		),
		'cron' => array( 123 => array( 'flz_pu_hourly_unconfirmed_release' => array( 'args' => array() ) ) ),
	);
	// Legacy-Tabellen existieren, flzpu-Tabellen noch nicht — der Rename verschiebt sie im Fake.
	$db->tables = array( 'wp_flz_pu_settings', 'wp_flz_pu_schools', 'wp_flz_pu_participants' );
	$db->columns = array(
		'wp_flz_pu_schools' => array( 'id', 'name' ),
		'wp_flz_pu_participants' => array( 'id', 'name' ),
	);
	$db->rows = array(
		'wp_flz_pu_schools' => array( 1 => array( 'record_uuid' => '' ), 2 => array( 'record_uuid' => 'vorhanden' ) ),
		'wp_flz_pu_participants' => array( 5 => array( 'record_uuid' => '' ) ),
		'wp_usermeta' => array(
			9 => (object) array( 'umeta_id' => 9, 'meta_value' => serialize( array( 'flz_pu_editor' => true ) ) ),
		),
	);
	$db->indexes = array( 'wp_flz_pu_schools' => array( 'record_uuid' ), 'wp_flz_pu_participants' => array() );

	FlzpuSchemaMigrator::maybe_upgrade();

	if ( FLZPU_DB_VERSION !== ( FlzpuTestState::$options['flzpu_db_version'] ?? null ) ) {
		throw new RuntimeException( 'Die DB-Version wird nach dem Upgrade nicht aktualisiert.' );
	}
	if ( isset( FlzpuTestState::$options['flz_pu_legacy_setting'] ) ) {
		throw new RuntimeException( 'Legacy-Optionen werden nicht umbenannt/geloescht.' );
	}
	if ( 'neu' !== ( FlzpuTestState::$options['flzpu_legacy_setting'] ?? null ) ) {
		throw new RuntimeException( 'Vorhandener Zielwert darf nicht ueberschrieben werden.' );
	}
	$roles = FlzpuTestState::$options['wp_user_roles'];
	if ( ! isset( $roles['flzpu_editor'] ) || isset( $roles['flz_pu_editor'] ) || ! isset( $roles['administrator']['capabilities']['flzpu'] ) || isset( $roles['administrator']['capabilities']['flz_pu'] ) ) {
		throw new RuntimeException( 'Rolle/Capability wurden nicht korrekt umbenannt.' );
	}
	$cron = FlzpuTestState::$options['cron'];
	if ( ! isset( $cron[123]['flzpu_hourly_unconfirmed_release'] ) || isset( $cron[123]['flz_pu_hourly_unconfirmed_release'] ) ) {
		throw new RuntimeException( 'Der Cron-Hook wurde nicht umbenannt.' );
	}
	$meta = (array) $db->rows['wp_usermeta'][9];
	$caps = unserialize( $meta['meta_value'] );
	if ( ! is_array( $caps ) || ! isset( $caps['flzpu_editor'] ) || isset( $caps['flz_pu_editor'] ) ) {
		throw new RuntimeException( 'Die Usermeta-Capabilities wurden nicht umbenannt.' );
	}
	// record_uuid ohne Index wird ergänzt.
	if ( ! in_array( 'record_uuid', $db->indexes['wp_flzpu_participants'] ?? array(), true ) ) {
		throw new RuntimeException( 'Der record_uuid-Index wird nicht ergänzt.' );
	}

	// 4) Deny: unvollständiges Legacy-Schema (Version < 2.0.0, participants ohne schools) bricht ab.
	reset_state();
	$db = fresh_db();
	FlzpuTestState::$options['flzpu_db_version'] = '1.9.0';
	$db->tables = array( 'wp_flzpuparticipants' ); // schools/settings fehlen
	try {
		FlzpuSchemaMigrator::maybe_upgrade();
		throw new RuntimeException( 'Ein unvollständiges Legacy-Schema wurde nicht abgewiesen.' );
	} catch ( RuntimeException $error ) {
		if ( ! str_contains( $error->getMessage(), 'unvollständig' ) ) {
			throw $error;
		}
	}
	if ( FLZPU_DB_VERSION === ( FlzpuTestState::$options['flzpu_db_version'] ?? '' ) ) {
		throw new RuntimeException( 'Die Version darf nach abgebrochener Migration nicht aktualisiert werden.' );
	}

	// 5) Deny: Legacy- und Zieltabelle enthalten beide Daten -> keine Zusammenführung.
	reset_state();
	$db = fresh_db();
	FlzpuTestState::$options['flzpu_db_version'] = '1.9.0';
	$db->tables = array( 'wp_flzpuparticipants', 'wp_flzpuschools', 'wp_flzpusettings', 'wp_flzpu_participants' );
	$db->rows = array(
		'wp_flzpuparticipants' => array( 1 => array( 'name' => 'Alt' ) ),
		'wp_flzpu_participants' => array( 1 => array( 'name' => 'Neu' ) ),
	);
	try {
		FlzpuSchemaMigrator::maybe_upgrade();
		throw new RuntimeException( 'Die doppelte Belegung von Legacy- und Zieltabelle wurde nicht abgewiesen.' );
	} catch ( RuntimeException $error ) {
		if ( ! str_contains( $error->getMessage(), 'nicht eindeutig' ) ) {
			throw $error;
		}
	}

	// 6) Reaktivierung nach Upgrade (Review-Befund): Die DB-Version steht nur
	//    unter dem Legacy-Namen flz_pu_db_version und ist bereits aktuell.
	//    Retained Legacy-Tabellen und befuellte aktuelle Tabellen duerfen keinen
	//    erneuten Legacy-Migrationslauf ausloesen (kein uncaught exception beim Laden).
	reset_state();
	$db = fresh_db();
	FlzpuTestState::$options = array( 'flz_pu_db_version' => FLZPU_DB_VERSION );
	$db->tables = array( 'wp_flzpuparticipants', 'wp_flzpuschools', 'wp_flzpusettings', 'wp_flzpu_participants' );
	$db->rows = array(
		'wp_flzpuparticipants' => array( 1 => array( 'name' => 'Alt' ) ),
		'wp_flzpu_participants' => array( 1 => array( 'name' => 'Neu' ) ),
	);
	FlzpuSchemaMigrator::maybe_upgrade();
	if ( array() !== FlzpuTestState::$created_tables ) {
		throw new RuntimeException( 'Bei nur legacy-gespeicherter aktueller Version darf keine Tabelle erneut angelegt werden.' );
	}
	if ( count( $db->queries ) !== 0 ) {
		throw new RuntimeException( 'Bei nur legacy-gespeicherter aktueller Version darf keine Migration erneut laufen.' );
	}

	// 7) Upgrade mit Legacy-Versionoption unter dem alten Namen: Die Version muss
	//    vor dem Rename aus der Legacy-Option gelesen werden, damit die Gates
	//    (hier: < 2.0.0) nicht gegen '0' ausgewertet werden.
	reset_state();
	$db = fresh_db();
	FlzpuTestState::$options = array(
		'flz_pu_db_version' => '2.3.0',
		'flz_pu_legacy_setting' => 'alt',
	);
	$db->tables = array( 'wp_flz_pu_schools', 'wp_flz_pu_participants', 'wp_flz_pu_settings', 'wp_flzpuparticipants', 'wp_flzpu_participants' );
	$db->rows = array(
		'wp_flzpuparticipants' => array( 1 => array( 'name' => 'Alt' ) ),
		'wp_flzpu_participants' => array( 1 => array( 'name' => 'Neu' ) ),
	);
	FlzpuSchemaMigrator::maybe_upgrade();
	if ( FLZPU_DB_VERSION !== ( FlzpuTestState::$options['flzpu_db_version'] ?? null ) ) {
		throw new RuntimeException( 'Die DB-Version wird nach dem Upgrade nicht unter dem neuen Namen gesetzt.' );
	}
	if ( isset( FlzpuTestState::$options['flz_pu_db_version'] ) || isset( FlzpuTestState::$options['flz_pu_legacy_setting'] ) ) {
		throw new RuntimeException( 'Legacy-Optionen werden nicht umbenannt/geloescht.' );
	}
	foreach ( $db->queries as $sql ) {
		if ( str_starts_with( $sql, 'INSERT INTO' ) ) {
			throw new RuntimeException( 'Die Legacy-Tabellenmigration (< 2.0.0) wurde trotz Version 2.3.0 erneut ausgefuehrt.' );
		}
	}

	echo "OK: flz_probeunterricht schema migrator execution smoke test\n";
}
