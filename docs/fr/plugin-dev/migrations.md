<h1>Migrations et commandes</h1>

Un plugin qui doit stocker des données crée **ses propres tables**. La structure des tables du cœur n'est pas une API de plugin : elle change à chaque version, et les plugins ne doivent pas y toucher.

## Fichiers de migration

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Règle de nommage : `<date>_<quoi>.sql` ; quand il faut distinguer la base de données, utilisez le suffixe `.mysql.sql` / `.sqlite.sql`.

| Suffixe | Quand il s'exécute |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` est traité comme `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | S'exécute sur les deux (le SQL doit être écrit d'une façon que les deux comprennent) |

Les fichiers sont exécutés dans **l'ordre lexicographique de leur nom**, donc le préfixe de date doit avoir une longueur fixe, comme `YYYYMMDD` ; n'écrivez pas `2026-1-3`.

Exécution :

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Les fichiers déjà exécutés sont enregistrés dans la table `plugin_migrations` (clé primaire `plugin` + `filename`). **Ne modifiez pas** un fichier de migration déjà publié : il ne sera pas ré-exécuté, et le modifier n'a aucun effet sur les sites qui l'ont déjà exécuté ; il ne ferait que rendre la structure des tables des nouveaux sites différente de celle des anciens. Pour le modifier, ajoutez-en un nouveau.

## Notes pour écrire des migrations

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

Quelques conseils :

- Les noms de tables n'ont pas de préfixe (le cœur utilise lui aussi des noms de tables nus).
- Pour exposer un numéro vers l'extérieur, ajoutez `unid`, généré avec `\Nomen\Src\Unid::generate()` ; n'exposez pas l'id auto-incrémenté aux utilisateurs.
- Faire pointer `user_id` vers `users.id` du cœur est acceptable (c'est une référence, pas une modification), mais **n'ajoutez pas de contrainte de clé étrangère** : le cœur ne veut pas être bloqué par un plugin lorsqu'il supprime des utilisateurs, le plugin nettoie lui-même après la suppression de l'utilisateur, ou laisse des lignes orphelines.
- Utilisez `datetime` de façon uniforme pour les dates, pas `timestamp` (problèmes de fuseau horaire et de l'année 2038 sur MySQL).
- Créez les index selon vos requêtes ; ceux du type `user_id` sont presque toujours nécessaires.

## Commandes

Les plugins peuvent enregistrer des commandes CLI pour compléter des données, reconstruire des index ou exécuter des corrections ponctuelles :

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

Convention de valeur de retour :

| Retour | Sortie |
| --- | --- |
| Chaîne | Imprimée telle quelle |
| Entier | `Terminé (N)` |
| `null` | Rien n'est imprimé |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Les noms de commande suivent la convention `<slug>:<action>`. La gestion des arguments vous revient : `$argv` contient la ligne de commande entière ; pour une écriture comme `php bin/nomen plugins example:sync --dry-run`, vous devrez analyser `$GLOBALS['argv']` vous-même dans votre fonction de gestion.

## Différences avec les migrations du cœur

|  | Cœur | Plugin |
| --- | --- | --- |
| Répertoire | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Commande | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Table de registre | La version est enregistrée dans `app_meta` | `plugin_migrations` |
| Responsable | Mainteneurs du cœur | Auteurs de plugins |

`upgrade` s'occupe aussi d'enregistrer le numéro de version et de remplir les données (par exemple compléter les numéros UNID) ; les plugins n'ont pas à s'en soucier.

## Sauvegardes

Sauvegardez la base de données avant de migrer : c'est du bon sens, mais cela vaut la peine de l'écrire dans le README du plugin :

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Ne placez pas les sauvegardes dans la racine web** ; les fichiers `.sql` peuvent être téléchargés directement.

## Liste de contrôle

- [ ] Vous avez écrit à la fois `.mysql.sql` et `.sqlite.sql` et exécuté les deux en local
- [ ] Le nom du fichier commence par `YYYYMMDD_`
- [ ] Pas d'ALTER sur les tables du cœur
- [ ] Pas de clé étrangère pointant vers les tables du cœur
- [ ] La commande donne une sortie compréhensible à la fin (un nombre ou une phrase)
