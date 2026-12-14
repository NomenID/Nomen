<h1>Pagine del sito (Pages)</h1>

Scrivi pagine Markdown nel sito, senza allestire un sito di documentazione separato. Di default sono servite su `/w`.

## Attivazione

Incluso nel pacchetto e attivo per impostazione predefinita. Punto di montaggio:

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

Il punto di montaggio si può modificare nel pannello di amministrazione. `history` può essere `public`, `editors` o `admin`; con `admin`, solo gli amministratori possono vedere la cronologia delle pagine, mentre i visitatori normali (compresi coloro che possono modificare) ricevono un 404 aprendo l'indirizzo della cronologia. `html` è attivo per impostazione predefinita; l'HTML nel corpo della pagina passa attraverso un filtro di whitelist; con `false` tutto viene eseguito come testo. `sitemap` è attivo per impostazione predefinita, e `sitemap_interval` è l'intervallo di rigenerazione (in secondi, 60–86400, default 3600); appena una pagina cambia, cambia la chiave di cache e la richiesta successiva rigenera immediatamente.

## Creare pagine

Pannello di amministrazione → «Contenuti» → Nuovo, oppure importa una directory:

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- Le pagine si possono scrivere in Markdown o NomenCode e Pages rileva il formato dal contenuto: `@nomencode` da solo su una riga è una dichiarazione e rende l'intera pagina con NomenCode. Senza dichiarazione decide il primo elemento che compare — Markdown come titolo `#`, elenco o link, oppure NomenCode come titolo `::` o tag in linea; se non compare nulla si usa Markdown. Titoli e indice a destra vengono generati come al solito.
- Nel corpo si può scrivere HTML direttamente: gli elementi di blocco (`<div>`, `<table>`, `<details>`, ecc.) terminano a una riga vuota, mentre i tag inline (`<b>`, `<span>`, `<a>`, ecc.) restano mescolati al testo come di consueto. Tag e attributi passano attraverso una whitelist; script, attributi di evento e indirizzi `javascript:` vengono scartati.
- Le pagine `@nomencode` e i modelli di `templates/` possono usare HTML allo stesso modo; dopo l'espansione dei parametri del modello, il contenuto passa di nuovo attraverso il filtro.
- `--prefix` determina il percorso interno al sito (`local-docs/install`).
- `--update` sovrascrive le pagine esistenti; senza, vengono aggiunte solo quelle mancanti.
- La directory viene letta **ricorsivamente**; non mettere note interne nella directory importata.
- I link relativi `.md` vengono riscritti come indirizzi interni al sito; i riferimenti tra directory devono usare indirizzi assoluti.

Aggiungendo `?view=nomenpagesraw` all'indirizzo di una pagina si può vedere il corpo non renderizzato; l'output è `text/plain`. Le bozze sono disponibili solo a chi può modificare.

## Cronologia

Ogni salvataggio lascia una versione; il pulsante «Cronologia» in alto a destra della pagina permette di confrontare e ripristinare. Nella pagina della cronologia gli amministratori possono eliminare singole versioni e anche svuotare l'intera cronologia della pagina; il corpo della pagina non ne è influenzato. L'eliminazione di versioni viene registrata nel registro attività.

## Barra laterale

`page_menus` ha due modalità:

- `manual`: voci scritte a mano nel pannello (predefinito per i siti vecchi).
- `auto`: generata dall'albero degli slug; le sottodirectory formano un gruppo e il gruppo della pagina corrente viene espanso. Le nuove pagine compaiono automaticamente.

## Dati

Due tabelle create dal plugin stesso (`CREATE TABLE IF NOT EXISTS`, nessuna migrazione da eseguire): `pages`, `page_menus`. Dopo un aggiornamento, un sito vecchio aggiunge automaticamente le nuove colonne di `page_menus` alla prima visita.

## Note dettagliate

L'elenco degli indirizzi, i dettagli di importazione, il confine tra modelli e skin e i limiti delle capacità di Markdown: vedi [Plugin ufficiale / Pages](plugins/pages.nomen).
