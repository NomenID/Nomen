# Sjablonen: homepage

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw na het wijzigen van de code — handmatige bewerkingen worden overschreven.
>
> Bron: `Response::view()`-aanroeppunten in de code en `docs-internal/docmeta/templates.json`

### home

De standaardhomepage. Pure PHP-uitvoer; titel, ondertitel en knoppen worden gelezen uit de site-instellingen, en de inhoudsblokken worden bepaald door de hook `homepage.sections`.

- Bestand: `templates/home.php`
- Variabelen: `home`, `brand`, `urls`, `links`

### home-page

De wrapper wanneer de homepage naar een Pages-pagina wijst. Plaatst de paginainhoud in de site-schil zonder extra layout.

- Bestand: `templates/home-page.php`
- Variabelen: `page`, `html`

### home-custom

De wrapper voor aangepaste homepage-sjablonen. De HTML die `config/home-*.php` retourneert, wordt direct ingesloten; de officiële site gebruikt dit om `home-nomenid.php` te mounten.

- Bestand: `templates/home-custom.php`
- Variabelen: `body`
