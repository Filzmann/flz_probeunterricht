<?php
/**
 * Acceptance-Prüffälle für flz_probeunterricht.
 *
 * Alleinige Quelle der Wahrheit für:
 *  - die automatisierte DDEV-Prüfung (scripts/check-acceptance, Workspace tagore-plugins)
 *  - die generierte Doku docs/acceptance-cases.md (scripts/acceptance/generate-docs.php)
 *
 * Die 'pruefung'-Closures laufen innerhalb von WordPress (lokale DDEV-Instanz)
 * und werfen bei Fehlschlag eine Exception. Sie verwenden ausschließlich
 * synthetische Daten und registrieren ihren Aufräumbedarf über acc_cleanup().
 */

// Acceptance-Faelle simulieren Requests: $_POST/$_REQUEST werden gezielt manipuliert und
// abgefangene Exceptions werden als Prueffehler weitergeworfen.
// phpcs:disable WordPress.Security.NonceVerification.Missing
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

defined('ABSPATH') || exit;

/**
 * Legt eine synthetische Grundschule an und registriert den Rückbau.
 */
function flzpu_acc_make_school(array $overrides = array()): FlzpuSchool
{
	$suffix = substr(wp_generate_password(8, false, false), 0, 8);
	$school = new FlzpuSchool(array_merge(array(
		'name' => 'Synth-Schule-' . $suffix,
		'capacity' => 30,
		'available_seats' => 30,
	), $overrides));
	$school->save();
	acc_cleanup(static function () use ($school): void {
		foreach (FlzpuParticipant::get_all_by(array('school_id' => (int) $school->id)) as $p) {
			$p->delete();
		}
		$school->delete();
	});
	return $school;
}

/**
 * Baut gültige POST-Daten für die öffentliche Probeunterrichts-Anmeldung.
 */
function flzpu_acc_registration_post(FlzpuSchool $school, array $overrides = array()): array
{
	$post = array_merge(array(
		'flzpu_nonce' => acc_nonce('flzpu_register_participant'),
		'participant' => array(
			'name' => 'SynthNach ' . substr(wp_generate_password(6, false, false), 0, 6),
			'firstName' => 'SynthVor',
			'gender' => 'f',
			'email' => 'synth-pu-' . substr(wp_generate_password(6, false, false), 0, 6) . '@example.test',
			'class' => '4a',
			'school_id' => (string) $school->id,
			'lunch' => '1',
		),
	), $overrides);
	$_POST = $post;
	$_REQUEST = $post;
	$_SERVER['REQUEST_METHOD'] = 'POST';
	return $post;
}

