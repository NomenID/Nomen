<h1>Panoramica della configurazione</h1>

La configurazione è organizzata su tre livelli, dalla priorità più alta alla più bassa:

```
.env  →  config/installed.php  →  valori letterali in config/*.php
```

File come `config/app.php` leggono prima `.env`, poi `installed.php`, e usano i valori predefiniti scritti nel file solo se non esiste nessuno dei due. Ciò che viene modificato nella pagina «Impostazioni» del pannello di amministrazione finisce nella tabella `site_settings` del database, con priorità **più alta** dei tre livelli precedenti (è un override a runtime).

## Cosa gestisce ciascuno dei tre punti

| Punto | Chi lo modifica | Entra in git |
| --- | --- | --- |
| `.env` | operazioni (ops), a mano | no (bloccato da `.gitignore`) |
| `config/installed.php` | generato dall'installer, poi modificato a mano | no (escluso durante la distribuzione) |
| `config/*.php` | sviluppatori / amministratori del sito modificano i valori predefiniti | sì |
| `config/autoupdate.php` | l'amministratore configura fonte aggiornamenti / backup / pianificazione | il modello sì; la versione modificata dal sito viene conservata all'aggiornamento |
| `config/passwords.php` | algoritmo di hash delle password / parametri / politica di aggiornamento | il modello sì; la versione modificata dal sito viene conservata all'aggiornamento |
| «Impostazioni» del pannello di amministrazione | amministratore del sito | nel database |

**Escludi `config/installed.php` e `.env` durante l'aggiornamento**, altrimenti è una reinstallazione; i siti che hanno modificato `config/autoupdate.php` dovrebbero anche escluderlo (l'aggiornamento automatico non lo sovrascrive da sé).

