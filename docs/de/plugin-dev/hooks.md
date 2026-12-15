<h1>Hooks</h1>

Hooks sind Schnittstellen, die der Kern bewusst offen lässt. Es gibt zwei Arten: `run` bedeutet „Etwas ist passiert, hier eine Benachrichtigung“, `filter` bedeutet „Diesen Wert kannst du noch ändern“.

**Ob Passwortprüfung, Zwei-Faktor-Verifizierung und Wiederherstellungsprüfung „durchgehen“, entscheidet weiterhin der Kern**; ein Plugin kann für Benutzer keine Verifizierung überspringen. Willst du anhand von IP, Gerät oder Risikowert entscheiden, ob „dieser Login erst einmal geblockt werden soll“, nutze `auth.login.pre` / `auth.register.pre`: Sie können nur durchlassen, ablehnen oder eine zusätzliche Mensch-oder-Maschine-Prüfung verlangen; sie bekommen das Passwort nicht und können den zweiten Faktor nicht umgehen.

## Zwei Semantiken

|  | Der Callback erhält | Der Callback gibt zurück | Wer betroffen ist |
| --- | --- | --- | --- |
| `run` | Ereignisparameter | `null` / `true` weiter, `false` unterbricht | Nur die nachfolgenden Callbacks |
| `filter` | aktuellen Wert + Kontextparameter | `null` nichts ändern, andere Werte ersetzen | Das Ergebnis, das der Kern erhält |

Callbacks von `run` **können nur `null`, `true` oder `false` zurückgeben**. Andere Werte wie Arrays oder Strings werfen eine `UnexpectedValueException`, der ganze Request endet mit 500 – das ist die häufigste Falle, etwa `return $this->log(...)` ist falsch.

`run`-Ereignisse sind standardmäßig unterbrechbar (der erste Callback, der `false` zurückgibt, stoppt alle folgenden). In Ereignissen, die als `abortable: false` deklariert sind, wirft die Rückgabe von `false` direkt eine `RuntimeException`.

## Im Manifest registrieren

Drei Schreibweisen, Priorität standardmäßig 10; je kleiner die Zahl, desto früher läuft der Callback:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

