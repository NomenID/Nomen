<h1>Aggiornamento automatico</h1>

L'aggiornamento automatico è attivo per impostazione predefinita: il feed punta alla sorgente di rilascio ufficiale, l'interruttore generale nel pannello di amministrazione è acceso e, una volta avviato lo scheduler del pannello, viene eseguito un controllo ogni 12 ore. Per impostazione predefinita viene installata automaticamente solo la versione con la modifica dell'ultima cifra (patch); per la seconda / la prima cifra arriva solo una segnalazione. `config/autoupdate.php` appartiene al sito stesso: né l'aggiornamento automatico né i pacchetti di aggiornamento sovrascrivono una versione già esistente.

> ⚠️ **Con esigenze particolari, disattiva prima l'aggiornamento automatico.** Ad esempio, se il sito ha directory personalizzate, un database non standard, directory di upload aggiuntive o requisiti di backup speciali: spegni l'interruttore generale nel pannello di amministrazione, sistema `config/autoupdate.php`, esegui `php bin/nomen update check` per confermare che la sorgente di rilascio sia raggiungibile e poi decidi se riaccenderlo o modificare il flusso di aggiornamento. Non modificare la configurazione mentre l'aggiornamento automatico è in esecuzione.

## Sorgente degli aggiornamenti

Se `feed` è lasciato vuoto, viene usata la sorgente di rilascio ufficiale; solo impostando `'off'` si disattiva del tutto il controllo degli aggiornamenti:

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

I siti più vecchi che prima dell'aggiornamento hanno ancora `'feed' => ''` nel file useranno comunque la sorgente ufficiale dopo l'aggiornamento: non serve alcuna modifica manuale.

Si può anche sovrascrivere la configurazione con variabili d'ambiente:

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` riporta solo la versione effettivamente in esecuzione su questo sito. Le informazioni di rilascio ufficiali sono fornite dal plugin `official` sul sito ufficiale, che espone `/official-api/releases/latest` leggendo `data/releases.json` del sito ufficiale; i siti normali non hanno di default questo endpoint: basta puntare `feed` all'indirizzo ufficiale (si può anche puntare a qualsiasi JSON statico con lo stesso formato). Il sito ufficiale deve installare e abilitare il plugin `official`; i siti normali no. Questo plugin **non è distribuito con il pacchetto core**: endpoint e file restituito sono scritti a mano nel `config/plugins/official.json` del sito ufficiale:

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

Al momento del rilascio basta modificare `data/releases.json`; il plugin non va toccato.

## Ambito consentito per l'aggiornamento automatico

`scope` è `patch` per impostazione predefinita: **è consentita solo la variazione dell'ultima cifra** (`1.7.0 → 1.7.1`).

| Valore | Installazione automatica consentita |
| --- | --- |
| `patch` (predefinito) | Solo `x.y.z → x.y.z+1` |
| `minor` | Consentita anche la seconda cifra (`1.7 → 1.8`) |
| `major` | Consentita anche la prima cifra (`1.x → 2.0`) |

Le variazioni della seconda / prima cifra vengono solo segnalate per impostazione predefinita e non installate automaticamente; per consentirle, imposta esplicitamente `scope` nella configurazione oppure imposta la variabile d'ambiente `NOMEN_UPDATE_SCOPE`. È lo stesso approccio di WordPress («sicurezza / versioni minori automatiche, major version opt-in»), solo con un default più prudente.

## Priorità

La sorgente di rilascio associa a ogni rilascio una `priority`:

| Priorità | Significato | Comportamento |
| --- | --- | --- |
| `security` | Correzione di sicurezza | Bypassa la finestra di manutenzione, installazione immediata |
| `critical` | Problema grave | Bypassa la finestra di manutenzione, installazione immediata |
| `normal` (predefinita) | Correzione ordinaria | Installata nella finestra di manutenzione |
| `feature` | Aggiornamento di funzionalità | Solo segnalazione per impostazione predefinita; installata automaticamente solo se `min_priority` è `feature` |

`min_priority` è `normal` per impostazione predefinita, quindi `feature` non viene installata automaticamente.

## Pianificazione per sito

Tutto è scritto in `config/autoupdate.php`:

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

Se `window` è vuoto, nessuna delle due modalità limita l'orario di installazione (di default si può installare in qualsiasi momento). `window_mode` è `allow` per impostazione predefinita; per l'uso inverso scrivi `deny`, ad esempio `window => '09:00-18:00', window_mode => 'deny'` significa «non installare durante l'orario di lavoro».

Il tempo è calcolato secondo il fuso orario di PHP (`date_default_timezone_get()`). `security` / `critical` non sono soggette alla finestra.

Lo scheduler richiama `update.check` una volta all'ora ed è lui a decidere se in quel momento vale la pena andare davvero a controllare; senza cron configurato non parte nulla automaticamente e il pannello di amministrazione lo segnala.

## Backup: se un backup fallisce, niente aggiornamento

Prima dell'aggiornamento vengono fatti due backup; se uno dei due fallisce, l'operazione si interrompe subito senza toccare i file del sito:

- **Database**: viene usata la logica di `php bin/nomen backup` (SQLite con `VACUUM INTO`, MySQL con `mysqldump`); il file finisce in `data/backups/` con permessi `0600`. Anche il timeout (300 secondi di default) interrompe l'operazione.
- **File**: `data/updates/backup-<versione-precedente>-<orario>.zip`, che contiene almeno:
  - i file di programma che verranno sovrascritti / eliminati;
  - l'intera `config/` (inclusi `installed.php`, `plugins.php`, `skins.php`, `autoupdate.php`);
  - `.env`, `public/.user.ini`, `public/assets/brand/`;
  - `plugins/`, `skins/`, `templates/`;
  - avatar / materiali di verifica / icone degli sviluppatori (disattivabili con `backup.uploads`);
  - `data/oidc-key.json`, `data/build.json` e altro.
- Il pacchetto di backup viene riaperto per la verifica di integrità: numero di voci ed elenco dei file devono corrispondere; se la dimensione supera `backup.max_mb` (512 MB di default) l'operazione si interrompe, per non riempire il disco.
- Gli eventuali file aggiuntivi del sito si includono con `backup.extra` e si escludono con `backup.exclude`.

### Proteggere i file del sito: `protect`

L'aggiornamento conosce solo due tipi di file: i **file di programma**, che seguono la versione, e i **file privati del sito**, che non vengono mai toccati. Questi ultimi sono definiti in `src/PackageRules.php` e comprendono `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, le directory di upload e `public/.user.ini`. L'aggiornamento automatico e `bin/nomen deploy` usano le stesse regole.

