# Modello: guscio della pagina

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice; le modifiche manuali verranno sovrascritte.
>
> Fonte: i punti di chiamata di `Response::view()` nel codice e `docs-internal/docmeta/templates.json`

### app-shell

Il guscio dell'applicazione Vue del frontend. Emette solo il punto di montaggio e i dati iniziali; il contenuto della pagina è gestito dal router del frontend.

- File: `templates/app-shell.php`
- Variabili: `appProps`, `title`

### admin-shell

Il guscio dell'applicazione Vue di amministrazione. Come il frontend, è un punto di montaggio + dati iniziali; il layout è fornito dal `admin-app.php` della skin.

- File: `templates/admin-shell.php`
- Variabili: `appProps`

### special

Il guscio delle pagine speciali. Pagine di versione, pagine di licenza, pagine dei plugin: tutte le pagine `/special/<slug>` usano questo livello.

- File: `templates/special.php`
- Variabili: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: passare true per non renderizzare il titolo della pagina (lo usa il plugin Pages)
  - `pageClass`: una classe aggiunta al contenitore, ad esempio `special-page--docs`
  - `extraCss`: un array di indirizzi di fogli di stile aggiuntivi
