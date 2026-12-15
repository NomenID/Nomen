<h1>Der Weg einer einzelnen Anfrage</h1>

Vom Moment, in dem ein Besucher auf einen Link klickt, bis der Browser das HTML erhält, liegen etwa ein Dutzend feste Schritte dazwischen. Wenn du debuggen willst, „warum greift das hier nicht" oder „warum wurde ich auf eine andere Seite weitergeleitet", ist es schneller, die Schritte der Reihe nach durchzugehen, als überall `var_dump` zu streuen.

## Die Schritte

| # | Wo | Was passiert |
| --- | --- | --- |
| 1 | nginx | Statische Dateien werden direkt ausgeliefert; `try_files` übergibt alle übrigen Anfragen an `public/index.php` |
| 2 | `public/index.php` | Prüft, ob die Seite installiert ist; wenn nicht, 302 auf `/nomen-install/` |
| 3 | Wie oben | Lädt `src/I18n.php`; das globale `t()` wird hier definiert |
| 4 | Wie oben | Gibt die Sicherheits-Header der Antwort aus (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | Liest Cookies, stellt die Sitzung wieder her und entscheidet anhand von `login_ttl` / `login_max_ttl`, ob sie verlängert wird |
| 6 | `I18n::init()` | Legt die Sprache fest: `?lang` \> Kontopräferenz \> Cookie \> Browser \> Standard der Seite |
| 7 | `Plugins::boot()` | Liest `config/plugins.php`, prüft `requires`, registriert Autoload / Hooks / Sonderseiten / Adminseiten / Mount-Points und ruft dann das `boot` jedes Plugins auf |
| 8 | Kern-`Nav::add()` usw. | Registriert die Kernnavigation und die Adminmenüs |
| 9 | Die beiden Schleusen | E-Mail nicht verifiziert → `/activate`; Wiederherstellungsmodus → `/recovery/secure` |
| 10 | `new Router()` | Plugin-Routen werden zuerst geladen, Kernrouten danach (gleichnamige Kernrouten gewinnen); Adminseiten-Routen der Plugins kommen vor den Kernrouten |
| 11 | `Router::dispatch()` | Exakte Übereinstimmung → Übereinstimmung mit Parametern → 404, wenn nichts passt |
| 12 | Controller | Fragt die Datenbank ab, prüft CSRF und bereitet die Daten vor |
| 13 | `Response::view()` | `Skins::template()` findet ein Template → rendert es in `$content` → `Skins::layoutFile()` findet ein Layout → gibt aus |
| 14 | `Url::filterHtml()` | Schreibt die internen Links in einem Modus ohne Pretty-URLs um und übergibt sie dann an den Browser |

## Die beiden Schleusen (Schritt 9)

Beide laufen **vor** dem Routing ab, also fallen auch Plugin-Seiten unter ihre Kontrolle.

**Die E-Mail-Verifizierungsschleuse**: ein Konto, das angemeldet ist, aber noch keine einzige Zustelladresse verifiziert hat, bekommt ein 302 auf `/activate` – außer für Seiten, die zum Aktivierungsablauf selbst gehören. Die Whitelist ist `/activate*`, `/logout`, `/settings/emails/verify*`.

Zwei Ausnahmen werden nicht blockiert:

- `/nomen-api*`: Die Site-API entscheidet selbst anhand von Token über Berechtigungen; würde sie auf die Aktivierungsseite umgeleitet, wäre sie nicht mehr programmatisch zugänglich.
- `/.well-known/openid-configuration` und `/oidc/*`: Das Discovery-Dokument und die öffentlichen Schlüssel von OIDC müssen anonym erreichbar sein.

**Die Schleuse für den Wiederherstellungsmodus**: Sobald ein Konto den sicheren Wiederherstellungsablauf betritt, werden alle **Seiten-GETs** auf `/recovery/secure` zurückgezogen; durchgelassen werden nur `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout` und `/captcha`.

POST / AJAX werden nicht blockiert – die Wiederherstellungsaktionen selbst sind POSTs; würden sie blockiert, wären die Endpunkte nutzlos.

Um diese beiden Zustände selbst in einem Plugin zu prüfen:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // Dieses Konto durchläuft gerade eine Sicherheitswiederherstellung – sollen die eigenen POST-Endpunkte des Plugins ablehnen?
}
```

## Reihenfolge der Routen

```php
$router = new Router();

Plugins::applyRoutes($router);   // Plugin-Routen
Admin::applyRoutes($router);     // Datenendpunkte der Plugin-Adminseiten
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... Kernrouten
```

Plugin-Routen registrieren sich zuerst, aber die spätere Registrierung durch den Kern überschreibt sie mit **gleichnamigen exakten Pfaden**. Also:

- Plugins können Kern-Einstiegspunkte wie `/login` und `/oauth/*` nicht überdecken – das ist beabsichtigt;
- Umgekehrt könnte ein Plugin mit einer einzigen sehr breiten Wildcard-Route eine große Menge Adressen abfangen – tu das nicht.

## Rendern

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: aktuelles Skin → Standard-Skin → Kern-`templates/`.
1. Nach `extract($data)` wird das Template `require`d und in `$content` gepuffert.
1. `Skins::layoutFile('default')`: aktuelles Skin → **Standard-Skin** (es gibt kein Fallback im Kern, also muss ein Skin alle drei Layouts mitbringen).
1. Die gepufferte Layout-Ausgabe geht als Ganzes durch `Url::filterHtml()` – nur in einem Modus ohne Pretty-URLs werden interne Links umgeschrieben.

`Response::viewPartial()` durchläuft den ersten und zweiten Schritt, legt kein Layout darum und gibt direkt einen String zurück. Plugins verwenden es, um eigene Fragmente zusammenzusetzen.

## In welchem Schritt die Hooks laufen

| Hook | Wann |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | Im Controller, rund um Sitzungsänderungen |
| `nav.items` | Wenn das Layout `Nav::items()` aufruft |
| `layout.head` / `layout.body.start` / `layout.body.end` | Beim Rendern des Layouts (vom Skin aufgerufen) |
| `footer.links` / `footer.html` | In `Footer::render()` |
| `homepage.sections` / `homepage.links` | Beim Rendern der Startseite |
| `admin.*` | Bevor `/api/admin/*` Daten zurückgibt |
| `meta.tags` | Nachdem die Meta-Tags im head zusammengebaut sind |

Die vollständige Liste findest du in [Hook-Referenz](../hooks/index.nomen).

## Die Reihenfolge zum Debuggen

Wenn etwas schiefgeht, lokalisiere zuerst den Schritt:

| Symptom | Ungefähr welcher Schritt |
| --- | --- |
| Ständiges 302 auf `/activate` | Schritt 9, die E-Mail-Schleuse |
| Ständiges 302 auf `/recovery/secure` | Schritt 9, der Wiederherstellungsmodus |
| 404, aber die Adresse stimmt | Schritt 11 hat nichts gematcht (Plugin-Route nicht registriert? Pretty-URLs nicht konfiguriert?) |
| 500 und die Seite ist nur reiner Text | `ErrorPage`-Fallback; schau ins Fehlerprotokoll |
| Styles werden nicht geladen | Schritt 1 (nginx hat `/plugin-assets/` abgefangen) oder Schritt 13 (Assets nicht registriert) |
| Alle internen Links sind zu `?page=` geworden | Der Modus ohne Pretty-URLs ist aktiv; das ist normal |
