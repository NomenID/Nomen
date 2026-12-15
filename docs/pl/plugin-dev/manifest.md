<h1>Pola manifestu</h1>

`plugin.json` to ścisły JSON (nie można pisać komentarzy `//` — jeden zły wiersz i cała wtyczka się nie ładuje). Minimum to `name`, `version` i przynajmniej jeden z `autoload` / `boot`; resztę dodawaj w razie potrzeby.

Manifest szkieletu:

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

## Przegląd pól

| Pole | Typ | Opis |
| --- | --- | --- |
| `name` | Ciąg | Nazwa wyświetlana, wypisana na `/special/version` |
| `version` | Ciąg | Własny numer wersji wtyczki, niezależny od wersji rdzenia |
| `description` | Ciąg | **Pisz jako angielskie zdanie źródłowe**; podczas renderowania przechodzi przez `t()`; tłumaczenia umieszczaj w `i18n/<język>.json` |
| `license` | Ciąg | Identyfikator SPDX, np. `Apache-2.0`, `GPL-3.0-only` |
| `author` | Tablica | Nazwa autora, jedna lub więcej |
| `homepage` | Ciąg | Adres strony prezentacyjnej wtyczki, linkowany z `/special/version` |
| `requires.Nomen` | Ciąg | Ograniczenie wersji, np. `>=1.2.0`, `>=1.5`; jeśli niespełnione, cała wtyczka jest pomijana |
| `requires.php` | Tablica | Wymagane rozszerzenia PHP; brak jednego pomija wtyczkę, np. `["curl", "fileinfo"]` |
| `autoload` | Obiekt | PSR-4: prefiks przestrzeni nazw → katalog, względem katalogu głównego wtyczki |
| `boot` | Tablica | `[klasa, metoda]`, wywoływane raz po zakończeniu wszystkich rejestracji |
| `hooks` | Obiekt | Nazwa zdarzenia → funkcja zwrotna, zobacz [Hooki](hooks.nomen) |
| `nomenCode` | Obiekt | Rejestrowanie tagów / funkcji / dyrektyw NomenCode w manifeście |
| `provides` | Obiekt | Hooki, które sam wywołasz → opis; muszą zaczynać się od sluga wtyczki plus kropki; zobacz [Własne hooki](hooks.md#wlasne-hooki) |
| `specialPages` | Obiekt | Strony `/special/<slug>` |
| `adminPages` | Obiekt | Strony `/admin/<slug>` |
| `mounts` | Obiekt | Deklaracje publicznych punktów montowania; strona «Punkty montowania wtyczek» w panelu administracyjnym pokazuje i zmienia ścieżki |
| `requires.plugins` | Obiekt | Inne wtyczki, od których zależysz; decydują o kolejności ładowania; brak = brak ładowania |
| `requires.message` | Ciąg | Wyjaśnij wymagania w NomenCode; bez tego panel administracyjny automatycznie wypisuje stan na podstawie zależności |
| `permissions` | Obiekt | Deklarowanie zdolności (abilities) i domyślnych uprawnień |
| `settings` | Obiekt | Deklarowanie pól ustawień; rdzeń je waliduje i zapisuje |
| `assets` | Obiekt | Deklarowanie stylów / skryptów z zależnościami i warunkami stron |
| `schedule` | Obiekt | Deklarowanie zaplanowanych zadań |
| `lifecycle` | Obiekt | Funkcje zwrotne włączania / wyłączania / aktualizacji / odinstalowywania |

## Dwa rodzaje requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

Porównywanie wersji używa `version_compare` z PHP; wszystkie formy, takie jak `>=`, `<` i `^`, są rozpoznawane. W numerach wersji quick-build (`1.5.0+qb.20261112`) część po `+` jest usuwana przed porównaniem, więc rozwijanie pod wersję qb nie wymaga zmiany ograniczeń.

**Niespełniony wymóg nie generuje strony błędu** — tylko jeden wiersz w `error_log`, a `php bin/nomen plugins list` pokazuje `nie włączony` lub `włączony, ale ładowanie nie powiodło się`. Jeśli zastanawiasz się, dlaczego wtyczka nie reaguje, zacznij tutaj.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

Prefiks musi kończyć się na `\\` (zmaskowany ukośnik wsteczny w JSON). Klasa `Nomen\Plugin\Example\Hooks` odpowiada `src/Hooks.php`. Nazwa pliku i nazwa klasy muszą być identyczne, łącznie z wielkością liter — Linux rozróżnia wielkość liter, a testy małymi literami na Windowsie mylą.

Wtyczka może zarejestrować kilka prefiksów albo napisać taką, która w ogóle nie potrzebuje katalogu `src/` (czyste funkcje hook napisane w `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Kolejność rejestracji: `autoload` → `hooks` → `provides` (tylko rejestracja) → `specialPages` → `adminPages` → `mounts` → **`boot`**. Więc `boot` może bezpośrednio używać wszystkiego, co już zarejestrowano, ale kod w hookach nie może zakładać, że `boot` już się wykonał (wykonuje się jako ostatni).

`boot` nadaje się do: rejestrowania tras (`Plugins::route()`), rejestrowania stron administracyjnych (`Admin::page()`), rejestrowania komend (`Plugins::command()`) i rejestrowania sterowników pamięci podręcznej (`Cache::registerDriver()`).

Nie nadaje się do: zapytań do bazy, wysyłania maili, pisania logów. `boot` wykonuje się przy każdym żądaniu.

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

- Adres to `/special/<slug>`; slug jest tutaj kluczem.
- `title` pisze się jako angielskie zdanie źródłowe i przechodzi przez `t()` podczas renderowania.
- `access` może być `public`, `auth`, `admin` lub `can:bookmarks.manage` (dla wielu wpisz `can:a|b`). `admin` wymaga zalogowania i bycia administratorem; `can:` wymaga zalogowania i posiadania tej zdolności; w przeciwnym razie 302 do strony logowania lub 403.
- `handler` zwraca ciąg HTML; rdzeń umieszcza go w otoczce strony specjalnej (`templates/special.php`).

Szczegóły w [Strony i trasy](pages-and-routes.nomen).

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

- `menu` jako ciąg to tekst menu; jako `false` strona nie trafia do menu (dostępna tylko bezpośrednio pod `/admin/<slug>`).
- `ability` to zdolność wymagana do przeglądania strony i wywoływania endpointów danych; jeśli pominięta, wymagany jest tylko `admin.access`. Menu, endpointy strony i kontrolery są blokowane na tej podstawie.
- `group` to nazwa grupy w panelu bocznym; bez niej strona leży płasko obok stron rdzenia.
- Im mniejsze `order`, tym wcześniej się pojawia.

Szczegóły w [Strony administracyjne](admin-pages.nomen).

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

Punkt montowania to **deklaracja publicznego punktu wejścia**, nie trasa. Jego rola: strona «Punkty montowania wtyczek» w panelu administracyjnym wypisuje, jaki adres zajmuje wtyczka, a właściciel strony może zmienić ścieżkę; zmiana jest zapisywana z powrotem w `config/plugins/<slug>.json`, a wtyczka czyta ją ponownie przez `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

Prawdziwe trasy wciąż rejestruje się w `boot` przez `Plugins::route()`, biorąc ścieżkę z `mountUrl()` — nie wpisuj jej na sztywno.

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

- Przy starcie kolejność jest sortowana według tej tabeli; wtyczki, od których zależysz, ładują się pierwsze.
- Zależność nie zainstalowana, nie włączona lub niespełniająca wersji oznacza: **ta wtyczka w ogóle się nie ładuje**; powód widać w `error_log` i `plugins list`.
- Ograniczenia piszemy jak `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2`; pusty ciąg oznacza dowolną wersję.
- Integracje, które «działają, gdy jest, i działają dobrze bez niego», nie należą tutaj; decyduj przez `class_exists` / hooki.

## requires.message

Opcjonalnie, kawałek NomenCode wyjaśniający, dlaczego te wtyczki są potrzebne. Strona `/special/plugins` w panelu administracyjnym renderuje go jako tekst opisowy; bez niego: przy zależnościach wypisywane są etykiety stanu (włączony / nie zainstalowany / wersja za stara / nie udało się załadować), a bez zależności pojawia się «Brak wymaganych wtyczek».

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` pisze się jako angielskie zdanie źródłowe i przechodzi przez `t()` przed renderowaniem; aby przetłumaczyć, skopiuj całe zdanie (łącznie ze składnią `{}`) do własnego `i18n/<język>.json` wtyczki. Składnia w [NomenCode](../nomencode.nomen).

## nomenCode

Wtyczka może zarejestrować własną składnię NomenCode bez ruszania rdzenia. Po instalacji, włączeniu i podpięciu autoloadu rdzeń rejestruje ją z tej tabeli:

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

- `tags`: `{ref}...{/ref}`, funkcja zwrotna `($inner, $context)`.
- `functions`: `{references}` / `{references:arg|arg}`, funkcja zwrotna `($args, $context)`.
- `directives`: `@cite|...`, wartości takie jak opcje `NomenCode::registerDirective()`; do użycia bez otoczki napisz `"bare": true`.
- Funkcja zwrotna zwracająca ciąg jest maskowana jako czysty tekst; zwrócenie `['html' => ...]` wypisuje go bez zmian.
- Możesz też wywołać `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` bezpośrednio w `boot`; efekt ten sam. Składnia w [NomenCode](../nomencode.nomen).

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

- Nazwy zdolności używają małych liter, cyfr i kropek; zalecany jest prefiks wtyczki (`bookmarks.`), żeby nie kolidowały z rdzeniem lub innymi wtyczkami.
- `label` / `description` to klucze słownika, przechodzą przez `t()` podczas renderowania.
- `defaults` wypełnia tylko luki, w których nikt nie zdecydował: zasady zapisane w panelu administracyjnym i `config/permissions.php` obie je nadpisują. Aktualizacja wtyczki zmieniająca wartości domyślne nie cofnie po cichu zmian właściciela strony.
- Ocena nadal opiera się wyłącznie na zdolności: w middleware trasy wpisz `['can:bookmarks.manage']` albo w kodzie `Gate::can('bookmarks.manage')`. Dla dowolnej zdolności użyj `Gate::canAny()` / `Gate::userCanAny()` lub middleware `can:a|b`.
- Do oceny własności w `boot` wywołaj `Permissions::register('bookmarks.edit', [...], $checker)` albo użyj bezpośrednio `Permissions::owns()`.
- Hook filtra `gate.groups` może dodawać lub usuwać grupy użytkownika na podstawie źródeł zewnętrznych; `permissions.changed` jest wyzwalany po zmianie reguł, ról, grup niestandardowych i przynależności, służąc do czyszczenia cache lub synchronizacji z systemami zewnętrznymi. Oba używa się wyłącznie w kodzie wtyczek po stronie serwera.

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

| Klucz | Opis |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Używane, gdy nie zapisano żadnej wartości; nieprawidłowa wartość wraca do domyślnej dla typu i jest logowana |
| `label` / `description` | Klucze słownika |
| `required` | Odrzuca zapis, gdy wartość jest pusta |
| `secret` | Nie jest pokazywane ponownie przy eksporcie z panelu administracyjnego; pojawia się tylko maska |
| `min` / `max` | Zakres dla pól liczbowych |
| `max_length` | Długość obcinania dla ciągów |
| `pattern` | Wyrażenie regularne, któremu musi odpowiadać ciąg, np. `/^[a-z0-9-]+$/` |
| `options` | Wartości kandydujące dla `enum` |

Wartości żyją w `config/plugins/<slug>.settings.json`, nie w katalogu wtyczki, więc aktualizacja wtyczki ich nie nadpisuje. Odczyt i zapis:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

CLI też może je zmienić:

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

- Ścieżki są względne do katalogu `assets/` wtyczki; `styles` przyjmuje tylko `.css`, a `scripts` tylko `.js`.
- `deps` gwarantuje kolejność, wskazując inny plik tego samego typu; literówka jest tylko logowana, zasób nie ginie.
- `when` to symbol wieloznaczny ścieżki, `*` pasuje do dowolnych znaków; bez niego ładowane jest na całej stronie. `/admin*` pasuje zarówno do `/admin`, jak i `/admin/users`.
- Im mniejsze `priority`, tym wcześniej jest wypisywane; porównanie odbywa się tylko między zasobami bez relacji zależności.
- Możesz też nadal rejestrować dynamicznie w `boot` przez `Plugins::style()` / `Plugins::script()`; oba sposoby są scalane i deduplikowane.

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

- Identyfikatory zadań bez kropki automatycznie dostają prefiks `<slug>.`; `every` jest w sekundach, minimum 30.
- `daily_at` używa `HH:MM` strefy czasowej strony; wybierz albo to, albo `every`.
- Zadania pojawiają się na liście zadań na stronie ustawień panelu administracyjnego i są też wykonywane przez `php bin/nomen schedule run`.
- Gdy potrzebujesz większej kontroli (rejestracja dynamiczna, zadania warunkowe), hook `schedule.tasks` nadal jest dostępny.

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

- Działają tylko z `php bin/nomen plugins enable/disable/upgrade/uninstall`; normalne żądania ich nie dotykają.
- Kolejność: migracje → `install` (tylko za pierwszym razem) → `enable`. `enable` otrzymuje argument mówiący, czy to pierwsza instalacja.
- `upgrade($from, $to)` jest wywoływane tylko wtedy, gdy zmieni się wersja manifestu; `$purge` w `uninstall($purge)` oznacza, że właściciel strony poprosił o wyczyszczenie konfiguracji strony.
- Wyjątek w funkcji zwrotnej przerywa włączanie / wyłączanie; lista `enabled` nie jest zapisywana.
- Szczegóły i wycofanie w [Cykl życia](lifecycle.nomen).

## Częste błędy

| Objaw | Przyczyna |
| --- | --- |
| Lista wtyczek pokazuje `włączony, ale ładowanie nie powiodło się`, a log mówi «nie można wywołać» | Nazwa klasy lub metody w `hooks` jest błędna albo prefiks `autoload` nie zgadza się z `namespace` |
| Zmiany nie działają | Pliki są, ale nie dodano ich do `enabled`; albo opcache nie został odświeżony |
| `plugin.json` deklaruje `specialPages`, a mimo to 404 | Jeśli wielkość liter klucza jest dobra, sprawdź, czy `handler` można wywołać; slugi stron specjalnych pasują małymi literami |
| Opis na chińskiej stronie jest nadal po angielsku | W `i18n/zh-hans.json` brakuje tego wpisu; kluczem `description` jest samo angielskie zdanie źródłowe |

Przy czytaniu konfiguracji / zmiennych środowiskowych, dla kluczy, gdzie 0 jest prawidłową wartością (jak górny limit przełącznika), **nie używaj `?:` jako fallbacku** — w PHP `"0"` jest falsy, więc ustawione przez użytkownika 0 po cichu wraca do wartości domyślnej bez widocznego błędu. Używaj `??` dla tablic, a dla zmiennych środowiskowych jawnego sprawdzenia pustości:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