Du kannst sie auch im Code registrieren (in `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

Was sich im Manifest ausdrücken lässt, braucht keinen Code: Registrierungen im Code sind schwerer zu entdecken; beim Prüfen musst du an zwei Stellen nachsehen.

## Callbacks anderer entfernen oder ersetzen

Plugins müssen den Code der anderen nicht ändern: Wer später geladen wird, kann entfernen, was der andere registriert hat:

```php
use Nomen\Src\Hooks;

// Nach Callback entfernen, unabhängig von der damals verwendeten Priorität
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// Nur auf einer bestimmten Priorität entfernen
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// Das gesamte Event leeren
Hooks::removeAll('homepage.sections');
```

`remove()` gibt zurück, ob wirklich entfernt wurde. Auch unter Aliasnamen (`Hooks::alias()`) registrierte alte Namen zählen mit; du musst nicht an zwei Stellen entfernen.

Kernverhalten ersetzt du, indem du deine eigene Implementierung auf `Hooks::EARLY` registrierst und den Callback des Kerns mit `remove()` entfernst. Der Ursprung von Kern-Callbacks wird als `core` markiert; `php bin/nomen hooks` zeigt, wer an jedem Ereignis hängt.

Prioritätskonstanten: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). Zahlen sind weiterhin erlaubt.

## Kontext im Callback prüfen

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // Selbst ausgelöst, nicht noch einmal verschachteln
    }

    // Wie oft dieses Event in dieser Anfrage lief; praktisch für „nur beim ersten Mal verarbeiten“
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: Anzahl der Auslösungen im aktuellen Request, einschließlich der abgebrochenen.
- `Hooks::doing($event)`: ob man sich gerade im Callback-Stack dieses Ereignisses befindet (nützlich bei verschachtelten Auslösungen).
- `Hooks::current()`: Name des aktuell ausgeführten Ereignisses; außerhalb eines Callbacks gibt es `null` zurück.

## all: ein Hook für alle Ereignisse

Für Fehlersuche, Tracking und Statistik musst du nicht jedes Ereignis einzeln registrieren:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Er wird vor jedem Ereignis aufgerufen und bekommt Ereignisname und Parameter-Array. **Der Rückgabewert wird immer ignoriert**, und er kann auch nichts unterbrechen – zum Ändern von Werten registrierst du weiterhin das konkrete Ereignis. `all` selbst löst nicht wieder `all` aus; es gibt keine Rekursion.

## Die filter-Schreibweise

Der erste Parameter ist der aktuelle Wert, die folgenden Parameter sind der Kontext:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

`null` zurückzugeben bedeutet: nichts ändern. Willst du „andere zuerst, ich räume am Ende auf“, setze `priority` etwas größer.

**Der Rückgabewert von `filter` wird unverändert übernommen**. Wenn du also Strings in Hooks wie `meta.tags` oder `layout.head` einsetzt, musst du enthaltene Benutzereingaben selbst escapen: `htmlspecialchars()`.

## Einige häufig genutzte

### `auth.notice` / `homepage.sections`: Inhalte in Seiten einfügen

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // Jemand anderes hat schon geschrieben, nicht überschreiben
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` sitzt unterhalb des Kopfbereichs von Login- und Registrierungsseite und greift in beiden Render-Pfaden (PHP und Vue); es ist der einfachste Ort, um eine Ankündigung zu platzieren. `homepage.sections` ist ein Array: Gib ein Array von HTML-Fragmenten zurück, das an den Standardinhalt der Startseite angehängt wird.

### `nav.items`: Links zur Navigation hinzufügen

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

PHP-Layout und Vue-Shell teilen sich dieses Ergebnis; einmal ergänzt, ist es auf beiden Seiten da. `href` muss eine interne Adresse oder eine vollständige absolute Adresse sein.

### `user.registered` / `user.login.succeeded`: eigene Aufzeichnungen führen

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] Neuer Benutzer {$userId}");
}
```

Für `run`-Callbacks gilt: **kein Rückgabewert** bedeutet `null`; schreibe keinen Ausdruck außer `return true;`.

### `meta.tags`: Meta-Tags hinzufügen

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Einträge, die mit `og:` beginnen, werden als `property` ausgegeben, alle übrigen als `name`. Die Werte werden einmal escaped.

### `oauth.authorize.quick`: Bestätigungsseite überspringen

Das ist ein Produktstrategie-Hook; der erste Parameter, den er bekommt, ist `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // Keine First-Party-App, normaler Bestätigungsablauf
    }

    return 'example-quick-login';          // nicht leer = ohne Bestätigung; die Callback-Adresse enthält spicallogin=<dieser Wert>
}
```

Der zurückgegebene String wird als `spicallogin`-Parameter an die angebundene Partei gesendet – lege also keine Benutzerdaten hinein. Die Entscheidungslogik musst du selbst klar formulieren; standardmäßig `null` zurückzugeben ist am sichersten.

Bereits autorisierte Anwendungen werden direkt weitergeleitet (der Benutzer hat vorher zugestimmt); noch nicht autorisierte zeigen zuerst eine Zwischenseite (Häkchen-Animation) und senden dann automatisch ab. Die Zwischenseite enthält kein `spicallogin`, damit die angebundene Partei nicht erneut einen Hinweis einblendet.

### `oauth.authorize.quick.settings`: Einstellungs-Einstieg der Zwischenseite

Auf der Zwischenseite steht „Schnelle Anmeldung kann jederzeit in den Einstellungen deaktiviert werden“; dieser Hook bestimmt, wohin der Link führt:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // nur siteinterne Pfade; leerer String = Link nicht anzeigen
}
```

Ausgelöst wird er nur, wenn `oauth.authorize.quick` die schnelle Anmeldung freigegeben hat und eine Zwischenseite gerendert werden soll. Der Kern legt die Adresse von Plugin-Einstellungsseiten nirgends fest.

### `oauth.scopes`: Das Plugin ergänzt eigene Scopes

Gib die vollständige Tabelle „scope =\> Beschreibung auf der Autorisierungsseite“ zurück. Der Kern bringt `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys` mit; das Plugin fügt einfach eigene Einträge hinzu. Autorisierungsseite, App-Registrierung und OIDC-Discovery-Dokument lesen sie gemeinsam:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

