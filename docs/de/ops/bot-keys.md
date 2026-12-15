<h1>Bot-Schlüssel</h1>

Eingeschränkte Schlüssel für Skripte, CI-Jobs oder KI-Tools. Schlüssel werden nur auf dieser Site ausgestellt; wenn eine Ressourcen-Site einen Schlüssel erhält, verifiziert sie ihn hier. Diese Site führt die eigentlichen Operationen nicht im Namen der Ressourcen-Site aus.

Dies ist eine optionale Funktion, standardmäßig aus. So schaltest du sie ein: Füge in `config/installed.php` unter `features` `'botkeys' => true` hinzu oder setze `FEATURE_BOTKEYS=1`. Neu installierte Sites können sie im Schritt „Erweiterungen" des Installationsassistenten anhaken.

## Schlüssel

- Format: `clbk_` plus eine 43 Zeichen lange Zufallszeichenfolge; wird nur einmal bei der Erstellung angezeigt, und in der Datenbank wird nur der SHA-256-Hash gespeichert.
- Jeder Schlüssel gehört zu einem Benutzer und kann mehrere Plattformen gleichzeitig abdecken (diese Site / Ökosystem-Sites); jede Plattform trägt ihren eigenen Scope-Satz und eine optionale Ressourcen-Allowlist.
- Die Gültigkeit wird bei der Ausstellung festgelegt und danach nur noch eingesehen: nach Tagen (Standard 30, Optionen 1 / 7 / 30 / 90), mit einem bestimmten Enddatum oder ohne Ablauf (diese Option entfällt, wenn die Site-Konfiguration `ttl.allow_never` aus ist). Das Standard-Limit ist 90 Tage; `ttl.max_days` kann bis auf 365 erhöht werden.
- Abgelaufene Schlüssel werden automatisch widerrufen: der Scheduler markiert Schlüssel nach ihrem Ablauf stündlich als `expired`; der Verifizierungs-Endpunkt lehnt abgelaufene Schlüssel ohnehin ab, dieser Schritt hält nur die Statusanzeige in der Liste korrekt.
- Nach der Ausstellung können Name, Plattformen, Berechtigungen, Ressourcen-Allowlist und der Schalter „Voller Zugriff" geändert werden; bei bereits widerrufenen oder abgelaufenen Schlüsseln kann nur der Name geändert werden.
- Voller Zugriff ist ein Schalter pro Schlüssel: ist er an, werden Schreiboperationen im Umfang des Schlüssels direkt ausgeführt, ohne Zustimmung pro Operation (auch destruktive Aktionen). Sowohl bei der Ausstellung als auch beim Bearbeiten muss eine 5-Sekunden-Risikowarnung durchgelesen werden; der Countdown lebt nur im Frontend.
- Der Widerruf tritt sofort in Kraft. Nach Widerruf oder Ablauf kann der Schlüssel auf der Seite „gelöscht" werden — entfernt wird nur die Zeile des Schlüssels; Aktivitätslog und Zustimmungsdatensätze bleiben erhalten.
- Einstieg: **Einstellungen → Bot keys** (`/settings/bot`). `/bot` leitet auf die neue Adresse weiter; die Zustimmungsseite liegt weiterhin unter `/bot/approvals/{uid}`.

