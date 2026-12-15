# Hook: API di contenuto e sito

> Questa pagina è generata da `code-scripts/docgen.php`; dopo una modifica al codice, rigenerala. Le modifiche manuali verranno sovrascritte.
>
> Fonte: `docs-internal/docmeta/hooks.json` e i punti di chiamata `Hooks::filter` / `Hooks::emit` nel codice

## Hook di questo gruppo

| Hook | Tipo | Parametri | Momento |
|---|---|---|---|
| `activity.levels` | filter | levels | Prima della scrittura / visualizzazione del registro attività; i plugin aggiungono i propri colori con «nome azione => white|blue|amber|red» |
| `api.request` | filter | params | Dopo l'unione dei parametri di `/nomen-api` (`$_GET` + `$_POST`) e il filtraggio dei tipi, prima della validazione di format / action; puoi modificare i parametri o diramare in base all'action |
| `api.response` | filter | data | Prima che la risposta normale di `/nomen-api` venga codificata in JSON; le risposte di errore (`api.error`) non passano di qui |
| `api.siteinfo` | filter | info, siprops, params | Quando la siteinfo di `/nomen-api` è stata assemblata |
| `app.shell.props` | filter | props, userId, page | Dopo che la shell SPA dell'area applicazione ha assemblato l'intero oggetto props (viewer / brand / footerHtml / csrf / locales / page); `/api/app/*` e la prima schermata lo condividono, `page` è l'array page / data della pagina corrente. Restituire un valore non null sostituisce l'intero oggetto props |
| `asset.base_url` | filter | base, kind, config | quando `Assets::url()` determina la base per un tipo di risorsa; `base` è il prefisso calcolato da `config/assets.php` e `asset.kinds` (stringa vuota = percorso relativo al sito), `config` è l'array di configurazione caricato. Restituisci non-null per sostituire la base |
| `asset.deleted` | run | kind, file, context | dopo che un vecchio file locale è stato effettivamente eliminato; al momento viene attivato al cambio avatar, `context` contiene user_id |
| `asset.kinds` | filter | kinds | quando si legge la tabella dei tipi di risorse caricate; `kinds` associa tipo => prefisso predefinito del sito (predefinito avatars / develops / recovery); i plugin possono aggiungere tipi o cambiarne il prefisso |
| `asset.stored` | run | kind, file, context | dopo che un file caricato è stato scritto; `file` è relativo a `/assets/<kind>/` (gli allegati di recupero usano `id richiesta/nome file`), `context` contiene informazioni sulla sorgente (avatar: user_id / previous; allegati: request_id / name) |
| `asset.url` | filter | url, kind, path, context | quando viene generato un URL di risorsa caricata (avatar, icone di app / accesso, allegati di recupero account); `url` è l'URL finale già composto, `kind` è `avatars` / `develops` / `recovery`, `path` è relativo a `/assets/<kind>/`, `context` contiene `base` (prefisso esterno, stringa vuota = relativo al sito). Restituisci non-null per sostituire l'URL finale |
| `bot.action` | filter | actions | Quando l'elenco delle azioni BotKey di questo sito è stato assemblato; i plugin possono registrare, sostituire o rimuovere azioni |
| `bot.action.approval` | filter | needs, action, key, input | Prima di decidere se un'azione debba passare dall'approvazione; restituire true forza l'approvazione, false esegue direttamente (anche le azioni destructive vengono eseguite direttamente) |
| `bot.approval.decide` | run | approval, approved | Dopo che l'utente ha approvato o rifiutato un'approvazione BotKey |
| `bot.approval.ttl` | filter | seconds, key, scope, action | Quando viene generato l'evento di approvazione; regola la durata di validità, il core la limita a 60–3600 secondi |
| `bot.clients` | filter | clients | Quando viene letta la mappatura «client OAuth → piattaforme su cui è possibile emettere»; i plugin possono aggiungere i propri client senza modificare la configurazione del sito |
| `bot.event` | run | event | Dopo la scrittura dell'evento BotKey; `event` è l'array grezzo (senza la chiave originale) |
| `bot.key.create` | filter | plan, user, clientId | Prima della creazione della BotKey; `plan` contiene name / platforms / expires_at / full_access; il plugin può restringere o rifiutare lanciando un'eccezione; dopo le modifiche il core ricontrollerà comunque |
| `bot.key.created` | run | key, user | Dopo la scrittura della BotKey nel database; `key` è la riga del database (senza la chiave originale); i plugin possono fare notifiche o sincronizzazioni in questo passaggio |
| `bot.key.deleted` | run | key, userId | Dopo l'eliminazione di una BotKey revocata / scaduta; il registro attività e le registrazioni di approvazione vengono conservati |
| `bot.key.revoked` | run | key | Dopo la revoca della BotKey |
| `bot.key.updated` | run | key, before, userId | Dopo la modifica di nome / piattaforma / permessi della BotKey; `before` è la publicRow precedente alla modifica |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | Quando si verifica se la chiave può operare su una risorsa; i tipi di risorsa diversi da sites (project / repository / channel) usano questa estensione |
| `bot.resources` | filter | items, audience, user, meta | Quando la pagina di emissione assembla l'elenco delle risorse di una piattaforma; se restituisci un array (anche vuoto) il plugin prende il controllo; solo se restituisci null viene usato il provider della configurazione del sito |
| `bot.scopes` | filter | audiences | Quando il catalogo audience / scope della BotKey è stato assemblato; i plugin possono aggiungere scope dei siti dell'ecosistema o modificare label / risk |
| `bot.verify` | filter | result, key, client | Quando la risposta di verifica della BotKey del sito risorsa è stata assemblata, prima di restituirla; i plugin possono cambiare il verdetto (intervalli IP, livello di rischio) |
| `brand.data` | filter | data | Dopo che `Brand::all()` ha caricato per la prima volta `config/brand.php`; `data` è l'array completo della configurazione del marchio, restituire un array lo sostituisce; viene filtrato una sola volta e messo in cache |
| `error.page` | filter | html, code, message, id | Dopo che la pagina di errore autonoma ha generato l'HTML e prima dell'output (`ErrorPage::show()` / eccezione non gestita / errore fatale); `id` esiste solo per 5xx in modalità non debug. Restituire una stringa sostituisce l'intero HTML della pagina |
| `gate.check` | filter | allowed, ability, userId, context | Dopo che `Gate::userCan()` ha completato il calcolo del verdetto di gruppo; i plugin possono cambiare il verdetto (per intervallo IP, per interruttore del sito) restituendo un booleano che sovrascrive il risultato |
| `gate.groups` | filter | groups, userId | Dopo che `Gate::userGroups()` ha letto i gruppi dal database e prima di valutare i permessi; `groups` è l'elenco dei nomi dei gruppi (per gli anonimi solo `*`), i plugin possono aggiungere o rimuovere gruppi in base a fonti esterne (mappatura SSO aziendale, identità per intervallo IP ecc.), restituire un array lo sostituisce; i nomi di gruppo non validi vengono ignorati |
| `http.headers` | filter | headers, kind | Prima dell'output della risposta; `kind` è `view` / `json` / `redirect`. Restituisci un array `nome => valore`; se il valore è a sua volta un array, vengono inviati più header con lo stesso nome. Aggiungi solo header, non modificare lo status code |
| `login.methods` | filter | methods | Quando la pagina di login assembla i metodi di accesso; il plugin restituisce voci per registrare il proprio metodo di accesso (id / label testo pronto / url punto d'ingresso / logo opzionale / by nome visualizzato del plugin); la pagina di login lo renderizza come opzione separata, che può essere impostata come metodo predefinito |
| `nomencode.cache.key` | filter | key, text, context | Prima dell'analisi NomenCode; restituisci una chiave cache personalizzata; per impostazione predefinita viene generata dall'hash della tabella direttive e del testo |
| `nomencode.cache.ttl` | filter | ttl, context | Prima dell'analisi NomenCode; restituisci i secondi di cache, 0 significa non memorizzare in cache questa volta. `context` è il contesto passato dal chiamante |
| `nomencode.directives` | filter | directives | Quando la tabella direttive NomenCode viene assemblata; restituisci `name => ['bare' => bool, 'strip' => bool]` o un elenco di name; solo le direttive registrate vengono analizzate |
| `nomencode.functions` | filter | functions | Quando la tabella funzioni NomenCode viene assemblata; restituisci `name => callable`; i plugin possono aggiungere funzioni native `{name:arg|arg}` |
| `nomencode.link` | filter | url, target, context | Quando viene analizzato il collegamento interno nativo `{link:目标}`; restituisci una stringa URL; restituire null significa che non è stato risolto (viene renderizzato come collegamento rosso) |
| `nomencode.link.cache.key` | filter | key, target, context | Chiave cache dell'analisi dei collegamenti interni; se il contesto influisce sul risultato dell'analisi, aggiungilo alla chiave |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | Cache dell'analisi dei collegamenti interni; restituisci i secondi, 0 significa non memorizzare in cache questa volta |
| `nomencode.parse` | filter | parsed, context | Dopo il completamento dell'analisi NomenCode o l'hit della cache; restituisci la struttura `text` / `directives`, puoi riscrivere il risultato |
| `nomencode.render` | filter | html, context | Dopo il rendering NomenCode in HTML, prima di restituirlo; puoi modificare l'intero risultato |
| `nomencode.render.cache.key` | filter | key, text, context | Chiave cache del rendering NomenCode; se il contesto influisce sull'output, aggiungilo alla chiave |
| `nomencode.render.cache.ttl` | filter | ttl, context | Cache del rendering NomenCode; restituisci i secondi, 0 significa non memorizzare in cache questa volta |
| `nomencode.tags` | filter | tags | Quando la tabella tag NomenCode viene assemblata; restituisci `name => callable`; i plugin possono aggiungere tag nativi `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | Quando si espande `{{名称|参数}}`, preleva il testo del template; i parametri sono il nome del template e il contesto; restituisci una stringa come sorgente del testo; restituire null significa che il template non esiste (viene conservato il testo originale) |
| `nomencode.template.signature` | filter | signature | Dopo un cambiamento del testo del template, invalida le vecchie cache di analisi / rendering; restituisci una stringa che rappresenta la versione attuale del template |
| `pages.admin.editor.extras` | filter | html, page | Sotto l'editor Markdown del pannello di amministrazione del plugin Pages; il valore restituito viene emesso così com'è, per aggiungere frammenti di modulo extra all'editor |
| `pages.content.before_save` | filter | data, existing, isNew | Prima che il plugin Pages scriva nel database; puoi modificare i campi |
| `pages.content.deleted` | run | pageId, page, userId | Prima dell'eliminazione nel plugin Pages |
| `pages.content.saved` | run | pageId, data, isNew, userId | Dopo il salvataggio nel plugin Pages |
| `permissions.changed` | run | event, context | Dopo che una modifica a regole di permesso / applicazione di ruoli / gruppi personalizzati / appartenenza ai gruppi utente è stata salvata nel database; `event` è `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, `context` porta i campi corrispondenti group, ability, allowed, label, user_id, actor_id ecc.; i plugin possono svuotare la cache o sincronizzare sistemi esterni |
| `plugin.disabled` | run | slug, manifest | Dopo il completamento della disattivazione del plugin, quando l'elenco enabled è stato riscritto; dati e impostazioni sono ancora presenti |
| `plugin.enabled` | run | slug, manifest, firstTime | Dopo il completamento dell'attivazione del plugin, quando l'elenco enabled è stato riscritto; `firstTime` indica se è la prima installazione |
| `plugin.installed` | run | slug, manifest | Dopo la prima attivazione del plugin e l'esecuzione della callback install (`plugins enable`; non a ogni richiesta) |
| `plugin.settings.saved` | run | slug, changed, before | Dopo la corretta scrittura delle impostazioni del plugin; `changed` contiene solo le chiavi realmente modificate, `before` è il valore completo precedente al salvataggio |
| `plugin.uninstalled` | run | slug, purge | Dopo la disinstallazione del plugin; `purge` true significa che il file di configurazione di questo sito è stato eliminato |
| `plugin.upgraded` | run | slug, from, to, manifest | Dopo il cambio del numero di versione del plugin e l'esecuzione di migrazioni e callback upgrade (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | Prima di eseguire l'azione quando l'amministratore esamina un ticket di recupero (approva / rifiuta / reinvia il collegamento); `context` contiene action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | Prima della scrittura nel database della richiesta di recupero e dell'invio della notifica; `context` contiene user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. Un blocco riporta alla pagina della richiesta conservando i contenuti già inseriti |
| `response.html` | filter | html, layout | Dopo il rendering del layout della pagina e `Url::filterHtml`, prima dell'output; adatto a elaborazioni su tutta la pagina come l'iniezione di script di analytics o la modifica dei collegamenti di tutto il sito |
| `response.json` | filter | data, status, context | Prima che `Response::json()` codifichi e restituisca; tutti gli endpoint JSON che passano da Response (inclusi /api/app/*, endpoint di amministrazione, risposte di upload, codici di verifica) passano di qui. `context` è method / path / ajax; restituire un valore non null sostituisce i dati della risposta, il codice di stato non si modifica qui |
| `response.minify` | filter | enabled, layout | Prima dell'output dell'HTML della pagina; restituire false salta la compressione di spazi bianchi e indentazioni tra i tag; i contenuti in `pre` / `textarea` / `script` / `style` non sono influenzati |
| `response.redirect` | filter | url, status, context | Prima che `Response::redirect()` invii l'header Location; `url` è già passato per `Url::to()`, `context` è method / path / ajax. Restituire una stringa non vuota sostituisce l'indirizzo di reindirizzamento finale |
| `robots.txt` | filter | body | Prima dell'output di `/robots.txt`; restituisci il testo completo |
| `schedule.budget` | filter | budget | All'avvio di `schedule run`; restituisci i secondi che questo heartbeat può occupare, minimo 5 secondi |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | Dopo che `Schedule::soon()` ha scritto il task nella tabella delle code; `rowId` è l'id della riga della coda |
| `schedule.handlers` | filter | handlers | Prima dell'esecuzione di un task di coda monouso; restituisci `id => callable(payload)`; solo i task registrati possono essere programmati per il minuto successivo con `Schedule::soon()` |
| `schedule.run.after` | run | lines | Alla fine di `schedule run`; `lines` sono le righe di log da stampare questa volta |
| `schedule.run.before` | run | budget | All'avvio di `schedule run`, prima di eseguire qualsiasi task; `budget` è il budget di tempo di questa esecuzione |
| `schedule.task.after` | run | id, source, status, error, seconds | Dopo l'esecuzione di un task normale o di coda; `status` è `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | Prima dell'esecuzione di un task normale o di coda; `source` è `task` / `queue`; restituire false salta questo task |
| `schedule.tasks` | filter | tasks | Quando viene assemblato l'elenco dei task pianificati (`schedule run`, pagina impostazioni dell'amministrazione); restituisci voci per registrare i task del plugin; l'id usa `slug.name`, l'intervallo si scrive con `every` (secondi) o `daily_at` (HH:MM), `run` è la callback |
| `site.settings.get` | filter | value, key, default | Quando `Settings::get()` legge una singola impostazione del sito; `value` è il valore del database o il valore predefinito, `key` è il nome dell'impostazione, `default` è il valore predefinito passato; restituire un valore non null sostituisce il risultato |
| `sitemap.xml` | filter | xml | Prima dell'output di `/sitemap.xml`; restituisci l'XML completo |
| `sudo.commands` | filter | commands, actorId | Quando viene assemblata la tabella dei comandi del terminale sudo (terminale dell'amministrazione, `php bin/nomen sudo`); restituisci «nome comando => voce» per aggiungere i propri comandi; il `run` della voce è `(Commander $shell, array $args, array $flags)`, `actorId` è l'account corrente |
| `update.completed` | run | from, to, info | Prima richiesta normale del sito dopo un aggiornamento automatico riuscito (i plugin sono partiti con il nuovo codice); non viene innescato durante il processo di aggiornamento, si innesca una sola volta per aggiornamento |
| `update.preflight` | filter | reason, offer, current | Dopo che l'aggiornamento automatico ha scaricato e verificato il pacchetto, prima di sovrascrivere i file; restituire una stringa non vuota interrompe questo aggiornamento (in questo momento i plugin sono ancora sul vecchio codice, file e database sono intatti, l'interruzione è sicura) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Prima che l'upload verifichi il MIME reale (avatar kind=avatars, icone di app / login kind=develops, allegati di recupero kind=recovery); restituisci un array di MIME consentiti, array vuoto o non array vengono trattati come predefiniti |
| `upload.max_bytes` | filter | bytes, kind, context | Prima del controllo del limite di dimensione dei file caricati; `bytes` è il limite predefinito / configurato (avatar e icone 2MB, gli allegati di recupero leggono `config/recovery.php`), restituisci un intero positivo per sovrascriverlo; 0 o non numerico vengono trattati come predefiniti |
| `view.data` | filter | data, template, layout | Prima che `Response::view()` renderizzi il template; `data` è l'array delle variabili del template e si può aggiungere, rimuovere o modificare; se il valore restituito non è un array si renderizza con i dati originali |

## Punti di innesco

### activity.levels

- Tipo: filter
- Parametri: levels
- Momento: prima della scrittura / visualizzazione del registro attività; i plugin aggiungono i propri colori con «nome azione => white|blue|amber|red»
- Punti di innesco:
  - `src/ActivityLog.php`（filter）

### api.request

- Tipo: filter
- Parametri: params
- Momento: dopo l'unione dei parametri di `/nomen-api` (`$_GET` + `$_POST`) e il filtraggio dei tipi, prima della validazione di format / action; puoi modificare i parametri o diramare in base all'action
- Punti di innesco:
  - `src/Api.php`（filter）

### api.response

- Tipo: filter
- Parametri: data
- Momento: prima che la risposta normale di `/nomen-api` venga codificata in JSON; le risposte di errore (`api.error`) non passano di qui
- Punti di innesco:
  - `src/Api.php`（filter）

### api.siteinfo

- Tipo: filter
- Parametri: info, siprops, params
- Momento: quando la siteinfo di `/nomen-api` è stata assemblata
- Punti di innesco:
  - `src/Api/Core.php`（filter）

### app.shell.props

- Tipo: filter
- Parametri: props, userId, page
- Momento: Dopo che la shell SPA dell'area applicazione ha assemblato l'intero oggetto props (viewer / brand / footerHtml / csrf / locales / page); `/api/app/*` e la prima schermata lo condividono, `page` è l'array page / data della pagina corrente. Restituire un valore non null sostituisce l'intero oggetto props
- Punti di innesco:
  - `src/AppData.php`（filter）

### asset.base_url

- Tipo: filter
- Parametri: base, kind, config
- Momento: quando `Assets::url()` determina la base per un tipo di risorsa; `base` è il prefisso calcolato da `config/assets.php` e `asset.kinds` (stringa vuota = percorso relativo al sito), `config` è l'array di configurazione caricato. Restituisci non-null per sostituire la base
- Punti di innesco:
  - `src/Assets.php`（filter）

### asset.deleted

- Tipo: run
- Parametri: kind, file, context
- Momento: dopo che un vecchio file locale è stato effettivamente eliminato; al momento viene attivato al cambio avatar, `context` contiene user_id
- Punti di innesco:
  - `src/Assets.php`（run）

### asset.kinds

- Tipo: filter
- Parametri: kinds
- Momento: quando si legge la tabella dei tipi di risorse caricate; `kinds` associa tipo => prefisso predefinito del sito (predefinito avatars / develops / recovery); i plugin possono aggiungere tipi o cambiarne il prefisso
- Punti di innesco:
  - `src/Assets.php`（filter）

### asset.stored

- Tipo: run
- Parametri: kind, file, context
- Momento: dopo che un file caricato è stato scritto; `file` è relativo a `/assets/<kind>/` (gli allegati di recupero usano `id richiesta/nome file`), `context` contiene informazioni sulla sorgente (avatar: user_id / previous; allegati: request_id / name)
- Punti di innesco:
  - `src/Assets.php`（run）

### asset.url

- Tipo: filter
- Parametri: url, kind, path, context
- Momento: quando viene generato un URL di risorsa caricata (avatar, icone di app / accesso, allegati di recupero account); `url` è l'URL finale già composto, `kind` è `avatars` / `develops` / `recovery`, `path` è relativo a `/assets/<kind>/`, `context` contiene `base` (prefisso esterno, stringa vuota = relativo al sito). Restituisci non-null per sostituire l'URL finale
- Punti di innesco:
  - `src/Assets.php`（filter）

### bot.action

- Tipo: filter
- Parametri: actions
- Momento: quando l'elenco delle azioni BotKey di questo sito è stato assemblato; i plugin possono registrare, sostituire o rimuovere azioni
- Punti di innesco:
  - `src/BotActions.php`（filter）

### bot.action.approval

- Tipo: filter
- Parametri: needs, action, key, input
- Momento: prima di decidere se un'azione debba passare dall'approvazione; restituire true forza l'approvazione, false esegue direttamente (anche le azioni destructive vengono eseguite direttamente)
- Punti di innesco:
  - `src/BotActions.php`（filter，2 punti）

### bot.approval.decide

- Tipo: run
- Parametri: approval, approved
- Momento: dopo che l'utente ha approvato o rifiutato un'approvazione BotKey
- Punti di innesco:
  - `src/BotApprovals.php`（run）

### bot.approval.ttl

- Tipo: filter
- Parametri: seconds, key, scope, action
- Momento: quando viene generato l'evento di approvazione; regola la durata di validità, il core la limita a 60–3600 secondi
- Punti di innesco:
  - `src/BotApprovals.php`（filter）

### bot.clients

- Tipo: filter
- Parametri: clients
- Momento: quando viene letta la mappatura «client OAuth → piattaforme su cui è possibile emettere»; i plugin possono aggiungere i propri client senza modificare la configurazione del sito
- Punti di innesco:
  - `src/BotScopes.php`（filter）

### bot.event

- Tipo: run
- Parametri: event
- Momento: dopo la scrittura dell'evento BotKey; `event` è l'array grezzo (senza la chiave originale)
- Punti di innesco:
  - `src/BotEvents.php`（run）

### bot.key.create

- Tipo: filter
- Parametri: plan, user, clientId
- Momento: prima della creazione della BotKey; `plan` contiene name / platforms / expires_at / full_access; il plugin può restringere o rifiutare lanciando un'eccezione; dopo le modifiche il core ricontrollerà comunque
- Punti di innesco:
  - `src/BotKeys.php`（filter）

### bot.key.created

- Tipo: run
- Parametri: key, user
- Momento: dopo la scrittura della BotKey nel database; `key` è la riga del database (senza la chiave originale); i plugin possono fare notifiche o sincronizzazioni in questo passaggio
- Punti di innesco:
  - `src/BotKeys.php`（run）

### bot.key.deleted

- Tipo: run
- Parametri: key, userId
- Momento: dopo l'eliminazione di una BotKey revocata / scaduta; il registro attività e le registrazioni di approvazione vengono conservati
- Punti di innesco:
  - `src/BotKeys.php`（run）

### bot.key.revoked

- Tipo: run
- Parametri: key
- Momento: dopo la revoca della BotKey
- Punti di innesco:
  - `src/BotKeys.php`（run）

### bot.key.updated

- Tipo: run
- Parametri: key, before, userId
- Momento: dopo la modifica di nome / piattaforma / permessi della BotKey; `before` è la publicRow precedente alla modifica
- Punti di innesco:
  - `src/BotKeys.php`（run）

### bot.resource.allowed

- Tipo: filter
- Parametri: allowed, key, resource, audience
- Momento: quando si verifica se la chiave può operare su una risorsa; i tipi di risorsa diversi da sites (project / repository / channel) usano questa estensione
- Punti di innesco:
  - `src/BotScopes.php`（filter）

### bot.resources

- Tipo: filter
- Parametri: items, audience, user, meta
- Momento: quando la pagina di emissione assembla l'elenco delle risorse di una piattaforma; se restituisci un array (anche vuoto) il plugin prende il controllo; solo se restituisci null viene usato il provider della configurazione del sito
- Punti di innesco:
  - `src/BotScopes.php`（filter）

### bot.scopes

- Tipo: filter
- Parametri: audiences
- Momento: quando il catalogo audience / scope della BotKey è stato assemblato; i plugin possono aggiungere scope dei siti dell'ecosistema o modificare label / risk
- Punti di innesco:
  - `src/BotScopes.php`（filter）

### bot.verify

- Tipo: filter
- Parametri: result, key, client
- Momento: quando la risposta di verifica della BotKey del sito risorsa è stata assemblata, prima di restituirla; i plugin possono cambiare il verdetto (intervalli IP, livello di rischio)
- Punti di innesco:
  - `controllers/BotApiController.php`（filter）

### brand.data

- Tipo: filter
- Parametri: data
- Momento: Dopo che `Brand::all()` ha caricato per la prima volta `config/brand.php`; `data` è l'array completo della configurazione del marchio, restituire un array lo sostituisce; viene filtrato una sola volta e messo in cache
- Punti di innesco:
  - `src/Brand.php`（filter）

### error.page

- Tipo: filter
- Parametri: html, code, message, id
- Momento: Dopo che la pagina di errore autonoma ha generato l'HTML e prima dell'output (`ErrorPage::show()` / eccezione non gestita / errore fatale); `id` esiste solo per 5xx in modalità non debug. Restituire una stringa sostituisce l'intero HTML della pagina
- Punti di innesco:
  - `src/ErrorPage.php`（filter）

### gate.check

- Tipo: filter
- Parametri: allowed, ability, userId, context
- Momento: dopo che `Gate::userCan()` ha completato il calcolo del verdetto di gruppo; i plugin possono cambiare il verdetto (per intervallo IP, per interruttore del sito) restituendo un booleano che sovrascrive il risultato
- Punti di innesco:
  - `src/Gate.php`（filter）

### gate.groups

- Tipo: filter
- Parametri: groups, userId
- Momento: Dopo che `Gate::userGroups()` ha letto i gruppi dal database e prima di valutare i permessi; `groups` è l'elenco dei nomi dei gruppi (per gli anonimi solo `*`), i plugin possono aggiungere o rimuovere gruppi in base a fonti esterne (mappatura SSO aziendale, identità per intervallo IP ecc.), restituire un array lo sostituisce; i nomi di gruppo non validi vengono ignorati
- Punti di innesco:
  - `src/Gate.php`（filter）

### http.headers

- Tipo: filter
- Parametri: headers, kind
- Momento: prima dell'output della risposta; `kind` è `view` / `json` / `redirect`. Restituisci un array `nome => valore`; se il valore è a sua volta un array, vengono inviati più header con lo stesso nome. Aggiungi solo header, non modificare lo status code
- Punti di innesco:
  - `src/Response.php`（filter）

### login.methods

- Tipo: filter
- Parametri: methods
- Momento: quando la pagina di login assembla i metodi di accesso; il plugin restituisce voci per registrare il proprio metodo di accesso (id / label testo pronto / url punto d'ingresso / logo opzionale / by nome visualizzato del plugin); la pagina di login lo renderizza come opzione separata, che può essere impostata come metodo predefinito
- Punti di innesco:
  - `src/LoginMethods.php`（filter）

### nomencode.cache.key

- Tipo: filter
- Parametri: key, text, context
- Momento: prima dell'analisi NomenCode; restituisci una chiave cache personalizzata; per impostazione predefinita viene generata dall'hash della tabella direttive e del testo
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.cache.ttl

- Tipo: filter
- Parametri: ttl, context
- Momento: prima dell'analisi NomenCode; restituisci i secondi di cache, 0 significa non memorizzare in cache questa volta. `context` è il contesto passato dal chiamante
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.directives

- Tipo: filter
- Parametri: directives
- Momento: quando la tabella direttive NomenCode viene assemblata; restituisci `name => ['bare' => bool, 'strip' => bool]` o un elenco di name; solo le direttive registrate vengono analizzate
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.functions

- Tipo: filter
- Parametri: functions
- Momento: quando la tabella funzioni NomenCode viene assemblata; restituisci `name => callable`; i plugin possono aggiungere funzioni native `{name:arg|arg}`
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.link

- Tipo: filter
- Parametri: url, target, context
- Momento: quando viene analizzato il collegamento interno nativo `{link:目标}`; restituisci una stringa URL; restituire null significa che non è stato risolto (viene renderizzato come collegamento rosso)
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.key

- Tipo: filter
- Parametri: key, target, context
- Momento: chiave cache dell'analisi dei collegamenti interni; se il contesto influisce sul risultato dell'analisi, aggiungilo alla chiave
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.ttl

- Tipo: filter
- Parametri: ttl, target, context
- Momento: cache dell'analisi dei collegamenti interni; restituisci i secondi, 0 significa non memorizzare in cache questa volta
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.parse

- Tipo: filter
- Parametri: parsed, context
- Momento: dopo il completamento dell'analisi NomenCode o l'hit della cache; restituisci la struttura `text` / `directives`, puoi riscrivere il risultato
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.render

- Tipo: filter
- Parametri: html, context
- Momento: dopo il rendering NomenCode in HTML, prima di restituirlo; puoi modificare l'intero risultato
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.key

- Tipo: filter
- Parametri: key, text, context
- Momento: chiave cache del rendering NomenCode; se il contesto influisce sull'output, aggiungilo alla chiave
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.ttl

- Tipo: filter
- Parametri: ttl, context
- Momento: cache del rendering NomenCode; restituisci i secondi, 0 significa non memorizzare in cache questa volta
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.tags

- Tipo: filter
- Parametri: tags
- Momento: quando la tabella tag NomenCode viene assemblata; restituisci `name => callable`; i plugin possono aggiungere tag nativi `{name}...{/name}`
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### nomencode.template

- Tipo: filter
- Parametri: template, name, context
- Momento: quando si espande `{{名称|参数}}`, preleva il testo del template; i parametri sono il nome del template e il contesto; restituisci una stringa come sorgente del testo; restituire null significa che il template non esiste (viene conservato il testo originale)
- Punti di innesco:
  - `src/NomenCode/Templates.php`（filter）

### nomencode.template.signature

- Tipo: filter
- Parametri: signature
- Momento: dopo un cambiamento del testo del template, invalida le vecchie cache di analisi / rendering; restituisci una stringa che rappresenta la versione attuale del template
- Punti di innesco:
  - `src/NomenCode.php`（filter）

### pages.admin.editor.extras

- Tipo: filter
- Parametri: html, page
- Momento: sotto l'editor Markdown del pannello di amministrazione del plugin Pages; il valore restituito viene emesso così com'è, per aggiungere frammenti di modulo extra all'editor
- Nota: è un hook del plugin Pages stesso, il core non lo innesca; se Pages non è attivato, questo hook non esiste.
- Punti di innesco: innescato dal lato del plugin Pages; il codice sorgente è nel suo repository

### pages.content.before_save

- Tipo: filter
- Parametri: data, existing, isNew
- Momento: prima che il plugin Pages scriva nel database; puoi modificare i campi
- Punti di innesco: innescato dal lato del plugin Pages; il codice sorgente è nel suo repository

### pages.content.deleted

- Tipo: run
- Parametri: pageId, page, userId
- Momento: prima dell'eliminazione nel plugin Pages
- Punti di innesco: innescato dal lato del plugin Pages; il codice sorgente è nel suo repository

### pages.content.saved

- Tipo: run
- Parametri: pageId, data, isNew, userId
- Momento: dopo il salvataggio nel plugin Pages
- Punti di innesco: innescato dal lato del plugin Pages; il codice sorgente è nel suo repository

### permissions.changed

- Tipo: run
- Parametri: event, context
- Momento: Dopo che una modifica a regole di permesso / applicazione di ruoli / gruppi personalizzati / appartenenza ai gruppi utente è stata salvata nel database; `event` è `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, `context` porta i campi corrispondenti group, ability, allowed, label, user_id, actor_id ecc.; i plugin possono svuotare la cache o sincronizzare sistemi esterni
- Punti di innesco:
  - `src/Permissions.php`（run，8 punti）

### plugin.disabled

- Tipo: run
- Parametri: slug, manifest
- Momento: dopo il completamento della disattivazione del plugin, quando l'elenco enabled è stato riscritto; dati e impostazioni sono ancora presenti
- Punti di innesco:
  - `src/PluginLifecycle.php`（run）

### plugin.enabled

- Tipo: run
- Parametri: slug, manifest, firstTime
- Momento: dopo il completamento dell'attivazione del plugin, quando l'elenco enabled è stato riscritto; `firstTime` indica se è la prima installazione
- Punti di innesco:
  - `src/PluginLifecycle.php`（run）

### plugin.installed

- Tipo: run
- Parametri: slug, manifest
- Momento: dopo la prima attivazione del plugin e l'esecuzione della callback install (`plugins enable`; non a ogni richiesta)
- Punti di innesco:
  - `src/PluginLifecycle.php`（run）

### plugin.settings.saved

- Tipo: run
- Parametri: slug, changed, before
- Momento: dopo la corretta scrittura delle impostazioni del plugin; `changed` contiene solo le chiavi realmente modificate, `before` è il valore completo precedente al salvataggio
- Punti di innesco:
  - `src/PluginSettings.php`（run）

### plugin.uninstalled

- Tipo: run
- Parametri: slug, purge
- Momento: dopo la disinstallazione del plugin; `purge` true significa che il file di configurazione di questo sito è stato eliminato
- Punti di innesco:
  - `src/PluginLifecycle.php`（run）

### plugin.upgraded

- Tipo: run
- Parametri: slug, from, to, manifest
- Momento: dopo il cambio del numero di versione del plugin e l'esecuzione di migrazioni e callback upgrade (`plugins upgrade`)
- Punti di innesco:
  - `src/PluginLifecycle.php`（run）

### recovery.review.pre

- Tipo: filter
- Parametri: screen, context
- Momento: prima di eseguire l'azione quando l'amministratore esamina un ticket di recupero (approva / rifiuta / reinvia il collegamento); `context` contiene action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Punti di innesco:
  - `controllers/AdminController.php`（filter）

### recovery.submit.pre

- Tipo: filter
- Parametri: screen, context
- Momento: prima della scrittura nel database della richiesta di recupero e dell'invio della notifica; `context` contiene user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. Un blocco riporta alla pagina della richiesta conservando i contenuti già inseriti
- Punti di innesco:
  - `controllers/RecoveryController.php`（filter）

### response.html

- Tipo: filter
- Parametri: html, layout
- Momento: dopo il rendering del layout della pagina e `Url::filterHtml`, prima dell'output; adatto a elaborazioni su tutta la pagina come l'iniezione di script di analytics o la modifica dei collegamenti di tutto il sito
- Punti di innesco:
  - `src/Response.php`（filter）

### response.json

- Tipo: filter
- Parametri: data, status, context
- Momento: Prima che `Response::json()` codifichi e restituisca; tutti gli endpoint JSON che passano da Response (inclusi /api/app/*, endpoint di amministrazione, risposte di upload, codici di verifica) passano di qui. `context` è method / path / ajax; restituire un valore non null sostituisce i dati della risposta, il codice di stato non si modifica qui
- Punti di innesco:
  - `src/Response.php`（filter）

### response.minify

- Tipo: filter
- Parametri: enabled, layout
- Momento: prima dell'output dell'HTML della pagina; restituire false salta la compressione di spazi bianchi e indentazioni tra i tag; i contenuti in `pre` / `textarea` / `script` / `style` non sono influenzati
- Punti di innesco:
  - `src/Response.php`（filter）

### response.redirect

- Tipo: filter
- Parametri: url, status, context
- Momento: Prima che `Response::redirect()` invii l'header Location; `url` è già passato per `Url::to()`, `context` è method / path / ajax. Restituire una stringa non vuota sostituisce l'indirizzo di reindirizzamento finale
- Punti di innesco:
  - `src/Response.php`（filter）

### robots.txt

- Tipo: filter
- Parametri: body
- Momento: prima dell'output di `/robots.txt`; restituisci il testo completo
- Punti di innesco:
  - `public/index.php`（filter）

### schedule.budget

- Tipo: filter
- Parametri: budget
- Momento: all'avvio di `schedule run`; restituisci i secondi che questo heartbeat può occupare, minimo 5 secondi
- Punti di innesco:
  - `src/Schedule.php`（filter）

### schedule.enqueued

- Tipo: run
- Parametri: id, payload, dueAt, rowId
- Momento: dopo che `Schedule::soon()` ha scritto il task nella tabella delle code; `rowId` è l'id della riga della coda
- Punti di innesco:
  - `src/Schedule.php`（run）

### schedule.handlers

- Tipo: filter
- Parametri: handlers
- Momento: prima dell'esecuzione di un task di coda monouso; restituisci `id => callable(payload)`; solo i task registrati possono essere programmati per il minuto successivo con `Schedule::soon()`
- Punti di innesco:
  - `src/Schedule.php`（filter）

### schedule.run.after

- Tipo: run
- Parametri: lines
- Momento: alla fine di `schedule run`; `lines` sono le righe di log da stampare questa volta
- Punti di innesco:
  - `src/Schedule.php`（run）

### schedule.run.before

- Tipo: run
- Parametri: budget
- Momento: all'avvio di `schedule run`, prima di eseguire qualsiasi task; `budget` è il budget di tempo di questa esecuzione
- Punti di innesco:
  - `src/Schedule.php`（run）

### schedule.task.after

- Tipo: run
- Parametri: id, source, status, error, seconds
- Momento: dopo l'esecuzione di un task normale o di coda; `status` è `ok` / `skipped` / `error`
- Punti di innesco:
  - `src/Schedule.php`（run，2 punti）

### schedule.task.before

- Tipo: run
- Parametri: id, source, payload
- Momento: prima dell'esecuzione di un task normale o di coda; `source` è `task` / `queue`; restituire false salta questo task
- Punti di innesco:
  - `src/Schedule.php`（run，2 punti）

### schedule.tasks

- Tipo: filter
- Parametri: tasks
- Momento: quando viene assemblato l'elenco dei task pianificati (`schedule run`, pagina impostazioni dell'amministrazione); restituisci voci per registrare i task del plugin; l'id usa `slug.name`, l'intervallo si scrive con `every` (secondi) o `daily_at` (HH:MM), `run` è la callback
- Punti di innesco:
  - `src/Schedule.php`（filter）

### site.settings.get

- Tipo: filter
- Parametri: value, key, default
- Momento: Quando `Settings::get()` legge una singola impostazione del sito; `value` è il valore del database o il valore predefinito, `key` è il nome dell'impostazione, `default` è il valore predefinito passato; restituire un valore non null sostituisce il risultato
- Punti di innesco:
  - `src/Settings.php`（filter）

### sitemap.xml

- Tipo: filter
- Parametri: xml
- Momento: prima dell'output di `/sitemap.xml`; restituisci l'XML completo
- Punti di innesco:
  - `public/index.php`（filter）

### sudo.commands

- Tipo: filter
- Parametri: commands, actorId
- Momento: quando viene assemblata la tabella dei comandi del terminale sudo (terminale dell'amministrazione, `php bin/nomen sudo`); restituisci «nome comando => voce» per aggiungere i propri comandi; il `run` della voce è `(Commander $shell, array $args, array $flags)`, `actorId` è l'account corrente
- Punti di innesco:
  - `src/Sudo/Commands.php`（filter）

### update.completed

- Tipo: run
- Parametri: from, to, info
- Momento: prima richiesta normale del sito dopo un aggiornamento automatico riuscito (i plugin sono partiti con il nuovo codice); non viene innescato durante il processo di aggiornamento, si innesca una sola volta per aggiornamento
- Punti di innesco:
  - `src/AutoUpdate.php`（run）

### update.preflight

- Tipo: filter
- Parametri: reason, offer, current
- Momento: dopo che l'aggiornamento automatico ha scaricato e verificato il pacchetto, prima di sovrascrivere i file; restituire una stringa non vuota interrompe questo aggiornamento (in questo momento i plugin sono ancora sul vecchio codice, file e database sono intatti, l'interruzione è sicura)
- Punti di innesco:
  - `src/AutoUpdate.php`（filter）

### upload.allowed_mimes

- Tipo: filter
- Parametri: mimes, kind, context
- Momento: Prima che l'upload verifichi il MIME reale (avatar kind=avatars, icone di app / login kind=develops, allegati di recupero kind=recovery); restituisci un array di MIME consentiti, array vuoto o non array vengono trattati come predefiniti
- Punti di innesco:
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### upload.max_bytes

- Tipo: filter
- Parametri: bytes, kind, context
- Momento: Prima del controllo del limite di dimensione dei file caricati; `bytes` è il limite predefinito / configurato (avatar e icone 2MB, gli allegati di recupero leggono `config/recovery.php`), restituisci un intero positivo per sovrascriverlo; 0 o non numerico vengono trattati come predefiniti
- Punti di innesco:
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### view.data

- Tipo: filter
- Parametri: data, template, layout
- Momento: Prima che `Response::view()` renderizzi il template; `data` è l'array delle variabili del template e si può aggiungere, rimuovere o modificare; se il valore restituito non è un array si renderizza con i dati originali
- Punti di innesco:
  - `src/Response.php`（filter）
