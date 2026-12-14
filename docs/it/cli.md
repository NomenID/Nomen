<h1>Riga di comando</h1>

`php bin/nomen` è l'unico punto di ingresso. Tutti i comandi vengono eseguiti nella directory radice del sito e devono poter leggere `config/installed.php`.

```bash
php bin/nomen help
```

## Tutti i comandi

| Comando | Scopo |
| --- | --- |
| `install` | Installazione da riga di comando (interattiva) |
| `upgrade` | Esegue le migrazioni del core, compila gli UNID, aggiorna il record di versione |
| `migrate` | Esegue solo le migrazioni del core (senza aggiornare il numero di versione) |
| `deploy <包.zip> [--dry-run]` | Deploy manuale: installa un pacchetto locale, stesse regole dell'aggiornamento automatico |
| `deploy:exclude` | Stampa i parametri di esclusione di rsync (regole da `src/PackageRules.php`) |
| `update check\\|run\\|status\\|reset` | Aggiornamento automatico: verifica, installa, mostra lo stato, cancella i record di errore |
| `doctor` | Controllo: database, permessi delle directory, pepper, estensioni, directory skin/plugin |
| `plugins list` | Elenca i tre stati dei plugin e i comandi da loro registrati |
| `plugins migrate [slug]` | Esegue le migrazioni dei plugin |
| `plugins <命令>` | Esegue i comandi registrati dai plugin (es. `pages:import`) |
| `schedule run` | Esegue i task pianificati in scadenza in questo minuto (crontab lo chiama ogni minuto) |
| `schedule list` | Elenca i task, l'ora dell'ultima/prossima esecuzione e il crontab da aggiungere |
| `user:passwd <用户>` | Cambia la password |
| `user:promote <用户>` | Imposta come amministratore |
| `user:demote <用户>` | Rimuove l'amministratore |
| `group:assign <用户> <组>` | Aggiunge l'utente a gruppi di permessi (più gruppi possibili; le capacità sono l'unione) |
| `group:remove <用户> <组>` | Rimuove dal gruppo |
| `group:list` | Elenca i gruppi, il numero di membri e le capacità espanse |
| `perms:list` | Elenca tutte le capacità registrate (incluse quelle registrate dai plugin) |
| `auth:reset` | Ripristina abilitati tutti e cinque i metodi di accesso (riserva quando tutto è disattivato) |
| `backup [目录]` | Esegue il backup del database |
| `restore <文件> [--yes]` | Ripristina il database |

## Scenari comuni

### Prima un controllo dopo l'installazione

```bash
php bin/nomen doctor
```

Riporta: se il database è raggiungibile, i permessi delle directory, se il pepper è il valore predefinito, l'algoritmo di hash delle password (incluso il downgrade automatico), le estensioni opzionali e se le directory di skin e plugin sono leggibili. **Eseguilo dopo aver cambiato macchina, dopo un aggiornamento e prima che succedano cose strane.**

### L'amministratore si chiude fuori

```bash
# 密码忘了但有 SSH
php bin/nomen user:passwd yunyun

# 权限没了
php bin/nomen user:promote yunyun

# 五种登录方式全被关掉了
php bin/nomen auth:reset
```

`user:passwd` chiede di inserire la nuova password senza mostrarla (nessun echo).

### Aggiornamento

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` è idempotente: le migrazioni già eseguite non vengono rieseguite e UNID compila solo i valori mancanti.

### Deploy manuale (installare un pacchetto locale)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # 先看：覆盖哪些、跳过哪些、删哪些
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # 确认后执行，自动跑迁移
```

Usa lo stesso `UpdatePackage` dell'aggiornamento automatico: la stessa regola su "quali file non devono essere toccati" (`src/PackageRules.php`), la stessa prova e lo stesso backup dei file. L'elenco "saltati" stampato da `--dry-run` è roba propria del sito (`config/`, `vendor/`, directory di upload…).

Opzioni: `--yes` elimina la conferma (per gli script), `--sha256=<值>` verifica la provenienza, `--no-backup` / `--no-migrate` saltano i passaggi corrispondenti (sconsigliato).

Se proprio devi usare rsync, non copiare a mano i parametri di esclusione:

```bash
php bin/nomen deploy:exclude
```

Stampa una riga già pronta di parametri rsync; le regole condividono la stessa origine della logica di installazione dei pacchetti. Il cuore è una sola regola: escludere tutto `config/`, consentire solo `config/app.php`.

### Comandi dei plugin

```bash
php bin/nomen plugins list                       # 先看有哪些
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Task pianificati

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

Sul server, crontab chiama `schedule run` ogni minuto. Dopo la configurazione, usa `schedule list` per vedere l'ora dell'heartbeat; se non gira, controlla seguendo la riga che stampa. Dettagli in[Task pianificati](ops/schedule.nomen).

### Backup

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Gestisce solo il database. I file (`config/installed.php`, `.env`, `data/`, directory di upload) vanno backupati separatamente; vedi [Backup e ripristino](integrate/backup-restore.nomen).

## Codici di uscita

| Codice | Significato |
| --- | --- |
| 0 | Successo |
| 1 | Errore (vedi stderr) |

Prima di concatenare con `&&` in uno script, assicurati che il comando precedente restituisca davvero 0 — anche `doctor` restituisce 1 quando trova problemi.

## In CI / container

```bash
php bin/nomen upgrade --yes     # 非交互
php bin/nomen doctor || exit 1
```

`install` è interattivo; nei container è più comodo usare le variabili d'ambiente + `installed.php` scritto dall'installer.

## Insidie

- **Eseguito nella directory sbagliata**: `bin/nomen` cerca la configurazione in base a `dirname(__DIR__)`; anche `php /path/bin/nomen` eseguito da altrove funziona, ma assicurati che `config/` sia accanto a esso.
- **Nessun backup prima di `upgrade`**: modifica la struttura delle tabelle; in caso di problemi ci si può affidare solo al backup.
- **`restore` sovrascrive senza conferma**: di default chiede; `--yes` lo salta. Usa `--yes` negli script con molta cautela.
- **CLI e FPM non usano lo stesso PHP**: estensioni e versioni possono differire. Confronta con `which php` e la versione FPM nel pannello.

## Checklist

- [ ] Eseguito `doctor` dopo l'installazione
- [ ] Backup eseguito prima dell'aggiornamento
- [ ] Verificati i codici di uscita negli script
- [ ] Si riesce ad accedere dopo `user:passwd`
