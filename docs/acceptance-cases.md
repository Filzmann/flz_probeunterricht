# Automatisierte Prüffälle – flz_probeunterricht

Generiert aus `tests/acceptance/cases.php` (alleinige Quelle der Wahrheit).
Nicht manuell editieren; regenerieren mit `php scripts/acceptance/generate-docs.php`
aus dem Workspace `tagore-plugins`.

Automatisierte Ausführung in der lokalen DDEV-Instanz `tagore-local`:

```bash
cd ../tagore-local && bash ../tagore-plugins/scripts/check-acceptance --only flz_probeunterricht
```

Alle Fälle verwenden ausschließlich synthetische Daten und räumen ihre
Artefakte nach dem Lauf wieder auf.


## Lebenszyklus

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| PU-01 | Plugin aktivieren, danach erneut aktivieren; Tabellen prüfen. | Beide Aktivierungen laufen fehlerfrei; alle Modell-Tabellen existieren. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |
| PU-02 | Schule anlegen, Plugin deaktivieren und wieder aktivieren, Bestand prüfen. | Die Schule bleibt nach Deaktivierung und Reaktivierung erhalten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## Admin-Seiten

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| PU-03 | Die Seiten Teilnehmer, Schulen und Einstellungen als Administrator aufrufen. | Alle drei Seiten liefern nicht-leere Ausgaben ohne Exception. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |
| PU-04 | Admin-Assertion als Subscriber aufrufen. | Die Capability-Prüfung (flzpu) weist per wp_die zurück. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## CSV

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| PU-05 | admin_post flzpu_export_schools_csv mit gültigem Nonce (allow) und ohne Nonce (deny) aufrufen. | Allow: CSV-Ausgabe mit der Schule. Deny: wp_die, keine Ausgabe. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |
| PU-06 | admin_post flzpu_export_participants_csv ohne Nonce aufrufen. | wp_die; keine CSV-Ausgabe. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## Frontend

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| PU-07 | Schule anlegen und Shortcode ohne POST-Kontext aufrufen. | Das Formular wird mit der Schule in der Auswahl gerendert; keine Fehlermeldung. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## Frontend-Anmeldung

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| PU-08 | Anmeldeformular mit gültigem Nonce und vollständigen Teilnehmerdaten absenden. | Erfolgsmeldung wird ausgegeben; Teilnehmer ist gespeichert (Status active, unbestätigt). | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |
| PU-09 | Anmeldeformular mit falschem Nonce absenden. | Generische Fehlermeldung; es entsteht kein Teilnehmer. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |
| PU-10 | Anmeldung ohne E-Mail und Klasse absenden. | Fehlermeldung; kein Teilnehmer wird angelegt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |
| PU-11 | Anmeldung speichern, danach Aktivierungs-GET mit id und token ausführen. | Der Teilnehmer wird bestätigt; die Aktivierungsseite meldet Erfolg (wp_die mit Erfolgstext). | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## REST

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| PU-12 | Route registrieren und Callback mit angelegter Schule aufrufen. | Die Antwort enthält die Schule mit Kapazität; keine personenbezogenen Teilnehmerdaten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## Datenschutz

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| PU-13 | Anmeldung mit synthetischer E-Mail speichern; Exporter und Eraser ausführen. | Der Exporter liefert den Teilnehmer; der Eraser löscht ihn und meldet done. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |
| PU-14 | admin_post flzpu_delete_expired_participants ohne Bestätigung (deny) und mit Nonce plus Bestätigung (allow) aufrufen. | Deny: wp_die ohne Löschung. Allow: Lauf endet per Redirect (oder wp_die erst nach Redirect-Versuch). | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |

## Cron/Aufbewahrung

| ID | Prüfschritte | Erwartetes Ergebnis | Manuelles Ergebnis |
|---|---|---|---|
| PU-15 | Abgelaufene unbestätigte Anmeldung anlegen; Cron zweimal ausführen. | Die abgelaufene Anmeldung wird beim ersten Lauf freigegeben/gelöscht; der zweite Lauf ist wirkungslos. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft |
