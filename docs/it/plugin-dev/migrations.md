<h1>Migrazioni e comandi</h1>

Se un plugin deve salvare dati, crea le **sue tabelle**. La struttura delle tabelle del core non è un'API per plugin: cambia a ogni versione e i plugin non devono toccarla.

## File di migrazione

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Regola di denominazione: `<data>_<cosa si è fatto>.sql`; se devi distinguere i database, usa i suffissi `.mysql.sql` / `.sqlite.sql`.

| Suffisso | Quando viene eseguito |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` trattato come `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | Viene eseguito su entrambi (l'SQL va scritto in una forma che entrambi riconoscono) |

Vengono eseguiti in **ordine alfabetico del nome del file**, quindi il prefisso della data deve avere un formato a lunghezza fissa come `YYYYMMDD` — non scrivere `2026-1-3`.

Esecuzione:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

I file già eseguiti vengono registrati nella tabella `plugin_migrations` (chiave primaria `plugin` + `filename`). I file di migrazione già pubblicati **non vanno modificati** — non verranno rieseguiti: modificarli non ha alcun effetto sui siti che li hanno già eseguiti, e fa solo sì che la struttura delle tabelle dei nuovi siti sia diversa da quella dei vecchi. Se vuoi cambiare qualcosa, aggiungi un nuovo file.

## Note per scrivere le migrazioni

```sql
-- MySQL
CREATE TABLE `bookmarks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `unid` char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` int unsigned NOT NULL,
  `url` varchar(2048) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_unid` (`unid`),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

```sql
-- SQLite
CREATE TABLE bookmarks (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  unid TEXT NOT NULL UNIQUE,
  user_id INTEGER NOT NULL,
  url TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX idx_bookmarks_user ON bookmarks (user_id);
```

Qualche consiglio:

- Niente prefisso nei nomi delle tabelle (anche il core usa nomi senza prefisso).
- Se devi esporre un numero verso l'esterno, aggiungi `unid` generato con `\Nomen\Src\Unid::generate()`; non esporre l'id autoincrementale agli utenti.
- `user_id` può riferirsi a `users.id` del core (un riferimento, non una modifica), ma **non aggiungere vincoli di chiave esterna**: il core non vuole essere bloccato dai plugin quando elimina utenti, quindi il plugin fa pulizia da sé dopo l'eliminazione di un utente, oppure lascia righe orfane.
- Per il tempo usa sempre `datetime`, non `timestamp` (problemi di fuso orario e dell'anno 2038 in MySQL).
- Gli indici si creano in base alle query; quelli come `user_id` servono quasi sempre.

## Comandi

I plugin possono registrare comandi CLI per completare dati, ricostruire indici o eseguire riparazioni una tantum:

```php
public static function boot(): void
{
    Plugins::command('example:prune', [Commands::class, 'prune'], '删掉三天前的书签');
}
```

```php
final class Commands
{
    public static function prune(): int
    {
        $db = \Nomen\Src\Database::getInstance();
        $stmt = $db->prepare('DELETE FROM bookmarks WHERE created_at < :cut');
        $stmt->execute([':cut' => gmdate('Y-m-d H:i:s', time() - 3 * 86400)]);

        return $stmt->rowCount();       // 返回整数会打印「完成（N）」
    }
}
```

Convenzione sul valore di ritorno:

| Ritorno | Output |
| --- | --- |
| Stringa | Stampata così com'è |
| Intero | `完成（N）` |
| `null` | Non stampa nulla |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Per convenzione i nomi dei comandi sono `<slug>:<azione>`. La gestione dei parametri è a carico tuo: in `$argv` trovi l'intero comando; una scrittura come `php bin/nomen plugins example:sync --dry-run` richiede di analizzare `$GLOBALS['argv']` da solo nella funzione di gestione.

## Differenze rispetto alle migrazioni del core

|  | Core | Plugin |
| --- | --- | --- |
| Directory | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Comando | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Tabella di registrazione | La versione viene registrata in `app_meta` | `plugin_migrations` |
| Chi se ne occupa | I manutentori del core | L'autore del plugin |

`upgrade` fa anche altre cose — registrare il numero di versione, riempire i dati (per esempio completare i numeri UNID) — di cui il plugin non deve preoccuparsi.

## Backup

Prima di migrare fai un backup del database; è una cosa ovvia, ma vale la pena scriverla nel README del plugin:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Non mettere il backup nella web root**: i file `.sql` possono essere scaricati direttamente.

## Checklist

- [ ] Scritti sia `.mysql.sql` che `.sqlite.sql`, ed eseguiti entrambi in locale
- [ ] Il nome del file inizia con `YYYYMMDD_`
- [ ] Nessuna ALTER sulle tabelle del core
- [ ] Nessuna chiave esterna che punta alle tabelle del core
- [ ] Il comando, a fine esecuzione, produce un output comprensibile (un numero o una frase)
