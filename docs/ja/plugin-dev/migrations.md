<h1>マイグレーションとコマンド</h1>

プラグインがデータを保存するなら、**自分専用のテーブル**を作ってください。コアのテーブル構造はプラグイン API ではありません。バージョンに応じて変わるもので、プラグインは触ってはいけません。

## マイグレーションファイル

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

命名規則：`<日付>_<やったこと>.sql`。データベースを区別する必要がある場合は `.mysql.sql` / `.sqlite.sql` という接尾辞を使います。

| 接尾辞 | 実行されるタイミング |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB（`mariadb` は `mysql` として扱う） |
| `.sqlite.sql` | SQLite |
| `.sql` | 両方で実行（SQL は両方が理解できる形で書く） |

**ファイル名の辞書順**で実行されるので、日付プレフィックスは `YYYYMMDD` のような固定長形式にしてください。`2026-1-3` のような書き方はやめましょう。

実行：

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

実行済みのファイルは `plugin_migrations` テーブル（`plugin` + `filename` が主キー）に記録されます。公開済みのマイグレーションファイルは**変更しないでください**——再実行されることはありません。 変更しても、すでに実行済みのサイトには何の効果もなく、新しいサイトと古いサイトでテーブル構造が違ってしまうだけです。変更したいときは新しいファイルを追加してください。

## マイグレーションを書くときの注意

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

いくつかの経験則：

- テーブル名にプレフィックスを付けない（コアも裸のテーブル名）。
- 外部に見せる番号が必要なら `unid` を追加し、`\Nomen\Src\Unid::generate()` で生成する。自動採番の id をユーザーに見せないこと。
- `user_id` がコアの `users.id` を指すのは構いません（参照であって変更ではありません）が、**外部キー制約は追加しないでください**：コアはユーザーを削除するときにプラグインにブロックされたくないので、 プラグイン側でユーザー削除後の後始末をするか、孤児行を残したままにしてください。
- 時間は一律 `datetime` を使い、`timestamp` は使わない（MySQL のタイムゾーンと 2038 年問題のため）。
- インデックスはクエリに合わせて張る。`user_id` のようなものはほぼ必須。

## コマンド

プラグインは CLI コマンドを登録でき、データの補填、インデックスの再構築、一度きりの修復などに使えます：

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

戻り値の約束：

| 戻り値 | 出力 |
| --- | --- |
| 文字列 | そのまま出力 |
| 整数 | `完成（N）` |
| `null` | 何も出力しない |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

コマンド名は慣例として `<slug>:<動作>`。引数の処理は自分で行います：`$argv` にコマンド全体が入っています。`php bin/nomen plugins example:sync --dry-run` のような書き方は、処理関数の中で `$GLOBALS['argv']` を自分でパースしてください。

## コアのマイグレーションとの違い

|  | コア | プラグイン |
| --- | --- | --- |
| ディレクトリ | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| コマンド | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| 記録テーブル | バージョンを `app_meta` に記録 | `plugin_migrations` |
| 担当 | コアのメンテナー | プラグインの作者 |

`upgrade` はバージョン番号の記録やデータの埋め戻し（たとえば UNID の補番）も行いますが、プラグインは気にしなくて大丈夫です。

## バックアップ

マイグレーションの前にデータベースをバックアップするのは常識ですが、プラグインの README に書いておく価値があります：

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**バックアップは web root に置かないでください**。`.sql` ファイルは直接ダウンロードされてしまいます。

## チェックリスト

- [ ] `.mysql.sql` と `.sqlite.sql` の両方を書き、ローカルで両方実行した
- [ ] ファイル名が `YYYYMMDD_` で始まる
- [ ] コアのテーブルに ALTER をかけていない
- [ ] コアのテーブルを指す外部キーを追加していない
- [ ] コマンド実行後に分かりやすい出力がある（数字か一言）
