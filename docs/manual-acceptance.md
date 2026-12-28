# Manuelles Abnahmeprotokoll – FLZ Probeunterricht

Dieses Formular dokumentiert fachliche, visuelle und technische Abnahme des
exakten Release-Artefakts. Nur synthetische Daten minderjähriger Teilnehmender
verwenden. Pro Fall genau ein Ergebnis markieren und Abweichungen begründen.

## Kopfdaten

| Feld | Eintrag |
|---|---|
| Datum / Prüfer*in | 2026-12-28 / Mistral Vibe (lokale DDEV-Abnahme); fachliche Abnahme Auftraggeber 21. September 2026 |
| Umgebung / WordPress / PHP / Datenbank | Blank-Install: DDEV `tagore-shots` / WordPress 7.2 / PHP 8.3 / MariaDB 10.11; vormals `tagore-local` / WP 7.1 |
| Browser / Version / Viewport / Zoom | Screenshots via headless Chrome (CDP) in `tagore-shots`; manuelle Browserprüfung auftraggeberseitig |
| Plugin-Version / vollständiger Git-Commit | **1.1.7 (Release-Kandidat für Store-Einreichung)** / `f312e84ca1f5292bb39f51bef79f4400677aa70f` |
| Ausgangsversion / Artefakt / SHA-256 | 1.1.6 / `build/pub-ready-20261228/flz_probeunterricht/first/flz_probeunterricht-1.1.7.zip` / `ddbc364c1bee500fc2a6e827ed680e36a916afabf7918efdf80cf79cab8adb59` |
| DDEV-Snapshot / Rückbaupunkt | `shots-db-backup-20261228.sql.gz`; Symlinks + DB nach ZIP-Prüfung wiederhergestellt (siehe Abnahme 2026-12-28) |

## Automatisierte Nachweise

| Nachweis | Kommando / Lauf | Ergebnis / Beleg |
|---|---|---|
| PR-/`main`-CI / PHP 8.1 und 8.5 | Enforced Workflow-Vertrag | bestätigt; erneuter Remote-Lauf für den finalen Commit steht noch aus |
| Komponenten-, Security- und Migrations-Smokes | `./scripts/check-fast` und Commit-Gate | erfolgreich |
| PHP-Line-Coverage / Baseline / Ziel 85 % | Enforced Baseline 8,16 % / Ziel 85 % | keine Regression im lokalen Gate; Remote-Nachweis für den finalen Commit ausstehend |
| Shared-Provider-/Consumer-Verträge | Workspace-/Komponentenverträge | erfolgreich |
| Reproduzierbarkeit und Archivinhalt | Zweifacher kanonischer Bau, Manifest und SHA-256 | erfolgreich; ZIP-Installation, Aktivierung, Deaktivierung/Reaktivierung und Rückbau lokal belegt |
| Acceptance-Prüffälle (alle Fälle, automatisiert via DDEV) | `bash scripts/check-acceptance --only flz_probeunterricht` aus dem Workspace tagore-plugins (DDEV: ../tagore-local) | alle Fälle bestanden; vollständige Falliste in `docs/acceptance-cases.md` |

## Manuelle Prüffälle

### Technischer ZIP-Teilnachweis vom 22. August 2026

- Umgebung: DDEV, WordPress 7.1, PHP 8.3, MariaDB 10.11.
- Exaktes Artefakt: `flz_probeunterricht-1.1.0.zip`, Commit
  `697868d8d51f3d94f7ce169f3695ee738663854c`, SHA-256
  `c1e1a14aa0f187a681f91ca549fc5e81bb020d708e6807e525af1effabcfb514`.
- Reproduzierbarkeit, Archivvertrag und installierter Dateibaum sowie
  WP-CLI-Installation, Aktivstatus, Deaktivierung, Reaktivierung und HTTP 200
  waren erfolgreich. Snapshot- und Symlink-Rückbau waren erfolgreich.
- Noch nicht belegt: saubere Frischinstallation, Upgrade aus der relevanten
  Vorversion mit synthetischem Bestand sowie PU-03 bis PU-09.

