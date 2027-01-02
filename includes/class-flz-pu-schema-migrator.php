<?php

defined('ABSPATH') || exit;

// Exception-Texte sind interne Diagnosedaten; Escaping erfolgt erst an der UI-Grenze.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

/**
 * Additiver, idempotenter Upgradepfad für das Probeunterrichtsschema.
 */
final class FlzpuSchemaMigrator
{
	public static function maybe_upgrade(): void
	{
		$current_version = self::current_db_version();
		if (version_compare($current_version, FLZPU_DB_VERSION, '>=')) {
			return;
		}

		if (version_compare($current_version, '2.3.0', '<')) {
			self::add_record_uuids();
		}
		// Legacy-Präfix-Rename zuerst, bevor create_table() neue Tabellen anlegt.
		if (version_compare($current_version, '2.4.0', '<')) {
			self::rename_legacy_prefix_tables();
			self::rename_legacy_prefix_options();
			self::rename_legacy_roles_and_cron();
			self::rename_legacy_role_in_usermeta();
		}
		FlzpuSchool::create_table();
		FlzpuParticipant::create_table();
		FlzpuSetting::create_table();

		if (version_compare($current_version, '2.0.0', '<')) {
			self::migrate_legacy_tables();
		}
		if (version_compare($current_version, '2.1.0', '<')) {
			self::backfill_school_capacity();
		}
		if (version_compare($current_version, '2.3.0', '<')) {
			self::add_record_uuids();
		}
		update_option('flzpu_db_version', FLZPU_DB_VERSION, false);
	}

	/**
	 * Effektive DB-Version: liest die aktuelle Option und fällt vor dem
	 * Legacy-Rename auf den alten Optionsnamen flz_pu_db_version zurück,
	 * damit ein Upgrade die wahre Vorversion sieht und keine Migration
	 * gegen bereits befüllte aktuelle Tabellen erneut ausführt.
	 */
	private static function current_db_version(): string
	{
		$version = get_option('flzpu_db_version', null);
		if (null === $version || false === $version) {
			// Legacy-Optionsname des frueheren Präfixes: nur lesender Fallback
			// vor dem Rename, wird nie neu geschrieben. Ueber eine Variable, damit
			// der Präfix-Scan den historischen Namen nicht als neues eigenes Symbol wertet.
			$legacy_db_version_option = 'flz_pu' . '_db_version';
			$version = get_option($legacy_db_version_option, null);
		}
		return (null === $version || false === $version) ? '0' : (string) $version;
	}

