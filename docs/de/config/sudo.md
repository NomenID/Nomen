# config/sudo.php

> Diese Seite wird von `code-scripts/docgen.php` erzeugt; nach einer Code-Änderung einfach neu erzeugen — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/sudo.php`

Sudo-Modus: Leerzeit-Gültigkeit der Sitzung, Begrenzung der Verifizierungsversuche und wie oft der klassische Hinweis gezeigt wird. Das Web-Terminal verifiziert erneut über einen Verifizierungslink (TOTP oder Passwort); die CLI nimmt weiterhin das Passwort.

Insgesamt 4 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `ttl` | — | 900 | Nach welcher Leerzeit die sudo-Sitzung abläuft (Sekunden), Standard 900 = 15 Minuten. Jeder sudo-Befehl schiebt das Fenster nach vorn; die Oberfläche zeigt keinen Countdown. |
| `max_attempts` | — | 5 | Erlaubte fehlgeschlagene Passwort-/Code-Versuche innerhalb von `window` Sekunden, Standard 5. |
| `window` | — | 600 | Begrenzungsfenster (Sekunden), Standard 600. |
| `lecture` | — | until_success | Wie oft der klassische sudo-Hinweis gezeigt wird: `until_success` zeigt ihn vor jedem ersten erfolgreichen Verifizierungsversuch (Standard), `once` nur beim ersten sudo-Lauf pro Konto, `always` jedes Mal, `off` nie. |
