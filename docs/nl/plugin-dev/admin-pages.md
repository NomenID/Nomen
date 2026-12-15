<h1>Adminpagina&#39;s</h1>

De admin-shell is een Vue-applicatie met één pagina; plug-inpagina's zijn nog steeds **HTML die door de server wordt teruggegeven**: de frontend haalt `{title, description, tabs, body}` op van `/api/admin/plugin/<slug>` en zet `body` in het paneel. Een plug-in hoeft dus geen Vue te kennen; het volstaat om HTML te produceren.

## Registratie

Schrijf in het manifest:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

Of schrijf code in `boot` (gelijkwaardig):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Veld | Beschrijving |
| --- | --- |
| `title` | Paginanaam, geschreven als de Engelse originele zin; wordt bij het renderen door `t()` gehaald |
| `description` | De beschrijvingsregel onder de paginanaam; gaat ook door `t()` |
| `handler` | Geeft een HTML-string terug |
| `menu` | String = menutext; `false` = niet in het menu, alleen rechtstreeks toegankelijk op `/admin/<slug>` |
| `ability` | Optioneel. De capaciteit die nodig is om de pagina te bekijken en data-endpoints aan te roepen (bijv. `bookmarks.manage`); laat je het weg, dan is alleen `admin.access` vereist. Menu's, `/api/admin/plugin/<slug>` en controllers worden allemaal daarop geblokkeerd |
| `group` | Naam van de zijbalkgroep; als het niet wordt ingevuld, wordt de pagina plat weergegeven samen met de kernpagina's |
| `order` | Hoe kleiner, hoe hoger; kernpagina's gebruiken 10–30 |

slug mag alleen `a-z`, `0-9` en koppeltekens bevatten; een fout levert één regel in de log op en de pagina wordt niet geregistreerd. Als je zelf routes registreert voor POST-endpoints van formulieren, zet dan dezelfde capaciteitsmiddleware erop; zet de grendel niet alleen op het pagina-endpoint.

## Tabbladen

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

Als er `tabs` is, wordt `handler` niet meer gebruikt. De frontend schakelt tabbladen door `?tab=<id>` te wijzigen en de JSON opnieuw op te halen; de handler van elk tabblad moet dus onafhankelijk kunnen renderen.

## Formulieren

Voeg `data-admin-ajax` toe aan het formulier; het indienen wordt door de shell overgenomen: hij POST naar de `action` van het formulier en bij succes wordt het paneel automatisch vernieuwd.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Om eerst een bevestigingsdialoog te tonen: `data-admin-confirm="Delete this bookmark?"` (de tekst wordt escaped, schrijf de tekst dus direct).
- Om na afhandeling terug te springen naar een adminpagina: neem `<input type="hidden" name="_return" value="admin">` op in het formulier; beoordeel dit zelf in de controller.
- **CSRF is verplicht**: `Csrf::field()` geeft een verborgen veld uit; gebruik in de afhandelfunctie `Csrf::verify()`.
- Links die naar `/admin/...` wijzen worden door de SPA overgenomen; voeg `target="_blank"` toe aan externe links.

## Stijlen

De admin bevat een set klassen; gebruik die direct, kopieer geen eigen set:

| Klasse | Doel |
| --- | --- |
| `a-card` | Witte kaartcontainer |
| `a-table` | Tabel |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Knoppen |
| `a-input` / `a-select` / `a-textarea` | Formulierbesturingselementen |
| `a-field` | Wrapper van label + besturingselement |
| `a-tabs` | Tabbladbalk |
| `a-empty` | Lege toestand |

Extra CSS / JS nodig:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Beide worden alleen in de admin-layout uitvoer. De paden zijn relatief ten opzichte van de sitewortel, niet de plug-inmap.

## Kernadminpagina's wijzigen

Elke lijst in de admin opent een `filter`; plug-ins kunnen iets aan de gegevens toevoegen (zonder de semantiek van kernvelden te verwijderen):

