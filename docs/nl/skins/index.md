<h1>Officiële skins</h1>

Alle zijn onafhankelijke repositories onder Apache-2.0. `nomen-2026` wordt met het pakket meegeleverd; `nomen-ssr` vereist sinds 2026-11-25 handmatige installatie:

| Skin | Rol | Installatie |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Standaard-skin: sterrenhemel-achtergrond, kaartvormige authenticatiepagina's | In het pakket meegeleverd |
| [nomen-ssr](nomen-ssr.nomen) | Lichtgewicht: zonder sterrenhemel, pure PHP-uitvoer, lezen in een smalle kolom | Handmatige installatie |

`nomen-ssr` installeren: clone naar `skins/nomen-ssr/` en voeg `nomen-ssr` toe aan `enabled` in `config/skins.php`.

## Activeren en wisselen

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: de skin die bezoekers zien die niet zijn ingelogd; de omgevingsvariabele `DEFAULT_SKIN` heeft voorrang.
- `enabled`: de skins die gebruikers kunnen kiezen op de instellingenpagina. De hele sleutel weglaten betekent geen beperking.
- Wanneer `default` naar een niet-bestaande skin verwijst, wordt automatisch teruggevallen op de eerste beschikbare in de lijst.

De keuze van de gebruiker gaat boven de standaard van de site: accountinstellingen → cookie `nomen_skin` → standaard van de site. Het wijzigen van de standaard-skin **heeft dus geen invloed op bestaande gebruikers**.

## Gemeenschappelijke structuur

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

Alle stijlen hergebruiken de `public/css/style.css` van de kern; de skin levert zelf geen CSS-bestanden mee — kleuren wijzig je via CSS-variabelen, niet door stylesheets te overschrijven.

## Zelf een skin maken

Zie [Een skin schrijven](../skin-dev/index.nomen) en de skeleton-repository [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
