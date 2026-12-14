# Hook: Startseite

> Diese Seite wird von `code-scripts/docgen.php` erzeugt; nach Codeänderungen einfach neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `docs-internal/docmeta/hooks.json` und die `Hooks::filter` / `Hooks::emit`-Aufrufstellen im Code

## Hooks dieser Gruppe

| Hook | Typ | Argumente | Zeitpunkt |
|---|---|---|---|
| `homepage.links` | filter | links | die Linkgruppe am unteren Rand der Startseite; trägt ein hinzugefügter Eintrag `by` (den Anzeigenamen des Plugins), markiert der Startseiten-Editor im Backend „gehostet von X" |
| `homepage.sections` | filter | sections, home | die Standard-Startseiten-Inhaltsblöcke; Plugins geben ein Array aus HTML-Fragmenten zurück |

## Auslösepunkte

### homepage.links

- Typ: filter
- Argumente: links
- Zeitpunkt: die Linkgruppe am unteren Rand der Startseite; trägt ein hinzugefügter Eintrag `by` (den Anzeigenamen des Plugins), markiert der Startseiten-Editor im Backend „gehostet von X"
- Auslösepunkte:
  - `src/Homepage.php` (filter)

### homepage.sections

- Typ: filter
- Argumente: sections, home
- Zeitpunkt: die Standard-Startseiten-Inhaltsblöcke; Plugins geben ein Array aus HTML-Fragmenten zurück
- Auslösepunkte:
  - `templates/home.php` (filter)