Oltre a questo, se hai messo sul sito qualcosa che il programma non conosce — un template home personalizzato `config/home-<slug>.php`, dipendenze PHP installate a mano, pagine statiche scritte da te — **scrivilo in `protect` dentro `config/autoupdate.php`**:

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Scrivere una directory protegge l'intero sottoalbero. I percorsi in `protect` non vengono né sovrascritti né eliminati durante l'aggiornamento.

`vendor/`, `composer.json`, `composer.lock`, gli altri file sotto `config/` e `public/assets/brand/` rientrano nella categoria «se esistono, si conservano»: vengono aggiunti solo se mancano — così le dipendenze installate a mano non spariscono con un aggiornamento. L'unico file che segue la nuova versione è `config/app.php` (è lui a distribuire il numero di versione e le nuove chiavi di configurazione).

**Queste regole valgono per la logica di installazione dei pacchetti.** Se aggiri `bin/nomen deploy` e usi `rsync --delete`, quello non conosce `protect`: i file privati del sito verranno eliminati lo stesso. Usa `bin/nomen deploy`, oppure genera i parametri rsync con `php bin/nomen deploy:exclude`.

**Il rollback ripristina solo i file di programma.** Le migrazioni del database sono incrementali e non vengono annullate automaticamente; se una migrazione fallisce, ripristina il backup del database precedente all'aggiornamento da `data/backups/`. I backup possono contenere hash di password e chiavi segrete: non metterli nella web root né condividerli all'esterno. I backup del database non vengono eliminati automaticamente: pulisci `data/backups/` a mano periodicamente.

## Cosa fa un aggiornamento

