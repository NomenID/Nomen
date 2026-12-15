<h1>Manifestfelder</h1>

`plugin.json` ist striktes JSON (keine `//`-Kommentare möglich — eine einzige Zeile und das ganze Plugin lädt nicht mehr). Mindestens braucht es `name`, `version` und mindestens einen Eintrag aus `autoload` / `boot`; den Rest ergänzt man nach Bedarf.

Das Manifest aus dem Skelett:

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## Feldübersicht

| Feld | Typ | Beschreibung |
| --- | --- | --- |
| `name` | Zeichenkette | Anzeigename, aufgelistet auf `/special/version` |
| `version` | Zeichenkette | Eigene Versionsnummer des Plugins, unabhängig von der Kernversion |
| `description` | Zeichenkette | **Als englischen Quellsatz schreiben**; beim Rendern läuft er durch `t()`; Übersetzungen liegen in `i18n/<Sprache>.json` |
| `license` | Zeichenkette | SPDX-Kennung, z. B. `Apache-2.0`, `GPL-3.0-only` |
| `author` | Array | Autorenname(n), einer oder mehrere |
| `homepage` | Zeichenkette | URL der Plugin-Vorstellungsseite, von `/special/version` verlinkt |
| `requires.Nomen` | Zeichenkette | Versionsbedingung wie `>=1.2.0`, `>=1.5`; wird sie nicht erfüllt, wird das ganze Plugin übersprungen |
| `requires.php` | Array | Benötigte PHP-Erweiterungen; fehlt eine, wird übersprungen, z. B. `["curl", "fileinfo"]` |
| `autoload` | Objekt | PSR-4: Namensraum-Präfix → Verzeichnis, relativ zur Plugin-Wurzel |
| `boot` | Array | `[Klasse, Methode]`, wird einmal nach allen Registrierungen aufgerufen |
| `hooks` | Objekt | Ereignisname → Callback, siehe [Hooks](hooks.nomen) |
| `nomenCode` | Objekt | NomenCode-Tags / -Funktionen / -Direktiven im Manifest registrieren |
| `provides` | Objekt | Hooks, die man selbst auslöst → Beschreibung; müssen mit Plugin-Slug plus Punkt beginnen; siehe [Eigene Hooks](hooks.md#eigene-hooks) |
| `specialPages` | Objekt | `/special/<slug>`-Seiten |
| `adminPages` | Objekt | `/admin/<slug>`-Seiten |
| `mounts` | Objekt | Deklaration öffentlicher Einstiegspunkte; die Seite „Plugin-Einbindungspunkte" in der Verwaltung zeigt und ändert die Pfade |
| `requires.plugins` | Objekt | Andere Plugins, von denen man abhängt; bestimmt die Ladereihenfolge; fehlen sie, wird nicht geladen |
| `requires.message` | Zeichenkette | Voraussetzungen in NomenCode erklären; ohne Angabe listet die Verwaltung den Status automatisch aus den Abhängigkeiten |
| `permissions` | Objekt | Fähigkeiten (Abilities) und Standardberechtigungen deklarieren |
| `settings` | Objekt | Einstellungsfelder deklarieren; der Kern validiert und speichert sie |
| `assets` | Objekt | Styles / Skripte mit Abhängigkeiten und Seitenbedingungen deklarieren |
| `schedule` | Objekt | Geplante Aufgaben deklarieren |
| `lifecycle` | Objekt | Callbacks für Aktivieren / Deaktivieren / Upgrade / Deinstallieren |

## Die zwei Arten von requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

Der Versionsvergleich nutzt PHP's `version_compare`; Schreibweisen wie `>=`, `<` und `^` werden alle erkannt. Bei Quick-Build-Versionsnummern (`1.5.0+qb.20261112`) wird der Teil nach `+` vor dem Vergleich abgeschnitten, daher braucht die Entwicklung gegen eine qb-Version keine geänderten Bedingungen.

**Eine nicht erfüllte Bedingung erzeugt keine Fehlerseite** — nur eine Zeile in `error_log`, und `php bin/nomen plugins list` zeigt `nicht aktiviert` oder `aktiviert, aber Laden fehlgeschlagen`. Wenn ein Plugin „nicht reagiert", zuerst hier nachsehen.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

Der Präfix muss mit `\\` enden (ein maskierter Backslash im JSON). Die Klasse `Nomen\Plugin\Example\Hooks` entspricht `src/Hooks.php`. Dateiname und Klassenname müssen exakt übereinstimmen, auch in der Groß-/Kleinschreibung — Linux unterscheidet Groß-/Kleinschreibung, und Kleinschreibung-Tests auf Windows täuschen.

Ein Plugin kann mehrere Präfixe registrieren oder eins schreiben, das gar kein `src/`-Verzeichnis braucht (reine Hook-Funktionen, in `boot` geschrieben).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Registrierungsreihenfolge: `autoload` → `hooks` → `provides` (nur registriert) → `specialPages` → `adminPages` → `mounts` → **`boot`**. `boot` kann also alles bereits Registrierte direkt nutzen, aber Code in Hooks darf nicht annehmen, dass `boot` schon gelaufen ist (es läuft als Letztes).

`boot` ist richtig für: Routen registrieren (`Plugins::route()`), Admin-Seiten registrieren (`Admin::page()`), Befehle registrieren (`Plugins::command()`) und Cache-Treiber registrieren (`Cache::registerDriver()`).

Nicht richtig für: Datenbankabfragen, E-Mails senden, Logs schreiben. `boot` wird bei jeder Anfrage ausgeführt.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- Die Adresse ist `/special/<slug>`; der slug ist der Schlüssel hier.
- `title` wird als englischer Quellsatz geschrieben und läuft beim Rendern durch `t()`.
- `access` kann `public`, `auth`, `admin` oder `can:bookmarks.manage` sein (für eine beliebige Fähigkeit `can:a|b` schreiben). `admin` verlangt Anmeldung und Administratorstatus; `can:` verlangt Anmeldung und die jeweilige Fähigkeit; andernfalls 302 zur Anmeldeseite oder 403.
- `handler` liefert eine HTML-Zeichenkette; der Kern setzt sie in die Spezialseiten-Hülle (`templates/special.php`).

Details in [Seiten und Routen](pages-and-routes.nomen).

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` als Zeichenkette ist der Menütext; als `false` bleibt die Seite aus dem Menü heraus (nur direkt über `/admin/<slug>` erreichbar).
- `ability` ist die Fähigkeit zum Ansehen der Seite und zum Aufrufen der Datenschnittstelle; ohne Angabe wird nur `admin.access` verlangt. Menü, Seitenschnittstelle und Controller prüfen sie.
- `group` ist der Name der Seitenleisten-Gruppe; ohne Angabe liegt die Seite flach neben den Kernseiten.
- Ein kleinerer `order` erscheint weiter vorne.

Details in [Admin-Seiten](admin-pages.nomen).

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

Ein Einstiegspunkt ist eine **Deklaration eines öffentlichen Zugangs**, keine Route. Seine Aufgabe: Die Seite „Plugin-Einbindungspunkte" in der Verwaltung listet auf, welche Adresse das Plugin belegt, und der Seitenbetreiber kann den Pfad ändern; die Änderung wird in `config/plugins/<slug>.json` zurückgeschrieben und das Plugin liest sie mit `Plugins::config()` neu ein.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');   // '/example'; wenn nicht installiert, null
```

Die echten Routen werden trotzdem in `boot` mit `Plugins::route()` registriert; den Pfad aus `mountUrl()` nehmen, nicht fest verdrahten.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- Beim Start wird nach dieser Tabelle sortiert; abhängige Plugins laden zuerst.
- Eine Abhängigkeit, die nicht installiert, nicht aktiviert oder in der Version nicht erfüllt ist, bedeutet: **Dieses Plugin lädt überhaupt nicht**; der Grund erscheint in `error_log` und `plugins list`.
- Bedingungen wie bei `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2`; eine leere Zeichenkette bedeutet jede Version.
- Integrationen, die nur „wenn vorhanden mitarbeiten, sonst problemlos laufen", gehören hier nicht hin; mit `class_exists` / Hooks entscheiden.

## requires.message

Optional, ein Stück NomenCode, das erklärt, warum diese Plugins gebraucht werden. Die Admin-Seite `/special/plugins` rendert es als Beschreibungstext; ohne Angabe: Bei Abhängigkeiten werden Status-Labels gelistet (aktiviert / nicht installiert / Version zu alt / Laden fehlgeschlagen), ohne Abhängigkeiten steht da „Keine Plugin-Voraussetzungen".

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "Zum Aufzeichnen der Seitenhistorie wird {link:plugin:pages|Pages} 2.0 oder neuer benötigt."
}
```

`message` wird als englischer Quellsatz geschrieben und läuft vor dem Rendern durch `t()`; zum Übersetzen den ganzen Satz (einschließlich der `{}`-Syntax) in das eigene `i18n/<Sprache>.json` des Plugins übernehmen. Syntax siehe [NomenCode](../nomencode.nomen).

## nomenCode

Ein Plugin kann ohne Kernänderung eigene NomenCode-Syntax registrieren. Nach Installation, Aktivierung und Autoload registriert der Kern sie aus dieser Tabelle:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`, Callback `($inner, $context)`.
- `functions`: `{references}` / `{references:arg|arg}`, Callback `($args, $context)`.
- `directives`: `@cite|...`, Werte wie bei den Optionen von `NomenCode::registerDirective()`; für nackte Verwendung `"bare": true` schreiben.
- Ein Callback, der eine Zeichenkette zurückgibt, wird als reiner Text maskiert; `['html' => ...]` wird unverändert ausgegeben.
- Man kann auch direkt in `boot` `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` aufrufen; gleicher Effekt. Syntax siehe [NomenCode](../nomencode.nomen).

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- Ability-Namen verwenden Kleinbuchstaben, Ziffern und Punkte; ein Plugin-Präfix (`bookmarks.`) wird empfohlen, damit sie nicht mit dem Kern oder anderen Plugins kollidieren.
- `label` / `description` sind Wörterbuch-Schlüssel, beim Rendern durch `t()`.
- `defaults` füllt nur Lücken, wo niemand etwas festgelegt hat: Regeln aus der Verwaltung und `config/permissions.php` überschreiben es beide. Ein Plugin-Upgrade, das die Standardwerte ändert, setzt die Entscheidungen des Seitenbetreibers nicht still zurück.
- Die Prüfung richtet sich weiterhin nur nach Fähigkeiten: In der Routen-Middleware `['can:bookmarks.manage']` schreiben oder im Code `Gate::can('bookmarks.manage')` verwenden. Für eine beliebige Fähigkeit `Gate::canAny()` / `Gate::userCanAny()` oder die Middleware `can:a|b` nutzen.
- Die Eigentumsprüfung in `boot` über `Permissions::register('bookmarks.edit', [...], $checker)` registrieren oder direkt `Permissions::owns()` verwenden.
- Der Filter-Hook `gate.groups` kann Benutzern anhand externer Quellen Gruppen hinzufügen oder entfernen; `permissions.changed` wird nach Änderungen an Regeln, Rollen, benutzerdefinierten Gruppen und Mitgliedszuordnungen ausgelöst, um Caches zu leeren oder externe Systeme zu synchronisieren. Beide werden nur im serverseitigen Plugin-Code verwendet.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| Schlüssel | Beschreibung |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Wird verwendet, wenn kein Wert gespeichert wurde; ein ungültiger Wert fällt auf den Typ-Standard zurück und wird protokolliert |
| `label` / `description` | Wörterbuch-Schlüssel |
| `required` | Lehnt das Speichern ab, wenn leer eingereicht |
| `secret` | Wird beim Export aus der Verwaltung nicht zurückgespiegelt; nur eine Maske erscheint |
| `min` / `max` | Bereich für Zahlenfelder |
| `max_length` | Kürzungslänge für Zeichenketten |
| `pattern` | Regex, dem die Zeichenkette entsprechen muss, z. B. `/^[a-z0-9-]+$/` |
| `options` | Kandidatenwerte für `enum` |

