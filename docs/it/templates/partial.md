# Template: frammenti comuni

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice. Le modifiche manuali verranno sovrascritte.
>
> Fonte: i punti di chiamata di `Response::view()` nel codice e `docs-internal/docmeta/templates.json`

### _email_list

Frammento dell'elenco delle email dell'account. Viene renderizzato nei dettagli utente nel pannello di amministrazione e mostra lo stato di verifica di ogni email e il marcatore dell'email principale.

- File: `templates/_email_list.php`
- Variabili: `emails`, `maxEmails`, `recoveryMode`
- Nota: viene renderizzato con `Response::viewPartial` in una stringa incorporata nel JSON; non è una pagina a sé stante.

### _lang_picker

Selettore della lingua. Senza JS è un insieme di normali collegamenti che puntano a `/special/lang`; con JS lo script li trasforma in un menu a tendina.

- File: `templates/_lang_picker.php`
- Variabili: nessuna (incluso direttamente con `include`, oppure passato interamente dal renderizzatore tramite `$props` o simili)
- Nota: incluso dal layout dello skin con `require`; le variabili provengono dall'ambito del layout.

### _mobile_menu

Menu a cassetto per dispositivi mobili. L'ingresso della lingua ha un solo percorso: `/special/lang`; la home page non porta il parametro `rt`.

- File: `templates/_mobile_menu.php`
- Variabili: nessuna (incluso direttamente con `include`, oppure passato interamente dal renderizzatore tramite `$props` o simili)
- Nota: renderizzato dal layout dello skin con `viewPartial`.

### _site_sky

Sfondo con cielo stellato. Lo skin predefinito lo usa come strato inferiore della pagina; gli skin senza cielo stellato non includono questo file.

- File: `templates/_site_sky.php`
- Variabili: nessuna (incluso direttamente con `include`, oppure passato interamente dal renderizzatore tramite `$props` o simili)
- Nota: incluso dal layout dello skin con `require`; di per sé non riceve variabili.

