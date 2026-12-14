<h1>Site Notice: barra di avviso della pagina di accesso</h1>

Appende una barra di avviso sotto l'intestazione della pagina di accesso e della pagina di registrazione. Il sito demo ufficiale la usa per dire che «gli account di questo sito appartengono solo a questo sito, non a CaelLabID».

**Non distribuito con il pacchetto di rilascio**. Il testo è scritto nel codice ed è per il sito demo; altri siti devono cambiare il testo o scriverne uno proprio.

## Installare

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Richiede core **≥ 1.5.0**.

## Cosa fa

Si aggancia a `auth.notice`: emette un frammento HTML sotto l'intestazione delle pagine di accesso / registrazione. Se qualcuno ha già scritto del contenuto, non viene sovrascritto (restituisce il valore originale).

Registra anche l'hook `homepage.notice`, ma il **core al momento non emette questo evento**, quindi è dormiente: l'avviso della homepage passa da un'altra via (l'opzione «Homepage» nell'area di amministrazione), non aspettarti che questo plugin mostri qualcosa in homepage.

## Cambiare il testo

Il testo è in `src/Plugin.php`, come chiave `t()`:

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Per cambiarlo bisogna cambiare anche le 25 voci sotto `i18n/` (la chiave è esattamente quella frase inglese). Dopo la modifica esegui:

```bash
php docs-internal/i18n/extract.php --check
```

## Stile

`assets/notice.css`: prende i colori dalle variabili del sito e segue sia i temi chiari sia quelli scuri. Per cambiare l'aspetto modifica questo file; per aspetti diversi tra le pagine, le classi passate sono `site-notice` e `site-notice--plain`.

## Insidie

- **Non usarlo come un vero sistema di annunci**. Appare solo nelle pagine di accesso / registrazione, non ha un pulsante «chiudi» e non traccia il «letto». Per gli annunci scrivi un tuo hook `auth.notice` o usa l'opzione della homepage nell'area di amministrazione.
- **Alla disattivazione del plugin l'avviso sparisce subito**, senza bisogno di svuotare la cache.
- **Il dominio nel testo** (`id.caellab.com`) è scritto fisso; se il sito cambia dominio va cambiato.

## Usarlo come modello

Se vuoi scrivere il tuo plugin di avviso, questo è l'esempio completo più piccolo: un hook + un CSS + 25 voci, senza route, senza tabelle. Copiarlo e cambiare il testo è più veloce che partire da uno scheletro.
