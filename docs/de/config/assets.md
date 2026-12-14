# config/assets.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/assets.php`

URL-Präfixe für Upload-Ressourcen (Avatare, App-Icons, Anmelde-Icons, Anhänge von Kontowiederherstellungen). Standardmäßig werden site-relative Pfade /assets/... zurückgegeben; ist eine externe Domain konfiguriert, ändern sich nur die von Nomen ausgegebenen Links — die Dateien bleiben in public/assets/ auf dieser Site, und der Site-Betreiber muss sie selbst auf diese Domain synchronisieren oder dorthin proxen. Typen in `buckets` speichern neue Uploads in einem zweistelligen Hash-Unterverzeichnis (derzeit avatars); bestehende Dateien bleiben, wo sie sind.

Insgesamt 3 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|---|
| `base_url` | — | '' | Basis-URL für alle Upload-Typen; der Pfad /assets/<type>/ bleibt erhalten. Beispiel: https://static.example.com -> https://static.example.com/assets/avatars/a.png Leer = relative URLs auf dieser Site. |
| `types` | — | leeres Array | URL-Präfixe pro Typ; ersetzt /assets/<type>/ für diesen Typ. Beispiel: 'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | Upload-Typen, die in zweistelligen Hash-Unterverzeichnissen gespeichert werden (derzeit avatars). Beispiel: ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png Leer = flache /assets/<type>/-Verzeichnisse; bestehende Dateien werden nicht verschoben. |
