<h1>Installazione</h1>

Due modi per installare: la procedura guidata web (consigliata) e la riga di comando. Dopo l'installazione alcune cose sono obbligatorie; saltarle lascia problemi nascosti.

## Requisiti di ambiente

| Voce | Requisito | Comando di verifica |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Estensioni | `openssl`, `mbstring`, `pdo_mysql` o `pdo_sqlite` | `php -m` |
| Estensioni opzionali | `gd`, `fileinfo`, `curl`, `redis` | come sopra |
| Database | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Server web | nginx (anche Apache va bene; gli esempi usano nginx) | — |

Le estensioni opzionali mancanti causano una **degradazione**, non un errore: senza `gd` l'upload degli avatar diventa inserimento di un link, senza `fileinfo` si decide dall'estensione del file, senza `redis` sessioni e cache ripiegano sui file. `php bin/nomen doctor` elenca le capacità attualmente disponibili.

Anche Argon2 è opzionale: se PHP non è compilato con Argon2, le password passano automaticamente a bcrypt, con una riga `[SECURITY] configurazione hash password degradata` nel log. Su host con poca memoria puoi impostare `memory_cost` a 19456 (19 MiB) in `config/passwords.php` e continuare a usare Argon2id.

## 1. Metti i file

```bash
cd /www/wwwroot
unzip nomen-<version>.zip -d nomenid
```

**Punta la web root a `public/`, non alla root del progetto.** Se sbagli, `config/` e `data/` sono tutti scaricabili.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Senza `try_files` si apre solo la home; senza `/plugin-assets/` tutti gli stili dei plugin spariscono; senza `/.well-known/` il documento di discovery OIDC va in 404.

## 2. Permessi

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

I file estratti dal pacchetto di rilascio sono spesso 666; **vanno cambiati in 644**, altrimenti pannello e script non possono modificarli, e potrebbero essere trattati come eseguibili.

## 3. Avvia la procedura guidata di installazione

Apri la root del sito nel browser; fa un 302 verso `/nomen-install/`. I passaggi:

1. **Controllo ambiente**: estensioni, permessi di scrittura delle directory, versione PHP. Sistema prima quelli in rosso.
1. **Database**: inserisci host, nome del database, account, password. **Usa un account dedicato per questo database, non root**.
1. **Informazioni sul sito**: nome del sito, indirizzo (che inizia con `https://`, senza barra finale), lingua predefinita, se il cambio di lingua è consentito. Questo passaggio ha anche l'interruttore "indirizzi brevi" — spegnilo se il server non ha il rewrite degli URL puliti configurato.
1. **Amministratore**: account, email, password.
1. **Estensioni**: spunta i plugin da abilitare.
1. **Email**: SMTP. Può restare vuoto, si compila dopo nell'admin.
1. **Conferma**: ricontrolla, poi clicca su installa.

Dopo l'installazione, elimina o rinomina `public/nomen-install/` (facoltativo, ma consigliato per i siti pubblici).

## 4. Obbligatorio dopo l'installazione

### 1. Imposta il pepper

```env
APP_PEPPER=<64 caratteri casuali>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**Una volta che esistono utenti, il pepper non va mai più cambiato**: partecipa a ogni hash di password — cambiarlo blocca tutti fuori senza via di ritorno. L'installer ne genera uno, ma **quando migri un sito vecchio da un altro programma, assicurati che sia impostato**. Se non lo è, il log errori mostra `[SECURITY] APP_PEPPER non configurato`.

### 2. Spegni il debug

```env
APP_DEBUG=0
```

### 3. Configura SMTP

Funziona anche senza, solo che non invia (attivazione della registrazione, recupero password e notifiche vengono tutti saltati in silenzio).

### 4. Controlla tutto

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://your-site.example/api/version
```

`doctor` riferisce su connessione al database, permessi delle directory, pepper ed estensioni opzionali.

Plugin come GeoIP e ricerca richiedono dipendenze extra (geoip2 / mmdb, un motore di ricerca esterno); senza, girano comunque, solo con le funzionalità a vuoto; come installarli è in [plugin ufficiali](plugins/index.nomen).

## 5. Installazione da riga di comando

Non vuoi la procedura guidata web:

```bash
php bin/nomen install
```

Fa le stesse domande in modo interattivo. Adatto a deployment scriptati; dopo si applicano le stesse quattro cose di cui sopra.

## 6. Aggiornamento

Dal 1.9.1 si consiglia `bin/nomen deploy`: condivide le regole con l'aggiornamento automatico — prima un dry run, poi su conferma backup automatico, salto dei file privati del sito ed esecuzione delle migrazioni.

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<version>.zip
```

Se sovrascrivi a mano:

```bash
# 1. Backup
mysqldump --single-transaction -u<user> -p <db> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. Sostituisci i file, escludendo questi
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini (bloccato da chattr +i)
#    config/autoupdate.php (se hai cambiato sorgente aggiornamenti / backup / pianificazione)
#
#    Le liste enabled in plugins.php e skins.php sono configurazione del sito, non template del pacchetto —
#    essere sovrascritti dal pacchetto ripristina i plugin / skin da te abilitati ai valori predefiniti.

# 3. Migra
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. Verifica
curl -s https://your-site.example/api/version
```

Il sito può anche eseguire [l'aggiornamento automatico](ops/auto-update.nomen) da solo: prima fa il backup di database e file, poi sovrascrive, migra e torna.

I dettagli dell'aggiornamento e "cosa conta come modifica che rompe" sono in [compatibilità e aggiornamenti](internals/compatibility.nomen).

## 7. Eseguirne uno in locale

Gira anche senza nginx; il server integrato di PHP basta:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` simula il `try_files` di nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// Il server integrato di PHP imposta SCRIPT_NAME al percorso richiesto stesso per gli indirizzi con estensione;
// sotto nginx reale è /index.php. Senza questa correzione, /plugin-assets/*.css e /sitemap.xml vanno in 404.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Risoluzione dei problemi

| Sintomo | Causa |
| --- | --- |
| Tutte le pagine 404, si apre solo la home | manca `try_files` |
| Gli indirizzi di directory (`/w/`) 404 | a `try_files` manca `$uri/` |
| Tutti gli stili dei plugin spariti, le pagine si aprono | il vhost ha `location ~ .*\.(js\|css)?$` che intercetta prima del PHP; aggiungi `^~ /plugin-assets/` |
| 500 con `[nomen] [xxxxxxxx]` nel log | fai grep del log errori con quel numero |
| Continua a fare 302 verso `/nomen-install/` | `config/installed.php` non generato; installazione non completata |
| Nessuno riesce ad accedere | il pepper è cambiato, oppure database e `installed.php` non corrispondono |
| Il cinese diventa punti interrogativi | la connessione al database non è utf8mb4 |

## Lista di controllo

- [ ] root punta a `public/`
- [ ] `try_files` include `$uri/`; `/plugin-assets/` e `/.well-known/` lasciati passare
- [ ] Proprietario dei file `www:www`, 644; directory scrivibili 775
- [ ] `APP_PEPPER` è un valore casuale conservato in un luogo sicuro
- [ ] `APP_DEBUG` spento
- [ ] SMTP configurato (o volutamente non si invia)
- [ ] `/api/version` risponde
- [ ] Script di backup pianificato
