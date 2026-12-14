# config/assets.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/assets.php`

URL-Präfixe für Upload-Ressourcen (Avatare, App-Icons, Anmelde-Icons, Anhänge von Kontowiederherstellungen). Standardmäßig werden site-relative Pfade /assets/... zurückgegeben; ist eine externe Domain konfiguriert, ändern sich nur die von Nomen ausgegebenen Links — die Dateien bleiben in public/assets/ auf dieser Site, und der Site-Betreiber muss sie selbst auf diese Domain synchronisieren oder dorthin proxen.

Insgesamt 2 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|---|
| `base_url` | — | '' | Basis-URL für alle Upload-Typen; der Pfad /assets/<type>/ bleibt erhalten. Beispiel: https://static.example.com -> https://static.example.com/assets/avatars/a.png Leer = relative URLs auf dieser Site. |
| `types` | — | leeres Array | URL-Präfixe pro Typ; ersetzt /assets/<type>/ für diesen Typ. Beispiel: 'avatars' => 'https://avatars.example.com/u' |