1. Legge `config/autoupdate.php` e la sorgente di rilascio, confrontando versione, ambito e priorità.
1. Scarica una politica di aggiornamento (`policy_url`, di default il sito ufficiale) per capire se questa versione richiede la firma e quali chiavi pubbliche sono valide.
1. Scarica il pacchetto di rilascio in `data/updates/` e verifica lo SHA-256; senza un hash disponibile, rifiuta. Se è richiesta la firma, prende anche il `.sig` nella stessa directory per la verifica; se la verifica non passa, si ferma a questo punto.
1. Estrae il pacchetto in sicurezza (rifiuta `..`, percorsi assoluti, backslash, link simbolici e pacchetti troppo grandi) e verifica la versione contenuta.
1. Crea il backup dei file ed esporta il database; se uno dei due passi fallisce, si ferma qui.
1. Entra in modalità di manutenzione (i visitatori vedono 503), sovrascrive i file, esegue le migrazioni di core e plugin e svuota la cache.
1. Esce dalla modalità di manutenzione e ricontrolla `/api/version` per confermare che la nuova versione sia attiva.
1. In caso di successo: scrive il manifest dell'aggiornamento, registra nel registro attività e invia l'email di successo; in caso di fallimento: rollback automatico dei file ed email di errore.

Durante la sovrascrittura vengono saltati i file propri del sito. L'elenco completo è in `src/PackageRules.php`; qui c'è solo un riepilogo — riscrivere l'elenco anche nella documentazione significherebbe avere un secondo punto che può andare alla deriva:

- **Mai sovrascritti né eliminati**: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, le directory di avatar / materiali di verifica / icone degli sviluppatori
- **Conservati se esistenti**: `vendor/`, `composer.json`, `composer.lock`, gli altri file sotto `config/` tranne `app.php`, `public/assets/brand/`
- **Seguono la nuova versione**: `config/app.php` e gli altri file di programma fuori dall'elenco precedente

## Firma del pacchetto di rilascio

Accanto al pacchetto di rilascio può stare un `<nome-pacchetto>.sig` con una firma Ed25519:

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

La firma copre il digest SHA-256 del pacchetto, non l'intero zip. Le chiavi pubbliche hanno due fonti: la chiave pubblica ufficiale incorporata nel core e le `trusted_keys` di `config/autoupdate.php` (chiavi pubbliche da 32 byte nel formato `key_id => base64`).

Il core ne incorpora due: `nomen-2026` (primaria, impronta `9e806c401ddbb82a`) e `nomen-2027` (di riserva, impronta `a03b4a1b6818728c`); l'impronta è formata dai primi 16 caratteri dello SHA-256 della chiave pubblica. La chiave di riserva normalmente non viene usata; se quella primaria viene compromessa, si passa alla sezione successiva «Rotazione / revoca delle chiavi».

