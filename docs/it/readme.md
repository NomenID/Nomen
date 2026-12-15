<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

La galassia libera degli account.

Nomen è un software libero che aggiunge un sistema di account al tuo sito: gestisce registrazione, accesso e autorizzazione. Lo distribuisci una volta e tutti i tuoi siti condividono gli stessi account: gli utenti ricordano una sola identità e non devono registrarsi di nuovo su ogni sito.

I dati degli account restano sul tuo server, senza passare da terze parti. Il codice è rilasciato sotto GPL-3.0-only: puoi distribuirlo, modificarlo e ridistribuirlo.

Lo stack tecnologico è PHP + MySQL / MariaDB / SQLite.

## Istanze ufficiali

- [nomenid.org](https://nomenid.org/): il sito ufficiale, con la documentazione integrata (`/w`), i download e le informazioni sulle versioni
- [id.caellab.com](https://id.caellab.com/)

Le due istanze condividono lo stesso nucleo.

## Come funziona

Nomen si occupa solo di account e identità; ogni sito collegato gestisce i propri servizi. Quando un utente fa clic su «Accedi» nel sito A, viene reindirizzato a Nomen per completare l'autenticazione e torna al sito A con il risultato; quando passa al sito B, può usare direttamente l'identità già autenticata.

I siti si collegano a Nomen tramite OAuth 2.0. Un client OIDC standard può integrarsi direttamente leggendo il documento di discovery (`/.well-known/openid-configuration`).

```
            Nomen
        （账号 / 身份）
             │
     ┌───────┼───────┐
   站点 A   站点 B   应用 C
```

Sia che un sito usi Nomen sia che condivida gli account con altri siti, è una decisione dei gestori del sito stesso.

## Avvio rapido

1. Scarica la versione corrispondente dal [pacchetto di rilascio](https://dl.caellab.com/file/nomen/) ed estraila nella directory del sito
1. Punta la Web Root a `public/`
1. Visita il sito e segui la procedura guidata di installazione

In alternativa puoi installare dalla riga di comando: `php bin/nomen install`.

Al termine dell'installazione e di ogni aggiornamento, viene segnalato a nomenid.org l'hostname del sito, il numero di versione e il tipo di evento (installazione / aggiornamento); i siti installati in locale o su una rete interna non inviano nulla. Se non vuoi inviare la segnalazione, imposta `enabled` su `false` in `config/report.php`, prima dell'installazione o dell'aggiornamento.

Per Nginx servono le regole di riscrittura (pseudo-static); per ambiente server, attività programmate e aggiornamento vedi [Distribuzione](#部署) qui sotto, gli altri dettagli sono in [INSTALL.nomen](INSTALL.nomen).

## Funzionalità

**Account**

- Un nome utente può essere associato a un massimo di 5 indirizzi email, uno dei quali impostato come principale
- Sei metodi di accesso: password, codice via email, chiave temporanea, Passkey (WebAuthn), accesso tramite terze parti e accesso con codice QR
- L'accesso tramite terze parti supporta GitHub, Google, Microsoft e CaelLabID, e può collegarsi a qualsiasi provider OAuth 2.0 standard
- Lo stato di accesso dura 30 giorni per impostazione predefinita e si prolunga a ogni utilizzo, fino a un massimo di 90 giorni. Se spunti «Questo è un dispositivo pubblico», vale solo per la sessione del browser
- Puoi vedere i dispositivi attivi e chiudere singolarmente una sessione
- Avatar, lingua, preferenze per la skin, gestione delle email, cambio password ed eliminazione dell'account

**Sicurezza**

- Accesso senza password con Passkey; la verifica in due passaggi può usare TOTP, codice via email, password dell'account o un accesso tramite terze parti già attivato; i codici di recupero sono sempre disponibili
- I metodi di accesso e di verifica in due passaggi si possono attivare o disattivare singolarmente dal pannello di amministrazione; puoi anche impostare un metodo di accesso predefinito per il sito e i plugin possono registrare nuovi metodi
- Se l'utente dimentica le credenziali, c'è una procedura di ricorso: l'utente invia la richiesta, l'amministratore la esamina e, se approvata, viene inviato un link di recupero monouso
- CAPTCHA aritmetico, limitazione della frequenza su accesso e API, intestazioni di sicurezza come CSP

**Identità e API verso l'esterno**

- Flusso del codice di autorizzazione OAuth 2.0, con PKCE che accetta solo S256
- OpenID Connect: `/oidc/jwks.json`, con id\_token contenente il nonce
- `/api/userinfo` restituisce `sub`, nome utente, nome visualizzato, avatar ed email in base agli scope
- Gli sviluppatori possono creare le proprie applicazioni sulla piattaforma aperta e configurare gli URL di callback e gli scope
- API di sola lettura del sito: `/nomen-api`
- Chiavi bot (opzionali): rilascia chiavi limitate per script, CI e siti collegati, autorizzate per piattaforma e scope, con possibilità di definire una whitelist di siti e una scadenza, e di revocarle in qualsiasi momento

**Protezione di famiglie e minori (opzionale)**

- Meccanismo di consenso dei genitori, che richiede l'email di un genitore
- I genitori possono reimpostare la password del bambino e bloccare temporaneamente l'account, ma non vedono gli altri dati personali del bambino
- Applica le regole locali sull'età del consenso in base al paese o alla regione scelti al momento della registrazione

**Documentazione e ricerca**

- Pagine di documentazione integrate: i contenuti possono essere scritti in Markdown o NomenCode; sono presenti indice, albero delle pagine nella barra laterale e navigazione precedente/successiva; ogni modifica viene salvata come snapshot e si può confrontare riga per riga. I documenti si possono importare e il sitemap viene generato automaticamente
- La ricerca nel sito usa il database per impostazione predefinita, ma puoi passare a Meilisearch, OpenSearch o Elasticsearch
- Notifiche interne al sito

**Amministrazione e gestione**

- Pannello di amministrazione a pagina singola in Vue: pagine per utenti, applicazioni, punti di connessione, richieste di recupero, permessi, log, terminale, impostazioni del sito e plugin
- I permessi del pannello sono assegnati per gruppi: nella pagina «Permessi» configuri le capacità dei gruppi, nei dettagli utente spunti i gruppi e menu e API si aggiornano di conseguenza
- Capacità come installare aggiornamenti, eseguire attività programmate, pulire i log, eliminare qualsiasi account e aprire il terminale non sono coperte dal carattere jolly `*`: vanno spuntate singolarmente per ciascun gruppo; il gruppo `superadmin` le ha tutte e l'amministratore creato durante l'installazione ne fa parte
- Gli amministratori con permesso sul terminale digitano `sudo` nella pagina «Terminale» del pannello per entrare in Nomen Sudo Mode: si apre un link di verifica, con cui si può usare Passkey, TOTP, codice via email o password. Sul server, `php bin/nomen sudo` dà accesso allo stesso insieme di comandi
- Dal pannello puoi creare account, reimpostare password e disattivare la verifica in due passaggi di un account; puoi eliminare gli account creati da te e con meno di 3 giorni di vita, mentre gli altri si eliminano in Nomen Sudo Mode
- I log delle attività sono divisi in quattro livelli di gravità; si possono filtrare per livello, tipo, attore e obiettivo, vedere il confronto prima/dopo dei campi ed esportare in CSV
- Controllo di integrità del sito: PHP ed estensioni, database, permessi delle directory, cron, email, cache, aggiornamenti, disco e altro; i plugin possono aggiungere ulteriori controlli
- Le schede attività / notizie della pagina di panoramica si possono riordinare e la disposizione viene salvata per amministratore
- Le attività programmate richiedono una sola riga di cron. Senza cron il sito continua a funzionare, ma le attività programmate non vengono eseguite all'orario previsto
- Aggiornamento automatico dal pannello: attivo per impostazione predefinita, installa solo le versioni patch; prima dell'aggiornamento esegue il backup di database e file e in caso di errore ripristina automaticamente; i pacchetti di rilascio ufficiali includono la verifica della firma
- La cache supporta Redis, file e database; se Redis non è raggiungibile si degrada automaticamente
- Titolo, pulsanti e modelli della home page si possono modificare dal pannello; puoi anche designare una pagina interna del sito come home page

**Interfaccia ed estensioni**

- 25 lingue per l'interfaccia; la lingua predefinita e la possibilità per gli utenti di cambiarla sono decise dal gestore del sito
- Le skin sono intercambiabili: ne sono incluse due nel pacchetto, ma puoi crearne di tue; gli utenti possono scegliere quella da usare nelle impostazioni
- Le funzionalità si estendono tramite plugin
- Nome del sito, icona, copyright, piè di pagina e collegamenti legali sono tutti configurabili

Alcune funzionalità sono disattivate per impostazione predefinita: puoi sceglierle durante l'installazione o modificarle dopo tramite `config/installed.php`.

---

## Distribuzione

### Ambiente

| Componente | Requisito |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Database | MySQL 8+, MariaDB 10.6+ oppure SQLite 3.35+ (uno dei tre) |
| Composer | Necessario solo per la distribuzione dal codice sorgente; il pacchetto di rilascio include già `vendor/` |
| Redis | Opzionale, per limitazione della frequenza, cache e chiusura delle sessioni su più dispositivi |
| Node.js | 20.19+ o 22.12+, necessario solo se modifichi il frontend |

### Nginx

Servono le regole di riscrittura (pseudo-static):

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Senza questa regola, di solito si apre solo la home page. Se sul server non puoi configurare la riscrittura, nella procedura guidata di installazione puoi disattivare gli «indirizzi brevi» e usare URL nella forma `index.php?page=…`.

Per preparazione del database, permessi delle directory, email, GeoIP e risoluzione dei problemi, vedi [INSTALL.nomen](INSTALL.nomen).

### Attività programmate (cron)

Il sito funziona anche senza cron, ma la pre-generazione del sitemap di Pages, le attività programmate dei plugin e il controllo degli aggiornamenti automatici dipendono da esso. Basta aggiungere una riga:

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

Nel pannello BaoTa, aggiungila in «Attività pianificate → Script Shell» e scegli l'esecuzione ogni minuto.

Senza cron, il sitemap viene generato al volo durante le richieste e le attività dei plugin possono essere eseguite manualmente dal pannello.

### Aggiornamento

Dalla 1.9.1 è consigliato installare i pacchetti locali con `bin/nomen deploy`: esegue prima una prova, poi su conferma esegue il backup automatico, salta i file privati del sito ed esegue le migrazioni.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Puoi anche sovrascrivere i file manualmente; assicurati di conservare i seguenti elementi:

- `config/installed.php`
- `.env`
- `data/`
- La directory degli upload

Se distribuisci con Git, basta `git pull`. Dopo aver aggiornato il codice, esegui:

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

Per la distribuzione dal sorgente devi eseguire prima `composer install --no-dev`. `upgrade` esegue le migrazioni del database di nucleo e plugin; i requisiti di backup prima dell'aggiornamento sono descritti in [documentazione sull'aggiornamento](INSTALL.nomen#升级).

Sui siti con aggiornamento automatico attivo, questi passaggi vengono completati automaticamente dal pannello.

### Supporto delle versioni

Dalla 1.20, ogni versione secondaria (x.y) ha un periodo di supporto fisso, calcolato dal giorno di rilascio di x.y.0:

| Fase | Quali aggiornamenti riceve | Durata |
| --- | --- | --- |
| Supporto funzionale | Correzioni, piccole funzionalità, fix di sicurezza | 1 mese |
| Supporto di sicurezza | Solo fix di sicurezza | 6 mesi dal rilascio |

Le date sono fissate al momento del rilascio e possono solo essere estese, mai anticipate. Le versioni secondarie escono circa una al mese.

Il supporto funzionale per 1.11–1.17 è terminato; il supporto di sicurezza dura 6 mesi dal rispettivo rilascio. Le versioni precedenti alla 1.11 non sono più supportate. Le date per ogni linea di versioni sono in [ciclo di supporto delle versioni](docs/ops/version-lifecycle.nomen).

Rimanere su una versione non più supportata significa non ricevere più i fix di sicurezza. La voce «Supporto Nomen» in «Salute del sito» del pannello mostra lo stato della versione corrente.

---

## Operazioni

`bin/nomen` è l'interfaccia a riga di comando, indipendente dall'ambiente Web. La documentazione completa è in [docs/cli.nomen](docs/cli.nomen); ecco i comandi più comuni:

| Comando | Funzione |
| --- | --- |
| `install` | Installazione interattiva: crea il database, importa le tabelle, crea l'amministratore e scrive `config/installed.php` |
| `upgrade` | Da eseguire dopo aver sovrascritto i file della nuova versione: migrazioni del nucleo + migrazioni dei plugin |
| `plugins enable <插件>` | Abilita un plugin: esegue le migrazioni, i callback di installazione e scrive `config/plugins.php` |
| `deploy <包.zip> [--dry-run]` | Installa un pacchetto di rilascio locale: prova, backup, salta i file privati del sito, esegue le migrazioni |
| `doctor` | Autodiagnosi: estensioni, directory scrivibili, configurazione, connessione al database, migrazioni in sospeso |
| `backup [目录]` | Esegue il backup del database, di default in `data/backups/` |
| `restore <文件>` | Ripristina da un backup; prima del ripristino esegue un altro backup del database corrente |
| `user:passwd <账号>` | Cambia direttamente la password e revoca i token dell'utente |
| `auth:reset` | Quando tutti i metodi di accesso sono disattivati e non puoi entrare nel pannello, ripristina i valori predefiniti |
| `sudo [--as <账号>]` | Terminale a riga di comando di Nomen Sudo Mode, condivide lo stesso insieme di comandi del terminale del pannello |
| `schedule run` / `schedule list` | Esegue le attività all'orario previsto / mostra le attività e la prossima esecuzione |
| `hooks [事件]` | Mostra quali hook sono sottoscritti e da chi, e quali hook dichiarano i plugin |
| `update status` / `check` / `run` / `reset` | Aggiornamento automatico: stato, verifica nuove versioni, installa subito, cancella i record di errore |

Ci sono anche `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list` e altri: vedi la documentazione della riga di comando.

Il database si esporta con `php bin/nomen backup`; per i file puoi fare il backup diretto della directory del sito, escludendo cache e file temporanei. La procedura completa è in [backup e ripristino](docs/integrate/backup-restore.nomen).

Il controllo di integrità è nella pagina «Salute del sito» del pannello; puoi anche chiamare `GET /api/admin/site-health`. Posizione dei log e indirizzi dei probe sono in [manutenzione ordinaria](docs/ops/maintenance.nomen) e [log e monitoraggio](docs/ops/logs.nomen).

---

## Sviluppo ed estensioni

Per aggiungere funzionalità scrivi un plugin, per cambiare l'interfaccia scrivi una skin: in entrambi i casi non devi toccare il codice del nucleo.

### Plugin

I plugin stanno in `plugins/<slug>/` e sono descritti da `plugin.json`. Dopo aver creato la directory, esegui `php bin/nomen plugins enable <slug>`: eseguirà le migrazioni, i callback di installazione e scriverà in `config/plugins.php`; lo stesso vale per `plugins list`, `plugins disable` e `plugins uninstall`.

I plugin si collegano al nucleo tramite hook; il manifest può dichiarare permessi, impostazioni, risorse statiche, attività programmate e callback del ciclo di vita; `php bin/nomen hooks` mostra le sottoscrizioni correnti.

Il pacchetto di rilascio include sette plugin:

| Plugin | Selezionato di default all'installazione | Funzione |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Sì | Documentazione interna al sito |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Sì | Piattaforma aperta per gli sviluppatori |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Sì | Accesso con codice QR: usa l'account già autenticato sul telefono per scansionare il QR sul computer |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Sì, tranne con installazione da riga di comando | Genera localmente il codice QR della verifica in due passaggi |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | No | Ricava paese e località dall'IP (richiede l'installazione di geoip2 e mmdb) |
| [`search`](https://github.com/NomenID/plugin-search) | No | Ricerca interna al sito |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | No | Collegamento di identificatori: invia un codice via API HTTP per l'accesso |

Tre plugin non sono distribuiti con il pacchetto: installali tu se ti servono: `attribution` (registra la provenienza delle iscrizioni), `quick-central-login` (accesso senza conferma per le applicazioni first-party) e `site-notice` (barra di avviso sulle pagine di accesso / registrazione).

Documentazione per sviluppatori: [Sviluppo di plugin](docs/plugin-dev/index.nomen)

### Skin

Le skin stanno in `skins/<slug>/` e sono descritte da `skin.json`; possono sovrascrivere qualsiasi template e cambiare l'aspetto dell'intero sistema di account. Le skin ufficiali hanno un ciclo di rilascio separato; il pacchetto di rilascio include due skin:

| Skin | Descrizione |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Skin predefinita (inclusa nel pacchetto) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Inclusa nel pacchetto, selezionabile nelle impostazioni dopo l'installazione; tema chiaro / scuro che segue il sistema, con sfondo stellato |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Skin leggera (richiede installazione manuale) |

Documentazione per sviluppatori: [Sviluppo di skin](docs/skin-dev/index.nomen)

### Frontend e test

Il frontend usa Vue 3 + Vite: il sorgente sta in `frontend/` e gli artefatti di build finiscono in `public/assets/dist/`. Se distribuisci dal pacchetto di rilascio non devi compilare nulla.

```bash
cd frontend
npm install
npm run build
```

I test non richiedono le dipendenze Composer e coprono la logica del nucleo come TOTP, UNID, CAPTCHA e OIDC:

```bash
php tests/run.php
```

### Struttura delle directory

| Percorso | Contenuto |
| --- | --- |
| `src/` | Classi del nucleo: routing, sessioni, database, email, i18n, cache, log delle attività |
| `controllers/` `templates/` | Gestione delle richieste e template PHP |
| `frontend/` | Sorgente del frontend Vue + Vite |
| `public/` | Directory radice del Web |
| `bin/nomen` | Strumento a riga di comando |
| `database/` | Struttura delle tabelle, migrazioni, dati seed |
| `config/` | Configurazioni di applicazione, brand, email, piattaforma aperta e altro |
| `locales/` | Stringhe in 25 lingue del nucleo (le stringhe di plugin e skin stanno nei rispettivi `i18n/`) |
| `plugins/` `skins/` | Plugin e skin |
| `docs/` | Documentazione inclusa nel pacchetto |
| `tests/` | Test |
| `code-scripts/` | Script di build e generazione documentazione (non inclusi nel pacchetto di rilascio) |
| `scripts/` | Script di supporto: coda email di notifica, ripopolamento dell'indice delle sessioni |

---

## Documentazione

- [Documentazione integrata](https://nomenid.org/w): installazione, configurazione, sviluppo di estensioni e gestione
- [docs/README.nomen](docs/README.nomen): indice della documentazione inclusa e ordine di lettura
- [INSTALL.nomen](INSTALL.nomen): installazione, distribuzione e aggiornamento
- [Chiavi bot](docs/ops/bot-keys.nomen): rilascia chiavi limitate per script e siti esterni
- [Registro delle modifiche](https://nomenid.org/w/changelog) e [GitHub Releases](https://github.com/NomenID/Nomen/releases): cosa cambia in ogni versione e download
- [SECURITY.nomen](SECURITY.nomen): segnalazione delle vulnerabilità di sicurezza

I sorgenti della documentazione sono scritti in NomenCode (`README.nomen` e `docs/**/*.nomen`); i `.md` del repository sono generati da `php code-scripts/docs-build.php`.

## Feedback e contributi

Per problemi, suggerimenti o correzioni alla documentazione, puoi aprire un Issue direttamente oppure contattarci tramite [questa pagina](https://caellab.org/who-we-are/contact/).

Per i problemi di sicurezza, leggi prima [SECURITY.nomen](SECURITY.nomen) e non renderli pubblici.

---

## Licenza

| Ambito | Licenza |
| --- | --- |
| Codice, template, configurazione e stringhe delle lingue (repository del nucleo e pacchetto di rilascio) | [GPL-3.0-only](LICENSE) |
| Documentazione e testi di aiuto (`docs/`, `README.md`, `INSTALL.md`, ecc.) | [CZS v1](LICENSES/CZS-v1.txt) |
| Contenuti delle pagine del sito ufficiale [nomenid.org](https://nomenid.org/) (salvo diversa indicazione) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

Il software è rilasciato sotto GPL-3.0-only: solo la versione 3, senza la clausola «o qualsiasi versione successiva». Documentazione e testi di aiuto sono sotto CaelLab Zero Subject License, Version 1 (CZS v1); anche la documentazione integrata del sito ufficiale (`/w`) è concessa con questa licenza.

Codice, plugin, skin, documentazione e stringhe delle lingue sono opera di NomenID Team e di altri contributori. La riga di copyright indica il titolare del copyright, non l'elenco completo degli autori.

### A proposito di NOTICE

[NOTICE](NOTICE) non è una licenza e non impone condizioni: contiene solo alcuni suggerimenti:

- Mantieni gli avvisi di copyright, le dichiarazioni di licenza e i crediti degli autori. In caso di distribuzione GPLv3 lo richiede già di per sé; per il proprio uso personale è solo un consiglio.
- Mantieni la pagina delle versioni `/special/version`, che elenca i crediti di programma, PHP, database, librerie dipendenti, plugin e skin. Le licenze di plugin e skin possono richiedere la visualizzazione di dichiarazioni: sta a te verificarlo.
- Un Nomen non modificato può continuare a chiamarsi Nomen; per i fork con codice modificato si consiglia di cambiare nome. Nome e logo non rientrano nella concessione di GPLv3: questa è solo una richiesta, non una licenza sul marchio.
- Se distribuisci il software, tornano in vigore tutti i requisiti di GPLv3: fornire il codice sorgente, conservare gli avvisi di copyright e licenza e indicare le modifiche. Cambiare nome non equivale a distribuire e non esonera da questi obblighi.

La dicitura «Powered by Nomen» sulle pagine si può disattivare in `config/brand.php`: fai come preferisci.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