Ein Scope regelt nur, „ob man es bekommt“; die Daten musst du selbst in `userinfo.claims` (`/api/userinfo`) oder `oidc.claims` (id\_token) ergänzen. Die Anwendung muss den Scope außerdem bei der Registrierung ankreuzen, sonst wird er in Autorisierungsanfragen verworfen.

## Risikokontrolle bei Login / Registrierung: `auth.login.pre` / `auth.register.pre`

Diese beiden sind Hooks zum „Blockieren“; sie geben ein Array zurück:

| Schlüssel | Bedeutung |
| --- | --- |
| `decision` | `allow` (durchlassen), `block` (ablehnen), `challenge` (Mensch-oder-Maschine-Prüfung verlangen), `degraded` (abhängiger Dienst nicht verfügbar) |
| `message` | fertig formulierter Text für den Benutzer; leer lässt der Kern einen eingebauten Fallback-Text verwenden |
| `payload` | wird nur in AJAX-Fehlerantworten aufgenommen, damit das Frontend selbst damit umgeht (z. B. Proof-of-Work auslösen) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // nur für Passwort-Anmeldung zuständig, andere Wege durchlassen
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision bleibt allow
    }

    return [
        'decision' => 'block',
        'message'  => 'Anmeldeversuch abgelehnt, bitte später erneut versuchen',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` deckt Passwort-, E-Mail-Code- und Drittanbieter-Login ab; `auth.register.pre` deckt die Kern-Registrierungsseite und die erstmalige Kontoerstellung über Drittanbieter ab. `context` enthält `identifier`, `accounts` (nur `id` / `username` / `email`), `ip` und `user_agent` – **kein Passwort**. `challenge` zurückzugeben lässt diesen Client beim nächsten Versuch ein Bild-CAPTCHA verlangen.

Ist der Risikokontroll-Dienst selbst nicht verfügbar, wähle ausdrücklich eine Strategie: gib `allow` (durchlassen) oder `degraded` (ablehnen und „Dienst nicht verfügbar“ melden) zurück. Lass keine Exception aus dem Hook austreten – das würde den Login für alle auf 500 setzen.

Zum Aufzeichnen von Fehlversuchen und Melden von Risiko-Ergebnissen nutze `auth.login.failed` (`message, userId, context`). Für erfolgreiche Logins nutze `user.login.succeeded`, für erfolgreiche Registrierungen `user.registered`.

`auth.page` (`page, context`) wird vor dem Rendern der Login-, Registrierungs- und Temporärschlüssel-Seiten ausgelöst; es eignet sich für Geräte-Cookies oder um einen Challenge-Zustand vorzubelegen. Es läuft nur, wenn diese Seiten wirklich gerendert werden, nicht bei jedem Request.

## Absicherung von Passwort-/Wiederherstellungsabläufen: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Diese drei Hooks verwenden dieselbe Entscheidungsform wie die Login-Risikokontrolle, haben aber **kein `challenge`** – Passwort- und Wiederherstellungsabläufe haben keinen Mensch-oder-Maschine-Einstieg. `decision` kann nur `allow` (durchlassen), `block` (diesen Vorgang abbrechen) oder `degraded` (abhängiger Dienst nicht verfügbar) sein, `message` ist der fertig formulierte Text, `payload` wird nur in AJAX-Fehlerantworten aufgenommen.

`user.password.change.pre` wird ausgelöst, bevor das Passwort als neuer Hash geschrieben wird; es deckt vier Einstiege ab, unterschieden über `context.source`: `settings` (Passwortänderung in den Einstellungen), `recovery` (Passwortänderung im Wiederherstellungsablauf), `email_code` (Zurücksetzen per E-Mail-Code), `admin` (Zurücksetzen durch den Administrator, zusätzlich mit `admin_id` / `admin_username`). `context.new_password` ist das **neue Passwort im Klartext**; geeignet für den Abgleich gegen schwache Passwörter oder Leak-Datenbanken. Achte selbst darauf, es nicht in Logs zu schreiben.

Längenprüfung, Passwortbestätigung und Prüfung des alten Passworts laufen im Kern schon vorher ab; das Plugin greift den Fall „Prüfung bestanden, aber die Richtlinie erlaubt es nicht“ ab.

`recovery.submit.pre` wird ausgelöst, bevor der Wiederherstellungsantrag in die Datenbank geschrieben und Benachrichtigungen gesendet werden; `context` enthält `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip` und `user_agent`. Wird er abgefangen, führt das zurück zur Antragsseite mit erhaltenen Eingaben; es entsteht kein Ticket.

`recovery.review.pre` wird ausgelöst, bevor der Administrator den Wiederherstellungslink genehmigt, ablehnt oder erneut sendet; `context.action` ist `approve` / `reject` / `resend`. Zusätzlich gibt es `request` (Ticketzeile), `user` (Kontenzeile), `admin_id`, `admin_username` und `note`. Geeignet für standortspezifische Richtlinien wie „Risikoreiche Tickets müssen von zwei Personen geprüft werden“.

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // Admin-Zurücksetzung unterliegt nicht der Passwortrichtlinie für normale Benutzer
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision bleibt allow
    }

    return [
        'decision' => 'block',
        'message'  => 'Dieses Passwort steht in einem Leak, bitte ein anderes wählen',
    ];
}
```

## Mensch-oder-Maschine-Prüfung: `auth.human_check`

Will eine Site die arithmetische CAPTCHA-Prüfung des Kerns durch Lösungen wie PoW oder Drittanbieter-Challenges ersetzen, nutze diesen filter:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // CAPTCHA nicht anzeigen
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // bereits bestanden, CAPTCHA überspringen
    }

    return $check;
}
```

- `required`: ob bei diesem Mal ein CAPTCHA verlangt wird; bei `false` zeigt die Seite kein Eingabefeld.
- `verified`: das Plugin hat die Mensch-oder-Maschine-Prüfung bereits abgeschlossen; bei `true` prüft der Kern das CAPTCHA nicht mehr.
- `context.page` ist `login` / `register`; `context.stage` ist `render` (Seite rendern) / `verify` (beim Absenden).
- Der Standardwert ist das bisherige Verhalten des Kerns: Beim Login entscheidet die IP-Frequenz, bei der Registrierung wird immer verlangt. Nicht-Arrays oder Exceptions werden wie der Standardwert behandelt.

## SEO und Response-Header

### `meta.robots`: noindex steuern

Gib ein Array von Direktiven zurück. Das Admin-Layout ist standardmäßig bereits `noindex, nofollow`; andere Seiten kannst du anhand des Pfads entscheiden:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

Die Direktiven werden zu `<meta name="robots" content="noindex, nofollow">` zusammengesetzt; ein leeres Array bedeutet, dass diese Zeile nicht ausgegeben wird. `meta.tags` kann `robots` ebenfalls ändern, aber `meta.robots` ist eindeutiger; für Pfad-abhängige Entscheidungen nutze es bevorzugt.

### `http.headers`: Response-Header wie CSP, HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` ist `view` / `json` / `redirect`. Ein Array von Werten wird als mehrere gleichnamige Header gesendet; Zeilenumbrüche in Header-Namen und -Werten werden entfernt.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): vor der Ausgabe des gesamten Seiten-HTML; geeignet zum Injizieren von Analyse-Skripten oder für einheitliche Link-Änderungen.
- `robots.txt` (`body`): vollständigen Textkörper zurückgeben; `Disallow` kann angehängt werden.
- `sitemap.xml` (`xml`): vollständiges XML zurückgeben.

