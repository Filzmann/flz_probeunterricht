# Changelog

Alle wesentlichen Änderungen an `flz_probeunterricht` werden in dieser Datei
dokumentiert. Ein Datum wird erst bei einer tatsächlichen Veröffentlichung
ergänzt.

## 1.1.8

- Review-Runde 4 (wordpress.org): Schema-Migrator löst die effektive
  DB-Version vor dem Legacy-Rename aus neuem und Legacy-Optionsnamen
  (`flzpu_db_version` mit Fallback auf `flz_pu_db_version`), damit die
  Reaktivierung nach einem Upgrade keine Migration erneut gegen befüllte
  aktuelle Tabellen ausführt (uncaught Exception beim Plugin-Laden behoben;
  Red/Green-Szenarien in `tests/schema-migrator-execution-smoke.php`). Plugin-
  Header `Description` an readme angeglichen (organisationsunabhängig statt
  schulbezogen). Präfix-Scan bleibt grün (Legacy-Name wird über eine Variable
  gelesen).
- Vendored `flz_ui_components` 0.2.2: Textdomain als String-Literal in den
  admin-guard-i18n-Aufrufen (Signatur ohne `$textdomain`), behebt die
  `NonSingularStringLiteralDomain`-ERRORs des wordpress.org-Upload-Scans.

## Unreleased

- Migration (DB 2.4.0): Legacy-Tabellen `flz_pu_*` -> `flzpu_*`, Rolle `flz_pu_editor` -> `flzpu_editor`, Capability `flz_pu` -> `flzpu`, Cron-Hook `flz_pu_hourly_unconfirmed_release` -> `flzpu_hourly_unconfirmed_release` (idempotent im Schema-Migrator).

- Präfix-Rename (wordpress.org-Regel, Präfix >= 4 Zeichen): `FlzPu*` -> `Flzpu*`, `flz_pu_*` -> `flzpu_*`, `FLZ_PU_*` -> `FLZPU_*` inkl. Tabellennamen.
- Self-contained: vendored Kopien von `flz_db_objects` und `flz_ui_components`
  unter `lib/` (Loader mit Sentinel-Guards), `Requires Plugins`-Header entfernt;
  das Plugin ist allein lauffähig und ins wordpress.org-Verzeichnis einreichbar.

## 1.1.7 (2026-12-09)

- - Review round 3 (wordpress.org): `esc_sql()`-Markierung aller intern validierten Tabellennamen im Migrator, Nonce-Hinweise an read-only GET-Stellen per `phpcs:ignore` dokumentiert, `WordPress.DB.DirectDatabaseQuery`-Hinweise mit Begründung unterdrückt, vendored Libs aktualisiert (`flz_db_objects` 2.1.2, `flz_ui_components` 0.2.1-rc.4). PCP-Scan (alle Kategorien): 0 Errors, 44 Warnings (nur strukturelle Präfix-Hinweise der vendored Libs).

## 1.1.6 (2026-12-09)

- Review-Vorbereitung: Template-Variablen auf den Präfix `flzpu_` umgestellt,
  `load_plugin_textdomain()` entfernt, vendored `flz_db_objects` 2.1.1
  (wp_trigger_error statt direktem PHP-Logging).

## 1.1.5 (2026-12-09)

- Vendored flz_db_objects aktualisiert: SQL-Bezeichner (Tabellen-, Spalten-,
  Schema-Namen) werden zentral in Backticks gequotet — reservierte
  MySQL-Schlüsselwörter (`start`, `end`) als Spaltennamen brechen die
  Tabellenerzeugung auf MySQL sonst mit einem Aktivierungs-Fatal. Loader
  verankert Asset-URLs an `plugins_url( 'lib/…', WP_PLUGIN_DIR/<slug>/<hauptdatei> )`.

## 1.1.4 (2026-12-09)

- readme.txt: `Tested up to` auf 7.2 angehoben — der automatisierte Upload-Scan
  auf wordpress.org lehnt `Tested up to: 7.1 < 7.2` als ERROR ab
  (`outdated_tested_upto_header`).

## 1.1.3

- Vorgemerkte Probeunterrichtsanmeldungen besitzen nun ein separates
  Bestätigungsmerkmal, konfigurierbare Warn- und Freigabefristen sowie
  geschützte Einzel- und Sammelaktionen im Backend.

## 1.1.2

- Schulen- und Teilnehmenden-CSV werden erst vollständig geprüft und danach
  mit einer separaten Bestätigung ohne erneute Dateiauswahl importiert.

## 1.1.1 – 2026-09-21

- Aktivierungslinks verwenden einen festen, signierten Frontend-Endpunkt und
  funktionieren dadurch unabhängig von der Seite mit dem Anmelde-Shortcode.

- Reproduzierbare PR-/Main-CI für PHP 8.1 und 8.5 ergänzt.
- Branchgleicher Checkout beider Shared-Plugins mit sicherem `main`-Fallback
  ergänzt.
- Formale Lizenz- und Abnahmenachweise in den Delivery-Vertrag aufgenommen.
- PHP-No-Regression-Ratsche bei 8,16 Prozent remote enforced.
- Reproduzierbaren Ein-Wurzel-ZIP-Bau mit Manifest, SHA-256 und CI-Prüfung
  ergänzt.

## 1.1.0

- Additive, idempotente Bestandsmigration und datenerhaltende Deaktivierung
  ergänzt.
- Kapazitätsbilanz und parallele Anmeldung transaktional abgesichert.
- Geschützte CSV-Roundtrips mit Dry-Run sowie WordPress-Datenschutzwerkzeuge
  ergänzt.
- Plugin Check: Slow-Query-Hinweis (`meta_value`) im Schema-Migrator mit
  begründeten `phpcs:ignore` versehen (einmalige Migration auf umeta_id).
