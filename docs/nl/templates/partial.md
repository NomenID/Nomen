# Sjablonen: gemeenschappelijke partials

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw na het wijzigen van de code. Handmatige bewerkingen worden overschreven.
>
> Bron: de `Response::view()`-aanroeppunten in de code en `docs-internal/docmeta/templates.json`

### _email_list

Partial voor de e-maillijst van het account. Wordt gerenderd in de gebruikersdetails in het beheerspaneel en toont de verificatiestatus van elk e-mailadres en de markering van het primaire e-mailadres.

- Bestand: `templates/_email_list.php`
- Variabelen: `emails`, `maxEmails`, `recoveryMode`
- Opmerking: wordt met `Response::viewPartial` gerenderd tot een string die in JSON wordt ingebed; geen aparte pagina.

### _lang_picker

Taalkiezer. Zonder JS is het een set gewone links die naar `/special/lang` wijzen; met JS wordt het door het script opgewaardeerd tot een dropdown.

- Bestand: `templates/_lang_picker.php`
- Variabelen: geen (rechtstreeks opgenomen met `include`, of in zijn geheel doorgegeven door de renderer via `$props` of iets dergelijks)
- Opmerking: wordt door de skin-layout opgenomen met `require`; de variabelen komen uit de scope van de layout.

### _mobile_menu

Lademenu voor mobiel. De taalingang heeft maar één route: `/special/lang`; de startpagina draagt geen `rt`-parameter.

- Bestand: `templates/_mobile_menu.php`
- Variabelen: geen (rechtstreeks opgenomen met `include`, of in zijn geheel doorgegeven door de renderer via `$props` of iets dergelijks)
- Opmerking: wordt door de skin-layout gerenderd met `viewPartial`.

### _site_sky

Achtergrond met sterrenhemel. De standaard skin gebruikt het als onderste laag van de pagina; skins zonder sterrenhemel nemen dit bestand niet op.

- Bestand: `templates/_site_sky.php`
- Variabelen: geen (rechtstreeks opgenomen met `include`, of in zijn geheel doorgegeven door de renderer via `$props` of iets dergelijks)
- Opmerking: wordt door de skin-layout opgenomen met `require`; het neemt zelf geen variabelen aan.