Die Websiten zum Ausstellen und Verwalten von Schlüsseln erfordern `features.botkeys` an; damit eine OAuth-App Benutzern Schlüssel ausstellen kann, muss `bot.keys` in den Client-Scopes der App registriert und in `clients` in `config/botkeys.php` dem passenden Audience zugeordnet sein (Plugins können sich auch über den `bot.clients`-Hook registrieren — siehe „Erweiterungspunkte" unten). Von einer App ausgestellte Schlüssel können nur auf der Plattform dieser App bleiben, und Benutzer können sie auch auf der Seite nicht auf eine andere Plattform verschieben.

`bot.keys` wird auf der Autorisierungsseite als **hohes Risiko** gelistet: standardmäßig nicht angehakt, und das Anhaken erfordert vor dem Senden eine weitere Bestätigung. Die Risikostufen stehen in [OpenID Connect](oidc.nomen) unter „Scopes und Risiko". Auf Sites mit dem Schnell-Login-Plugin überspringen Erstanbieter-Apps die gesamte Bestätigungsseite, Benutzer sehen diesen Hinweis also nie.

## Wie Benutzer es verwenden

Öffne **Einstellungen → Bot keys**, gib einen Namen ein, hake die Plattformen an, wähle in jeder Plattform die Berechtigungen nach „Ressource → Stufe" (keine / lesen / schreiben, schreiben enthält lesen), hake bei Bedarf die Site-Allowlist an und wähle dann die Gültigkeit. Damit die Schreiboperationen dieses Schlüssels keine Zustimmung brauchen, schalte „Vollen Zugriff erlauben" an und bestätige nach dem Durchlesen der 5-Sekunden-Warnung. Der Schlüssel wird nur einmal angezeigt.

Unter der Berechtigungstabelle jeder Plattform gibt es eine feste Zeile, „Von diesem BotKey erstellte Inhalte", immer angehakt und nicht abhakbar. Sie erweitert nur die Ressourcen, die dieser Schlüssel erreichen kann, ohne zusätzliche Berechtigungen zu vergeben: ist nur Lesen gewählt, sind auch eigene Erstellungen nur lesbar; mit Schreibberechtigung sind eigene Erstellungen nicht durch die Site-Allowlist eingeschränkt.

Die Liste zeigt für jeden Schlüssel den Status (aktiv / abgelaufen / widerrufen), die Plattformen, eine Berechtigungsübersicht, Erstellzeit, Ablaufzeit und letzte Verwendungszeit. Aktive Schlüssel können bearbeitet oder widerrufen werden; abgelaufene und widerrufene können gelöscht werden.

Standardmäßig werden Schreibaufrufe eines Bots nicht direkt ausgeführt: er erhält `202` und eine Zustimmungsadresse, der Benutzer prüft die Übersicht unter `/bot/approvals/{uid}` und stimmt zu, dann führt der Server den gespeicherten Input aus und der Bot pollt das Ergebnis. Mit vollem Zugriff auf dem Schlüssel entfällt dieser Schritt.

Zustimmungen verlangen, dass die Person sich bestätigt: mit aktiviertem 2FA muss sie sich innerhalb der letzten 10 Minuten verifiziert haben; ohne 2FA muss sie sich innerhalb der letzten 10 Minuten erneut angemeldet haben.

## Beispiel-Scopes dieser Site

Der Kern liefert nur einen Satz „Operationen dieser Site" — keine Geschäfte Dritter:

| Scope | Ressourcengruppe | Stufe | Was er kann |
| --- | --- | --- | --- |
| `site.authorizations.read` | Autorisierte Apps | Lesen | Die Apps auflisten, die der aktuelle Benutzer autorisiert hat |
| `site.authorizations.revoke` | Autorisierte Apps | Schreiben | Autorisierung und Tokens einer App widerrufen |
| `site.apps.read` | Entwickler-Apps | Lesen | Die Open-Platform-Apps auflisten, die man besitzt |
| `site.apps.write` | Entwickler-Apps | Schreiben | Open-Platform-Apps erstellen / ändern / löschen, die man besitzt |

Jede Schreiboperation läuft über die Zustimmung: der Bot ruft `POST /bot-api/v1/actions` auf, erhält `202` und eine Zustimmungsadresse; nach der Zustimmung durch den Benutzer führt der Server den gespeicherten Input aus und der Bot pollt `GET /bot-api/v1/operations/{uid}`.

Über einen Schlüssel erstellte Open-Platform-Apps vermerken die Schlüssel-uid in `oauth_clients.created_by_bot_key`; in der Antwort von `apps.list` markiert `owned_by_key`, welche Apps dieser Schlüssel selbst erstellt hat.

## Erweiterungspunkte

Der Kern lässt für alle vier Bereiche — Plattformen, Berechtigungen, Ressourcen, Zustimmungen — Hooks offen, Plugins müssen den Kerncode also nicht anfassen:

| Hook | Typ | Zweck |
| --- | --- | --- |
| `bot.scopes` | filter | Audiences / Scopes für Ökosystem-Plattformen ergänzen oder label / risk / group ändern |
| `bot.clients` | filter | „OAuth-Client → ausstellbare Plattform"-Zuordnungen ergänzen, ohne die Site-Konfiguration anzufassen |
| `bot.resources` | filter | Die Ressourcenliste einer Plattform übernehmen; nur bei Rückgabe von `null` greift der Provider aus der Konfiguration |
| `bot.resource.allowed` | filter | Andere Ressourcentypen als `sites` prüfen (Projekte / Repositories / Kanäle) |
| `bot.key.create` | filter | Den `plan` vor der Erstellung ansehen / ändern (Name, Plattformen, Gültigkeit, `full_access`) oder per Exception ablehnen |
| `bot.action` | filter | Aktionen dieser Site registrieren, ersetzen oder entfernen |
| `bot.action.approval` | filter | Entscheiden, ob eine Aktion diesmal Zustimmung braucht |
| `bot.approval.ttl` | filter | Die Zustimmungsgültigkeit anpassen (60–3600 Sekunden) |
| `bot.verify` | filter | Das Urteil ändern, bevor die Verifizierungsantwort an die Ressourcen-Site zurückgeht |

Einige Vereinbarungen:

- **Ressourcenlisten**: Der Anfangswert von `bot.resources` ist `null`. Ein Plugin, das ein Array zurückgibt, übernimmt (ein leeres Array heißt: die Plattform hat keine wählbaren Ressourcen, und der Provider wird nicht angefragt); nur bei Rückgabe von `null` greift `provider` aus `config/botkeys.php`. Eine neue Plattform eines Plugins braucht nur `resources.label` in `bot.scopes`, damit die Ausstellungsseite diesen Block rendert.
- **Ressourcen außer sites**: `bot.resource.allowed` erhält den vom Kern berechneten Boolean und kann erlauben oder ablehnen. Die Ressourcen-Site übergibt beim Aufruf von `/bot-api/verify` weiterhin nur eine `resource`-Zeichenfolge; wie sie interpretiert wird, vereinbaren Plugin und Ressourcen-Site.
- **Prüfungen vor der Erstellung**: Der von `bot.key.create` zurückgegebene `plan` wird vom Kern erneut validiert — ein Plugin kann darüber keine nicht existierenden Scopes hinzufügen, einem Client andere Plattformen anhängen oder die Gültigkeit über das Site-Limit hinaus verlängern.
- **Zustimmungspolitik**: Das 6. Argument von `BotActions::register()` kann `'always'` / `'never'` / ein Callback sein. Standardmäßig folgt sie dem Risiko (Lesen wird direkt ausgeführt, Schreiben und destruktive Aktionen brauchen Zustimmung). `bot.action.approval` ist das letzte Tor — eine Rückgabe von `false` lässt auch destruktive Aktionen direkt ausführen, also erst nachdenken, bevor man es einhängt.
- **Voller Zugriff**: Mit `full_access` auf dem Schlüssel wird die Standard-Zustimmung komplett übersprungen (auch destruktive); ein Plugin kann trotzdem `true` aus `bot.action.approval` zurückgeben, um eine Aktion wieder in die Zustimmung zu schicken. Dieser Schalter erweitert die Scopes des Schlüssels nicht — er fragt nur nicht mehr jedes Mal einen Menschen.
- **Event-Aufbewahrung**: Der Scheduler bereinigt `bot_events` stündlich nach `events.retention_days` (Standard 90 Tage; `0` heißt nie bereinigen).

## Konfiguration für Ressourcen-Sites

Eine Site-private Datei, `config/botkeys.php` (wird bei Upgrades nicht überschrieben):

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // OAuth-Client von Space auf dieser Site
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // Gültigkeitsdauer der Freigabe (Sekunden), begrenzt auf 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // Aufbewahrungstage für bot_events; 0 = nicht bereinigen
        'retention_days' => 90,
    ],
];
```

- Die Schlüssel von `scopes` sind die Scopes, die die Ressourcen-Site kennt; die Ressourcen-Site führt einen passenden Katalog, und beide Seiten richten sich nach der Antwort von `/bot-api/scopes?audience=...` dieser Site.
- `group` / `level` sind optional: gesetzt verschmelzen sie zu einer Zeile der Berechtigungstabelle, wobei `level` `read` oder `write` ist; ungesetzt bekommt jeder Scope eine eigene Zeile, das alte Layout. `own` fügt der Kern automatisch hinzu — hier nicht nötig zu erklären.
- `resources` wird nur für Audiences geschrieben, die „Auswahl pro Site" brauchen. `provider` ist der Nur-Lese-Listen-Endpunkt der Ressourcen-Site; Anfragen tragen `X-Bot-Key` (der Wert stammt aus der Umgebungsvariable, auf die `provider_key_env` verweist).
- `clients` entscheidet, welche OAuth-App für welchen Audience Schlüssel ausstellen darf; nicht registrierte Clients bekommen `bot.keys` nie.

## Verifizierungs-Endpunkt

Die Ressourcen-Site authentifiziert sich mit ihren eigenen OAuth-`client_id` / `client_secret` per Basic-Auth:

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

Antwort:

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` und `key.resources` enthalten nur die Plattform des Aufrufers; `key.uid` ist die Grundlage, mit der die Ressourcen-Site festhält, „welcher Schlüssel das gebaut hat", und `can_manage_own` ist schlicht, ob `own` in der Liste steht. Ein ungültiger / abgelaufener / widerrufener Schlüssel gibt `200` + `{"active": false}` zurück; falsche Client-Anmeldedaten geben `401` zurück. Sowohl `sub` als auch `id` sind App-scoped Subjects, die pro aufrufendem Client erzeugt werden und mit `/api/userinfo` übereinstimmen.