- Se non è configurata nessuna chiave pubblica, la verifica della firma viene saltata e si registra solo una riga di log — così una sorgente auto-costruita non resta bloccata.
- Se le chiavi pubbliche sono configurate ma la sorgente degli aggiornamenti non fornisce il `.sig`, o la verifica fallisce, questo aggiornamento si interrompe senza toccare i file del sito.
- Per disattivare del tutto: imposta `verify_signature` su `false` (o la variabile d'ambiente `NOMEN_UPDATE_VERIFY_SIGNATURE=0`). Con la verifica disattivata conta solo lo SHA-256: la fiducia viene affidata interamente alla sorgente degli aggiornamenti.
- Quali versioni devono essere firmate e quali chiavi pubbliche valgono può essere regolato anche dalla «politica di aggiornamento» della sezione successiva (anche la politica è firmata: se non si può cambiare, non si cambia).

Il distributore firma in due modi:

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

Se `build-dist.php` non riceve `NOMEN_SIGNING_KEY`, avvisa che il pacchetto è «non firmato» e continua comunque a impacchettare; un pacchetto così pubblicato verrà rifiutato dai siti con chiavi pubbliche configurate.

La chiave privata passa dal file indicato da `NOMEN_SIGNING_KEY` (chiave privata da 64 byte in base64); non metterla nel repository né nella CI. Per generare una nuova coppia di chiavi:

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

La chiave pubblica va in `trusted_keys` (o incorporata nel core); la chiave privata va nel file indicato da `NOMEN_SIGNING_KEY`.

## Politica di aggiornamento: firma necessaria e chiavi valide

Alcune cose non dovrebbero aspettare che gli utenti aggiornino: ad esempio allentare il requisito della firma per una certa versione, o disattivare subito una chiave privata compromessa. Per questo, prima di ogni aggiornamento viene scaricata una politica molto piccola e **a sua volta firmata**:

```
GET https://nomenid.org/api/update-policy
```

Il risultato è proprio quel file firmato, con `Cache-Control: public, max-age=1800` ed ETag; se il sito non ha mai firmato una politica arriva un 404 e il client usa i default locali. Per cambiare indirizzo, modifica `policy_url` in `config/autoupdate.php` (vuoto o `off` = non scaricarla).

### Cosa contiene la politica

`php bin/nomen policy:sign` legge `data/update-policy.source.json` e scrive `data/update-policy.json`:

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| Campo | Funzione |
| --- | --- |
| `signed_from` | Da questa versione in poi il `.sig` è obbligatorio; le versioni più vecchie non vengono inseguite |
| `unsigned` | Eccezioni: versioni esplicitamente consentite senza firma (ad esempio snapshot pubblicati senza aver fatto in tempo a firmarli) |
| `revoked_keys` | `key_id` revocate: i pacchetti e le politiche da esse firmati non vengono più accettati |
| `add_keys` | Nuove chiavi pubbliche `key_id => base64`, aggiungibili senza pubblicare una nuova versione |
| `expires_at` | Scadenza: se non scritta, un anno; dopo la scadenza si torna ai default locali |

La firma copre il `payload` (un JSON canonico in base64), avvolto in `{"payload": "...", "sig": {...}}`. Per la verifica si usano solo **la chiave pubblica incorporata + `trusted_keys`**, non le chiavi aggiunte dalla politica stessa — la fiducia non può concedersi da sola.

### Come la usa il sito

- Scaricata, verificata e non scaduta: decide se questa versione richiede la firma in base a `signed_from` / `unsigned` e applica `add_keys` / `revoked_keys` alle chiavi pubbliche.
- Non scaricabile, verifica fallita o scaduta: si torna ai default locali (se sono configurate chiavi pubbliche, la firma è richiesta) e si lascia una riga nel log. **La verifica non viene disattivata solo perché l'endpoint è giù.**
- Cache locale per 6 ore (`data/updates/policy.json`): non si contatta il sito ufficiale a ogni controllo.

### Rotazione / revoca delle chiavi

1. Genera una nuova chiave (vedi la sezione precedente), scrivi la nuova chiave pubblica in `add_keys` e firma una nuova politica con la **chiave vecchia non ancora revocata**.
1. Appena il sito la scarica, la nuova chiave entra nella lista di fiducia; il pacchetto successivo può essere firmato con la nuova chiave.
1. Se la chiave vecchia è compromessa, firma ancora una volta con la nuova chiave e scrivi il vecchio `key_id` in `revoked_keys`. Da quel momento i pacchetti e le politiche firmati con la chiave vecchia non vengono più riconosciuti.

L'ordine non si può invertire: prima si aggiunge la nuova chiave, poi si pubblica il pacchetto firmato con essa, infine si revoca la vecchia. Se si fa il contrario, i siti ancora sulla politica vecchia non riusciranno a verificare il nuovo pacchetto.

### Sorgenti auto-costruite

Un mirror auto-costruito che usa i pacchetti ufficiali può verificare tutto con la chiave pubblica incorporata, senza modificare nulla. Se invece pacchettizzi e pubblichi tutto da solo, hai due strade:

- Firmi la tua politica: `policy_url` punta al tuo sito, `trusted_keys` contiene le tue chiavi pubbliche e firmi con `php bin/nomen policy:sign`;
- Oppure non la scarichi proprio: `policy_url` impostato su `off`, tornando alla valutazione locale «se ci sono chiavi pubbliche, la firma è richiesta».

## Log e stato

Tutto in `data/updates/`:

| File | Contenuto |
| --- | --- |
| `state.json` | Ultimo controllo, versione in attesa di installazione, record di errori, avvisi di fine supporto, ultimi 10 risultati |
| `update.log` | Log JSON riga per riga di ogni passo; oltre 2 MB ruota in `.1` |
| `manifest.json` | Quali file ha installato l'ultimo aggiornamento automatico (al giro successivo la pulizia dei file vecchi si basa su questo) |
| `backup-*.zip` | Backup dei file; di default conserva le ultime 5 copie |
| `update.lock` | Un solo processo di aggiornamento alla volta |

Nel pannello di amministrazione, «Impostazioni → Registro aggiornamenti» è una scheda a parte: filtro per ERROR / WARNING / INFO (con il conteggio sull'etichetta), ricerca per parola chiave (cerca sia nel nome del passo sia nel contenuto), 100 voci per pagina con le più recenti in cima; «Download» restituisce il `update.log` grezzo (incluso il `.1` ruotato) — quando la pagina non basta a filtrare, lo si può passare direttamente a grep. Mentre l'aggiornamento è in corso il pannello si aggiorna da solo; se il log non viene scritto per due minuti si ferma, senza restare a girare a vuoto.

Con la CLI, `php bin/nomen update status` mostra le ultime 10 voci.

## Avviso di fine supporto

La sorgente di rilascio può portare `min_supported` (soglia globale), `support` (per ramo) e `active_until` / `security_until` (date di fine del supporto funzionale / di sicurezza). Se la versione corrente è sotto `min_supported`, o il suo ramo è arrivato a `eol`, la scheda delle impostazioni del pannello e la «Salute del sito» lo segnalano. I rami nel periodo di solo supporto di sicurezza appaiono in giallo nella voce «Supporto Nomen» della «Salute del sito», con la data di scadenza; il supporto funzionale è verde; se la sorgente degli aggiornamenti non è raggiungibile, la versione è auto-costruita o il gestore del sito ha disattivato la sorgente, viene mostrato «non determinabile», senza marcare il rosso.

Un ramo a fine supporto non viene buttato direttamente sull'ultima versione:

- Se il ramo attuale ha ancora versioni più alte (di solito l'ultimo patch) → prima si installa quella; solo al controllo successivo viene segnalato il passaggio di ramo.
- Il passaggio di ramo **non viene mai installato automaticamente**: il pannello propone un percorso consigliato, ad esempio `1.7.3 → 1.8.5`, e l'amministratore clicca su «Aggiorna ora» oppure esegue `php bin/nomen update run`.

## Errori e nuovi tentativi

- **Download fallito, hash errato, estrazione fallita, disco pieno**: errore momentaneo: nessuna email al primo tentativo, nuovo tentativo automatico dopo un'ora; l'email di errore parte solo dopo due fallimenti consecutivi.
- **Backup fallito / backup troppo grande / esportazione del database fallita**: interruzione immediata, file intatti.
- **Sovrascrittura fallita, migrazione fallita, il sito non risulta attivo al ricontrollo**: ripristino automatico dal backup dei file ed email di errore.
- **Anche il rollback fallisce**: email di emergenza; il pannello conserva il record dell'errore e mette in pausa i nuovi tentativi automatici per quella stessa versione.
- A lavoro fatto, nel pannello si può premere «Cancella record di errore», oppure eseguire `php bin/nomen update reset`.

## Operazioni manuali

Nel pannello di amministrazione, «Impostazioni → Aggiornamento automatico»: quando trova una nuova versione mostra «Aggiorna ora a x.y.z». Cliccarlo significa solo** metterlo in coda**: lo scheduler lo esegue al minuto successivo (compito core `update.manual`) e la pagina ne mostra l'avanzamento in polling. L'installazione manuale da parte dell'amministratore ignora l'interruttore automatico, `scope`, `min_priority` e la finestra di manutenzione, ma passa comunque da preflight, dal backup di file / database e dalla memoria degli errori; se una versione è già fallita in precedenza, va prima cancellato il record di errore. Una richiesta in coda che lo scheduler non raccoglie entro 10 minuti decade.

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP senza CA / il server non raggiunge la sorgente di aggiornamento

Alcuni ambienti PHP non hanno i certificati CA installati, quindi la richiesta del server alla sorgente di rilascio fallisce (`update.log` riporta `sorgente di aggiornamento irraggiungibile`). Nel pannello di amministrazione, «Impostazioni → Aggiornamento automatico» ha «Controlla dal browser»: fa leggere la sorgente di rilascio direttamente al browser — invia un solo GET e mostra il numero di versione nella pagina. **Il risultato resta solo nella memoria della pagina: non viene scritto nulla sul sito e «Aggiorna ora» non viene abilitato** — per installare, il server deve comunque riuscire a raggiungere la sorgente di aggiornamento. Per risolvere alla radice, sistema i CA di PHP: aggiorna i `ca-certificates` di sistema, oppure configura `openssl.cafile` / `curl.cainfo` in `php.ini`.

La sorgente di rilascio (il plugin `official` del sito ufficiale) risponde a questo GET con `Access-Control-Allow-Origin: *`; anche le sorgenti di terze parti devono consentire il cross-origin, altrimenti il browser non riesce a leggerla.

## Formato della sorgente di rilascio

Entrambe le forme sono accettate: il client decide quale insieme di regole usare in base alla presenza o meno di `support`.

**Singola voce** (formato vecchio: c'è solo un «ultima versione»):

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**Per ramo** (quando si mantengono più rami insieme):

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` ha solo tre valori: `active` (rilasci normali), `maintenance` (solo correzioni di sicurezza), `eol` (supporto terminato; può portare `last` che punta all'ultima versione). Dalla 1.20 in poi un ramo può scrivere solo `active_until` / `security_until` (`YYYY-MM-DD`): il client calcola la fase dalla data — oltre la data di sicurezza è `eol`, oltre quella funzionale è `maintenance`, e il giorno stesso della scadenza è ancora supportato. Scrivere esplicitamente `status: eol` può terminare in anticipo; `status` viene usato solo quando non ci sono date. `until` equivale a `security_until` ed è riservato ai client più vecchi. I rami non elencati vengono trattati come `eol`.

Come sceglie il client:

| Situazione attuale | Cosa installa | Installazione automatica? |
| --- | --- | --- |
| Il ramo attuale ha versioni più alte | La più alta del ramo | In base a `scope` (di default solo l'ultima cifra) |
| Ramo `active` / `maintenance`, nessuna versione più alta | Niente | — |
| Ramo `eol` o non in `support` | Il ramo supportato di livello superiore più vicino, con percorso di aggiornamento | **No**, solo avviso |
| Nessuna tabella `support` (formato vecchio) | La versione globale più alta | In base a `scope` |

Al rilascio usa `build-dist.php --feed=<releases.json esistente>`: unisce questa voce in `releases`, conserva `support` e aggiunge `min_supported` a ogni rilascio. Quando le date passano non serve modificare il file: il client degrada in base alla data; per terminare un ramo in anticipo, scrivi a mano `status: eol`.

I client vecchi (1.9.0 e precedenti), leggendo la lista, prendono solo la voce con la versione più alta: il comportamento è identico al formato singolo e il nuovo formato non li rompe.

## Due note sull'ambiente

- **Va bene che cron giri come root**: i file sovrascritti vengono riportati automaticamente al proprietario di `public/index.php`, non restano di proprietà di root.
- **Quando opcache ha la verifica dei timestamp disattivata** (`opcache.validate_timestamps=0`), dopo l'aggiornamento dei file FPM gira ancora sul codice vecchio: al ricontrollo si vede la versione vecchia e scatta il rollback. O riattiva la verifica dei timestamp (consigliato), oppure fai un reload manuale di PHP-FPM dopo l'aggiornamento.

## Risoluzione dei problemi

- **Il pannello segnala che il controllo degli aggiornamenti è disattivato**: in `config/autoupdate.php`, `feed` è stato impostato su `'off'`, oppure l'indirizzo inserito non è un indirizzo http(s). Basta riportarlo all'indirizzo ufficiale (oppure eliminare la voce `feed`).
- **Dice sempre «già all'ultima versione» ma l'ufficiale ha già rilasciato**: controlla che il feed sia raggiungibile, oppure esegui `update check` per vedere l'errore esatto.
- **Il server segnala «sorgente di aggiornamento irraggiungibile» ma il browser la apre**: mancano i CA in PHP; sistema prima i CA. In via temporanea puoi usare «Controlla dal browser» del pannello per vedere la versione, ma può solo segnalarla, non installarla.
- **Non arrivano email**: lo stato email nelle «Impostazioni» del pannello mostra se la configurazione è presente; anche `update.log` contiene un passo `email`.
- **Dopo l'aggiornamento il sito è in 503**: prima controlla se `data/maintenance.json` esiste ancora (a fine aggiornamento viene eliminato; in ogni caso scade da solo entro 15 minuti); poi guarda il log degli errori PHP e `data/updates/update.log`.
- **Vuoi disattivare del tutto**: spegni l'interruttore generale nel pannello, oppure imposta `feed` su `'off'`; la versione già installata non viene riportata indietro.
