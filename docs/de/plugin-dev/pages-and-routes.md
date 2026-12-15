<h1>Seiten und Routen</h1>

Ein Plugin kann Adressen auf drei Arten bereitstellen, jeweils mit anderem Zweck:

| Art | Adresse | Geeignet für |
| --- | --- | --- |
| Spezialseite | `/special/<slug>` | Statusseiten, Infoseiten, Prüfseiten für Administratoren |
| Mountpunkt + Route | Selbst festgelegt, standardmäßig `/example` | Der eigentliche Einstieg des Plugins; der Site-Administrator kann den Pfad ändern |
| Nur Route registrieren | Fester Pfad | Interne Schnittstellen, Ressourcenausgänge, Callback-Adressen |

## Spezialseite

Es genügt, sie im Manifest zu registrieren; eine Route muss nicht geschrieben werden:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

Das Slug kann Schrägstriche enthalten: `"pages/allpages"` ergibt `/special/pages/allpages`; ein eigenes Plugin-Präfix ist nicht erforderlich.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- Die Handler-Funktion gibt einen **HTML-String** zurück; das Kernsystem legt ihn in die Vorlage `templates/special.php` (Titel und Breadcrumbs übernimmt die Vorlage).
- `access` ist `public`, `auth`, `admin` oder `can:bookmarks.manage` (bei mehreren `can:a|b` schreiben). `auth` leitet nicht angemeldete Benutzer mit 302 zur Anmeldeseite und nimmt die Rücksprungadresse mit; `admin` blockiert zusätzlich Nicht-Administratoren; `can:` verlangt Anmeldung und die entsprechende Fähigkeit.
- `styles` ist eine Liste von Adressen zusätzlicher Stylesheets, die im \<head\> der Seite auftauchen; die Stil-Dateien sendest du selbst über eine Route oder einen Mountpunkt.
- `title` wird als englische Originalphrase geschrieben und beim Rendern durch `t()` übersetzt.

Der Vorteil von Spezialseiten ist, dass man sich um nichts kümmern muss: feste Adresse, kein Platz in der Navigation, und die Vorlage passt zur Skin der Site. **Wenn du eine Spezialseite verwenden kannst, baue keine eigene Route.**

## Mountpunkt + Route

Der Mountpunkt legt fest, »welche öffentliche Adresse dieses Plugin einnimmt«; der Site-Administrator kann sie im Backend auf der Seite »Anschlusspunkte« sehen und ändern:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` bezieht sich auf den Schlüsselnamen in `config/plugins/<slug>.json`. Wenn der Administrator den Pfad ändert, schreibt er ihn in diese Datei, und das Plugin liest sie erneut:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` gibt `null` zurück, wenn das Plugin nicht installiert ist; in der eigenen Site kannst du einfach auf den Standardwert zurückfallen.

Die Routen müssen in `boot` registriert werden; der Pfad wird von `basePath()` genommen:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### Pfadparameter

`{name}` matcht ein Segment (ohne `/`), `{path:.*}` matcht mehrere Segmente. Die Parameter werden per **Namen** an die Handler-Funktion übergeben:

```php
final class Controller
{
    public function show(string $slug): void      // entspricht {slug}
    {
        // ...
    }

    public function asset(string $path): void     // entspricht {path:.*}
    {
        // ...
    }
}
```

Der Name muss exakt mit dem in `{}` übereinstimmen. Wenn du `$name` schreibst, während in der Route `{slug}` steht, kommt es zu einem Parameterfehler.

Zwei Schreibweisen:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);   // Die Klasse wird instanziiert
Plugins::route('GET', $base . '/health', [Health::class, 'render']);     // statische Methode geht auch
```

### Middleware

Das dritte Argument ist ein Middleware-Array:

| Name | Wirkung |
| --- | --- |
| `auth` | Ohne Anmeldung: 302 auf `/login`, mit Rücksprung-Adresse |
| `admin` | Verlangt zusätzlich zu `auth` Administrator, sonst 403 |
| `can:<Fähigkeit>` | Verlangt, dass der aktuelle Benutzer diese Fähigkeit besitzt, sonst 403; bei mehreren `can:a\|b` schreiben, eine genügt |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

In POST-Handlern musst du CSRF selbst prüfen (`Csrf::verify()`); die Routing-Schicht übernimmt das nicht.

## Zwei globale Wächter

Die beiden Wächter (unverifizierte E-Mail und »Recovery-Modus«) laufen vor den Routen:

- Konten mit unverifizierter E-Mail werden per 302 auf `/activate` umgeleitet. Plugin-Seiten stehen nicht auf der Whitelist, **rechne also nicht damit, unverifizierten Benutzern Seiten anbieten zu können**.
- Wenn der Recovery-Modus aktiv ist, werden normale Seiten blockiert, aber die POST-Endpunkte des Plugins bleiben erreichbar. Wo wirklich geblockt werden muss, entscheidest du selbst:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Reihenfolge der Routen

Plugin-Routen werden **vor** den Kern-Routen registriert; ein identischer exakter Pfad wird vom Kern überschrieben. Also:

- eine Adresse kann ein Plugin nicht überschreiben (das ist Absicht);
- eine besonders breite Wildcard-Route (z. B. `/{path:.*}`) fängt alle Kern-Adressen ab; mach das nicht.

## Statische Ressourcen

Zwei Möglichkeiten:

1. Das Verzeichnis `assets/` + `/plugin-assets/<slug>/<path>`: das Kernsystem hat es bereits registriert, du musst nur die Styles anmelden:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Eine eigene Route registrieren, um Dateien auszuliefern (wenn eine Berechtigungsprüfung nötig ist oder die Datei nicht unter `assets/` liegt). Der `/plugin-assets/` des Kerns liefert nur Whitelist-Typen aus (css, js, Bilder, Fonts, json); der Pfad darf `assets/` nicht verlassen.

Details siehe [Vorlagen und Ressourcen](templates-and-assets.nomen).

## Ein vollständiges Beispiel

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        // ... in die Datenbank schreiben
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<Vorlage>', $Daten, 'default')` verwendet das Standard-Layout der Site; wenn das Plugin ein eigenes Layout mitbringen soll, schreib `'@<slug>/<Layoutname>'`; die Skin kann es weiterhin überschreiben.
