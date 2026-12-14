<h1>Chiavi Bot</h1>

Chiavi limitate per script, lavori CI o strumenti di IA. Le chiavi vengono emesse solo su questo sito; quando un sito di risorse riceve una chiave, la verifica qui. Questo sito non esegue le operazioni reali per conto del sito di risorse.

Questa è una funzionalità opzionale, disattivata per impostazione predefinita. Come attivarla: aggiungi `'botkeys' => true` a `features` in `config/installed.php`, oppure imposta `FEATURE_BOTKEYS=1`. Le nuove installazioni possono spuntarla nel passaggio «Estensioni» della procedura guidata di installazione.

## Chiavi

- Formato: `clbk_` più una stringa casuale di 43 caratteri; mostrata una sola volta alla creazione, e nel database viene salvato solo l'hash SHA-256.
- Ogni chiave appartiene a un utente e può coprire più piattaforme contemporaneamente (questo sito / siti dell'ecosistema); ogni piattaforma porta il proprio insieme di scope e un elenco di risorse consentite facoltativo.
- La validità viene fissata all'emissione e in seguito si può solo consultare: a giorni (predefinito 30, opzioni 1 / 7 / 30 / 90), con una data di fine specifica, oppure senza scadenza (questa opzione scompare quando la configurazione del sito `ttl.allow_never` è disattivata). Il limite massimo predefinito è 90 giorni; `ttl.max_days` può arrivare fino a 365.
- Le chiavi scadute vengono revocate automaticamente: lo scheduler (pianificatore) segna ogni ora le chiavi oltre la loro scadenza come `expired`; l'endpoint di verifica rifiuta già le chiavi scadute, quindi questo passaggio mantiene solo corretto lo stato nell'elenco.
- Dopo l'emissione si possono cambiare nome, piattaforme, permessi, elenco di risorse consentite e l'interruttore «Accesso completo»; le chiavi già revocate o scadute possono cambiare solo il nome.
- L'accesso completo è un interruttore proprio di ogni chiave: una volta attivo, le operazioni di scrittura nell'ambito della chiave vengono eseguite direttamente, senza approvazione per ogni operazione (anche le azioni distruttive). Sia all'emissione sia alla modifica bisogna leggere un avviso di rischio di 5 secondi; il conto alla rovescia vive solo nel frontend.
- La revoca ha effetto immediato. Dopo la revoca o la scadenza si può «eliminare» la chiave nella pagina: viene eliminata solo la riga della chiave; il registro attività e le registrazioni delle approvazioni restano.
- Punto d'ingresso: **Impostazioni → Bot keys** (`/settings/bot`). `/bot` reindirizza al nuovo indirizzo; la pagina delle approvazioni resta su `/bot/approvals/{uid}`.

Le pagine web di emissione e gestione delle chiavi richiedono `features.botkeys` attivo; affinché un'app OAuth emetta chiavi agli utenti, `bot.keys` deve essere registrato negli scope del client dell'app e mappato all'audience corrispondente in `clients` di `config/botkeys.php` (anche i plugin possono registrarsi tramite l'hook `bot.clients` — vedi «Punti di estensione» sotto). Le chiavi emesse da un'app possono restare solo sulla piattaforma di quell'app, e gli utenti non possono nemmeno spostarle su un'altra piattaforma dalla pagina.

`bot.keys` è elencato nella pagina di autorizzazione come **ad alto rischio**: non spuntato per impostazione predefinita, e spuntarlo richiede un'ulteriore conferma prima dell'invio. I livelli di rischio si trovano in [OpenID Connect](oidc.nomen), alla sezione «Scope e rischio». Sui siti con il plugin di accesso rapido, le app di prima parte saltano l'intera pagina di conferma, quindi l'utente non vede mai questo avviso.

## Come lo usano gli utenti

