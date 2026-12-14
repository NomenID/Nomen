<h1>Pages: documentazione nel sito</h1>

Scrivi pagine Markdown direttamente nel sito, senza dover avviare un sito di documentazione separato. Di default è montato su `/w`.

## Installazione

È incluso nel pacchetto e abilitato di default:

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## Configurazione

`config/plugins/pages.json`:

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` è il punto di montaggio. Puoi modificarlo anche dalla pagina «Punti di montaggio» nel pannello di amministrazione (modifica lo stesso file). Il plugin ripiega su `/w` per `/` e per i valori vuoti, quindi non cercare di montare la documentazione nella root del sito con questa impostazione: andrebbe in conflitto con la homepage.

## Le rotte che apre

| Rotta | Chi | Cosa fa |
| --- | --- | --- |
| `GET /w` | Pubblico | Indice delle directory, elenca le pagine raggruppate per directory |
| `GET /w/{slug}` | Pubblico | Pagina singola; gli slug supportano l'annidamento (`local-docs/install`) |
| `GET /w/{slug}/edit` | Admin | Editor Markdown (un vecchio form renderizzato dal server; il backend ora è una SPA) |
| `POST /w/{slug}/edit` | Admin | Salva |
| `POST /w/{slug}/delete` | Admin | Elimina |
| `POST /w/-/nav` | Admin | Salva la barra laterale |
| `GET /w/sitemap` | Pubblico | La sitemap della documentazione (generata automaticamente; `/w/sitemap.xml` è un alias) |
| `GET /w/assets/pages` | Pubblico | Il foglio di stile della documentazione |

Nel backend sta sotto «Contenuti»: tre schede «Tutti / Pubblicati / Bozza», più una pagina «Directory» che gestisce la barra laterale e le voci di directory.

## Sitemap

`/w/sitemap` (alias `/w/sitemap.xml`) è generato dalle pagine pubblicate nel database, quindi non serve aggiornare a mano dopo aver creato, modificato o eliminato pagine. Le bozze non compaiono mai; la pagina `index` di una directory è emessa all'indirizzo della directory (`/w/local-docs`), e `/w/local-docs/index` è mantenuta solo se la directory stessa ha anche una pagina con quel nome. Le voci di pagina hanno `lastmod`; la risposta ha `ETag` e `Cache-Control: public, max-age=...` (massimo 3600 secondi).

`sitemap` è attivo di default; `sitemap_interval` è l'intervallo di rigenerazione (in secondi, 60–86400, default 3600). Dopo la creazione, modifica, eliminazione o importazione di pagine, la chiave di cache cambia di conseguenza, quindi la richiesta successiva rigenera la sitemap: quella vecchia non viene mai servita stantia.

Se il sito ha configurato [attività pianificate](../ops/schedule.nomen), `pages.sitemap` la pre-genera secondo `sitemap_interval`; i siti senza cron la calcolano su richiesta e la mettono in cache per la stessa durata. Impostare `sitemap` su `false` fa sì che `/w/sitemap` restituisca 404, e la `/sitemap.xml` del core emette anche un `urlset` vuoto.

La `/sitemap.xml` alla root del sito è fornita dal core ed è un indice che punta a questa sitemap della documentazione; anche `/robots.txt` vi punta già.

## Cache

L'elenco delle pagine è in cache per 10 minuti; l'HTML del corpo e il sommario della pagina sono in cache per hash del corpo per 7 giorni; la sitemap è in cache per `sitemap_interval` (default 1 ora, aggiornata dall'attività pianificata, calcolata su richiesta con la stessa durata di cache se una richiesta non la trova). Creare, modificare, eliminare, importare o cambiare il menu delle directory incrementa il numero di generazione, quindi le chiavi vecchie smettono subito di fare hit; cambiare un solo carattere nel corpo è un nuovo hash. «Impostazioni → Cache → Svuota cache» nel backend pulisce tutto.

## Dati

Due tabelle, create dal plugin stesso (`CREATE TABLE IF NOT EXISTS`; nessuna migrazione necessaria):

| Tabella | Cosa contiene |
| --- | --- |
| `pages` | Pagine: slug, titolo, corpo (Markdown), stato, ordine, riepilogo, ora di aggiornamento |
| `page_menus` | Voci di directory: percorso, titolo, riepilogo, ordine, `mode` (`auto` / `manual`) |

Le colonne di `page_menus` sono **compilate automaticamente**: alla prima visita dopo che un vecchio sito aggiorna a 1.2.0, il plugin esegue il suo `ALTER TABLE` per aggiungere `title` / `summary` / `sort_order` / `mode` — nessuna migrazione manuale.

## Due modalità di barra laterale

- `manual`: un elenco di voci scritto a mano nel backend; i vecchi siti hanno questa modalità di default e il comportamento non è cambiato.
- `auto`: generata al volo dall'albero degli slug. Le sottodirectory formano un gruppo, **si espande solo la catena che contiene la pagina corrente**, le altre restano chiuse; le foglie sono ordinate per `sort_order` e poi per titolo. L'intestazione del gruppo è un collegamento al primo documento del gruppo (è preferita la `index`) — senza JS naviga direttamente, con JS un clic espande o chiude soltanto, e Ctrl / clic centrale apre comunque una nuova scheda.

Dopo il passaggio ad auto, le pagine appena aggiunte compaiono automaticamente nella barra laterale, senza dover aggiungere ogni voce a mano.

## Navigazione di lettura

- **Sommario della pagina**: i titoli h2 / h3 del corpo generano un sommario, mostrato nella colonna di destra sugli schermi larghi e ripiegato in un blocco «In questa pagina» richiudibile sopra il corpo sugli schermi stretti; le pagine senza h2 / h3 non mostrano nulla. Ogni titolo ha un'ancora (`## 安装` → `#安装`), quindi puoi collegare direttamente a una sezione.
- **Breadcrumb**: una riga sopra il corpo, `文档 / 目录 / 子目录 / 当前页`. Il nome della directory viene dal titolo nella sua voce di directory; se non c'è, si usa il titolo della pagina `index` della directory, e se non c'è ancora, i trattini nello slug diventano spazi.
- **Precedente / Successiva**: ordinate secondo la barra laterale corrente (uguale per auto e menu scritti a mano); le pagine senza voce di barra laterale sono ordinate per `sort_order` nella loro directory.
- **Comprimi la barra laterale**: sugli schermi larghi, la barra laterale sinistra e la colonna del sommario a destra hanno ciascuna un «Nascondi»; una volta compresse, un piccolo pulsante sopra il corpo le riapre. Lo stato compresso vive in un cookie (`nomen_docs_panes`) e sopravvive al cambio pagina e ai refresh. Sotto 1080px i due pulsanti non sono mostrati.