| Hook | Ontvangt | Voegt toe |
| --- | --- | --- |
| `admin.menu.items` | Zijbalkmenuitems | Eigen menuitems (het soort dat niet in het `pages`-register komt) |
| `admin.dashboard.stats` | Statistiekcijfers van de overzichtspagina | Speciale accounts volgens de normen van de site aftrekken |
| `admin.dashboard.cards` | Statistiekkaarten van de overzichtspagina | Eigen tellerkaarten van de plug-in |
| `admin.dashboard.online` | Online gebruikers | De online-lijst filteren |
| `admin.dashboard.recent_logs` | Recente activiteit | Recente logs filteren |
| `admin.dashboard.site` | Site-infoblok op de overzichtspagina | Aanvullingen zoals status, versie |
| `admin.dashboard.news` | Nieuwskaart op de overzichtspagina | Eigen aankondigingen / nieuws van de plug-in |
| `admin.dashboard.data` | Het hele pakket van de overzichtspagina | Laatste vangnet: velden of paginering wijzigen |
| `admin.site_health.tests` | Lijst van sitehealthtests | Eigen healthchecks van de plug-in |
| `admin.users.query` | Query van de gebruikerslijst | `where` / `from` / `order` toevoegen |
| `admin.users.filters` | Filteropties van de gebruikerslijst | Filteropties toevoegen |
| `admin.users.sorts` | Sorteeropties van de gebruikerslijst | Manieren van sorteren toevoegen |
| `admin.users.rows` | Rijen van de gebruikerslijst | Eén gegevenskolom per gebruiker |
| `admin.users.data` | Het hele pakket van de gebruikerslijst | Laatste vangnet: velden of paginering wijzigen |
| `admin.user.detail` | Payload van gebruikersdetails | Een blok toevoegen aan de detailpagina |
| `admin.apps.list` / `admin.apps.detail` | App-lijst / -details | Als hierboven |
| `admin.logs.rows` | Rijen van het activiteitenlog | Als hierboven |
| `admin.settings.data` | Gegevens van de instellingenpagina | Een sectie toevoegen aan de instellingenpagina |
| `admin.settings.saved` | Opgeslagen instellingswaarden | Deze opslaan of de cache legen naar gelang |
| `admin.plugin.page.body` | HTML van de adminpagina van de plug-in | Dingen toevoegen aan pagina's van andere plug-ins (zelden gebruikt) |

### Query van de gebruikerslijst

`admin.users.query` ontvangt `select`, `from`, `where`, `params`, `order`, `limit`, `offset` en `search` / `filter` / `sort` / `page` en geeft dezelfde structuur terug. `where` is een array van SQL-fragmenten en `params` zijn benoemde placeholders; `from` en `order` worden ongewijzigd in de SQL opgenomen, de plug-in zorgt zelf voor de veiligheid. Filter op een gerelateerde tabel met `EXISTS`, gebruik geen JOIN één-op-veel, anders wordt het totaal van de paginering gedupliceerd. Voeg filteropties toe in `admin.users.filters` en voeg in de query het bijbehorende `where` toe op basis van `filter`.

### Formaat van sitehealthtests

Elk item dat aan `admin.site_health.tests` wordt toegevoegd:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` vertaalt de plug-in zelf; de kern zorgt alleen voor indeling en weergave.

Nieuwsitems op de overzichtspagina (`admin.dashboard.news`) gebruiken `{id, title, date, url, priority, summary}`; `priority` gebruikt `security` / `critical` / `normal` / `feature`, wat alleen de badgekleur beïnvloedt.

Let op bij het toevoegen van velden aan `admin.users.rows`: **plaats geen gevoelige waarden**; de lijsten in de admin worden als CSV geëxporteerd.

## Een volledig voorbeeld

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

Het adres van `save` is geen `/admin/...`-pagina maar een gewone POST-route, geregistreerd in `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

Het POST-doel van een adminformulier kan elk adres zijn; `data-admin-ajax` vereist alleen dat er JSON wordt teruggegeven.
