<h1>Inschakelen, uitschakelen, verwijderen, upgraden</h1>

Een plugindirectory in `plugins/` plaatsen betekent alleen maar "geïnstalleerd". Wanneer de installatielogica draait en wanneer configuratie wordt opgeruimd, bepalen de volgende vier commando's:

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` wijzigt de array `enabled` in `config/plugins.php` en laat vóór de wijziging een kopie `config/plugins.php.bak` achter. Opmerkingen en andere configuratie in het bestand blijven ongewijzigd. Het bestand handmatig bewerken kan ook inschakelen, maar slaat migraties en levenscyclus-callbacks over.

## Wat enable doet

1. Controleert `requires`: de Nomen-versie, PHP-extensies en de afhankelijkheden in `requires.plugins` moeten al zijn ingeschakeld.
1. Voert `plugins/<slug>/database/migrations/*.sql` uit.
1. Roept bij de eerste inschakeling `lifecycle.install` van het manifest aan en daarna `lifecycle.enable`.
1. Schrijft de slug in `config/plugins.php`.
1. Noteert de geïnstalleerde versie en het tijdstip in `config/plugins/state.json`.

Als een stap faalt, wordt het proces afgebroken en wordt `enabled` niet weggeschreven. Bij een mislukte migratie wordt de SQL-fout letterlijk afgedrukt; herstel eerst de SQL en probeer dan opnieuw.

## Wat disable doet

Roept `lifecycle.disable` aan en haalt de slug vervolgens uit `enabled`. **Gegevens en instellingen blijven behouden**; opnieuw `enable` draait `install` niet opnieuw (het versienummer staat nog in `state.json`).

## Wat uninstall doet

Eerst moet `disable` worden uitgevoerd, anders wordt geweigerd. Roept `lifecycle.uninstall($purge)` aan. Het commando **verwijdert de plugindirectory niet**; de codedirectory moet je zelf verwijderen (of via het deploy-/pakketproces opruimen):

- Standaard wordt alleen de plugincode verwijderd; `config/plugins/<slug>.json` en `<slug>.settings.json` blijven beide behouden.
- Alleen met `--purge` worden deze twee siteconfiguratiebestanden verwijderd en wordt de vermelding uit `state.json` gehaald.
- **Datatabellen worden nooit automatisch verwijderd.** Eén verkeerde uitvoering mag niet jaren aan gegevens meenemen; schrijf zelf SQL om tabellen op te schonen.

## Wat upgrade doet

Vergelijkt één voor één de versie in `state.json` met `version` in `plugin.json`:

1. Alleen een hogere versie wordt verwerkt; downgrades en dezelfde versie worden overgeslagen.
1. Voert de nieuw toegevoegde migraties uit.
1. Roept `lifecycle.upgrade($from, $to)` aan.
1. Werkt `state.json` bij en activeert `plugin.upgraded`.

Zonder slug worden alle ingeschakelde plugins geüpgraded. De automatische kernupdate voert pluginmigraties mee uit, maar roept de callback `lifecycle.upgrade` niet aan; als een plugin gegevens tussen zijn eigen versies moet verplaatsen, voer dan na de update een extra `php bin/nomen plugins upgrade` uit.

## Statusbestand

`config/plugins/state.json`:

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

Dit bestand volgt de site en staat niet in de plugindirectory; het gaat niet verloren als de plugin wordt overschreven of opnieuw geïnstalleerd. Dit bestand verwijderen staat gelijk aan "vergeten wat er is geïnstalleerd"; de volgende `enable` draait `install` opnieuw.

## Levenscyclus-hooks

Acties zoals inschakelen/uitschakelen zijn ook gebeurtenissen naar buiten toe; andere plugins kunnen hierop reageren:

| Hook | Moment | Parameters |
| --- | --- | --- |
| `plugin.installed` | Na de eerste inschakeling, na de callback `install` | `slug, manifest` |
| `plugin.enabled` | Inschakelen voltooid, `enabled` teruggeschreven | `slug, manifest, firstTime` |
| `plugin.disabled` | Uitschakelen voltooid | `slug, manifest` |
| `plugin.uninstalled` | Na verwijdering | `slug, purge` |
| `plugin.upgraded` | Versie-upgrade voltooid | `slug, from, to, manifest` |

Let op bij het schrijven van callbacks: deze hooks worden alleen op de commandoregel (of in later aangesloten achtergrondbewerkingen) geactiveerd; ga niet uit van een ingelogde gebruiker.

## Rollback

- Inschakelen is mislukt: voer `php bin/nomen plugins disable <slug>` uit, of zet `plugins.php.bak` terug.
- Migratie is mislukt: het migratiebestand is al in de tabel `plugin_migrations` genoteerd; SQL aanpassen laat het niet opnieuw draaien. Rol eerst de tablestructuur handmatig terug, verwijder dan de betreffende rij uit `plugin_migrations` en voer `enable` opnieuw uit.
- Upgrade is mislukt: zet de plugindirectory terug naar de oude versie, verander `installed_version` in `state.json` terug naar het oude versienummer en voer `plugins upgrade` opnieuw uit (bij de oude versie wordt direct overgeslagen als er geen overeenkomstige migratie is).
