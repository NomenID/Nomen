<h1>Modello dei dati</h1>

30 tabelle, con `users` al centro. Tra le tabelle **non ci sono vincoli di chiave esterna**; le relazioni di riferimento sono gestite a livello di applicazione — così eliminare utenti, migrare il database o caricare dati di test non viene mai bloccato da vincoli, a costo di dover ripulire a mano le righe orfane.

## Account

```
users ─┬─ user_emails            一个账号多个邮箱，主邮箱标在这里
       ├─ user_devices           登录过的设备（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 凭据（公钥在库，私钥在用户设备）
       ├─ user_totp_secrets      两步验证密钥
       ├─ user_recovery_codes    一次性恢复码
       ├─ user_temp_keys         临时密钥
       ├─ user_groups            权限组归属（组定义在 config/permissions.php）
       ├─ pending_registrations  没点激活链接的注册（临时数据）
       └─ user_identities ─────── identity_providers   第三方身份绑定
```

Per i permessi c'è un'altra tabella, `group_rules`: le autorizzazioni di override scritte nella pagina "Permessi" del pannello di amministrazione (gruppo × capacità = consenti / rifiuta), collegate a `user_groups` tramite il nome del gruppo e non legate a un singolo utente.

Alcuni punti facili da sbagliare:

- `users.email` è un **campo vecchio**; i dati reali delle email multiple stanno in `user_emails`. Per stabilire "se esiste un'email verificata" bisogna guardare entrambi i lati.
- `users.unid` è un ULID di 26 caratteri ed è **l'unico esposto all'esterno**; `users.id` resta la chiave primaria auto-incrementale e plugin e hook vedono sempre un int.
- `email_verified` riguarda solo l'email principale. Quando l'account di un minore non ha un'email propria, si passa alla conferma del genitore (`FamilyHelper::guardianConfirmed()`).
- I dispositivi si registrano "appena visti", non per whitelist: `trusted_at` influisce solo sulla decisione di policy della verifica a due passaggi.

## Identità di terze parti e sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` è la chiave di OIDC: **`sub` viene generato per applicazione** — lo stesso utente ottiene sub diversi in applicazioni diverse, quindi le applicazioni non possono correlare gli account tra loro tramite sub. Non inviare `users.id` alla parte integrata.

Le identità di terze parti con email verificata vengono unite automaticamente all'account con la stessa email; se l'email non è verificata o non è stata fornita, viene creato un nuovo account.

## Piattaforma aperta

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

Nelle tabelle dei token **non c'è testo in chiaro**. Il testo in chiaro viene restituito all'applicazione una sola volta, al momento dell'emissione; se poi viene perso, l'unica via è ri-autorizzare.

## Famiglia e ripristino

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

In `account_recovery_requests` sono conservati un token di ripristino monouso (hash) e il percorso dei materiali di prova. Dopo l'approvazione della richiesta, viene inviato un link monouso valido 7 giorni, che scade al primo utilizzo.

## Gestione del sito

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` e `plugin_migrations` sono **sacrificabili**: svuotare la cache non intacca il servizio, e se i record di migrazione si perdono, la prossima esecuzione di `plugins migrate` li rieseguirà (perciò gli script di migrazione devono essere idempotenti, oppure verificare di non essere già stati eseguiti).

## Cosa va assolutamente salvato

| Tabella | Cosa succede se va persa |
| --- | --- |
| `users` / `user_emails` / `user_identities` | Tutti gli account spariti |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | La verifica a due passaggi e la biometria degli utenti risultano tutte invalide; resta solo il percorso di ripristino |
| `oauth_clients` | Tutte le parti integrate diventano subito non valide |
| `site_settings` | Le impostazioni del pannello tornano ai valori predefiniti di `config/` |
| `activity_logs` / `notifications` | La cronologia si perde, ma il servizio non ne risente |

Perdere `cache_items` / `plugin_migrations` è pressoché impercettibile.

## I compromessi di UNID

La chiave primaria resta un int auto-incrementale: cambiarla significherebbe ritoccare tutte le tabelle correlate, i contratti dei plugin e i parametri degli hook — troppo dirompente. Per questo è stata aggiunta una colonna separata, `unid`:

- Nello `schema.sql` delle installazioni nuove è `NOT NULL`, generata esplicitamente dal codice di inserimento (`Unid::generate()`).
- I siti esistenti aggiungono la colonna **nullable** tramite migrazione durante l'aggiornamento, e `Unid::backfill()` in `php bin/nomen upgrade` la riempie a lotti (500 righe per lotto).
- Gli URL, i log e i CSV del pannello usano UNID; i plugin continuano a ricevere int.

Quali tabelle hanno `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. Le altre tabelle non espongono identificativi all'esterno, quindi non lo aggiungono.

## Due database

`database/schema.sql` (MySQL/MariaDB) e `database/schema.sqlite.sql` (SQLite) sono **mantenuti in parallelo**, e anche gli script di migrazione sono in coppia (`*.mysql.sql` / `*.sqlite.sql`).

Quando scrivi SQL, fai attenzione alle differenze tra i due:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | non presente |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + convalida a livello di applicazione |

Quando cambi la struttura di una tabella, **vanno modificate entrambe le versioni**, ed eseguile entrambe in locale prima di consegnare. La CI esegue solo SQLite (`tests/run.php`), quindi gli errori di sintassi di MySQL vanno verificati da te in locale.

## Query

I plugin che interrogano le proprie tabelle ottengono il PDO tramite `Database::getInstance()`, seguendo il driver del sito:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Tre regole:

- **Usa sempre prepared statement**, non concatenare input utente nell'SQL.
- Non interrogare il database dentro un ciclo (il tipo che riparte prima di aver finito); o recuperi tutto in una volta con `IN (...)`, o usi la cache.
- Per la paginazione delle tabelle grandi usa `WHERE id < :last ORDER BY id DESC LIMIT n`, non `LIMIT offset, n` — andando avanti nelle pagine diventa sempre più lento.