Werte liegen in `config/plugins/<slug>.settings.json`, nicht im Plugin-Verzeichnis; ein Plugin-Upgrade überschreibt sie also nicht. Lesen und Schreiben:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

// Admin-Formular: schema + aktuelle Werte zusammen abrufen und selbst rendern
$data = PluginSettings::export('bookmarks');

// Übermittlung: nur deklarierte Schlüssel annehmen; bei falschem Typ wird die gesamte Charge nicht geschrieben
$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

Auch die CLI kann sie ändern:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- Pfade sind relativ zum `assets/`-Verzeichnis des Plugins; `styles` nimmt nur `.css` und `scripts` nur `.js`.
- `deps` sichert die Reihenfolge, indem es auf eine andere Datei derselben Art zeigt; ein Tippfehler wird nur protokolliert, die Ressource geht nicht verloren.
- `when` ist ein Pfad-Platzhalter, `*` matcht beliebige Zeichen; ohne Angabe wird auf der ganzen Seite geladen. `/admin*` matcht sowohl `/admin` als auch `/admin/users`.
- Ein kleinerer `priority` wird zuerst ausgegeben; verglichen wird nur zwischen Ressourcen ohne Abhängigkeitsbeziehung.
- Man kann weiterhin dynamisch in `boot` mit `Plugins::style()` / `Plugins::script()` registrieren; beide Wege werden zusammengeführt und dedupliziert.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- Aufgaben-IDs ohne Punkt bekommen automatisch ein `<slug>.`-Präfix; `every` ist in Sekunden, mindestens 30.
- `daily_at` nutzt die `HH:MM` der Standortzeitzone; entweder das oder `every`.
- Aufgaben erscheinen in der Aufgabenliste auf der Admin-Einstellungsseite und werden auch von `php bin/nomen schedule run` ausgeführt.
- Bei Bedarf an mehr Kontrolle (dynamische Registrierung, Aufgaben nach Bedingung) steht weiterhin der `schedule.tasks`-Hook zur Verfügung.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- Laufen nur bei `php bin/nomen plugins enable/disable/upgrade/uninstall`; normale Anfragen berühren sie nicht.
- Reihenfolge: Migrationen → `install` (nur beim ersten Mal) → `enable`. `enable` bekommt ein Argument, das sagt, ob es die erste Installation ist.
- `upgrade($from, $to)` wird nur aufgerufen, wenn sich die Manifest-Version geändert hat; `$purge` von `uninstall($purge)` bedeutet, dass der Seitenbetreiber das Entfernen der Standortkonfiguration verlangt.
- Wirft ein Callback eine Exception, wird das Aktivieren / Deaktivieren abgebrochen; die `enabled`-Liste wird nicht geschrieben.
- Details und Rollback in [Lebenszyklus](lifecycle.nomen).

