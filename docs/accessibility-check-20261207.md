# Accessibility-Check — FLZ Probeunterricht (2026-12-07)

Automatisierter, lesender Runtime-Nachweis in der lokalen DDEV-Instanz
(`tagore-local`, nur lesende Requests, keine Zustandsänderungen). Kein
Screenreader- und kein Kontrastmesswerkzeug — siehe „Offene manuelle Prüfungen".

## Gemessene Evidenz (öffentliche Anmeldeseite `/probeunterricht/`, page_id 42415)

| Prüfpunkt | Ergebnis |
|---|---|
| HTTP-Status | 200 |
| `html lang` | `de` |
| Formulare | 2 |
| `<label>`-Elemente | 10, davon 9 mit `for`-Attribut |
| Pflichtfelder | 18 mit `required` |
| ARIA-Attribute im Seitenmarkup | `aria-describedby`, `aria-live`, `aria-label`, `aria-labelledby`, `aria-required`, `aria-controls`, `aria-expanded`, `aria-haspopup`, `aria-hidden`, `aria-modal` |
| flz-ui-Komponentenklassen | `flz-ui-form`, `flz-ui-field` (--text/--email/--select), `flz-ui-label`, `flz-ui-input`, `flz-ui-select`, `flz-ui-required`, `flz-ui-button--primary`, `flz-ui-icon--check` |
| flz-ui-CSS (`flz-ui-components.css`, HTTP 200) | 7 Regeln mit `:focus-visible`, 1 Regel `.flz-ui-sr-only` |

## Offene manuelle Prüfungen (noch nicht nachgewiesen)

- Screenreader-Durchlauf (NVDA/VoiceOver) der kompletten Anmeldung inkl. Fehlerfälle
- Kontrastmessung der flz-ui-Farben gegen WCAG 2.1 AA (4,5:1 Text, 3:1 UI)
- Komplette Anmeldung per Tastatur allein (Fokus-Reihenfolge, sichtbarer Fokus)
- Mobile Viewports (ab 320 px) und Zoom 200 %
- `prefers-reduced-motion` und `forced-colors` sind im flz-ui-CSS derzeit
  nicht abgedeckt — Gap für die Roadmap