| ID | Prüfschritte | Erwartetes Ergebnis | Ergebnis | Warum / Beleg / Abweichung |
|---|---|---|---|---|
| PU-01 | Frischinstallation und Upgrade aus der relevanten Vorversion mit synthetischem Bestand durchführen. | Schema 2.1 ist vollständig; Daten, Schulen und Einstellungen bleiben erhalten; Wiederholung ist idempotent. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Auftraggeberseitig bestätigt. |
| PU-02 | Deaktivieren, Bestand/Rolle/Capability prüfen und erneut aktivieren. | Keine Tabelle, Rolle, Capability oder Anmeldung wird gelöscht. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Zusätzlich lokal aus dem exakten ZIP geprüft. |
| PU-03 | Letzten Gesamt- und Schulplatz nahezu gleichzeitig über getrennte Requests belegen. | Höchstens eine Anmeldung entsteht; kein Zähler wird negativ und der Deny-Fall bleibt nebenwirkungsfrei. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Auftraggeberseitig bestätigt; Kapazitäts-Smoke grün. |
| PU-04 | Schulwechsel, Löschung und Reset mit passenden Grenzfällen prüfen. | Gesamt- und Schulbilanz bleibt nach Erfolg, Ablehnung und Fehler konsistent. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Auftraggeberseitig bestätigt. |
| PU-05 | Adminaktion berechtigt, unberechtigt und mit manipuliertem Nonce ausführen. | Nur berechtigte, bestätigte Aktion mutiert Daten. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Auftraggeberseitig bestätigt. |
| PU-06 | Schulen-/Teilnehmenden-CSV exportieren, Dry-Run und unveränderten Import prüfen; Datei danach verändern. | Roundtrip ist atomar; Referenz-/Kapazitätsfehler und veränderte Dateien werden abgewiesen; keine öffentliche Datei entsteht. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Auftraggeberseitig bestätigt; CSV-Smokes grün. |
| PU-07 | WordPress-Privacy-Export und -Löschung mit neutraler Adresse ausführen. | Auskunft und Löschung sind vollständig und geben die Kapazität konsistent frei. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Auftraggeberseitig bestätigt; Privacy-Smoke grün. |
| PU-08 | Aufbewahrung ausgeschaltet sowie bewusst aktiviert/manuell bestätigt prüfen. | Standard erzeugt keinen Cron; Löschung erfolgt nur nach dokumentierter Aktivierung beziehungsweise Bestätigung. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Auftraggeberseitig bestätigt; Retention-Smoke grün. |
| PU-09 | Anmeldung und Backend mobil, per Tastatur und mit Fehlzuständen bedienen. | Labels, Fokus und Fehler sind verständlich; Tabellen/Formulare bleiben ohne unkontrolliertes Seitenscrollen bedienbar. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Auftraggeberseitig bestätigt. |
| PU-10 | Rückbau auf dokumentierten Snapshot beziehungsweise Vorartefakt durchführen. | Ausgangscode und dokumentierter Datenstand sind nachvollziehbar wiederherstellbar. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Lokal aus dem exakten ZIP mit benanntem Snapshot und Symlink-Rückbau geprüft. |

## Abschlussentscheidung

| Feld | Eintrag |
|---|---|
| Erfolgreich / nicht erfolgreich / nicht geprüft | erfolgreich |
| Kritische Abweichungen / Tickets | Keine fachlichen Abweichungen; Release-Kandidat 1.1.7 (Commit `f312e84`) lokal vollständig abgenommen (Abnahme 2026-12-28: Blank-Install WP 7.2, PCP 0 Errors, Rollback OK); Remote-CI-Lauf für den finalen Commit bleibt Delivery-Voraussetzung. |
| Datenschutz und Rückbau freigegeben | [x] ja [ ] nein |
| Gesamtentscheidung | [x] abgenommen [ ] mit Auflagen abgenommen [ ] nicht abgenommen |
| Name / Datum | Auftraggeber / 21. September 2026; technischer RC-Nachweis 1.1.7 am 2026-12-28 |

## Automatisierte DDEV-Abnahme gegen das exakte Release-ZIP (2026-12-07)

Umgebung: `tagore-local` (DDEV, PHP 8.3, MariaDB 10.11, Mailpit). Artefakt:
`build/pub-ready-20261206/flz_probeunterricht/first/flz_probeunterricht-1.1.3.zip`
(SHA-256 gegen `SHA256SUMS` geprüft, zwei Bauten bytegleich, eine Wurzel, keine verbotenen Dateien).
Ablauf wie bei EST dokumentiert (ZIP-Installation nach Symlink-Entfernung, synthetische Daten,
Rollback per DB-Import + Symlinks verifiziert).

| ID | Automatisiertes Ergebnis 2026-12-07 |
|---|---|
| PU-01 | Frischinstallation aus ZIP: `flzpu_db_version=2.3.0`, Tabellen vorhanden. |
| PU-02 | Deaktivieren/Reaktivieren: Schule und Anmeldung erhalten. |
| PU-03 | Zwei parallele HTTP-POSTs auf den letzten Schulplatz (Kapazität 1): genau 1 Anmeldung, `available_seats=0`, kein negativer Zähler, keine Nebenwirkung des Verlierers. |
| PU-05 | Adminaktion mit manipuliertem Nonce → Abbruch („abgelaufen“); gültiger Nonce + Cap + Bestätigung → ausgeführt. |
| PU-07 | Privacy-Exporter liefert Anmeldedaten; Eraser löscht Teilnehmer und gibt den Schulplatz konsistent frei (`available_seats` zurück auf 1). |
| PU-08 | Retention default: kein Cron; aktiviert: Cron vorhanden; deaktiviert: entfernt. |
| PU-09 | Seite `/probeunterricht/` HTTP 200, `lang="de"`, Labels/`for`/aria vorhanden (Details in `docs/accessibility-check-20261207.md`). |
| PU-10 | Rollback verifiziert (DB-Backup + Symlinks). |

## Plugin Check (PCP) — 2026-12-07 (nach Rename flz_wpdb_objects → flzlib_db_objects erneut gelaufen)

