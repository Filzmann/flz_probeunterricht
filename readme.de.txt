=== FLZ Probeunterricht ===
Contributors: filzmann
Tags: school, open-day, trial-lessons, registration, signup
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.1.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Organisationsunabhängige Anmeldung zu Schnupperunterricht und Tag der offenen Tür: öffentliche Anmeldung, Kapazität pro Slot, Bestätigungs-E-Mails, CSV-Export.

== Beschreibung ==

FLZ Probeunterricht verwaltet Anmeldungen zu Schnupperstunden oder einem Tag der offenen Tür — ohne schul-spezifische Logik, wiederverwendbar für jede Organisation, die Anmelde-Events durchführt.

Funktionen:

* Öffentliches Anmeldeformular (Shortcode `[flzpu]` und Block), kein Login
* Kapazitätsgrenzen pro Schule und insgesamt, transaktionssicherer Doppelbuchungsschutz
* Bestätigungs-E-Mail mit Aktivierungslink
* Admin-Backoffice mit Teilnehmenden- und Schulverwaltung
* CSV-Export/-Import mit SHA-256-verifiziertem Staging
* WordPress-Privacy-Exporter/Eraser; optionale Aufbewahrungs-Bereinigung
* Datensparsam: Name, Klasse, E-Mail der anmeldenden Person

Abhängigkeiten: keine — das Plugin ist self-contained. Die verwendeten Shared-Libraries (`flz_db_objects`, `flz_ui_components`) sind als vendored Kopien unter `lib/` gebündelt und laden automatisch; kein weiteres Plugin muss installiert oder aktiv sein.

== Installation ==

1. FLZ Probeunterricht installieren und aktivieren.
2. Schulen und Kapazitäten im Admin konfigurieren; eine Seite mit `[flzpu]` anlegen.

== Screenshots ==

1. 1. Teilnehmende im Backoffice (screenshot-1.png)
2. 2. Schulverwaltung (screenshot-2.png)
3. 3. Einstellungen (screenshot-3.png)
4. 4. Öffentliches Anmeldeformular (screenshot-4.png)

== Changelog ==

= 1.1.8 =
* Review-Runde 4 (wordpress.org): Der Schema-Migrator liest die effektive DB-Version vor dem Präfix-Rename aus dem Legacy-Optionsnamen `flz_pu_db_version` — die Reaktivierung nach einem Upgrade führt die Legacy-Migration nicht mehr gegen befüllte aktuelle Tabellen aus (uncaught Exception beim Laden behoben, per Smoke-Tests abgesichert); Plugin-Header-Beschreibung an readme angeglichen (organisationsunabhängig, ohne schulischen Bezug). Vendored `flz_ui_components` 0.2.2: Textdomain als Literal in den admin-guard-i18n-Aufrufen, behebt die Upload-Scan-Fehler `NonSingularStringLiteralDomain`.

= 1.1.7 =
* Review-Runde 3 (wordpress.org): `esc_sql()` auf validierten Tabellennamen im Migrator, Nonce-Hinweise dokumentiert, DirectDatabaseQuery-Hinweise mit Begründung unterdrückt; vendored Libs aktualisiert. PCP-Scan (alle Kategorien): 0 Fehler, 44 Warnungen (nur strukturelle Präfix-Hinweise der vendored Libs).

= 1.1.6 =
* Review-Vorbereitung: Template-Variablen mit `flzpu_` geprefixt, `load_plugin_textdomain()` entfernt, vendored `flz_db_objects` 2.1.1 (`wp_trigger_error()`).

= 1.1.5 =
* Review-Fixes über vendored flz_db_objects: SQL-Identifier werden zentral backtick-quotiert (reservierte MySQL-Schlüsselwörter wie `start`/`end` als Spaltennamen brechen die Tabellenerstellung auf MySQL nicht mehr); vendored Loader verankert Asset-URLs über `plugins_url(..., Hauptdatei des Plugins)`.

= 1.1.4 =
* `Tested up to` auf 7.2 angehoben — der wordpress.org-Upload-Scan lehnt `Tested up to: 7.1 < 7.2` ab (`outdated_tested_upto_header`).

= 1.1.3 =
* Stabiles Release: Anmeldung, Kapazität, CSV, Datenschutz, Aufbewahrung
