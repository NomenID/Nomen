# Hooks: Anfragen und Routing

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen neu generieren — manuelle Bearbeitungen werden überschrieben.
>
> Quelle: `docs-internal/docmeta/hooks.json` und die `Hooks::filter`- / `Hooks::emit`-Aufrufstellen im Code

## Hooks in dieser Gruppe

| Hook | Typ | Argumente | Zeitpunkt |
|---|---|---|---|
| `request.before` | run | method, path | vor dem Routen-Matching (der Basispfad wurde bereits entfernt, `?page=`-Muster sind ebenfalls normalisiert); `false` zurückzugeben bedeutet, dass das Plugin selbst eine Antwort ausgegeben hat und nicht weiter gematcht wird. Geeignet für Unterhaltungsseiten, IP-Sperrungen, Site-weite Weiterleitungen |
| `route.not_found` | run | method, path | vor dem vereinheitlichten 404, wenn keine Route passt; `false` zurückzugeben bedeutet, dass das Plugin es behandelt hat (z. B. benutzerdefinierte feste Links, Weiterleitungen alter Adressen) |

## Aufrufstellen

### request.before

- Typ: run
- Argumente: method, path
- Zeitpunkt: vor dem Routen-Matching (der Basispfad wurde bereits entfernt, `?page=`-Muster sind ebenfalls normalisiert); `false` zurückzugeben bedeutet, dass das Plugin selbst eine Antwort ausgegeben hat und nicht weiter gematcht wird. Geeignet für Unterhaltungsseiten, IP-Sperrungen, Site-weite Weiterleitungen
- Aufrufstellen:
  - `src/Router.php` (run)

### route.not_found

- Typ: run
- Argumente: method, path
- Zeitpunkt: vor dem vereinheitlichten 404, wenn keine Route passt; `false` zurückzugeben bedeutet, dass das Plugin es behandelt hat (z. B. benutzerdefinierte feste Links, Weiterleitungen alter Adressen)
- Aufrufstellen:
  - `src/Router.php` (run)
