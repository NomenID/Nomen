<h1>Websitegezondheid</h1>

De pagina „Websitegezondheid“ van het beheer (`/admin/site-health`) brengt PHP, extensies, database, migraties, maprechten, geplande taken, e-mail, siteadres, cache, automatische updates, Nomen-ondersteuning, Opcache, schijf, wachtwoord-hashing en plugin-afhankelijkheden samen in één checklist. Het onderdeel PHP-versie controleert tevens PHP2Shell (CVE-2026-109618 / CVE-2026-109619); als dit van toepassing is, verschijnt een waarschuwing met het advies om te upgraden of de site te sluiten, plus referentielinks. „Wachtwoord-hashing“ berekent daadwerkelijk een hash en verifieert die, en geeft ook aan hoeveel accounts nog het oude algoritme gebruiken; als de host geen Argon2 heeft of automatisch terugvalt op bcrypt wegens te weinig geheugen, verschijnt er een melding. Elk resultaat valt in een van drie niveaus:

| Status | Betekenis |
| --- | --- |
| `critical` | Beïnvloedt het gebruik al; eerst aanpakken |
| `recommended` | Belet de werking niet, maar wijziging wordt aanbevolen |
| `good` | Normaal |

Op de pagina kan op elk moment op „Opnieuw controleren“ worden geklikt; de overzichtspagina toont ook een samenvattingskaart. Elke controle is standaard ingeklapt; bij uitklappen zie je de volledige beschrijving, referentielinks en „Dit onderdeel ignoreren“.

## Controles ignoreren

Geïgnoreerde controles tellen niet mee voor de algehele status en verschijnen niet in de groepsgewijze lijst; ze blijven alleen onderaan de pagina in „Geïgnoreerde controles“ staan en kunnen op elk moment worden hersteld. De ignoreerregels worden opgeslagen in `health.ignored` van `site_settings` (een JSON-array). Wanneer een plugin wordt uitgeschakeld, kunnen zijn controles niet meer worden uitgevoerd, maar ze blijven in de ignoreerlijst staan, zodat ze eenvoudig kunnen worden hersteld.

Ignoreren stopt alleen de melding; het verandert niets. Bij controles zoals de PHP-versie of databasemigraties blijft het probleem bestaan na het ignoreren.

## Controles toevoegen via plugins

Voeg controles toe via de filter `admin.site_health.tests`, in deze vorm:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` mag alleen beginnen met een kleine letter en bestaan uit `a-z0-9._-`, maximaal 64 tekens; als `status` niet een van de drie niveaus is, wordt het als `good` behandeld. `label` / `description` leveren direct de uiteindelijke tekst; de plugin vertaalt deze zelf. `links` worden weergegeven in het uitgeklapte onderdeel.

## Kaarten op de overzichtspagina

De kaarten „Websitegezondheid“, „Redis“, „Plugins“, „Nieuws“ en „Activiteit“ op de overzichtspagina kunnen omhoog en omlaag worden geschoven; de volgorde wordt per beheerder opgeslagen, in `users.dashboard_order`; de cijferstatistieken bovenin blijven op hun plaats. Plugins kunnen items aan de nieuwskaart toevoegen:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
