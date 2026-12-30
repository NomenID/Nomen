<h1>NomenCode 3.7</h1>

De PHP-implementatie van NomenCode wordt met de kern (core) meegeleverd en kan niet apart worden geïnstalleerd; de C-parser is een optionele daemon of executable. De kern begrijpt alleen de onderstaande native notaties `{}` / `::`; Markdown-compatibiliteit wordt afgehandeld door de Pages-plugin, en HTML kan direct worden geschreven nadat het door het whitelist-filter is gegaan. 2.0 voegde template-expansie en native tabellen toe; 3.0 voegde veilig HTML toe. Standaard wordt er geparset door PHP, en site-eigenaren kunnen ook de NomenCode-daemon of executable installeren om over te schakelen naar de snellere C-parser. 3.7: niet-opgeloste links behouden het doel als href met de markering `?nc-redlink=1`, `@redirect` is standaard 301 en onbekende tags en functies geven een waarschuwing; de taallagen staan in <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a> en de volledige verschillen in <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>.

## Inline

| Schrijfwijze | Resultaat |
| --- | --- |
| `{b}vet{/b}` | **vet** |
| `{i}cursief{/i}` | *cursief* |
| `{u}onderstreept{/u}` | <u>onderstreept</u> |
| `{s}doorgestreept{/s}` | ~~doorgestreept~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | subscript / superscript |
| `{mark}gemarkeerd{/mark}` | <mark>gemarkeerd</mark> |
| `{small}kleine tekst{/small}` | <small>kleine tekst</small> |
| `{link:/w/start\|Start}` | [Start](/w/start) |
| `{url:https://example.com\|Website}` | [Website](https://example.com) |
| `{img:https://example.com/a.png\|Illustratie}` | ![Illustratie](https://example.com/a.png) |
| `{br}` | Regeleinde |

- Tags kunnen worden genest: `{b}vet met {i}cursief{/i}{/b}`. - Niet-geregistreerde `{...}` worden letterlijk getoond; ze geven geen fout en worden niet uitgevoerd. - Om een letterlijke `{b}` te tonen, plaats je een backslash vóór de accolades om ze te escapen; inhoud in `::code`-blokken wordt niet geparset. - Linkdoelen ondersteunen `plugin:slug`, `/pad`, `#anker` en `?query`; andere doelen worden opgelost door de hook `nomencode.link`, en niet-opgeloste doelen worden als rode links getoond.

## Blokken

Native blokniveau-constructies beginnen allemaal met `::`:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- Het nestniveau van een lijst wordt bepaald door het aantal `*` / `#`. - Een codeblok wordt in drie delen geschreven: `::code php`, de inhoud en `::end`; NomenCode-tags in de inhoud worden niet geparset.

## Tabellen

Een tabel wordt omsloten door `::table` en `::end`, met rijen gescheiden door `|`. De eerste rij is de kop; de tweede rij kan een uitlijningsrij zijn: `:---` lijnt links uit, `---:` lijnt rechts uit, `:---:` centreert. Uitlijningsrijen worden niet op de pagina getoond.

| Sleutel | Beschrijving |
| :--- | ---: |
| `engine` | Parser-implementatie |
| `html` | Of HTML is toegestaan (`::html` en kale tags) |

- Een `{link:...|...}` in een cel, of een `|` in een codetag, splitst de kolom niet. - Voor een letterlijke verticale streep, escape je deze met een backslash ervoor; de tabelparser herstelt deze als verticale streep. - Tabelrijen moeten binnen een `::table`-blok worden geschreven; een regel die buiten zo'n blok met `|` begint, blijft een gewone alinea.

## Veilig HTML

HTML kan direct in de inhoud worden geschreven; vóór de uitvoer gaat het door de whitelist. Een tag op blokniveau op een eigen regel telt als een HTML-blok:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

Inline-tags worden zoals gewoonlijk in de tekst ingebed; dat geldt ook voor template-inhoud:

```text
温度 <b>26°C</b>，适合出门。
```

Je kunt een structuur ook expliciet omsluiten met `::html` en `::end`, wat geschikt is als er lege regels in zitten of als je expliciet wilt zijn:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- Behouden tags omvatten alinea's, koppen, lijsten, tabellen, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd` en `time`. - `script`, `style`, `iframe`, `object`, formulierbedieningen, SVG en MathML worden verwijderd; gebeurtenisattributen (zoals `onclick`) en `javascript:`- / `data:`-adressen worden ook niet behouden. - Inline-stijlen staan alleen eigenschappen toe zoals kleur, rand, witruimte, breedte/hoogte en uitlijning; waarden met `url()` of `expression` worden verwijderd. - Een kaal HTML-blok loopt tot een lege regel; `pre` loopt tot `</pre>` en opmerkingen tot `-->`. De inhoud wordt ongewijzigd aan de whitelist gegeven en wordt niet meer als Markdown of NomenCode geparset. - Een site kan HTML uitschakelen door `html` in `config/nomencode.php` op `false` te zetten; wanneer uitgeschakeld, worden `::html` en kale tags als code getoond. - De volledige lijst van tags, attributen, waarden en voorbeelden staat in [de NomenCode-HTML-documentatie](https://nomenid.org/w/nomencode/html). - De C-parser op de commandoregel past hetzelfde whitelist-filter toe; voeg `--allow-html` toe bij het verwerken van lokale bestanden die je zelf hebt geschreven om `::html`-inhoud ongewijzigd uit te voeren. Wanneer Nomen de C-engine gebruikt, wordt inhoud met HTML nog steeds door PHP gefilterd, zodat de uitvoer consistent blijft met Pages-pagina's.

## Directieven

Controllijnen zijn nog steeds een native onderdeel van NomenCode:

```text
@redirect|target=/w/start
```

`@redirect` is een ingebouwde directive van de kern. Op een eigen regel geschreven, bepaalt het hoe dit adres wordt bediend zonder een spoor in de inhoud achter te laten. Het doel kan worden geschreven als `target=` of als eerste positioneel argument; de statuscode accepteert deze schrijfwijzen:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

Wanneer geen statuscode is geschreven, wordt `redirect_status` uit `config/nomencode.php` gebruikt, met standaard 301. Pages-pagina's gebruiken `NomenCode::redirect()` om het genormaliseerde doel en de status te krijgen; een ongeldig doel wordt behandeld alsof het er niet is, en `way=temporary` van eerdere pagina's wordt nog steeds herkend.

Directieven die met tekst kunnen worden verward, moeten `@` dragen. Ondubbelzinnige directieven kunnen worden geregistreerd met kaal schrijven ingeschakeld:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

Kaal schrijven geldt alleen voor expliciet geregistreerde namen; directieven zoals `redirect` houden de `@`.

## Templates

Templates worden aangeroepen met dubbele accolades; argumenten worden gescheiden door `|` en kunnen worden geschreven als `键=值` of positionele argumenten:

```text
{{Notice|type=warning|正文}}
```

In de template-inhoud leest `{{{name}}}` het aanroepargument, en `{{{name|默认值}}}` gebruikt de standaardwaarde wanneer er geen wordt doorgegeven:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- De template-inhoud wordt geleverd door de hook `nomencode.template`; de kern zelf leest geen bestanden en voert niets uit. - De Pages-plugin behandelt gepubliceerde pagina's onder `templates/` als templates: `{{Notice}}` leest de pagina `templates/notice`. - Templates kunnen andere templates aanroepen; de diepte is 1–32 (standaard 16), invoer en uitvoer zijn beperkt tot 1 MiB, maximaal 512 expansies, en het totale expansiebudget is 4 MiB; daarboven wordt de originele tekst behouden en een logboekvermelding geschreven. - Template-argumenten worden geëvalueerd tijdens expansie; directieven zoals `@redirect` die in een template staan, worden ook eerst gegenereerd en daarna geparset. - `{{{name}}}` heeft alleen betekenis binnen template-inhoud; in gewone inhoud blijft het letterlijk.

## Een hele pagina gebruiken in Pages

Pagina's kun je in Markdown of NomenCode schrijven; Pages bepaalt het formaat aan de hand van de inhoud. `@nomencode` alleen op een regel is een declaratie en de hele pagina wordt met NomenCode weergegeven; koppen krijgen automatisch ankers en de inhoudsopgave rechts volgt mee. Zonder declaratie beslist het eerste Markdown- of NomenCode-kenmerk in de tekst. Sjablonen worden nog steeds uit `templates/` gehaald.

## Parser

Het parsen gebruikt standaard PHP en werkt direct na installatie. **Het wordt aanbevolen om ook een C-parser te installeren**: met dezelfde syntaxis zijn parsen en renderen veel sneller, het meest merkbaar op documentsites waar hele pagina's NomenCode zijn; wanneer C niet beschikbaar is of een fout geeft, valt de kern voor die aanroep terug op PHP, zonder de pagina-uitvoer te beïnvloeden.

De snelste manier is om `nomencode daemon` resident te houden: met een levend proces en een al gelezen configuratie is één render nog maar één lokale heen-en-weer. Geef het aan een servicemanager zoals systemd en laat Nomen verbinding maken met een Unix socket:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Zonder daemon kun je ook elke keer een `nomencode`-subproces starten:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Op Windows, of wanneer de daemon op een andere machine draait, gebruik je `endpoint` met `host:port`; `socket` heeft voorrang. Wanneer `engine` `auto` is, activeert het hebben van een van `socket` / `endpoint` / `binary` C.

- De versiepagina toont de huidige implementatie: de PHP-editie meldt de taalversie, bijv. `3.7 (PHP Edition)`; de C-editie leest de versie direct uit de daemon of binary, bijv. `3.7 (C Edition)`, volgt wijzigingen, en het resultaat wordt één dag gecached. - Als de daemon niet kan worden verbonden, of status 1 teruggeeft (een parsefout in de inhoud), schakelt die aanroep over op `binary`; als dat ook faalt, valt het terug op PHP. - Op hosts zoals BaoTa-panelen die `open_basedir` beperken tot de sitedirectory, voeg je de directory met de socket of de binarydirectory toe aan de toegestane lijst; anders kan de kern de bestanden niet zien en behandelt alles als PHP. - Het C-proces wordt alleen gebruikt voor parsen en renderen; templates, linkresolutie en caching blijven de verantwoordelijkheid van PHP. - Wanneer een plugin tags of functies registreert, gebruikt Nomen automatisch PHP, omdat het C-proces geen PHP-callbacks kan uitvoeren. - Kaal HTML en `::html`-blokken worden altijd door PHP afgehandeld, zodat het whitelist-filter van toepassing is. - Zowel de daemon als subprocessen draaien met `--safe`: er wordt geen siteconfiguratie gelezen, geen bestandstemplates geëxpandeerd en geen Modules uitgevoerd. - De kern levert geen Modules. Sites die Modules nodig hebben, gebruiken zelf de NomenCode-commandoregel en schrijven `"modules_enabled": true` in hun configuratie, of voegen `--allow-modules` toe tijdens het draaien; Modules starten niet als geen van beide aanwezig is.

## Plugin-extensies

### Declareren in het manifest

Een plugin kan zich direct in `plugin.json` registreren zonder de kern te wijzigen:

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

Zodra de plugin is ingeschakeld en de autoloader is gekoppeld, registreert de kern deze. Tag-callbacks zijn `($inner, $context)` en functie-callbacks zijn `($args, $context)`; een functie zonder argumenten kan worden geschreven als `{references}` of `{references:}`. Veldbeschrijvingen staan in [de manifestvelden](/w/local-docs/plugin-dev/manifest#nomencode).

### Een Cite-voorbeeld

```php
final class Refs
{
    /** @var array<string, array<int, string>> */
    private static array $items = [];

    public static function tag(string $inner, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        self::$items[$page][] = $inner;

        return ['html' => '<sup class="cite">' . count(self::$items[$page]) . '</sup>'];
    }

    public static function list(array $args, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        $html = '<ol class="cite-list">';
        foreach (self::$items[$page] ?? [] as $item) {
            $html .= '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
        }

        return ['html' => $html . '</ol>'];
    }
}
```

Schrijf `{ref}来源一{/ref}` in de inhoud en `{references}` aan het einde. Tags met status moeten `0` van `nomencode.render.cache.ttl` teruggeven, of de pagina / het verzoek in `context` en de cache-sleutel plaatsen; anders raakt de tweede render direct de cache en wordt de referentielijst nooit bijgewerkt.

### Tags registreren

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Gebruik: `{badge}新{/badge}`.

- Een string teruggeven: wordt uitgevoerd na escaping als platte tekst. - `['html' => '...']` teruggeven: wordt ongewijzigd uitgevoerd; de plugin is verantwoordelijk voor het escapen. - Tagnamen mogen alleen kleine letters, cijfers en koppeltekens bevatten.

### Functies registreren

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Gebruik: `{upper:abc}`. Argumenten worden gesplitst door `|` en omringende witruimte wordt verwijderd.

### Hooks

| Hook | Doel |
| --- | --- |
| `nomencode.link` | Lost een intern linkdoel op in een URL; `null` teruggeven betekent dat het niet is opgelost |
| `nomencode.template` | Levert de template-inhoud; argumenten zijn de templatenaam en context, `null` teruggeven betekent dat de template niet bestaat |
| `nomencode.template.signature` | Template-inhoudsversie; wanneer deze verandert, worden oude parse-/rendercaches ongeldig |
| `nomencode.tags` | Vult de tagtabel aan en geeft `name => callable` terug |
| `nomencode.functions` | Vult de functietabel aan en geeft `name => callable` terug |
| `nomencode.render` | Wijzigt het resultaat vóórdat de hele HTML wordt uitgevoerd |
| `nomencode.render.cache.ttl` / `.key` | Rendercache; `0` teruggeven schakelt het uit, en de sleutel moet context bevatten die de uitvoer beïnvloedt |
| `nomencode.link.cache.ttl` / `.key` | Linkresolutie-cache, zelfde regels als hierboven |
| `nomencode.parse` | Herschrijft het parse-resultaat van de directive nadat het is geproduceerd |
| `nomencode.directives` | Vult de `@`-directivetabel aan |

## Beveiliging

- Uitvoer van native tags, functies en links wordt standaard geëscaped; alleen wanneer een plugin expliciet `['html' => ...]` teruggeeft, wordt het ongewijzigd uitgevoerd. - Externe links staan alleen `http` / `https` / `mailto` en site-relatieve adressen toe; `javascript:` en `data:` worden nooit links. - Niet-geregistreerde `{...}` en HTML-tags worden als tekst behandeld; HTML komt alleen binnen via `::html` en gaat door de whitelist.

## Caching

- Resultaten van directive-parsing en template-expansie worden gecached op inhouds-hash, standaard één uur; de templateversie gaat in de cache-sleutel. - Renderresultaten en linkresolutie worden apart gecached, standaard één uur; de context gaat in de cache-sleutel. - Als je tags per gebruiker / verzoek verschillende inhoud teruggeven, geef dan `0` van `nomencode.render.cache.ttl` terug, of voeg je eigen context toe aan `nomencode.render.cache.key`.
