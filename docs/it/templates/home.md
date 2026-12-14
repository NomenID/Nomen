# Template: homepage

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali vengono sovrascritte.
>
> Sorgente: punti di chiamata `Response::view()` nel codice e `docs-internal/docmeta/templates.json`

### home

La homepage predefinita. Output PHP puro; titolo, sottotitolo e pulsanti sono letti dalle impostazioni del sito, e le sezioni del corpo sono decise dall'hook `homepage.sections`.

- File: `templates/home.php`
- Variabili: `home`, `brand`, `urls`, `links`

### home-page

Il wrapper quando la homepage punta a una pagina Pages. Inserisce il corpo della pagina nell'involucro del sito senza layout aggiuntivo.

- File: `templates/home-page.php`
- Variabili: `page`, `html`

### home-custom

Il wrapper per i template di homepage personalizzati. L'HTML restituito da `config/home-*.php` è incorporato direttamente; il sito ufficiale lo usa per montare `home-nomenid.php`.

- File: `templates/home-custom.php`
- Variabili: `body`
