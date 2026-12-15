<h1>API-Code-Anmeldung</h1>

Die API-Code-Anmeldung ist ein gebündeltes Plugin (`plugins/api-code/`) und ist **standardmäßig nicht aktiviert**. Es registriert eine neue Anmeldeart: Der Benutzer bindet eine Kennung (Telefonnummer, E-Mail-Adresse oder alles, was deine API erreichen kann). Bei der Anmeldung sendet die Website den Verifizierungscode über den von dir konfigurierten HTTP-Endpunkt. Code eingeben und schon ist man angemeldet. SMS-Gateways, API-Maildienste und selbst gehostete Webhooks funktionieren alle.

## Aktivieren

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

Ist das Plugin installiert, aber kein Sende-Endpunkt konfiguriert, **erscheint diese Methode nicht** auf der Anmeldeseite; sie belegt nur eine `/api-code`-Seite. Die Konfiguration steht in `config/plugins/api-code.json`:

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "dein Schlüssel" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "SMS-Bestätigungscode",
    "base_path": "/api-code"
}
```

| Schlüssel | Beschreibung |
| --- | --- |
| `url` | **Erforderlich**. Nur wenn nicht leer, erscheint diese Methode auf der Anmeldeseite; leeren schaltet sie ab |
| `method` | `POST` (Standard) oder `GET`. Im GET-Modus setzt du `{{identifier}}` / `{{code}}` selbst in die URL; Werte werden URL-kodiert |
| `headers` | werden unverändert gesendet; Schlüssel hier eintragen, nicht ins Repository committen |
| `body` | Vorlage für den POST-Body; `{{identifier}}` und `{{code}}` werden unverändert ersetzt; den Content-Type deklarierst du in headers |
| `timeout` | Sekunden, 1–15, Standard 5 |
| `label` | Name auf der Anmeldeseite; Standard aus dem Wörterbuch „API-Verifizierungscode“ |
| `base_path` | Adresse der Plugin-Seite, Standard `/api-code`; auch im Admin unter „Mounts“ änderbar |

Antwortet die Schnittstelle mit 2xx, gilt das Senden als erfolgreich; das Plugin parst den Antworttext des Gateways nicht. **Cloud-Anbieter-APIs mit Request-Signierung** (HMAC-signierte SMS von Alibaba Cloud oder Tencent Cloud, diese Art) passen nicht in diese generische Vorlage – lege einfach deinen eigenen Weiterleitungsdienst davor.

## Binden

Nach der Anmeldung besucht der Benutzer `/api-code`: Kennung hinzufügen → Code empfangen und bestätigen → Bindung erfolgreich. Auch die Bindung selbst erfordert einen Verifizierungscode, also werden nur Kennungen gebunden, die wirklich erreichbar sind. Pro Konto sind höchstens 5 Bindungen möglich; die erste wird automatisch zur primären Kennung; die primäre Kennung kann gewechselt werden, nach dem Löschen übernimmt automatisch die älteste verbleibende.

Eine Kennung ist global eindeutig und zeigt auf genau ein Konto – bei der Anmeldung gibt es keine „Konto auswählen“-Mehrdeutigkeit.

## Anmeldung

Auf der Anmeldeseite erscheint die Option „API-Verifizierungscode“ (oder der von dir konfigurierte Name). Danach: Kennung eingeben → Code empfangen → Code eingeben → angemeldet. Der Ablauf entspricht der E-Mail-Code-Anmeldung: Zwei-Faktor-Verifizierung greift, wenn sie fällig ist, und nicht aktivierte Konten landen weiterhin auf der Aktivierungsseite.

## Sicherheitsverhalten

- Codes werden nur als Hash gespeichert, 10 Minuten gültig und nach 5 falschen Eingaben ungültig; erneutes Senden ersetzt den alten Code.
- Sende-Limit: eine pro Kennung alle 60 Sekunden, 10 pro IP und Stunde (hängt von Redis ab; ist Redis nicht verfügbar, wird durchgelassen, entsprechend der Kernrichtlinie).
- Die Anmeldeseite unterscheidet nicht zwischen „Kennung vorhanden oder nicht“; auch eine ungebundene Kennung erhält dieselbe „Gesendet“-Meldung – so wird Kontenumeration vermieden.
- Fehlgeschlagenes Senden wird nur protokolliert; der Gateway-Status wird in der Oberfläche nie offengelegt.

## License

Apache-2.0; siehe [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) im Plugin-Repository.