## Integrations-Checkliste für Ressourcen-Sites

1. Füge in der Nomen / ID-Verwaltung dem OAuth-Client der Ressourcen-Site `bot.keys` hinzu.
1. Definiere den Scope-Katalog unter `audiences` in `config/botkeys.php` und ordne den Client in `clients` einem Audience zu.
1. Die Ressourcen-Site speichert `client_id` / `client_secret` nur in ihrer Server-seitigen Konfiguration.
1. Rufe bei jeder Anfrage zuerst `/bot-api/verify` auf, mit scope und resource.
1. Ordne `user.sub` dem lokalen Konto der Ressourcen-Site zu; gibt es kein lokales Konto, bitte den Benutzer, sich einmal anzumelden.
1. Speichere `key.uid` beim Erstellen von Ressourcen als Ersteller; bei der Entscheidung, ob etwas geändert / gelöscht werden kann, prüfe neben `scope_ok` auch „wurde es von diesem Schlüssel gebaut".
1. Stelle Schreiboperationen in eine Warteschlange und gib `202` + die Zustimmungsadresse zurück; validiere Schlüssel und Payload-Hash vor der Ausführung erneut.
1. Die Zustimmungsseite zeigt Operationsübersicht, Quell-IP und Schlüsselpräfix; vor der Zustimmung ist eine kürzliche Anmeldung erforderlich.
1. Logge Ereignisse, aber logge nie den rohen Schlüssel.