Apri **Impostazioni → Bot keys**, inserisci un nome, spunta le piattaforme, scegli in ogni piattaforma i permessi per «risorsa → livello» (nessuno / lettura / scrittura, la scrittura include la lettura), spunta l'elenco dei siti consentiti se serve, poi scegli la validità. Perché le operazioni di scrittura di questa chiave siano esentate dall'approvazione, attiva «Consenti accesso completo» e conferma dopo aver letto l'avviso di 5 secondi. La chiave viene mostrata una sola volta.

Sotto la tabella dei permessi di ogni piattaforma c'è una riga fissa, «Contenuto creato da questo BotKey», sempre spuntata e non deselezionabile. Amplia solo le risorse che questa chiave può raggiungere, senza concedere permessi aggiuntivi: se è selezionata solo la lettura, anche ciò che crei tu è in sola lettura; con permesso di scrittura, ciò che crei tu non è limitato dall'elenco dei siti consentiti.

L'elenco mostra per ogni chiave lo stato (attiva / scaduta / revocata), le piattaforme, un riepilogo dei permessi, il tempo di creazione, il tempo di scadenza e l'ultimo tempo di utilizzo. Le chiavi attive possono essere modificate o revocate; quelle scadute e revocate possono essere eliminate.

Per impostazione predefinita, le chiamate di scrittura di un bot non vengono eseguite direttamente: riceve `202` e un indirizzo di approvazione, l'utente esamina il riepilogo su `/bot/approvals/{uid}` e approva, poi il server esegue l'input salvato e il bot interroga il risultato. Con l'accesso completo sulla chiave, questo passaggio viene saltato.

Le approvazioni richiedono che la persona confermi chi è: con 2FA attivo, deve essersi verificata negli ultimi 10 minuti; senza, deve aver effettuato di nuovo l'accesso negli ultimi 10 minuti.

## Scope di esempio di questo sito

Il nucleo fornisce solo un insieme di «operazioni di questo sito» — nessuna attività di siti terzi:

| Scope | Gruppo di risorse | Livello | Cosa può fare |
| --- | --- | --- | --- |
| `site.authorizations.read` | App autorizzate | Lettura | Elenca le app che l'utente corrente ha autorizzato |
| `site.authorizations.revoke` | App autorizzate | Scrittura | Revoca l'autorizzazione e i token di un'app |
| `site.apps.read` | App per sviluppatori | Lettura | Elenca le app della piattaforma aperta di tua proprietà |
| `site.apps.write` | App per sviluppatori | Scrittura | Crea / modifica / elimina le app della piattaforma aperta di tua proprietà |

Ogni scrittura passa dall'approvazione: il bot chiama `POST /bot-api/v1/actions`, riceve `202` e un indirizzo di approvazione; dopo l'approvazione dell'utente, il server esegue l'input salvato e il bot interroga `GET /bot-api/v1/operations/{uid}`.

Le app della piattaforma aperta create tramite una chiave registrano l'uid della chiave in `oauth_clients.created_by_bot_key`; nella risposta di `apps.list`, `owned_by_key` segna quali sono state create da questa stessa chiave.

## Punti di estensione

Il nucleo lascia hook per tutte e quattro le cose — piattaforme, permessi, risorse, approvazioni —, quindi i plugin non devono toccare il codice del nucleo:

| Hook | Tipo | Scopo |
| --- | --- | --- |
| `bot.scopes` | filter | Aggiungere audience / scope per le piattaforme dell'ecosistema, o cambiare label / risk / group |
| `bot.clients` | filter | Aggiungere mappature «client OAuth → piattaforma emettibile» senza toccare la configurazione del sito |
| `bot.resources` | filter | Prendere in carico l'elenco risorse di una piattaforma; solo un ritorno `null` cade sul provider della configurazione |
| `bot.resource.allowed` | filter | Validare tipi di risorsa diversi da `sites` (progetti / repository / canali) |
| `bot.key.create` | filter | Esaminare / modificare il `plan` prima della creazione (nome, piattaforme, validità, `full_access`), o lanciare un'eccezione per rifiutare |
| `bot.action` | filter | Registrare, sostituire o rimuovere le operazioni di questo sito |
| `bot.action.approval` | filter | Decidere se un'operazione richiede approvazione questa volta |
| `bot.approval.ttl` | filter | Regolare la validità dell'approvazione (60–3600 secondi) |
| `bot.verify` | filter | Cambiare il verdetto prima che la risposta di verifica torni al sito di risorse |

