# config/csp.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/csp.php`

Content Security Policy: standardmäßig nur Report-Modus (Content-Security-Policy-Report-Only); auf enforce umstellen, nachdem der Site-Betreiber die Logs von `/csp-report` geprüft hat. enforce blockiert Inline-Skripte und `onclick`-Attribute ohne nonce in Skins / Plugins.

Insgesamt 4 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standard | Beschreibung |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL für Verletzungsmeldungen. Leer = keine report-uri. |
| `script_src` | — | leeres Array | `script-src` zusätzlich angehängte Quellen, z. B. `['https://verify.example.com']`. Leer = nur diese Site und Inline-Skripte mit Request-Nonce. |
| `connect_src` | — | leeres Array | `connect-src` zusätzlich angehängte Quellen, z. B. `['https://api.example.com']`. Leer = nur Same-Origin-Anfragen. |