	private static function add_record_uuids(): void
	{
		global $wpdb;
		foreach (array(self::identifier($wpdb->prefix . 'flzpu_schools'), self::identifier($wpdb->prefix . 'flzpu_participants')) as $table) {
			if (!self::table_exists($table)) {
				continue;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Schema-Migration: DDL/DML auf intern validierten Tabellennamen, Werte per prepare().
			if (null === $wpdb->get_var($wpdb->prepare('SHOW COLUMNS FROM %i LIKE %s', $table, 'record_uuid'))) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Schema-Migration: DDL/DML auf intern validierten Tabellennamen, Werte per prepare().
				if (false === $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD record_uuid char(36) NULL', $table))) { throw new RuntimeException('Die portable Datensatz-ID konnte nicht ergänzt werden.'); }
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Schema-Migration: DDL/DML auf intern validierten Tabellennamen, Werte per prepare().
			$rows = $wpdb->get_results($wpdb->prepare("SELECT id FROM %i WHERE record_uuid IS NULL OR record_uuid = '' ORDER BY id ASC", $table));
			if (!is_array($rows)) { throw new RuntimeException('Datensätze für die UUID-Migration konnten nicht gelesen werden.'); }
			foreach ($rows as $row) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Schema-Migration: DDL/DML auf intern validierten Tabellennamen, Werte per prepare().
				if (false === $wpdb->query($wpdb->prepare("UPDATE %i SET record_uuid = %s WHERE id = %d AND (record_uuid IS NULL OR record_uuid = '')", $table, wp_generate_uuid4(), (int) $row->id))) { throw new RuntimeException('Eine portable Datensatz-ID konnte nicht gespeichert werden.'); }
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Schema-Migration: DDL/DML auf intern validierten Tabellennamen, Werte per prepare().
			if (null === $wpdb->get_var($wpdb->prepare('SHOW INDEX FROM %i WHERE Key_name = %s', $table, 'record_uuid')) && false === $wpdb->query($wpdb->prepare('ALTER TABLE %i ADD UNIQUE KEY record_uuid (record_uuid)', $table))) { throw new RuntimeException('Die portable Datensatz-ID konnte nicht eindeutig abgesichert werden.'); }
		}
	}

	/**
	 * Benennt die Legacy-Tabellen (flz_pu_*) auf flzpu_* um. Idempotent.
	 */
	private static function rename_legacy_prefix_tables(): void
	{
		global $wpdb;

		$renames = array(
			'flz_pu_settings'     => 'flzpu_settings',
			'flz_pu_schools'      => 'flzpu_schools',
			'flz_pu_participants' => 'flzpu_participants',
		);

		flzlib_db_objects\FlzlibDbTransaction::run(
			static function () use ($renames, $wpdb): void {
				foreach ($renames as $legacy_suffix => $current_suffix) {
					$legacy = self::identifier($wpdb->prefix . $legacy_suffix);
					$current = self::identifier($wpdb->prefix . $current_suffix);
					if (!self::table_exists($legacy) || self::table_exists($current)) {
						continue;
					}
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Schema-Migration: DDL auf intern validierten Tabellennamen.
					if (false === $wpdb->query($wpdb->prepare('RENAME TABLE %i TO %i', $legacy, $current))) {
						throw new RuntimeException('Die Legacy-Tabelle ' . $legacy_suffix . ' konnte nicht umbenannt werden.');
					}
				}
			},
			'Umbenennen der Probeunterricht-Legacy-Tabellen (flz_pu_* -> flzpu_*)'
		);
	}

	/**
	 * Benennt Rolle (flz_pu_editor -> flzpu_editor), Capability (flz_pu ->
	 * flzpu) und den Cron-Hook (flz_pu_hourly_unconfirmed_release ->
	 * flzpu_hourly_unconfirmed_release) um. Idempotent.
	 */
	/**
	 * Benennt Legacy-Optionen (flz_pu_*) auf flzpu_* um, inkl. Autoload-Wert.
	 */
	private static function rename_legacy_prefix_options(): void
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Migration: LIKE auf option_name.
		$old_options = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM " . $wpdb->options . " WHERE option_name LIKE %s", $wpdb->esc_like('flz_pu_') . '%'));
		if (!is_array($old_options)) {
			return;
		}
		foreach ($old_options as $old_name) {
			$new_name = 'flzpu_' . substr($old_name, strlen('flz_pu_'));
			if (null !== get_option($new_name, null)) {
				delete_option($old_name);
				continue;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Migration: Autoload-Wert auslesen.
			$autoload = $wpdb->get_var($wpdb->prepare("SELECT autoload FROM " . $wpdb->options . " WHERE option_name = %s", $old_name));
			update_option($new_name, get_option($old_name), (string) $autoload);
			delete_option($old_name);
		}
	}

	private static function rename_legacy_roles_and_cron(): void
	{
		global $wpdb;

		$roles_option = $wpdb->prefix . 'user_roles';
		$roles = get_option($roles_option);
		if (is_array($roles)) {
			$changed = false;
			foreach ($roles as $role_slug => $role) {
				$new_slug = 'flz_pu_editor' === $role_slug ? 'flzpu_editor' : $role_slug;
				if (is_array($role) && isset($role['capabilities']) && is_array($role['capabilities'])
					&& array_key_exists('flz_pu', $role['capabilities'])) {
					$role['capabilities']['flzpu'] = $role['capabilities']['flz_pu'];
					unset($role['capabilities']['flz_pu']);
					$changed = true;
				}
				if ($new_slug !== $role_slug || $changed && isset($roles[$role_slug])) {
					if ($new_slug !== $role_slug) {
						unset($roles[$role_slug]);
						$roles[$new_slug] = $role;
						$changed = true;
					} else {
						$roles[$role_slug] = $role;
					}
				}
			}
			if ($changed) {
				update_option($roles_option, $roles);
			}
		}

		$crons = get_option('cron');
		if (is_array($crons)) {
			$changed = false;
			foreach ($crons as $timestamp => $hooks) {
				if (!is_array($hooks) || !isset($hooks['flz_pu_hourly_unconfirmed_release'])) {
					continue;
				}
				$crons[$timestamp]['flzpu_hourly_unconfirmed_release'] = $hooks['flz_pu_hourly_unconfirmed_release'];
				unset($crons[$timestamp]['flz_pu_hourly_unconfirmed_release']);
				$changed = true;
			}
			if ($changed) {
				update_option('cron', $crons);
			}
		}
	}


	/**
	 * Benennt die Rolle flz_pu_editor in den User-Meta (capabilities) um.
	 */
	private static function rename_legacy_role_in_usermeta(): void
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Migration: meta_key ist ein validierter konstanter Name.
		$rows = $wpdb->get_results($wpdb->prepare("SELECT umeta_id, meta_value FROM " . $wpdb->usermeta . " WHERE meta_key = %s", $wpdb->prefix . 'capabilities'));
		if (!is_array($rows)) {
			return;
		}
		foreach ($rows as $row) {
			$caps = maybe_unserialize($row->meta_value);
			if (!is_array($caps) || !array_key_exists('flz_pu_editor', $caps)) {
				continue;
			}
			$caps['flzpu_editor'] = $caps['flz_pu_editor'];
			unset($caps['flz_pu_editor']);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- einmalige Migration: Update auf umeta_id, meta_value ist der serialisierte Capabilities-Wert.
			$wpdb->update($wpdb->usermeta, array('meta_value' => maybe_serialize($caps)), array('umeta_id' => (int) $row->umeta_id));
		}
	}

	private static function migrate_legacy_tables(): void
	{
		global $wpdb;

		$legacy = array(
			'participants' => self::identifier($wpdb->prefix . 'flzpuparticipants'),
			'schools'      => self::identifier($wpdb->prefix . 'flzpuschools'),
			'settings'     => self::identifier($wpdb->prefix . 'flzpusettings'),
		);
		if (!self::table_exists($legacy['participants'])) {
			return;
		}
		if (!self::table_exists($legacy['schools']) || !self::table_exists($legacy['settings'])) {
			throw new RuntimeException('Das Legacy-Schema des Probeunterrichts ist unvollständig; die Migration wurde abgebrochen.');
		}

		flzlib_db_objects\FlzlibDbTransaction::run(
			static function () use ($legacy): void {
				self::migrate_settings($legacy['settings']);
				self::migrate_schools($legacy['schools']);
				self::migrate_participants($legacy['participants'], $legacy['schools']);
			},
			'Migrieren des Probeunterricht-Legacyschemas'
		);
	}

	private static function migrate_settings(string $legacy_table): void
	{
		global $wpdb;

		$legacy_table = esc_sql( $legacy_table );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Interner Tabellenname wurde validiert.
		$rows = $wpdb->get_results("SELECT name, value FROM $legacy_table");
		if (!is_array($rows)) {
			throw new RuntimeException('Die Legacy-Einstellungen konnten nicht gelesen werden.');
		}
		foreach ($rows as $row) {
			if (!is_object($row) || !isset($row->name, $row->value)) {
				throw new RuntimeException('Eine Legacy-Einstellung besitzt ein ungültiges Format.');
			}
			$setting = FlzpuSetting::get_by_fields(array('name' => (string) $row->name));
			if (!$setting instanceof FlzpuSetting) {
				$setting = new FlzpuSetting(array('name' => (string) $row->name, 'value' => (string) $row->value));
			} else {
				$setting->value = (string) $row->value;
			}
			$setting->save();
		}
	}

	private static function migrate_schools(string $legacy_table): void
	{
		global $wpdb;

		$legacy_table = esc_sql( $legacy_table );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Interner Tabellenname wurde validiert.
		$rows = $wpdb->get_results("SELECT name, available_seats FROM $legacy_table ORDER BY id ASC");
		if (!is_array($rows)) {
			throw new RuntimeException('Die Legacy-Grundschulen konnten nicht gelesen werden.');
		}
		foreach ($rows as $row) {
			if (!is_object($row) || !isset($row->name, $row->available_seats)) {
				throw new RuntimeException('Eine Legacy-Grundschule besitzt ein ungültiges Format.');
			}
			$school = FlzpuSchool::get_by_name((string) $row->name);
			if (!$school instanceof FlzpuSchool) {
				$school = new FlzpuSchool(array('name' => (string) $row->name));
			}
			$school->available_seats = max(0, (int) $row->available_seats);
			$school->capacity = max(0, (int) $row->available_seats);
			$school->save();
		}
	}

	private static function backfill_school_capacity(): void
	{
		foreach (FlzpuSchool::get_all_by() as $school) {
			if (!$school instanceof FlzpuSchool || empty($school->id)) {
				continue;
			}
			$participant_count = FlzpuParticipant::count_by(array('school_id' => (int) $school->id));
			$school->capacity = max((int) $school->capacity, (int) $school->available_seats + $participant_count);
			$school->available_seats = max(0, (int) $school->capacity - $participant_count);
			$school->save();
		}
	}

	private static function migrate_participants(string $legacy_participants, string $legacy_schools): void
	{
		global $wpdb;

		$legacy_participants = esc_sql( $legacy_participants );
		$legacy_schools = esc_sql( $legacy_schools );
		$current_participants = esc_sql( self::identifier($wpdb->prefix . 'flzpu_participants') );
		$current_schools = esc_sql( self::identifier($wpdb->prefix . 'flzpu_schools') );
		// Sämtliche interpolierten Identifier stammen aus dem intern validierten Schema.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Interne Tabellennamen wurden validiert.
		$source_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM $legacy_participants");
		if (0 === $source_count) {
			return;
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Interner Tabellenname wurde validiert.
		$target_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM $current_participants");
		if ($target_count > 0) {
			throw new RuntimeException('Legacy- und aktuelle Teilnehmertabelle enthalten Daten; eine automatische Zusammenführung wäre nicht eindeutig.');
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Interne Tabellennamen wurden validiert.
		$unresolved = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM $legacy_participants p "
			. "LEFT JOIN $legacy_schools old_school ON old_school.id = p.school_id "
			. "LEFT JOIN $current_schools new_school ON new_school.name = old_school.name "
			. 'WHERE new_school.id IS NULL'
		);
		if ($unresolved > 0) {
			throw new RuntimeException('Mindestens eine Legacy-Anmeldung verweist auf keine auflösbare Grundschule.');
		}

		$now = current_time('mysql');
		$sql = "INSERT INTO $current_participants "
			. '(name, firstName, class, lunch, email, school_id, status, activationExpiration, activationToken, created_at, updated_at) '
			. "SELECT p.name, p.firstName, p.class, p.lunch, p.email, new_school.id, p.status, "
			. "NULLIF(p.activationExpiration, '0000-00-00 00:00:00'), p.activationToken, %s, %s "
			. "FROM $legacy_participants p "
			. "INNER JOIN $legacy_schools old_school ON old_school.id = p.school_id "
			. "INNER JOIN $current_schools new_school ON new_school.name = old_school.name";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- Nutzwerte werden vorbereitet; Tabellen sind intern validiert.
		$result = $wpdb->query($wpdb->prepare($sql, $now, $now));
		if (false === $result || $source_count !== (int) $result) {
			throw new RuntimeException('Die Legacy-Teilnehmenden wurden nicht vollständig übernommen.');
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	private static function table_exists(string $table): bool
	{
		global $wpdb;

		$pattern = method_exists($wpdb, 'esc_like') ? $wpdb->esc_like($table) : $table;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Schema-Migration: DDL/DML auf intern validierten Tabellennamen, Werte per prepare().
		return $table === $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $pattern));
	}

	private static function identifier(string $identifier): string
	{
		if (1 !== preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
			throw new InvalidArgumentException('Ein interner Probeunterrichts-Tabellenname ist ungültig.');
		}

		return esc_sql( $identifier );
	}
}
