=== FLZ Probeunterricht ===
Contributors: filzmann
Tags: school, open-day, trial-lessons, registration, signup
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.1.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Organization-independent registration for trial lessons and open days: public signup, capacity per slot, confirmation mails, CSV export.

== Description ==

FLZ Probeunterricht manages registrations for trial lessons or open days — without school-specific logic, reusable for any organization running signup events.

Features:

* Public registration form (shortcode `[flzpu]` and block), no login
* Capacity limits per school and overall, transaction-safe double-booking protection
* Confirmation email with activation link
* Admin back office with participant and school management
* CSV export/import with SHA-256-verified staging
* WordPress privacy exporter/eraser; opt-in retention cleanup
* Data-minimal: name, class, email of the registering person

Dependencies: none — the plugin is self-contained. The shared libraries it uses (`flz_db_objects`, `flz_ui_components`) are bundled as vendored copies under `lib/` and load automatically; no other plugin needs to be installed or active.

== Installation ==

1. Install and activate FLZ Probeunterricht.
2. Configure schools and capacity in the admin; create a page with `[flzpu]`.

== Screenshots ==

1. Participants in the back office (screenshot-1.png)
2. School management (screenshot-2.png)
3. Settings (screenshot-3.png)
4. Public registration form (screenshot-4.png)

== Changelog ==

= 1.1.8 =
* Review round 4 (wordpress.org): the schema migrator now resolves the effective DB version from the legacy option name `flz_pu_db_version` before the prefix rename, so reactivating after an upgrade no longer re-runs legacy migration against populated current tables (uncaught exception during plugin loading fixed, covered by smoke tests); plugin header description aligned with the readme (organization-independent, no school-specific claim). Vendored `flz_ui_components` 0.2.2: text domain as literal in the admin-guard i18n calls, fixing the upload-scan `NonSingularStringLiteralDomain` errors.

= 1.1.7 =
* * Review round 3 (wordpress.org): `esc_sql()` on validated table names in the migrator, nonce hints documented, DirectDatabaseQuery hints suppressed with justification; vendored libs updated. PCP scan (all categories): 0 errors, 44 warnings (structural prefix hints of the vendored libs only).

= 1.1.6 =
* Review preparation: template variables prefixed with `flzpu_`, `load_plugin_textdomain()` removed, vendored `flz_db_objects` 2.1.1 (`wp_trigger_error()`).

= 1.1.5 =
* Review fixes via vendored flz_db_objects: SQL identifiers are backtick-quoted centrally (reserved MySQL keywords like `start`/`end` as column names no longer break table creation on MySQL); vendored loader anchors asset URLs via `plugins_url(..., main plugin file)`.

= 1.1.4 =
* `Tested up to` raised to 7.2 — the wordpress.org upload scan rejects `Tested up to: 7.1 < 7.2` (`outdated_tested_upto_header`).

= 1.1.3 =
* Stable release: registration, capacity, CSV, privacy, retention