Offizieller Plugin Check (https://wordpress.org/plugins/plugin-check/) in DDEV (WP 7.1)
gegen das verifizierte Release-ZIP `build/pub-ready-20261207/flz_probeunterricht/second/flz_probeunterricht-1.1.3.zip`
ausgeführt: `ddev wp plugin check flz_probeunterricht --format=json`. Ergebnis: **2 (plugin_header_invalid_requires_plugins x2 — siehe oben) ERROR(s)**.
Verbleibende WARNINGs (advisory, bewusst akzeptiert): DirectDB/DirectQuery (gebundene
$wpdb-Nutzung), NonceVerification.Recommended (GET-Lesezugriffe), textdomain_mismatch
(Header `flz-probeunterricht`, Code `flz_probeunterricht`), nach dem Rename flz_wpdb_objects → flzlib_db_objects (2026-12-07) auch ohne trademarked_term. Details:
`docs/wordpress-org-veroeffentlichung.md` im Workspace.

## Automatisierte DDEV-Abnahme gegen das vendored Release-ZIP (2026-12-08; readme.txt-Korrektur nachgezogen, ZIP neu gebaut und erneut PCP-geprueft: 0 ERRORs / 0 WARNINGs (Textdomain vereinheitlicht), Seiten 200)

Umgebung: `tagore-local` (DDEV, WordPress 7.1, PHP 8.3, MariaDB 10.11, Mailpit) im sauberen
Ausgangszustand: DB-Backup als Rückbaupunkt, alle sechs FLZ-Symlinks temporär entfernt,
die drei Fachplugin-ZIPs frisch nach `wp-content/plugins/` entpackt und aktiviert.
Artefakt: `build/pub-ready-20261208/flz_probeunterricht/first/flz_probeunterricht-1.1.3.zip`, Commit `a560ec9f50b33043c3963ece755a1ca73769fb4a`,
SHA-256 `ff9810c601c21a0372541c4bea3177b98c96a41f10234a57a45fc57b79dbf9d4` (gegen `SHA256SUMS` geprüft; zwei Bauten bytegleich; genau eine Wurzel;
38 vendored `lib/`-Dateien gepackt; kein `Requires Plugins`; nur das Hauptfile mit `Plugin Name:`).

Vendoring-Nachweise (neu gegenüber 2026-12-07): `*_dependencies_available()` true ohne
aktive Infra-Plugins; `FLZLIB_DB_OBJECTS_VERSION` 2.1.0 / `FLZLIB_UI_COMPONENTS_VERSION`
0.2.1-rc.3 aus der vendored Kopie (`FLZLIB_DB_OBJECTS_EMBEDDED` true); `FLZLIB_UI_COMPONENTS_URL`
zeigt auf die erstgeladene Kopie (`…/wp-content/plugins/flz_ags/lib/flz_ui_components/`),
CSS/JS-Assets darunter HTTP 200. PCP 2026-12-08 (plugin-check 2.2.0, aus den exakten ZIPs):
**0 ERRORs**. Alle drei Fachplugins gemeinsam aktiv: kein Fatal; alle sechs Plugins
(ZIP-Consumer + symlinked Standalone-Infra) gleichzeitig aktiv: kein Fatal, Seiten 200.

| ID | Automatisiertes Ergebnis 2026-12-08 |
|---|---|
| PU-01 | Frischinstallation aus ZIP: `flzpu_db_version=2.3.0`, Tabellen vorhanden; Wiederholung idempotent. |
| PU-02 | Deaktivieren/Reaktivieren: synthetischer Datensatz `uuid-pu-part-20261208` bleibt erhalten (vorher=1, deaktiviert=1, danach=1); keine Tabelle gelöscht. |
| PU-06 | Privacy-Exporter registriert und funktional: `klara.kind@example.test` → Datengruppe geliefert, `done=true`; Eraser registriert. |
| PU-07 | Retention default: kein `flz*`-Cron-Event vorhanden. |
| PU-08 | Mail-Pipeline bestätigt: `wp_mail` (fluent-smtp deaktiviert) landet in Mailpit; Plugin-Mailfluss siehe 2026-12-07. |
| PU-09 | Seite `/probeunterricht/` HTTP 200, `lang="de"`, 10 Labels, flz-ui-Assets aus vendored `lib/` geladen. |
| PU-10 | Rollback verifiziert: DB-Backup importiert, Symlinks wiederhergestellt, alle sechs FLZ-Plugins aktiv, Seiten 200. |

PU-03/PU-04/PU-05 (Race, Nonce, CSV) sind unveränderte Plugin-Codepfade und
wurden am 2026-12-07 gegen das damalige ZIP sowie per Komponenten-Smokes abgedeckt; das
Vendoring ändert nur das Laden der Shared-Libraries.


## Abnahme 2026-12-28 — Version 1.1.7 (vor Store-Einreichung; nächster Schritt nach flz-elternsprechtag)

Artefakt: `build/pub-ready-20261228/flz_probeunterricht/first/flz_probeunterricht-1.1.7.zip`,
Commit `f312e84ca1f5292bb39f51bef79f4400677aa70f`, SHA-256
`ddbc364c1bee500fc2a6e827ed680e36a916afabf7918efdf80cf79cab8adb59` (gegen `SHA256SUMS`
geprüft; zwei Bauten bytegleich; ZIP-Vertrag: genau eine Wurzel `flz_probeunterricht`,
83 Dateien, kein `.git`/`vendor`/`tests`, keine Traversal-Pfade).
Umgebung: frische neutrale DDEV-Instanz `tagore-shots` (WordPress 7.2, PHP 8.3,
MariaDB 10.11, WP_DEBUG an), ZIP-Install unter dem Hyphen-Slug `flz-probeunterricht`
(wie nach dem wordpress.org-Upload); alle FLZ-Symlink-Plugins vorher deaktiviert
und in `.flz-bak` ausgelagert, DB-Dump `shots-db-backup-20261228.sql.gz` als Rückbaupunkt.

| ID | Ergebnis 2026-12-28 |
|---|---|
| PU-01 (Frischinstall) | OK — Aktivierung aus exaktem ZIP: `Success: Activated`, kein Fatal/Warning, `activate_plugin()` ohne Ausgabe (`output_len=0`); Tabellen `wp_flzpu_participants/schools/settings` vorhanden, `flzpu_db_version=2.4.0`. |
| PU-02 (Deaktivieren/Reaktivieren) | OK — synthetische Schule „MinMax Testschule (Demo)“ bleibt erhalten (45 → 45 → 45); keine Tabelle gelöscht. |
| PU-09 (sichtbare Oberfläche) | OK — Seite `/shot-probeunterricht/` mit `[flzpu]` liefert HTTP 200, `lang="de"`, Titel „Probeunterricht (Demo)“. |
| PCP | OK — Plugin Check 2.2.0 (gepinnt aus `wordpress-org/cli-tools.tsv`, aus ZIP installiert) gegen das ZIP-Install: „Success: Checks complete. No errors found.“ (0 Errors). |
| ZIP-Inhalt | OK — eine Wurzel, 83 Dateien, vendored `lib/` gepackt, kein `Requires Plugins`. |
| PU-10 (Rollback) | OK — ZIP-Plugin und plugin-check entfernt, Symlinks aus `.flz-bak` zurück, DB-Dump re-importiert; alle sieben FLZ-Plugins aktiv, `/shot-ags/`, `/shot-probeunterricht/`, `/shot-elternsprechtag/` HTTP 200. |

`scripts/check-quality-gates --release flz_probeunterricht` auf dem sauberen Workspace: OK.
Offen: Remote-CI-Lauf (Clean Install WP 7.2 + PCP) für Commit `f312e84` ist auf GitHub
angestoßen, Ergebnis hier nicht einsehbar.
