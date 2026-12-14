# Sjabloon: pagina-shell

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw na codeaanpassingen; handmatige bewerkingen worden overschreven.
>
> Bron: de `Response::view()`-aanroepen in de code en `docs-internal/docmeta/templates.json`

### app-shell

De shell van de frontend-Vue-applicatie. Deze geeft alleen het mountpunt en de initiële gegevens uit; de paginainhoud wordt door de frontend-router overgenomen.

- Bestand: `templates/app-shell.php`
- Variabelen: `appProps`, `title`

### admin-shell

De shell van de admin-Vue-applicatie. Net als de frontend is dit een mountpunt + initiële gegevens; de layout wordt geleverd door het `admin-app.php` van de skin.

- Bestand: `templates/admin-shell.php`
- Variabelen: `appProps`

### special

De shell van speciale pagina's. Versiepagina's, licentiepagina's, plug-inpagina's: alle `/special/<slug>`-pagina's gebruiken deze laag.

- Bestand: `templates/special.php`
- Variabelen: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: geef true door om de paginatitel niet te renderen (de Pages-plug-in gebruikt dit)
  - `pageClass`: een class die aan de container wordt toegevoegd, bijvoorbeeld `special-page--docs`
  - `extraCss`: een array met extra stylesheetadressen
