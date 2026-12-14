<h1>Compatibilità e aggiornamenti</h1>

## Dove si trova il numero di versione

C'è un solo posto: la chiave `version` in `config/app.php`. `build-dist.php` ne ricava il nome del pacchetto, `/special/version` lo mostra e `/api/version` lo riporta.

`/api/version` **riporta solo la versione effettivamente in esecuzione su questo sito** (anche il suffisso `+qb` di un quickbuild viene restituito così com'è) e non distingue più tra "ultima versione stabile / versione di questo sito".

Per capire se esiste una nuova versione, guarda il feed dei rilasci: il sito ufficiale fornisce `/official-api/releases/latest` tramite il plugin `official` (che legge `data/releases.json`); i siti normali non hanno questo endpoint per impostazione predefinita — puntano solo `feed` all'indirizzo ufficiale in `config/autoupdate.php`. Il feed dei rilasci contiene l'indirizzo di download, lo SHA-256, la priorità e la versione minima supportata.

## Procedura di aggiornamento

Il modo più affidabile è lasciare che sia il programma a installarsi da solo — riconosce i file privati del sito, esegue il backup da solo e le migrazioni da solo:

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy` e l'aggiornamento automatico usano lo stesso `UpdatePackage`: stesse regole, stesso dry-run, stesso backup dei file. L'elenco "saltati" stampato da `--dry-run` è esattamente la roba privata del sito — non viene toccato nemmeno un byte.

`upgrade` fa quattro cose: esegue le migrazioni del core, completa gli UNID (in lotti da 500 righe), aggiorna il record di versione e pulisce le cache temporanee. **Non modificherà** nulla in `config/` e non toccherà i plugin.

I plugin si eseguono separatamente:

```bash
php bin/nomen plugins migrate
```

### Quando si sostituiscono i file manualmente

Non copiare a mano l'elenco delle esclusioni — generalo con un comando:

```bash
php bin/nomen deploy:exclude
```

Stampa una riga di parametri rsync già pronta; le regole condividono la stessa fonte della logica di installazione dei pacchetti.

## I file si dividono in tre categorie

Quando si installa un pacchetto, ogni file viene gestito secondo tre categorie; le regole sono scritte una sola volta, in `src/PackageRules.php`:

| Categoria | Esempi | All'installazione del pacchetto |
| --- | --- | --- |
| Privati del sito | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, directory di upload, `public/.user.ini` | Non sovrascritti, non eliminati |
| Mantieni se esiste | `vendor/`, `composer.json`, `composer.lock`, gli altri file sotto `config/` tranne `app.php`, `public/assets/brand/` | Quelli mancanti vengono aggiunti, quelli esistenti restano intatti |
| File del programma | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`... | Sovrascritti; i file non più necessari alla nuova versione vengono eliminati secondo l'elenco |

`config/app.php` è l'unica eccezione: segue la nuova versione — il numero di versione e le nuove chiavi di configurazione vengono distribuiti tramite esso.

Se il sito ha file che il programma non conosce (template della home personalizzati, dipendenze installate a mano), inseriscili in `protect` in `config/autoupdate.php` e l'installazione del pacchetto non li toccherà.

**Perché questo è scritto nel codice e non nella documentazione**: prima lo script di impacchettamento, il comando di deploy e la documentazione operativa avevano ciascuno il proprio elenco di esclusioni, e aggiungere un file privato del sito significava modificare tre punti. Bastava sbagliarne uno perché il file venisse eliminato al deploy successivo — non è che non fosse registrato; era registrato in tre punti, e poi le copie hanno preso strade diverse.

## Cosa conta come modifica che rompe la compatibilità

| Modifica | Rompente? | Perché |
| --- | --- | --- |
| Aggiungere tabella / aggiungere colonna (nullable) | No | I vecchi dati non vanno toccati |
| Aggiungere hook / aggiungere parametro (in coda) | No | I vecchi callback ignorano i parametri in più |
| Cambiare l'ordine dei parametri di un hook / rimuovere un hook | Sì | I callback dei plugin riceverebbero dati disallineati |
| Cambiare la struttura di una tabella del core (rimuovere colonna, cambiare tipo) | Sì | I plugin potrebbero leggere quella colonna |
| Cambiare i campi obbligatori di `plugin.json` | Sì | I vecchi plugin non si caricano |
| Rinominare le variabili dei template | Sì | I template sovrascritti dagli skin riceverebbero undefined |
| Aggiungere variabili ai template | No (ma gli skin non le useranno) | I vecchi template ignorano le nuove variabili |
| Cambiare i nomi delle chiavi in `config/` | Sì | La configurazione dei vecchi siti non vale più e ripiega silenziosamente sui valori predefiniti |

Le modifiche rompenti devono cadere nella posizione `major` e la documentazione di aggiornamento deve spiegare chiaramente come migrare.

## Differenze silenziose nell'aggiornamento di un sito vecchio

Più fastidioso di un crash è "nessun errore, ma il comportamento è cambiato":

- Le nuove chiavi mancanti in `config/installed.php` useranno i valori predefiniti. Nella maggior parte dei casi va bene, ma fai attenzione a chiavi come `pretty_urls`, dove **non scriverla equivale a true**.
- Quando `requires.Nomen` di un plugin non è soddisfatto, il plugin viene **saltato silenziosamente** e viene registrata solo una riga in `error_log`. Dopo l'aggiornamento, esegui sicuramente `php bin/nomen plugins list` e controlla se c'è qualche plugin con stato `未启用`.
- Quando a uno skin manca un layout, ripiega sullo skin predefinito — sembra "stile strano" invece di dare un errore.
- `data/build.json` è il marcatore di una quickbuild; i pacchetti ufficiali non lo portano. Quando passi da una quickbuild a un pacchetto ufficiale, eliminalo, altrimenti la pagina delle versioni continuerà a mostrare le informazioni di build.

## Modalità senza pretty URL

`app.pretty_urls` in `config/installed.php`:

| Valore | Comportamento |
| --- | --- |
| `true` / non scritto | Percorsi normali (`/login`) |
| `false` | Modalità query string (`index.php?page=login`) |

Sui siti senza pretty URL, `Router` prende il percorso da `$_GET['page']` e `Response::redirect()` insieme ai link interni nei template vengono riscritti da `Url::filterHtml()`. **Plugin e skin non devono cambiare codice per questo**, ma gli indirizzi assoluti scritti a mano devono passare da `Url::to()`:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

Un `<a href="/example">` scritto a mano verrà riscritto da `filterHtml()` in modalità query string (vengono cambiati solo gli indirizzi che non hanno un file reale sotto `public/`), quindi di solito non devi preoccupartene; ma gli indirizzi costruiti con JS non si possono riscrivere, quindi devi chiamare tu stesso `window.Nomen.url()`.

## Ambiente di esecuzione

| Voce | Requisito |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3 (la CI esegue tutte e tre) |
| Estensioni | `openssl`, `pdo_mysql` o `pdo_sqlite`; opzionali `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

Senza `openssl`, OIDC emette solo OAuth normale (senza id\_token); senza `gd`, il caricamento dell'avatar degenera nell'inserimento di un link; senza `fileinfo`, i caricamenti usano il rilevamento per estensione; senza `redis`, sessioni e cache ripiegano su file / database.

**Tutte queste degradazioni sono silenziose**; `php bin/nomen doctor` elenca le capacità dell'ambiente corrente.

## Scrittura compatibile delle migrazioni

Quando scrivi migrazioni, assumi che "la versione di questo sito possa essere molto vecchia":

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Le modifiche irreversibili (rimozione di colonne, cambiamento di tipo) richiedono una versione dedicata e devi prima far smettere a tutto il codice che legge quella cosa di leggerla, poi eliminarla.

## Elenco di controllo

- [ ] Backup di database e file prima dell'aggiornamento; il backup non è nella web root
- [ ] Sia `upgrade` che `plugins migrate` sono stati eseguiti
- [ ] Nessun plugin saltato silenziosamente in `plugins list`
- [ ] `/api/version` restituisce la nuova versione
- [ ] Nessun `data/build.json` residuo nella pagina delle versioni
- [ ] Link interni verificati a campione sui siti senza pretty URL