Alcune convenzioni:

- **Elenchi di risorse**: il valore iniziale di `bot.resources` è `null`. Un plugin che restituisce un array prende in carico l'elenco (un array vuoto significa che la piattaforma non ha risorse selezionabili e il provider non verrà interpellato); solo un ritorno `null` cade sul `provider` di `config/botkeys.php`. Una nuova piattaforma di plugin ha solo bisogno di `resources.label` in `bot.scopes` perché la pagina di emissione renderizzi quel blocco.
- **Risorse non-sites**: `bot.resource.allowed` riceve il booleano calcolato dal nucleo e può consentire o rifiutare. Il sito di risorse continua a passare una sola stringa `resource` quando chiama `/bot-api/verify`; come interpretarla è concordato tra plugin e sito di risorse.
- **Controlli prima della creazione**: il `plan` restituito da `bot.key.create` viene rivalidato dal nucleo — un plugin non può usarne per aggiungere scope inesistenti, attaccare altre piattaforme a un client o estendere la validità oltre il limite del sito.
- **Politica di approvazione**: il 6° argomento di `BotActions::register()` può essere `'always'` / `'never'` / un callback. Per impostazione predefinita segue il rischio (le letture vengono eseguite direttamente; scritture e azioni distruttive richiedono approvazione). `bot.action.approval` è l'ultima barriera — un ritorno `false` fa eseguire direttamente anche le azioni distruttive, quindi pensaci prima di agganciarlo.
- **Accesso completo**: con `full_access` sulla chiave, l'approvazione predefinita viene saltata del tutto (distruttive incluse); un plugin può comunque restituire `true` da `bot.action.approval` per rimandare un'operazione in approvazione. Questo interruttore non amplia gli scope della chiave — smette solo di chiedere a un umano ogni volta.
- **Conservazione degli eventi**: lo scheduler elimina `bot_events` ogni ora secondo `events.retention_days` (90 giorni per impostazione predefinita; `0` significa mai eliminare).

## Configurazione per i siti di risorse