## Importare Markdown

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` è il prefisso di percorso dell'importazione nel sito e determina lo slug (`local-docs/install`).
- Per il titolo vince `title` nel frontmatter; altrimenti si usa il primo H1 del corpo (e quella riga viene rimossa dal corpo); se non c'è nessuno dei due, si usa il nome del file.
- `--update` sovrascrive le pagine esistenti; senza, vengono aggiunte solo le pagine mancanti e le pagine modificate sul sito non vengono mai sovrascritte. Quando un file non ha `sort:`, l'ordine impostato sul sito viene mantenuto.
- Le directory sono **ricorsive**: non mettere directory che non vuoi importare dentro una directory importata (per esempio, non mettere note interne sotto `docs/`).
- I collegamenti `.md` relativi vengono riscritti automaticamente in `/w/<前缀>/xxx`; i riferimenti che escono dalla directory servono indirizzi assoluti, altrimenti sono collegamenti morti.

## Template e skin

I template del corpo (`templates/page.php` e `templates/index.php`) stanno nella directory del plugin e sono **caricati con un `require` diretto, quindi gli skin non possono sovrascriverli**. Lo strato esterno usa il `templates/special.php` del core, che gli skin possono sovrascrivere, quindi intestazioni e piè di pagina corrispondono al resto del sito.

Per cambiare il layout delle pagine di documentazione:

- Cambia il foglio di stile: il CSS servito su `GET /w/assets/pages` (incluso nel plugin), oppure aggiungi regole di override nel tuo skin.
- Cambia lo strato esterno: sovrascrivi il template `special` del core; nota che porta tre variabili, `hideTitle` / `pageClass` / `extraCss`.

## Insidie

- **`README` in uno slug**: il `/w/*` di Pages ha una whitelist nginx (`pages-mount.conf`), quindi le parole sensibili usate come slug non danno 404; ma non tentare il path traversal con cose come `..`.
- **I vecchi indirizzi non reindirizzano dopo aver cambiato `base_path`**: i vecchi collegamenti danno semplicemente 404, i collegamenti interni vengono riscritti e quelli esterni sono un problema tuo.
- **Il corpo delle pagine esiste solo nel database**: pagine come `/w/readme` e `/w/download` si modificano nel backend, non nel repository; la cartella `docs/` nel repository è solo una sorgente di importazione.
- **Markdown non supporta HTML grezzo**: esegue `htmlspecialchars` prima del rendering, quindi scrivere `<div>` viene mostrato letteralmente come testo.

## Lista di controllo

- [ ] `base_path` non è in conflitto con altre rotte
- [ ] L'importazione ha usato il `--prefix` giusto
- [ ] La modalità della barra laterale è giusta (auto è consigliata per i nuovi siti)
- [ ] I collegamenti interni sono stati cliccati; niente di simile a `/w/../`
