<h1>Backup e ripristino</h1>

Il backup si divide in due parti: **il database** e **i file**. Se ne manca una, il ripristino è comunque possibile, ma qualcosa andrà perso — senza database si perdono tutti gli account; senza file, avatar, documenti giustificativi e configurazione del sito.

## Cosa c'è nel database

Tabelle da sottoporre obbligatoriamente a backup: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Ricostruibili: `cache_items` (cache), `plugin_migrations` (registro delle migrazioni; se perso, le migrazioni verranno rieseguite).

## Cosa c'è nei file

| Percorso | Cosa succede se viene perso |
| --- | --- |
| `config/installed.php` | Informazioni di installazione, credenziali del DB e pepper andranno tutti persi; il sito diventa subito inutilizzabile |
| `.env` | Le sovrascritture di ambiente spariranno e si torna ai valori predefiniti (può sembrare che «la configurazione sia stata resettata») |
| `data/` | Chiave privata OIDC, backup, file di cache; **perdere la chiave privata OIDC equivale a cambiare chiave**, tutti gli id\_token già emessi non saranno più verificabili |
| `public/assets/avatars/` | Gli avatar degli utenti |
| `public/assets/recovery/` | I documenti giustificativi dei ticket di ripristino |
| `public/assets/develops/` | L'icona del sito e le icone dei provider |
| `config/plugins/*.json` | Configurazione dei plugin (percorsi dei punti di montaggio, ecc.) |
| `config/skins.php` | La scelta dello skin |

`vendor/` e `public/assets/dist/` non vanno sottoposti a backup — sono già nel pacchetto di release.

## Usare la CLI

```bash
php bin/nomen backup                  # 默认写到 data/backups/
php bin/nomen backup /tmp/nomen-bak    # 指定目录
```

Viene esportato solo il database; con MySQL si ottiene un file `.sql`, con SQLite un file `.sqlite`. I file vi avviseranno che «contengono tutti gli account del sito e gli hash delle password: non metteteli in una directory web».

Ripristino:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <文件> --yes      # 不再问确认
```

Il ripristino **sovrascriverà i dati esistenti**, quindi fermate prima il sito o almeno fermate le scritture.

## Backup manuale (più sicuro)

La CLI gestisce solo il database; sull'host si usa più spesso questa serie di comandi:

```bash
# 1. 库
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<用户> -p<pw> <库名> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. 文件（排除不用备的）
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` permette a InnoDB di esportare uno snapshot consistente senza bloccare le tabelle, **non rimuovetelo**.
- I file di backup **non vanno mai messi nella web root**; un file `.sql` può essere scaricato direttamente.
- Appena finito l'export, guardate subito la dimensione: un file `.sql` di pochi KB è praticamente vuoto (credenziali errate, nome del database errato).

## Siti SQLite

`database/nomen.sqlite` è **un singolo file**; basta copiarlo, ma assicuratevi che non ci siano scritture in corso:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

Usate `.backup` invece di `cp` — copiare con `cp` un database in fase di scrittura può dare un risultato incoerente.

## Esercitazione di ripristino

Un backup senza esercitazione di ripristino equivale a nessun backup. **Una volta a trimestre, fate l'esercizio in un ambiente di test**:

1. Create un nuovo database vuoto e importate il file `.sql`.
1. Puntate la sezione `db` di `config/installed.php` verso di esso (oppure copiate l'intero sito).
1. Aprite la home page e confermate che si apra.
1. Fate login una volta con un account noto — **questo passaggio rivela se il pepper corrisponde**. Se il pepper non è corretto, tutte le verifiche della password falliscono.
1. Aprite `/special/version` e controllate che il numero di versione corrisponda al giorno del backup.

Il passaggio 4 è il più trascurato: database sottoposto a backup ma file no, oppure il pepper in `installed.php` non è lo stesso usato per gli hash delle password nel database, il sito si apre ma nessuno riesce ad accedere.

## L'ordine del ripristino

```
1. 停站点（或维护模式）
2. 恢复文件（先不动 config/installed.php，除非它也是从备份里恢复）
3. 恢复数据库
4. 清缓存（data/cache/ 或后台清）
5. php bin/nomen upgrade        # 备份可能比代码旧，跑一遍迁移
6. 起站点，验首页 / 登录 / 版本页
```

Il passaggio 5 non si può saltare: il backup è della settimana scorsa, il codice è di oggi, in mezzo possono esserci nuove migrazioni. `upgrade` le colmerà.

## Copie fuori sede e conservazione

- Conservate almeno tre copie: locale, su un'altra macchina e nell'object storage.
- La politica di conservazione si definisce in base a «quanto tempo ci vorrebbe per accorgersi del caso peggiore»; l'uso comune è 7 giorni di backup giornalieri + 4 settimane di settimanali + 12 mesi di mensili.
- **I backup vanno cifrati**. Contengono tutti gli account del sito e gli hash delle password; un hash è pur sempre un hash, ma se fuoriesce insieme al pepper è un disastro.
- Il nome del file di backup porta una data; non sovrascrivete lo stesso file.

## Lista di controllo

- [ ] Database e file sono stati sottoposti a backup
- [ ] `config/installed.php` e `.env` sono nel backup
- [ ] `data/` (inclusa la chiave privata OIDC) è nel backup
- [ ] La directory di upload è nel backup
- [ ] Il backup non è nella web root
- [ ] Esercitazione di ripristino svolta, login possibile
- [ ] Esiste una copia del backup fuori sede
