<h1>Skins</h1>

Een skin bepaalt hoe de site eruitziet; hij raakt routing of data niet. Een skin is een map `skins/<slug>/` plus een `skin.json`.

## Inschakelen en kiezen

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: wat afgemelde bezoekers zien; de omgevingsvariabele `DEFAULT_SKIN` heeft voorrang.
- `enabled`: wat gebruikers kunnen kiezen op de instellingenpagina. De hele sleutel weglaten betekent geen beperking.
- Wanneer `default` naar een niet-bestaande skin verwijst, valt het terug op de eerste bruikbare skin in de lijst.
- De keuze van de gebruiker wint: accountinstellingen → `nomen_skin`-cookie → site-standaard.

## Alle drie de layouts moeten bestaan

| Layout | Gebruikt voor |
| --- | --- |
| `default` | Alle direct gerenderde pagina's |
| `app` | Het applicatiegebied na aanmelding (Vue-shell) |
| `admin-app` | Het beheergebied (Vue-shell) |

**De kern heeft geen layout-fallback**: een ontbrekende layout valt alleen terug op de gelijknamige layout van de standaardskin; is deze skin zelf de standaardskin, dan geeft die pagina direct 500.

## Officiële skins

| Skin | Positionering | Installatie |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | Standaard: sterrenhemel-achtergrond, authenticatiepagina's in kaartstijl | Gebundeld |
| [nomen-ssr](skins/nomen-ssr.nomen) | Lichtgewicht: geen sterrenkaart, tekst eerst, smalle kolom | Handmatige installatie |

Sinds 2026-11-25 wordt `nomen-ssr` niet meer met het releasepakket meegeleverd; klonen indien nodig handmatig naar `skins/nomen-ssr/`.

Beide gebruiken het `public/css/style.css` van de kern; de skins leveren geen eigen stylesheet mee — kleuren worden via CSS-variabelen gewijzigd.

## Zelf schrijven

Begin met het skelet: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Onderwerp | Documentatie |
| --- | --- |
| Map, installatie, eerste wijzigingen | [Een skin schrijven](skin-dev/index.nomen) |
| Verantwoordelijkheden van de layouts en vereiste aanroepen | [Layouts](skin-dev/layouts.nomen) |
| Zoekvolgorde bij het overschrijven van templates | [Template-overrides](skin-dev/templates.nomen) |
| CSS-variabelen, licht/donker, RTL, `?v=` | [Statische assets](skin-dev/assets.nomen) |
| Regels voor release en inschakelen | [Een skin uitbrengen](skin-dev/release.nomen) |