## Anfrage-Lebenszyklus

Diese Hooks kümmern sich nicht um konkrete Funktionen; sie bieten die Nahtstellen der **Anfrage selbst**:

| Hook | Typ | Parameter | Verwendung |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | vor dem Routen-Matching; `false` zurückgeben bedeutet, dass du die Antwort bereits ausgegeben hast und nicht weiter gematcht wird |
| `route.not_found` | run | `method, path` | keine Route getroffen, vor dem einheitlichen 404; `false` zurückgeben bedeutet, dass du es behandelt hast |
| `api.request` | filter | `params` | nach dem Zusammenführen der `/nomen-api`-Parameter, vor der Validierung; Parameter können geändert werden |
| `api.response` | filter | `data` | vor dem Kodieren normaler `/nomen-api`-Antworten |

`request.before` eignet sich für Wartungsseiten, IP-Sperren und siteweite Weiterleitungen; `route.not_found` für benutzerdefinierte Permalinks und Weiterleitungen alter Adressen. Geben beide `false` zurück, **musst du die Antwort selbst senden** (`Response::redirect()` / `Response::view()` / `echo` sind möglich), sonst sehen Besucher einen leeren 200.

## Benachrichtigungen zu Kontoänderungen

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`), `user.deleted` (`userId, username, email`) werden ausgelöst, nachdem die entsprechende Aktion erfolgreich war. `source` ist `settings` / `recovery` / `email_code`; nutze es, wenn du die Quelle der Passwortänderung unterscheiden willst. Der Avatar-Hook liefert den Dateinamen ohne das Präfix `/assets/avatars/`. Sie laufen nach dem Datenbank-Schreiben; der Hook für die Kontolöschung davor.

## Eigene Hooks für Plugins

Auch Plugins können eigene Hooks anbieten, an die andere Plugins andocken. Deklariere sie zuerst in `plugin.json`:

```json
{
    "provides": {
        "bookmarks.saved": "Nach dem Speichern eines Lesezeichens",
        "bookmarks.page.rendered": {
            "description": "Nach dem Rendern des Inhalts der Lesezeichenseite",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

Ein String als Wert ist eine kurze Beschreibung; ein Objekt kann `type` (`run` / `filter`), `args` und `since` mitgeben.

Regeln:

- Hook-Namen müssen mit dem Plugin-Slug und einem Punkt beginnen (`bookmarks.`); für nicht konforme Namen schreibt der Kern einen Logeintrag und überspringt sie.
- Die Deklaration ist nur die Registrierung; ausgelöst wird weiterhin über `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- Du kannst sie auch im Code in `boot` registrieren; die Wirkung ist dieselbe:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => 'Nach dem Speichern eines Lesezeichens',
]);
```

- Andere Plugins abonnieren sie wie normale Hooks – im Manifest unter `hooks` oder in `boot`.
- `php bin/nomen hooks` listet das Kern-Hook-Verzeichnis (Typen, Parameter), die **zur Laufzeit** vorhandenen Listener, welche Hooks Plugins deklariert haben und welche veraltet sind; `php bin/nomen hooks bookmarks.saved` zeigt Typ, Parameter und Listener eines einzelnen Hooks. Das Kern-Verzeichnis liefert `src/HookCatalog.php`; docgen erzeugt es aus `hooks.json`, und CI prüft, ob es veraltet ist.

### Umbenennen und Veralten: `Hooks::alias()`

Soll ein Hook-Name geändert werden, lösche den alten Namen nicht einfach weg – alte Plugins würden stillschweigend wirkungslos. Füge einen Alias hinzu:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Beide Richtungen wirken: Wird der neue Name ausgelöst, laufen die alten Listener weiter; wird der alte Name ausgelöst, laufen auch die neuen Listener. Bei der ersten Verwendung des alten Namens schreibt es einen Veraltungshinweis in `error_log`. **Die Parameter müssen kompatibel bleiben**; ein Alias tauscht nur den Namen, nicht Reihenfolge oder Bedeutung der Parameter.

## Alle Hooks

Die vollständige, nach Domänen gruppierte Liste (Typen, Parameter, Zeitpunkt, auslösende Datei) findest du in [Hook-Referenz](../hooks/index.nomen). Sie wird generiert; entfernt der Code einen Hook und die Dokumentation zieht nicht nach, meldet CI einen Fehler.

## Debugging

Prüfe zuerst, ob das Plugin geladen ist:

```bash
php bin/nomen plugins list
```

Sieh dann nach, ob der Hook registriert wurde. Am schnellsten geht es, vorübergehend in die erste Zeile deines Callbacks zu schreiben:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` schreibt in das Server-Fehlerprotokoll und erscheint nicht auf der Seite. Denk daran, es nach dem Debuggen zu entfernen.

Greift ein Hook auf Vue-gerenderten Seiten nicht, kläre zuerst, welcher Render-Pfad es ist: `auth.notice` läuft in beiden Pfaden, die `admin.*`-Gruppe betrifft nur die Daten, die `/api/admin/*` zurückgibt. Caches oder Frontend-Zustand auf der Seite können es so aussehen lassen, als greife der Hook nicht.