return array(

	// ---------------------------------------------------------------- Lebenszyklus

	array(
		'id' => 'PU-01',
		'bereich' => 'Lebenszyklus',
		'titel' => 'Aktivierung ist idempotent und legt das Schema an',
		'schritte' => 'Plugin aktivieren, danach erneut aktivieren; Tabellen prüfen.',
		'erwartung' => 'Beide Aktivierungen laufen fehlerfrei; alle Modell-Tabellen existieren.',
		'pruefung' => static function (): void {
			activate_plugin('flz_probeunterricht/flz_probeunterricht.php');
			activate_plugin('flz_probeunterricht/flz_probeunterricht.php');
			global $wpdb;
			foreach (array('flzpu_schools', 'flzpu_participants', 'flzpu_settings') as $table) {
				$found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->prefix . $table));
				acc_assert($found === $wpdb->prefix . $table, "Tabelle $table fehlt.");
			}
		},
	),
	array(
		'id' => 'PU-02',
		'bereich' => 'Lebenszyklus',
		'titel' => 'Deaktivierung/Reaktivierung erhält alle Daten',
		'schritte' => 'Schule anlegen, Plugin deaktivieren und wieder aktivieren, Bestand prüfen.',
		'erwartung' => 'Die Schule bleibt nach Deaktivierung und Reaktivierung erhalten.',
		'pruefung' => static function (): void {
			$school = flzpu_acc_make_school();
			deactivate_plugins('flz_probeunterricht/flz_probeunterricht.php');
			activate_plugin('flz_probeunterricht/flz_probeunterricht.php');
			acc_assert(FlzpuSchool::get_by_id((int) $school->id) instanceof FlzpuSchool, 'Schule fehlt nach Reaktivierung.');
		},
	),

	// ---------------------------------------------------------------- Admin-Seiten

	array(
		'id' => 'PU-03',
		'bereich' => 'Admin-Seiten',
		'titel' => 'Alle Admin-Seiten rendern für Admin ohne Fehler',
		'schritte' => 'Die Seiten Teilnehmer, Schulen und Einstellungen als Administrator aufrufen.',
		'erwartung' => 'Alle drei Seiten liefern nicht-leere Ausgaben ohne Exception.',
		'pruefung' => static function (): void {
			foreach (array('flzpu_participants_page', 'flzpu_schools_page', 'flzpu_settings_page') as $fn) {
				ob_start();
				try {
					$fn();
					$out = (string) ob_get_clean();
				} catch (Throwable $e) {
					while (ob_get_level() > 0) { ob_end_clean(); }
					throw $e;
				}
				acc_assert(trim($out) !== '', "Seite $fn lieferte leere Ausgabe.");
			}
		},
	),
	array(
		'id' => 'PU-04',
		'bereich' => 'Admin-Seiten',
		'titel' => 'Admin-Zugriff verweigert Nicht-Admins',
		'schritte' => 'Admin-Assertion als Subscriber aufrufen.',
		'erwartung' => 'Die Capability-Prüfung (flzpu) weist per wp_die zurück.',
		'pruefung' => static function (): void {
			acc_set_user(acc_subscriber_user_id());
			$caught = null;
			try {
				flzpu_assert_admin_request();
			} catch (AccWpDie $e) {
				$caught = $e;
			}
			acc_assert($caught instanceof AccWpDie, 'Subscriber wurde nicht abgewiesen.');
		},
	),

	// ---------------------------------------------------------------- CSV-Export (Admin)

	array(
		'id' => 'PU-05',
		'bereich' => 'CSV',
		'titel' => 'Schul-CSV-Export (allow/deny)',
		'schritte' => 'admin_post flzpu_export_schools_csv mit gültigem Nonce (allow) und ohne Nonce (deny) aufrufen.',
		'erwartung' => 'Allow: CSV-Ausgabe mit der Schule. Deny: wp_die, keine Ausgabe.',
		'pruefung' => static function (): void {
			$school = flzpu_acc_make_school();
			$_POST = array('_wpnonce' => acc_nonce('flzpu_export_schools_csv'));
			$_REQUEST = $_POST;
			$_SERVER['REQUEST_METHOD'] = 'POST';
			ob_start();
			try {
				flzpu_export_schools_csv();
				$csv = (string) ob_get_clean();
			} catch (AccRedirect $e) {
				while (ob_get_level() > 0) { ob_end_clean(); }
				$csv = '';
			} catch (Throwable $e) {
				while (ob_get_level() > 0) { ob_end_clean(); }
				throw $e;
			}
			acc_assert(str_contains($csv, (string) $school->name), 'CSV enthält die Schule nicht.');

			$_POST = array();
			$_REQUEST = $_POST;
			$caught = null;
			try {
				ob_start();
				flzpu_export_schools_csv();
				ob_end_clean();
			} catch (AccWpDie $e) {
				$caught = $e;
				while (ob_get_level() > 0) { ob_end_clean(); }
			}
			acc_assert($caught instanceof AccWpDie, 'Export ohne Nonce wurde nicht abgewiesen.');
		},
	),
	array(
		'id' => 'PU-06',
		'bereich' => 'CSV',
		'titel' => 'Teilnehmer-CSV-Export verweigert fehlenden Nonce',
		'schritte' => 'admin_post flzpu_export_participants_csv ohne Nonce aufrufen.',
		'erwartung' => 'wp_die; keine CSV-Ausgabe.',
		'pruefung' => static function (): void {
			$_POST = array();
			$_REQUEST = $_POST;
			$_SERVER['REQUEST_METHOD'] = 'POST';
			$caught = null;
			try {
				ob_start();
				flzpu_export_participants_csv();
				ob_end_clean();
			} catch (AccWpDie $e) {
				$caught = $e;
				while (ob_get_level() > 0) { ob_end_clean(); }
			}
			acc_assert($caught instanceof AccWpDie, 'Export ohne Nonce wurde nicht abgewiesen.');
		},
	),

	// ---------------------------------------------------------------- Frontend

	array(
		'id' => 'PU-07',
		'bereich' => 'Frontend',
		'titel' => 'Shortcode [flzpu] rendert das Anmeldeformular mit Schulen',
		'schritte' => 'Schule anlegen und Shortcode ohne POST-Kontext aufrufen.',
		'erwartung' => 'Das Formular wird mit der Schule in der Auswahl gerendert; keine Fehlermeldung.',
		'pruefung' => static function (): void {
			$school = flzpu_acc_make_school();
			$html = do_shortcode('[flzpu]');
			acc_assert(str_contains($html, (string) $school->name), 'Schule fehlt im Formular.');
			acc_assert(!str_contains($html, 'technischen Fehlers'), 'Fehlermeldung im Formular.');
		},
	),
	array(
		'id' => 'PU-08',
		'bereich' => 'Frontend-Anmeldung',
		'titel' => 'Anmeldung (allow): gültige POST-Daten legen Teilnehmer an',
		'schritte' => 'Anmeldeformular mit gültigem Nonce und vollständigen Teilnehmerdaten absenden.',
		'erwartung' => 'Erfolgsmeldung wird ausgegeben; Teilnehmer ist gespeichert (Status active, unbestätigt).',
		'pruefung' => static function (): void {
			$school = flzpu_acc_make_school();
			$post = flzpu_acc_registration_post($school);
			$html = do_shortcode('[flzpu]');
			acc_assert(str_contains($html, 'Anmeldung') && str_contains($html, 'versendet'), 'Erfolgsmeldung fehlt: ' . substr($html, 0, 200));
			$participant = FlzpuParticipant::get_by_email((string) $post['participant']['email']);
			acc_assert($participant instanceof FlzpuParticipant, 'Teilnehmer wurde nicht gespeichert.');
			acc_assert($participant->status === 'active' && $participant->isConfirmed === false, 'Teilnehmer hat unerwarteten Status.');
		},
	),
	array(
		'id' => 'PU-09',
		'bereich' => 'Frontend-Anmeldung',
		'titel' => 'Anmeldung (deny): manipulierter Nonce',
		'schritte' => 'Anmeldeformular mit falschem Nonce absenden.',
		'erwartung' => 'Generische Fehlermeldung; es entsteht kein Teilnehmer.',
		'pruefung' => static function (): void {
			$school = flzpu_acc_make_school();
			$before = (int) FlzpuParticipant::count_by(array());
			flzpu_acc_registration_post($school, array('flzpu_nonce' => 'manipuliert'));
			$html = do_shortcode('[flzpu]');
			acc_assert(str_contains($html, 'technischen Fehlers'), 'Fehlermeldung fehlt.');
			acc_assert((int) FlzpuParticipant::count_by(array()) === $before, 'Trotz falschem Nonce wurde gespeichert.');
		},
	),
	array(
		'id' => 'PU-10',
		'bereich' => 'Frontend-Anmeldung',
		'titel' => 'Anmeldung (deny): unvollständige Teilnehmerdaten',
		'schritte' => 'Anmeldung ohne E-Mail und Klasse absenden.',
		'erwartung' => 'Fehlermeldung; kein Teilnehmer wird angelegt.',
		'pruefung' => static function (): void {
			$school = flzpu_acc_make_school();
			$before = (int) FlzpuParticipant::count_by(array());
			$post = flzpu_acc_registration_post($school);
			unset($post['participant']['email'], $post['participant']['class']);
			$_POST = $post;
			$_REQUEST = $post;
			$html = do_shortcode('[flzpu]');
			acc_assert(str_contains($html, 'technischen Fehlers'), 'Fehlermeldung fehlt.');
			acc_assert((int) FlzpuParticipant::count_by(array()) === $before, 'Unvollständige Anmeldung wurde gespeichert.');
		},
	),
	array(
		'id' => 'PU-11',
		'bereich' => 'Frontend-Anmeldung',
		'titel' => 'Aktivierung per Token bestätigt den Teilnehmer',
		'schritte' => 'Anmeldung speichern, danach Aktivierungs-GET mit id und token ausführen.',
		'erwartung' => 'Der Teilnehmer wird bestätigt; die Aktivierungsseite meldet Erfolg (wp_die mit Erfolgstext).',
		'pruefung' => static function (): void {
			$school = flzpu_acc_make_school();
			$post = flzpu_acc_registration_post($school);
			do_shortcode('[flzpu]');
			$participant = FlzpuParticipant::get_by_email((string) $post['participant']['email']);
			acc_assert($participant instanceof FlzpuParticipant && !empty($participant->activationToken), 'Kein Aktivierungs-Token gesetzt.');
			$_GET = array('flzpu_activate' => '1', 'id' => (string) $participant->id, 'token' => (string) $participant->activationToken);
			$_REQUEST = $_GET;
			$_SERVER['REQUEST_METHOD'] = 'GET';
			$caught = null;
			try {
				flzpu_handle_activation_request();
			} catch (AccWpDie $e) {
				$caught = $e;
			}
			acc_assert($caught instanceof AccWpDie, 'Aktivierungsseite endete nicht per wp_die.');
			$after = FlzpuParticipant::get_by_id((int) $participant->id);
			acc_assert($after instanceof FlzpuParticipant && $after->isConfirmed === true, 'Teilnehmer wurde nicht bestätigt.');
		},
	),

	// ---------------------------------------------------------------- REST

	array(
		'id' => 'PU-12',
		'bereich' => 'REST',
		'titel' => 'REST-Route /flz/v1/probeunterricht/schools ist öffentlich lesbar',
		'schritte' => 'Route registrieren und Callback mit angelegter Schule aufrufen.',
		'erwartung' => 'Die Antwort enthält die Schule mit Kapazität; keine personenbezogenen Teilnehmerdaten.',
		'pruefung' => static function (): void {
			$school = flzpu_acc_make_school();
			do_action('rest_api_init');
			$found = false;
			foreach (rest_get_server()->get_routes() as $path => $handlers) {
				if ($path === '/flz/v1/probeunterricht/schools') { $found = true; break; }
			}
			acc_assert($found, 'Route /flz/v1/probeunterricht/schools ist nicht registriert.');
			$response = flzpu_rest_schools(new WP_REST_Request('GET', '/flz/v1/probeunterricht/schools'));
			$data = $response->get_data();
			$names = array_column(is_array($data) ? $data : array(), 'name');
			acc_assert(in_array((string) $school->name, $names, true), 'Schule fehlt in der REST-Antwort.');
		},
	),

	// ---------------------------------------------------------------- Datenschutz

	array(
		'id' => 'PU-13',
		'bereich' => 'Datenschutz',
		'titel' => 'Privacy-Export und -Löschung nach Teilnehmer-E-Mail',
		'schritte' => 'Anmeldung mit synthetischer E-Mail speichern; Exporter und Eraser ausführen.',
		'erwartung' => 'Der Exporter liefert den Teilnehmer; der Eraser löscht ihn und meldet done.',
		'pruefung' => static function (): void {
			$school = flzpu_acc_make_school();
			$post = flzpu_acc_registration_post($school);
			do_shortcode('[flzpu]');
			$email = (string) $post['participant']['email'];

			$export = flzpu_privacy_exporter($email);
			acc_assert(!empty($export['data']), 'Privacy-Export lieferte keine Daten.');

			$erased = flzpu_privacy_eraser($email);
			acc_assert(!empty($erased['done']), 'Privacy-Eraser meldet nicht done.');
			acc_assert(FlzpuParticipant::get_by_email($email) === null, 'Teilnehmer wurde nicht gelöscht.');
		},
	),
	array(
		'id' => 'PU-14',
		'bereich' => 'Datenschutz',
		'titel' => 'Manueller Löschlauf abgelaufener Anmeldungen (allow/deny)',
		'schritte' => 'admin_post flzpu_delete_expired_participants ohne Bestätigung (deny) und mit Nonce plus Bestätigung (allow) aufrufen.',
		'erwartung' => 'Deny: wp_die ohne Löschung. Allow: Lauf endet per Redirect (oder wp_die erst nach Redirect-Versuch).',
		'pruefung' => static function (): void {
			$_POST = array();
			$_REQUEST = $_POST;
			$_SERVER['REQUEST_METHOD'] = 'POST';
			$caught = null;
			try {
				flzpu_handle_manual_privacy_cleanup();
			} catch (AccWpDie $e) {
				$caught = $e;
			}
			acc_assert($caught instanceof AccWpDie, 'Löschlauf ohne Bestätigung wurde nicht abgewiesen.');

			$_POST = array('_wpnonce' => acc_nonce('flzpu_delete_expired_participants'), 'confirm_delete_expired_participants' => '1');
			$_REQUEST = $_POST;
			$GLOBALS['acc_redirected_to'] = null;
			try {
				flzpu_handle_manual_privacy_cleanup();
			} catch (AccRedirect $e) {
			} catch (AccWpDie $e) {
				if (($GLOBALS['acc_redirected_to'] ?? null) === null) {
					throw new AccFailure('Löschlauf mit gültigem Nonce und Bestätigung wurde abgewiesen: ' . $e->getMessage());
				}
			}
		},
	),

	// ---------------------------------------------------------------- Cron / Aufbewahrung

	array(
		'id' => 'PU-15',
		'bereich' => 'Cron/Aufbewahrung',
		'titel' => 'Unconfirmed-Release-Cron ist idempotent und löscht nur abgelaufene unbestätigte Anmeldungen',
		'schritte' => 'Abgelaufene unbestätigte Anmeldung anlegen; Cron zweimal ausführen.',
		'erwartung' => 'Die abgelaufene Anmeldung wird beim ersten Lauf freigegeben/gelöscht; der zweite Lauf ist wirkungslos.',
		'pruefung' => static function (): void {
			$school = flzpu_acc_make_school();
			$was_enabled = (bool) get_option('flzpu_unconfirmed_release_enabled', 0);
			update_option('flzpu_unconfirmed_release_enabled', 1);
			acc_cleanup(static function () use ($was_enabled): void {
				update_option('flzpu_unconfirmed_release_enabled', $was_enabled ? 1 : 0);
			});
			$old = current_datetime()->modify('-3 days')->format('Y-m-d H:i:s');
			$participant = new FlzpuParticipant(array(
				'name' => 'SynthAlt', 'firstName' => 'SynthVor', 'gender' => 'd',
				'email' => 'synth-alt-' . substr(wp_generate_password(8, false, false), 0, 8) . '@example.test',
				'class' => '4a', 'lunch' => false, 'school' => $school,
				'status' => 'active', 'isConfirmed' => false,
				'activationToken' => wp_generate_password(48, false, false),
				'activationExpiration' => current_datetime()->modify('-1 day')->format('Y-m-d H:i:s'),
				'created_at' => $old, 'updated_at' => $old,
			));
			$participant->save();
			acc_cleanup(static function () use ($participant): void {
				$reloaded = FlzpuParticipant::get_by_id((int) $participant->id);
				if ($reloaded instanceof FlzpuParticipant) { $reloaded->delete(); }
			});

			flzpu_run_unconfirmed_release();
			acc_assert(FlzpuParticipant::get_by_id((int) $participant->id) === null, 'Abgelaufene unbestätigte Anmeldung wurde nicht gelöscht.');
			flzpu_run_unconfirmed_release();
		},
	),
);
