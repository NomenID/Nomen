<h1>Manifestvelden</h1>

`plugin.json` is strikt JSON (geen `//`-commentaar mogelijk — één foutieve regel en het hele plug-in laadt niet meer). Je hebt minimaal `name`, `version` en minimaal één van `autoload` / `boot` nodig; de rest voeg je naar behoefte toe.

Het manifest van de skeleton:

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

## Veldoverzicht

| Veld | Type | Beschrijving |
| --- | --- | --- |
| `name` | Tekenreeks | Weergavenaam, vermeld op `/special/version` |
| `version` | Tekenreeks | De eigen versie van het plug-in, los van de kernversie |
| `description` | Tekenreeks | **Schrijf het als een Engelse bronzin**; bij rendering gaat het door `t()`; vertalingen staan in `i18n/<taal>.json` |
| `license` | Tekenreeks | SPDX-identificatie, bijv. `Apache-2.0`, `GPL-3.0-only` |
| `author` | Array | Naam/namen van de auteur, een of meer |
| `homepage` | Tekenreeks | URL van de introductiepagina van het plug-in, gelinkt vanaf `/special/version` |
| `requires.Nomen` | Tekenreeks | Versiebeperking zoals `>=1.2.0`, `>=1.5`; als deze niet wordt vervuld, wordt het hele plug-in overgeslagen |
| `requires.php` | Array | Benodigde PHP-extensies; ontbreekt er een, dan wordt overgeslagen, bijv. `["curl", "fileinfo"]` |
| `autoload` | Object | PSR-4: naamruimtevoorvoegsel → map, relatief ten opzichte van de plug-inroot |
| `boot` | Array | `[klasse, methode]`, wordt één keer aangeroepen nadat alle registraties zijn gedaan |
| `hooks` | Object | Gebeurtenisnaam → callback, zie [Hooks](hooks.nomen) |
| `nomenCode` | Object | NomenCode-tags / -functies / -directives in het manifest registreren |
| `provides` | Object | Hooks die je zelf afvuurt → beschrijving; moeten beginnen met de plug-inslug plus een punt; zie [Je eigen hooks](hooks.md#je-eigen-hooks) |
| `specialPages` | Object | `/special/<slug>`-pagina's |
| `adminPages` | Object | `/admin/<slug>`-pagina's |
| `mounts` | Object | Declaraties van publieke koppelpunten; de pagina «Koppelpunten van plug-ins» in het beheer toont en wijzigt de paden |
| `requires.plugins` | Object | Andere plug-ins waar je afhankelijk van bent, bepalen de laadvolgorde; ontbreken ze, dan wordt er niet geladen |
| `requires.message` | Tekenreeks | Vereisten uitleggen in NomenCode; zonder wordt de status door het beheer automatisch uit de afhankelijkheden vermeld |
| `permissions` | Object | Vaardigheden (abilities) en standaardrechten declareren |
| `settings` | Object | Instellingsvelden declareren; de kern valideert en slaat ze op |
| `assets` | Object | Stijlen / scripts declareren met afhankelijkheden en pagina-voorwaarden |
| `schedule` | Object | Geplande taken declareren |
| `lifecycle` | Object | Callbacks voor inschakelen / uitschakelen / upgraden / verwijderen |

## De twee soorten requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

Versievergelijking gebruikt PHP's `version_compare`; schrijfwijzen als `>=`, `<` en `^` worden allemaal herkend. Bij quick-build-versienummers (`1.5.0+qb.20261112`) wordt het deel na `+` vóór de vergelijking verwijderd, dus ontwikkelen tegen een qb-versie vereist geen gewijzigde beperkingen.

**Een niet vervulde vereiste levert geen foutpagina op** — alleen een regel in `error_log`, en `php bin/nomen plugins list` toont `niet ingeschakeld` of `ingeschakeld maar laden mislukt`. Begin hier als je je afvraagt waarom een plug-in niet reageert.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

Het voorvoegsel moet eindigen op `\\` (een escaped backslash in JSON). De klasse `Nomen\Plugin\Example\Hooks` komt overeen met `src/Hooks.php`. Bestandsnaam en klassenaam moeten exact overeenkomen, inclusief hoofd- en kleine letters — Linux is hoofdlettergevoelig, en kleine-lettertests op Windows misleiden.

Een plug-in kan meerdere voorvoegsels registreren, of er één schrijven die helemaal geen `src/`-map nodig heeft (pure hookfuncties geschreven in `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Registratievolgorde: `autoload` → `hooks` → `provides` (alleen registreren) → `specialPages` → `adminPages` → `mounts` → **`boot`**. Dus `boot` kan alles wat al is geregistreerd direct gebruiken, maar code in hooks mag niet aannemen dat `boot` al is uitgevoerd (`boot` loopt als laatste).

`boot` is geschikt voor: routes registreren (`Plugins::route()`), beheerpagina's registreren (`Admin::page()`), commando's registreren (`Plugins::command()`) en cache-drivers registreren (`Cache::registerDriver()`).

Niet geschikt voor: database-query's, e-mail sturen, logs schrijven. `boot` wordt bij elke aanvraag uitgevoerd.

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

- Het adres is `/special/<slug>`, waarbij de slug de sleutel hier is.
- `title` wordt als Engelse bronzin geschreven en gaat bij rendering door `t()`.
- `access` kan `public`, `auth`, `admin` of `can:bookmarks.manage` zijn (bij meerdere schrijf je `can:a|b`). `admin` vereist ingelogd en beheerder zijn; `can:` vereist ingelogd zijn en die capaciteit hebben; anders 302 naar de inlogpagina of 403.
- `handler` geeft een HTML-string terug; de kern plaatst die in de omhulling van de speciale pagina (`templates/special.php`).

Details in [Pagina's en routes](pages-and-routes.nomen).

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

- `menu` als string is de menutekst; als `false` blijft de pagina buiten het menu (alleen direct bereikbaar op `/admin/<slug>`).
- `ability` is de capaciteit die nodig is om de pagina te bekijken en data-endpoints aan te roepen; laat je het weg, dan is alleen `admin.access` vereist. Menu's, pagina-endpoints en controllers worden allemaal daarop geblokkeerd.
- `group` is de naam van de zijbalkgroep; zonder blijft de pagina plat naast de kernpagina's.
- Hoe kleiner `order`, hoe eerder het verschijnt.

Details in [Beheerpagina's](admin-pages.nomen).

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

Een koppelpunt is een **declaratie van een publiek toegangspunt**, geen route. Zijn functie: de pagina «Koppelpunten van plug-ins» in het beheer toont welk adres het plug-in bezet en de site-eigenaar kan het pad wijzigen; de wijziging wordt teruggeschreven naar `config/plugins/<slug>.json` en het plug-in leest het opnieuw met `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

De echte routes worden nog steeds in `boot` geregistreerd met `Plugins::route()`, waarbij het pad uit `mountUrl()` komt — hardcode het niet.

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

- Bij de start wordt er gesorteerd volgens deze tabel; plug-ins waar je afhankelijk van bent, laden eerst.
- Een afhankelijkheid die niet is geïnstalleerd, niet is ingeschakeld of niet aan de versie voldoet, betekent: **dit plug-in laadt helemaal niet**; de reden is te zien in `error_log` en `plugins list`.
- Beperkingen schrijf je net als `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2`; een lege string betekent elke versie.
- Integraties die «aanwezig = meewerken, afwezig = prima werken» horen hier niet; beslis met `class_exists` / hooks.

## requires.message

Optioneel, een stuk NomenCode dat uitlegt waarom deze plug-ins nodig zijn. De pagina `/special/plugins` in het beheer rendert het als beschrijvende tekst; zonder: bij afhankelijkheden worden statuslabels vermeld (ingeschakeld / niet geïnstalleerd / versie te oud / laden mislukt), en zonder afhankelijkheden verschijnt «Geen plug-invereisten».

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` wordt als Engelse bronzin geschreven en gaat vóór de rendering door `t()`; om te vertalen, kopieer je de hele zin (inclusief de `{}`-syntax) naar het eigen `i18n/<taal>.json` van het plug-in. De syntax staat in [NomenCode](../nomencode.nomen).

## nomenCode

Een plug-in kan zijn eigen NomenCode-syntax registreren zonder de kern aan te raken. Zodra het is geïnstalleerd, ingeschakeld en de autoload is aangesloten, registreert de kern het vanuit deze tabel:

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

- `tags`: `{ref}...{/ref}`, callback `($inner, $context)`.
- `functions`: `{references}` / `{references:arg|arg}`, callback `($args, $context)`.
- `directives`: `@cite|...`, waarden gelijk aan de opties van `NomenCode::registerDirective()`; voor kale toepassing schrijf je `"bare": true`.
- Een callback die een string teruggeeft, wordt als platte tekst ge-escaped; `['html' => ...]` teruggeven voert het ongewijzigd uit.
- Je kunt `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` ook direct in `boot` aanroepen;zelfde effect. De syntax staat in [NomenCode](../nomencode.nomen).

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

- Vaardigheidsnamen gebruiken kleine letters, cijfers en punten; een plug-invoorvoegsel (`bookmarks.`) wordt aanbevolen zodat ze niet botsen met de kern of andere plug-ins.
- `label` / `description` zijn woordenboeksleutels, die bij rendering door `t()` gaan.
- `defaults` vult alleen de gaten waar niemand iets heeft bepaald: regels in het beheer en `config/permissions.php` winnen beide van hem. Een plug-in-upgrade die de standaardwaarden wijzigt, zal de keuzes van de site-eigenaar niet stil terugdraaien.
- De beoordeling blijft uitsluitend op capaciteit: schrijf `['can:bookmarks.manage']` in de routemiddleware, of `Gate::can('bookmarks.manage')` in code. Voor een van de capaciteiten gebruik je `Gate::canAny()` / `Gate::userCanAny()` of de middleware `can:a|b`.
- Voor de eigenaarschapstoets roep je in `boot` `Permissions::register('bookmarks.edit', [...], $checker)` aan, of gebruik je direct `Permissions::owns()`.
- De filterhook `gate.groups` kan groepen aan een gebruiker toevoegen of verwijderen op basis van externe bronnen; `permissions.changed` wordt geactiveerd nadat regels, rollen, aangepaste groepen en lidmaatschappen zijn gewijzigd, om cache te legen of externe systemen te synchroniseren. Beide gebruik je alleen in server-side plug-incode.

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

| Sleutel | Beschrijving |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Gebruikt wanneer er geen waarde is opgeslagen; een ongeldige waarde valt terug op de standaard van het type en wordt gelogd |
| `label` / `description` | Woordenboeksleutels |
| `required` | Weigert opslaan wanneer leeg ingediend |
| `secret` | Wordt bij export uit het beheer niet teruggetoond; alleen een masker verschijnt |
| `min` / `max` | Bereik voor numerieke velden |
| `max_length` | Afkappingslengte voor strings |
| `pattern` | De regex waaraan de string moet voldoen, bijv. `/^[a-z0-9-]+$/` |
| `options` | Kandidaatwaarden voor `enum` |

Waarden staan in `config/plugins/<slug>.settings.json`, niet in de plug-inmap, dus een plug-in-upgrade overschrijft ze niet. Lezen en schrijven:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

De CLI kan ze ook wijzigen:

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

- Paden zijn relatief ten opzichte van de `assets/`-map van het plug-in; `styles` neemt alleen `.css` en `scripts` alleen `.js`.
- `deps` garandeert de volgorde door naar een ander bestand van hetzelfde type te wijzen; een tikfout wordt alleen gelogd, het bestand gaat niet verloren.
- `when` is een padwildcard, `*` komt overeen met willekeurige tekens; zonder wordt op de hele site geladen. `/admin*` komt overeen met zowel `/admin` als `/admin/users`.
- Hoe kleiner `priority`, hoe eerder de output; vergeleken wordt alleen tussen assets zonder afhankelijkheidsrelatie.
- Je kunt nog steeds dynamisch registreren in `boot` met `Plugins::style()` / `Plugins::script()`; beide worden samengevoegd en gededupliceerd.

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

- Taak-id's zonder punt krijgen automatisch een `<slug>.`-voorvoegsel; `every` is in seconden, minimaal 30.
- `daily_at` gebruikt de `HH:MM` van de tijdzone van de site; kies of dit of `every`.
- Taken verschijnen in de takenlijst op de beheerinstellingenpagina en worden ook uitgevoerd door `php bin/nomen schedule run`.
- Voor meer controle (dynamische registratie, voorwaardelijke taken) blijft de hook `schedule.tasks` beschikbaar.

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

- Lopen alleen via `php bin/nomen plugins enable/disable/upgrade/uninstall`; normale aanvragen raken ze niet.
- Volgorde: migraties → `install` (alleen de eerste keer) → `enable`. `enable` ontvangt een argument dat zegt of het de eerste installatie is.
- `upgrade($from, $to)` wordt alleen aangeroepen wanneer de manifestversie is gewijzigd; de `$purge` van `uninstall($purge)` betekent dat de site-eigenaar vroeg om de siteconfiguratie te wissen.
- Een uitzondering in een callback breekt de inschakeling / uitschakeling af; de `enabled`-lijst wordt niet geschreven.
- Details en rollback in [Levenscyclus](lifecycle.nomen).

## Veelvoorkomende fouten

| Symptoom | Oorzaak |
| --- | --- |
| De plug-inlijst toont `ingeschakeld maar laden mislukt` en het logboek zegt «niet aanroepbaar» | Een klasse- of methodenaam in `hooks` is verkeerd gespeld, of het `autoload`-voorvoegsel komt niet overeen met de `namespace` |
| Wijzigingen hebben geen effect | De bestanden bestaan maar zijn niet toegevoegd aan `enabled`; of opcache is niet ververst |
| `plugin.json` declareert `specialPages` en toch 404 | Als de hoofdletters van de sleutel kloppen, controleer dan of `handler` aanroepbaar is; speciale-pagina-slugs matchen in kleine letters |
| De beschrijving is op de Chinese site nog Engels | `i18n/zh-hans.json` mist deze invoer; de sleutel van `description` is de Engelse bronzin zelf |

Bij het lezen van configuratie / omgevingsvariabelen: voor sleutels waar 0 een legitieme waarde is (zoals een bovengrens voor een schakelaar) **geen `?:`-fallback gebruiken** — in PHP is `"0"` falsy, dus een door de gebruiker ingestelde 0 valt stil terug op de standaardwaarde zonder dat er een fout te zien is. Gebruik `??` voor arrays en een expliciete leegtecontrole voor omgevingsvariabelen:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
