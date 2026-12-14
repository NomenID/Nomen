<h1>Een skin uitbrengen</h1>

Een skin is een zelfstandig project: een eigen repository, een eigen versienummer, een eigen licentie, los van het releasetempo van de kern.

## Versienummers

`major.minor.patch`, geschreven in `version` in `skin.json`:

| Digit | Wanneer verhogen |
| --- | --- |
| `patch` | Kleurwijzigingen, lay-outfixes, tekstwijzigingen |
| `minor` | Dingen toevoegen: nieuwe template-overrides, nieuwe configuratieopties, nieuwe partials |
| `major` | De lay-outstructuur is veranderd, of een lay-out die een oudere kern ondersteunde wordt niet langer ondersteund |

## Het manifest

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` bevat de **oorspronkelijke Engelse zin**; bij het renderen gaat hij door `t()`, en de vertalingen staan in `i18n/<taal>.json`.
- `license` is een SPDX-identificatie en moet overeenkomen met de volledige tekst van `LICENSE` in de map.
- `slug` is gewoon de mapnaam; die hoef je niet in het manifest te zetten.

## Regels voor inschakelen

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` is de standaardskin van de site; de omgevingsvariabele `DEFAULT_SKIN` heeft voorrang.
- `enabled` is de lijst van skins die gebruikt mogen worden; de gebruikersinstellingenpagina toont alleen deze. De hele sleutel weglaten betekent geen beperking.
- Wanneer **`default` naar een skin wijst die niet bestaat, valt hij automatisch terug op de eerste bruikbare skin in de lijst**, zodat de site niet op een wit scherm komt te staan.
- De eigen keuze van een gebruiker heeft voorrang: accountinstellingen → cookie → sitestandaard. Dus als de sitebeheerder de standaardskin wijzigt, blijven bestaande gebruikers de skin zien die zij zelf kozen.

## Installeren

Download de zip van de Release, pak hem uit in de `skins/` van de site, controleer dat `skins/example/skin.json` bestaat; schrijf `example` daarna in `enabled`.

CSS / JS staan in de eigen `assets/` van de skin; de kern bedient ze vanaf `/skin-assets/example/`, zonder kopiëren naar `public/`. Genereer de adressen in de lay-out met `Skins::assetUrl($self, 'file.css')`.

## Voor het uitbrengen

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

Loop deze checklist daarna handmatig door:

- [ ] Startpagina (één keer voor elk van de drie modi)
- [ ] `/login` `/register` (formulieren kunnen worden verzonden)
- [ ] `/special/version` `/special/lang`
- [ ] `/dashboard` `/settings` na het inloggen (`app`-lay-out)
- [ ] `/admin` (`admin-app`-lay-out)
- [ ] Licht en donker allebei één keer bekijken
- [ ] RTL één keer controleren in het Arabisch
- [ ] Eén keer controleren op telefoonbreedte

## Committen en uitbrengen

```bash
git tag v1.0.0
git push origin main --tags
```

Schrijf de Release-beschrijving in termen van **zichtbare veranderingen** ("de inlogpagina werd twee kolommen die op smalle schermen onder elkaar komen"), niet commit-titels. Een skin heeft geen aparte downloadsite nodig; `git clone` is de installatiemethode.

## Meeverzenden met het kernpakket

Van de officiële skins wordt momenteel alleen `nomen-2026` met het releasepakket meegeleverd (`nomen-ssr` is sinds 2026-11-25 overgeschakeld op handmatige installatie). Wil een skin van derden in het pakket komen, dan moet je `$bundledSkins` in `code-scripts/build-dist.php` van de kern aanpassen en accepteren dat "elke nieuwe site hem mee krijgt". Over het algemeen niet aanbevolen — een skin is een keuze van vormgeving; het past beter als site-eigenaren zelf clonen.

## Opnieuw controleren na een kernupdate

Als de kern nieuwe lay-outvariabelen, hooks of templates toevoegt, moet de skin mogelijk mee veranderen. Voer na een update de bovenstaande handmatige checklist uit, met nadruk op:

- Of de meta-tags in de paginakop er nog zijn (is de `layout.head`-hook aangepast)
- Of pluginpagina's nog correct worden weergegeven (is de zoekketen van plugintemplates veranderd)
- Of de beheeromgeving nog toegankelijk is (assetpaden in de `admin-app`-lay-out)

**Een kapotte skin ziet er meestal beangstigend uit** (een sitebrede 500 of alle stijlen weg), dus de officiële skins moeten samen met een kernupdate worden getest.