Un file privato del sito, `config/botkeys.php` (non sovrascritto dagli aggiornamenti):

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- Le chiavi di `scopes` sono gli scope che il sito di risorse conosce; il sito di risorse tiene un catalogo equivalente, ed entrambe le parti fanno fede alla risposta di `/bot-api/scopes?audience=...` di questo sito.
- `group` / `level` sono facoltativi: se scritti, si fondono in una riga della tabella dei permessi, con `level` che è `read` o `write`; se non scritti, ogni scope ha la sua riga, la vecchia disposizione. `own` viene aggiunto automaticamente dal nucleo — non serve dichiararlo qui.
- `resources` viene scritto solo per gli audience che necessitano di «selezione per sito». `provider` è l'endpoint di sola lettura dell'elenco del sito di risorse; le richieste portano `X-Bot-Key` (il valore proviene dalla variabile d'ambiente a cui punta `provider_key_env`).
- `clients` decide quale app OAuth può emettere chiavi per quale audience; i client non registrati non ottengono mai `bot.keys`.

## Endpoint di verifica

Il sito di risorse si autentica con il proprio `client_id` / `client_secret` OAuth tramite autenticazione Basic:

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

Risposta:

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` e `key.resources` contengono solo la piattaforma del chiamante; `key.uid` è la base con cui il sito di risorse registra «quale chiave ha costruito questo», e `can_manage_own` è semplicemente se `own` è nell'elenco. Una chiave non valida / scaduta / revocata restituisce `200` + `{"active": false}`; credenziali client errate restituiscono `401`. Sia `sub` che `id` sono soggetti con ambito app generati per ogni client chiamante, coerenti con `/api/userinfo`.

## Lista di controllo per l'integrazione del sito di risorse

1. Nell'amministrazione di Nomen / ID, aggiungi `bot.keys` al client OAuth del sito di risorse.
1. Definisci il catalogo degli scope sotto `audiences` in `config/botkeys.php` e mappa il client a un audience in `clients`.
1. Il sito di risorse salva `client_id` / `client_secret` solo nella propria configurazione lato server.
1. Chiama prima `/bot-api/verify` a ogni richiesta, con scope e resource.
1. Mappa `user.sub` all'account locale del sito di risorse; se non c'è un account locale, chiedi all'utente di accedere una volta.
1. Salva `key.uid` come creatore quando crei risorse; quando decidi se qualcosa può essere modificato / eliminato, controlla «è stato costruito da questa chiave» oltre a `scope_ok`.
1. Metti in coda le operazioni di scrittura e restituisci `202` + l'indirizzo di approvazione; rivalida la chiave e l'hash del payload prima di eseguire.
1. La pagina di approvazione mostra il riepilogo dell'operazione, l'IP di origine e il prefisso della chiave; richiedi un accesso recente prima di approvare.
1. Registra gli eventi, ma non registrare mai la chiave grezza.

## Risoluzione dei problemi

| Sintomo | Controlla |
| --- | --- |
| `active:false` | La chiave è scaduta o revocata, oppure questa piattaforma non è sulla chiave |
| `scope_ok:false` | Lo scope richiesto non è nei permessi della chiave per quella piattaforma |
| `resource_ok:false` | La risorsa non è nell'elenco consentito spuntato all'emissione, né creata da questa chiave |
| 401 | Il `client_id` / `client_secret` del sito di risorse è errato |
| 503 | Il sito di risorse non raggiunge l'endpoint di verifica, o la sua configurazione non è completa |
| Utente non corrisponde | L'utente non ha mai effettuato l'accesso sul sito di risorse, o manca la mappatura `sub` |
| Stato errato nell'elenco | Lo scheduler non gira: crontab dovrebbe chiamare `php bin/nomen schedule run` ogni minuto |

## Hook dei plugin

- `bot.scopes`: aggiungere o modificare audience / scope.
- `bot.clients`: aggiungere mappature client OAuth → piattaforma.
- `bot.resources`: prendere in carico l'elenco risorse della pagina di emissione; un ritorno `null` cade sul provider.
- `bot.resource.allowed`: validare tipi di risorsa diversi da `sites`.
- `bot.key.create`: validare / restringere prima della creazione; può rifiutare lanciando un'eccezione.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: dopo emissione, modifica, revoca o eliminazione.
- `bot.verify`: può cambiare il verdetto prima che la risposta di verifica venga restituita.
- `bot.action`: registrare o sostituire le operazioni di questo sito.
- `bot.action.approval`: decidere se questa operazione richiede approvazione.
- `bot.approval.ttl`: regolare la validità dell'approvazione.
- `bot.approval.decide`: dopo che l'utente approva o rifiuta.
- `bot.event`: dopo la scrittura di un evento.

## Limiti di sicurezza

- La chiave grezza appare esattamente una volta; non viene mai registrata nei log o nelle registrazioni di attività.
- Un BotKey non è un token OAuth; `/api/userinfo`, i cambi di password, il 2FA e gli endpoint di amministrazione non lo accettano.
- Piattaforme, permessi ed elenco di risorse consentite possono essere ristretti dopo l'emissione; la validità non può essere estesa — emetti una nuova chiave.
- Tutte le operazioni di scrittura richiedono approvazione, e un'approvazione è legata all'hash SHA-256 dell'input; sostituire il contenuto dopo l'approvazione non ha effetto.
- Dai a ogni strumento di IA la propria chiave, emessa con lo scope più piccolo e la validità più breve, e revocala a fine lavoro.