## Fehlersuche

| Symptom | Prüfe |
| --- | --- |
| `active:false` | Der Schlüssel ist abgelaufen oder widerrufen, oder diese Plattform steht nicht auf dem Schlüssel |
| `scope_ok:false` | Der angefragte Scope steht nicht in den Berechtigungen des Schlüssels für diese Plattform |
| `resource_ok:false` | Die Ressource steht nicht in der bei der Ausstellung angehakten Allowlist und wurde nicht von diesem Schlüssel erstellt |
| 401 | `client_id` / `client_secret` der Ressourcen-Site sind falsch |
| 503 | Die Ressourcen-Site erreicht den Verifizierungs-Endpunkt nicht, oder ihre eigene Konfiguration ist unvollständig |
| Benutzer passt nicht | Der Benutzer hat sich nie auf der Ressourcen-Site angemeldet, oder die `sub`-Zuordnung fehlt |
| Falscher Status in der Liste | Der Scheduler läuft nicht: crontab sollte `php bin/nomen schedule run` jede Minute aufrufen |

## Plugin-Hooks

- `bot.scopes`: Audiences / Scopes ergänzen oder ändern.
- `bot.clients`: OAuth-Client → Plattform-Zuordnungen ergänzen.
- `bot.resources`: Die Ressourcenliste der Ausstellungsseite übernehmen; eine `null`-Rückgabe greift zum Provider.
- `bot.resource.allowed`: Andere Ressourcentypen als `sites` prüfen.
- `bot.key.create`: Vor der Erstellung prüfen / verschärfen; kann per Exception ablehnen.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: nach Ausstellung, Bearbeitung, Widerruf oder Löschung.
- `bot.verify`: Kann das Urteil ändern, bevor die Verifizierungsantwort zurückgegeben wird.
- `bot.action`: Aktionen dieser Site registrieren oder ersetzen.
- `bot.action.approval`: Entscheiden, ob diese Aktion Zustimmung braucht.
- `bot.approval.ttl`: Die Zustimmungsgültigkeit anpassen.
- `bot.approval.decide`: nachdem der Benutzer zugestimmt oder abgelehnt hat.
- `bot.event`: nachdem ein Ereignis geschrieben wurde.

## Sicherheitsgrenzen

- Der rohe Schlüssel erscheint genau einmal; er wird nie in Logs oder Aktivitätsdatensätzen aufgezeichnet.
- Ein BotKey ist kein OAuth-Token; `/api/userinfo`, Passwortänderungen, 2FA und Verwaltungs-Endpunkte akzeptieren ihn nicht.
- Plattformen, Berechtigungen und Ressourcen-Allowlist können nach der Ausstellung verschärft werden; die Gültigkeit kann nicht verlängert werden — stell einen neuen Schlüssel aus.
- Alle Schreiboperationen brauchen Zustimmung, und eine Zustimmung ist an den SHA-256-Hash des Inputs gebunden; der Inhaltstausch nach der Zustimmung bewirkt nichts.
- Gib jedem KI-Tool seinen eigenen Schlüssel, ausgegeben mit dem kleinsten Scope und der kürzesten Gültigkeit, und widerrufe ihn, wenn er fertig ist.