File di configurazione facoltativi (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **se assenti usano i valori predefiniti integrati** senza errori; `config/app.php` (inclusa la connessione al database) e `installed.php` restano obbligatori.

## Modifiche locali del sito: `config/NomenModification.php`

Se non vuoi scrivere un plugin per una piccola modifica, metti il codice in questo file. Viene eseguito dopo il caricamento dei plugin e può usare `Nomen\Src\Hooks::add()` e `Nomen\Src\Nav::add()` direttamente — hook e navigazione funzionano esattamente come nei plugin. Gli aggiornamenti non lo sovrascrivono (come per gli altri `config/*.php`, viene conservata la versione del sito).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

Le voci di navigazione vengono registrate prima della navigazione del nucleo; quelle con lo stesso nome di voci del nucleo vengono rilevate dal nucleo. Per cambiare testo / visibilità di una voce di navigazione del nucleo, usa l'hook `nav.items`. Questo file gira all'inizio della richiesta; non inserirci output, lavori pesanti o logica che dipende dallo stato di accesso.

## Dominio esterno per le risorse caricate

Avatar, icone di app e accesso e allegati di recupero account usano per impostazione predefinita `/assets/...` di questo sito. Per far caricare questi file da un altro dominio, configuralo in `config/assets.php`:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` sostituisce solo il dominio e mantiene il percorso `/assets/<type>/...`; `types` sostituisce l'intero prefisso per un tipo (altrimenti usa `base_url`). Nomen modifica solo i link generati; **i file restano su questo sito**: devi replicare, fare reverse proxy o sincronizzare le cartelle corrispondenti in `public/assets/` su quel dominio, compresi i nuovi caricamenti, altrimenti daranno 404. Per il dominio esterno è consigliato HTTPS: la CSP predefinita `img-src` consente solo `https:`; un dominio http viene bloccato dal browser in modalità enforce. Gli avatar che sono già link `http(s)://` restano invariati e non usano il dominio esterno. I plugin possono riscrivere gli URL con gli hook `asset.*`; vedi il riferimento degli hook.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 caratteri casuali>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<password>
# Per SQLite usa questa riga, con driver impostato su sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<password>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**Un `.env` con CRLF va bene** (viene trimmato durante il parsing), ma non mettere spazi nei valori al di fuori delle virgolette.

## installed.php

Quello che scrive l'installer, più o meno:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 caratteri casuali>',
    'secret' => '<casuale>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

Alcune chiavi facili da trascurare:

| Chiave | Descrizione |
| --- | --- |
| `app.base_url` | canonical, `redirect_uri` di OAuth e link di posta lo usano tutti — **cambiare dominio richiede di cambiarlo qui** |
| `app.pretty_urls` | `false` usa `index.php?page=`; impostalo quando gli URL puliti non sono configurati |
| `app.features` | le funzionalità facoltative `guardians` / `country`, spente di default |
| `pepper` | partecipa all'hashing delle password; **non cambiarlo mai dopo che esistono utenti** |
| `redis.db` | quando più programmi condividono un Redis, dai a ogni sito il proprio database |

## config/\*.php

Le spiegazioni dettagliate di ogni chiave di ogni file hanno le loro pagine in [riferimento di configurazione](config/index.nomen). Qui solo come modificarli:

```php
// config/brand.php: modifica dei valori predefiniti
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

Modificare i letterali qui influenza solo il caso «nessuno dei primi due livelli esiste». I valori già impostati nel pannello di amministrazione non vengono sovrascritti a posteriori.

## Impostazioni di amministrazione

Amministrazione → pagina «Impostazioni», scritto in `site_settings`:

| Chiave | Descrizione |
| --- | --- |
| `security.login_2fa` | policy di verifica in due passaggi a livello di sito |
| `cache.backend` | backend della cache |
| `api.nomen_api` | interruttore principale dell'API del sito |
| `homepage.*` | modalità della home page, titolo, pulsanti, link |
| `login.method_*` | interruttori dei cinque metodi di accesso |
| `security.2fa_method_*` | interruttori dei metodi di verifica in due passaggi (`oauth_<slug>` corrisponde ai provider di terze parti) |

Le modifiche di amministrazione hanno effetto **immediato** (la richiesta successiva legge il database); nessun reload di PHP.

## Quando le modifiche hanno effetto

| Cosa è cambiato | Come ha effetto |
| --- | --- |
| `.env` / `config/*.php` | richiesta successiva. Con opcache attivo e verifica timestamp disattivata, ricarica PHP-FPM |
| Impostazioni di amministrazione | richiesta successiva |
| Frontend `frontend/` | ricompila (`npm run build`); nulla da fare se distribuito da un pacchetto di release |
| Skin / plugin | richiesta successiva |
| nginx | prima `nginx -t`, poi `reload` |

## Verificare che la configurazione abbia effetto

```bash
# La versione realmente in esecuzione su questo sito
curl -s https://your-site.example/api/version

# La fonte ufficiale delle release (plugin official; solo il sito ufficiale ce l'ha)
curl -s https://nomenid.org/official-api/releases/latest

# La pagina della versione mostra nome del sito, skin e lingua
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

Quando una configurazione sbagliata impedisce l'avvio del sito, attiva `APP_DEBUG=1` temporaneamente (**spegnilo appena finita la verifica**) per vedere esattamente quale file e riga.

## Insidie

- **Ho modificato `config/app.php` ma non ha effetto**: esiste una chiave con lo stesso nome in `.env` o `installed.php` (priorità più alta).
- **Ho cambiato il dominio solo in nginx**: `base_url` invariato, quindi callback di accesso e link di posta puntano tutti al vecchio dominio.
- **`config('app.pepper')` non restituisce nulla**: i file di configurazione vengono inclusi per intero con `require`; leggi le chiavi con `$config['pepper']`.
- **`installed.php` sovrascritto da un pacchetto di aggiornamento**: è una reinstallazione — il database non si connette e il `pepper` è cambiato.

## Lista di controllo

- [ ] `.env` e `installed.php` sono entrambi nei backup
- [ ] `base_url` corrisponde all'indirizzo reale (https incluso)
- [ ] `APP_PEPPER` salvato in un posto sicuro
- [ ] `APP_DEBUG` spento in produzione
- [ ] Dopo le modifiche di configurazione, verificato con `/api/version`