## Häufige Fehler

| Symptom | Ursache |
| --- | --- |
| Die Plugin-Liste zeigt `aktiviert, aber Laden fehlgeschlagen`, und das Log sagt „nicht aufrufbar" | Ein Klassen- oder Methodenname in `hooks` ist falsch geschrieben, oder der `autoload`-Präfix passt nicht zum `namespace` |
| Änderungen wirken nicht | Die Dateien existieren, wurden aber nicht zu `enabled` hinzugefügt; oder opcache wurde nicht aktualisiert |
| `plugin.json` deklariert `specialPages`, trotzdem 404 | Wenn die Groß-/Kleinschreibung der Schlüssel passt, prüfen, ob `handler` aufrufbar ist; Spezialseiten-Slugs werden kleingeschrieben verglichen |
| Die Beschreibung ist auf der chinesischen Seite noch englisch | `i18n/zh-hans.json` fehlt dieser Eintrag; der Schlüssel von `description` ist der englische Quellsatz selbst |

Beim Lesen von Konfiguration / Umgebungsvariablen: Bei Schlüsseln, wo 0 ein legitimer Wert ist (etwa eine Obergrenze für einen Schalter), **kein `?:` als Fallback** verwenden — in PHP ist `"0"` falsy, ein gesetztes 0 springt also still auf den Standardwert zurück, ohne dass irgendein Fehler sichtbar wäre. Für Arrays `??` verwenden, für Umgebungsvariablen eine explizite Leerheitsprüfung:

```php
// Falsch: 0 wird verschluckt, man erhält immer 64
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

// Richtig: 0 ist 0
$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
