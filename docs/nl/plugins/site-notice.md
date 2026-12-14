<h1>Site Notice: mededelingsbalk op de inlogpagina</h1>

Hangt een mededelingsregel onder de kop van de inlog- en registratiepagina. De officiële demosite gebruikt het om uit te leggen dat 'de accounts van deze site alleen van deze site zijn, niet van CaelLabID'.

**Wordt niet meegeleverd met het releasepakket**. De tekst staat in de code en is voor de demosite; andere sites moeten de tekst aanpassen of zelf een eigen schrijven.

## Installeren

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Vereist kern **≥ 1.5.0**.

## Wat het doet

Haakt aan op `auth.notice`: geeft onder de kop van de inlog-/registratiepagina een HTML-fragment uit. Als iemand al inhoud heeft geschreven, wordt die niet overschreven (de oorspronkelijke waarde wordt teruggegeven).

Het registreert ook de hook `homepage.notice`, maar de **kern stuurt dit evenement momenteel niet**, dus hij slaapt: de mededeling op de homepage loopt via een andere weg (de instelling 'Homepage' in de beheeromgeving); verwacht niet dat deze plugin iets op de homepage toont.

## Tekst wijzigen

De tekst staat in `src/Plugin.php`, als een `t()`-sleutel:

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Om hem te wijzigen moeten ook de 25 vermeldingen onder `i18n/` worden aangepast (de sleutel is precies die Engelse zin). Voer daarna uit:

```bash
php docs-internal/i18n/extract.php --check
```

## Stijl

`assets/notice.css`: haalt kleuren uit sitevariabelen en volgt lichte en donkere thema's. Om het uiterlijk te wijzigen, bewerk dit bestand; voor een ander uiterlijk per pagina zijn de doorgegeven klassen `site-notice` en `site-notice--plain`.

## Valkuilen

- **Gebruik het niet als een echt mededelingensysteem**. Het verschijnt alleen op inlog-/registratiepagina's, heeft geen 'sluiten'-knop en houdt geen 'gelezen' bij. Voor mededelingen schrijf je een eigen `auth.notice`-hook of gebruik je de homepage-instelling in de beheeromgeving.
- **Zodra de plugin wordt uitgeschakeld, verdwijnt de mededeling onmiddellijk**, zonder cache te wissen.
- **Het domein in de tekst** (`id.caellab.com`) is vastgeschreven; als de site van domein wisselt, moet het worden aangepast.

## Als sjabloon gebruiken

Wie een eigen mededelingsplugin wil schrijven: deze plugin is het kleinste volledige voorbeeld — één hook + één CSS + 25 vermeldingen, geen routes, geen tabellen. Hem kopiëren en de tekst wijzigen is sneller dan vanuit een skelet beginnen.
