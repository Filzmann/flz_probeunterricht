=== FLZ Probeunterricht ===
Contributors: filzmann
Tags: school, open-day, trial-lessons, registration, signup, capacity
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Requires Plugins: flz_wpdb_objects, flz_ui_components
Stable tag: 1.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Organization-independent registration for trial lessons / open days: public signup form, capacity management per school, confirmation emails, CSV import/export.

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

Dependencies: `flz_wpdb_objects` and `flz_ui_components` must be installed and active (available in the directory or as a bundle download).

== Installation ==

1. Install and activate `flz_wpdb_objects` and `flz_ui_components`.
2. Install and activate FLZ Probeunterricht.
3. Configure schools and capacity in the admin; create a page with `[flzpu]`.

== Changelog ==

= 1.1.3 =
* Stable release: registration, capacity, CSV, privacy, retention
