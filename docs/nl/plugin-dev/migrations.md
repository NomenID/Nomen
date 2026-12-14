<h1>Migraties en opdrachten</h1>

Als een plugin gegevens wil opslaan, maak dan **je eigen tabellen**. De tabellenstructuur van de core is geen plugin-API; die verandert per versie en plugins mogen er niet aan zitten.

## Migratiebestanden

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Naamgevingsregel: `<datum>_<wat er is gedaan>.sql`; als je databases moet onderscheiden, gebruik je de achtervoegsels `.mysql.sql` / `.sqlite.sql`.

| Achtervoegsel | Wanneer uitgevoerd |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` wordt als `mysql` behandeld) |
| `.sqlite.sql` | SQLite |
| `.sql` | Op beide uitgevoerd (de SQL moet in een vorm worden geschreven die beide herkennen) |

Bestanden worden in **alfabetische volgorde van de bestandsnaam** uitgevoerd, dus het datumvoorvoegsel moet een vaste lengte hebben, zoals `YYYYMMDD` — schrijf niet `2026-1-3`.

Uitvoeren:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Uitgevoerde bestanden worden geregistreerd in de tabel `plugin_migrations` (primariesleutel `plugin` + `filename`). Al gepubliceerde migratiebestanden **pas je niet meer aan** — ze worden niet opnieuw uitgevoerd. Aanpassen heeft geen enkel effect op sites die ze al hebben uitgevoerd; het zorgt er alleen voor dat nieuwe sites een andere tabellenstructuur krijgen dan oude sites. Wil je iets wijzigen, voeg dan een nieuw bestand toe.

## Let op bij het schrijven van migraties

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

Een paar vuistregels:

- Geen voorvoegsel bij tabelnamen (de core gebruikt ook kale tabelnamen).
- Moet je een nummer naar buiten tonen, voeg dan `unid` toe en genereer dat met `\Nomen\Src\Unid::generate()`; stel het auto-increment-id niet bloot aan gebruikers.
- `user_id` mag naar `users.id` van de core verwijzen (een referentie, geen wijziging), maar **voeg geen foreign key-constraints toe**: de core wil bij het verwijderen van gebruikers niet door plugins worden geblokkeerd, dus ruimt de plugin zelf op nadat een gebruiker is verwijderd, of laat verweesde rijen staan.
- Tijd altijd als `datetime`, niet `timestamp` (tijdzone- en 2038-probleem in MySQL).
- Indexen bouw je op basis van je queries; die zoals `user_id` zijn vrijwel altijd nodig.

## Opdrachten

Plugins kunnen CLI-opdrachten registreren voor het aanvullen van gegevens, herbouwen van indexen of eenmalige reparaties:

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

Afspraak over de retourwaarde:

| Retour | Output |
| --- | --- |
| String | Letterlijk afgedrukt |
| Geheel getal | `完成（N）` |
| `null` | Er wordt niets afgedrukt |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

De naam van een opdracht is gewoonlijk `<slug>:<actie>`. De parameterafhandeling doe je zelf: in `$argv` staat de hele opdracht; een schrijfwijze als `php bin/nomen plugins example:sync --dry-run` vereist dat je `$GLOBALS['argv']` zelf parseert in de afhandelfunctie.

## Verschil met core-migraties

|  | Core | Plugin |
| --- | --- | --- |
| Directory | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Opdracht | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Registratietabel | Versie wordt geregistreerd in `app_meta` | `plugin_migrations` |
| Wie is verantwoordelijk | Core-onderhouders | De pluginauteur |

`upgrade` doet ook andere dingen — het versienummer registreren, gegevens terugvullen (bijvoorbeeld UNID-nummers aanvullen) — daar hoeft de plugin niets voor te doen.

## Back-up

Maak vóór de migratie een back-up van de database; dat is vanzelfsprekend, maar het is de moeite waard om het in de README van de plugin te zetten:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Zet de back-up niet in de web root**; `.sql`-bestanden kunnen dan direct worden gedownload.

## Controlelijst

- [ ] Zowel `.mysql.sql` als `.sqlite.sql` geschreven en beide lokaal uitgevoerd
- [ ] De bestandsnaam begint met `YYYYMMDD_`
- [ ] Geen ALTER op core-tabellen
- [ ] Geen foreign key die naar core-tabellen verwijst
- [ ] De opdracht geeft na afloop begrijpelijke output (een getal of een zin)
