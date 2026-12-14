<h1>コマンドライン</h1>

`php bin/nomen` は唯一の入り口です。すべてのコマンドはサイトのルートディレクトリで実行し、`config/installed.php` を読み取れる必要があります。

```bash
php bin/nomen help
```

## 全コマンド

| コマンド | 説明 |
| --- | --- |
| `install` | コマンドラインでのインストール（対話式） |
| `upgrade` | コアのマイグレーションを実行し、UNID を補完し、バージョン記録を更新 |
| `migrate` | コアのマイグレーションのみ実行（バージョン番号は更新しない） |
| `deploy <包.zip> [--dry-run]` | 手動デプロイ：ローカルパッケージを導入（自動更新と同じルール） |
| `deploy:exclude` | rsync の除外パラメータを出力（ルールは `src/PackageRules.php` から） |
| `update check\\|run\\|status\\|reset` | 自動更新：確認、導入、状態確認、失敗記録の消去 |
| `doctor` | 点検：データベース、ディレクトリ権限、pepper、拡張機能、スキン／プラグインディレクトリ |
| `plugins list` | プラグインの三状態と、プラグインが登録したコマンドを一覧表示 |
| `plugins migrate [slug]` | プラグインのマイグレーションを実行 |
| `plugins <命令>` | プラグインが登録したコマンドを実行（例：`pages:import`） |
| `schedule run` | この分に実行予定のスケジュールタスクを実行（crontab が毎分呼び出し） |
| `schedule list` | タスク、前回／次回の時刻、追加すべき crontab を一覧表示 |
| `user:passwd <用户>` | パスワードを変更 |
| `user:promote <用户>` | 管理者に設定 |
| `user:demote <用户>` | 管理者を取り消し |
| `group:assign <用户> <组>` | ユーザーを権限グループに追加（複数グループ可、能力は和集合） |
| `group:remove <用户> <组>` | グループから削除 |
| `group:list` | グループ、メンバー数、展開後の能力を一覧表示 |
| `perms:list` | 登録済みの全能力を一覧表示（プラグインが登録したものも含む） |
| `auth:reset` | 五つのログイン方式をすべて有効に戻す（全て閉じて行き詰まったときの保険） |
| `backup [目录]` | データベースをバックアップ |
| `restore <文件> [--yes]` | データベースを復元 |

## よく使うシナリオ

### インストール後はまず点検

```bash
php bin/nomen doctor
```

報告される内容：データベースに接続できるか、ディレクトリ権限、pepper がデフォルト値かどうか、パスワードハッシュのアルゴリズム（自動ダウングレードを含む）、任意拡張機能、 スキンとプラグインディレクトリが読み取り可能かどうか。 **マシンを変えたとき、アップグレード後、おかしなことが起きる前には、必ず一度実行しましょう。**

### 管理者が自分を締め出してしまった

```bash
# 密码忘了但有 SSH
php bin/nomen user:passwd yunyun

# 权限没了
php bin/nomen user:promote yunyun

# 五种登录方式全被关掉了
php bin/nomen auth:reset
```

`user:passwd` は新しいパスワードの入力を求めますが、エコーされません。

### アップグレード

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` は冪等です：実行済みのマイグレーションは再実行されず、UNID は空のものだけ補完されます。

### 手動デプロイ（ローカルパッケージの導入）

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # 先看：覆盖哪些、跳过哪些、删哪些
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # 确认后执行，自动跑迁移
```

自動更新と同じ `UpdatePackage` を使用：同じ「触ってはいけないファイル」のルール（`src/PackageRules.php`）、 同じ予行、同じファイルバックアップ。`--dry-run` が出力する「スキップ」リストは、サイト自身のもの（`config/`、`vendor/`、 アップロードディレクトリ……）です。

オプション：`--yes` は確認を省略（スクリプト用）、`--sha256=<值>` は由来を検証、`--no-backup` / `--no-migrate` は対応する手順をスキップ（非推奨）。

どうしても rsync を使うなら、除外パラメータを手で書き写さないでください：

```bash
php bin/nomen deploy:exclude
```

すぐ使える rsync パラメータを一行出力します。ルールはパッケージ導入ロジックと同じ源です。要点は一つだけ：`config/` 全体を除外し、`config/app.php` だけを許可します。

### プラグインコマンド

```bash
php bin/nomen plugins list                       # 先看有哪些
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### スケジュールタスク

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

サーバー上では crontab が毎分 `schedule run` を呼び出します。設定後は `schedule list` でハートビート時刻を確認し、 動いていなければ、出力された行に従って確認してください。詳細は[スケジュールタスク](ops/schedule.nomen)をご覧ください。

### バックアップ

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

データベースのみを扱います。ファイル（`config/installed.php`、`.env`、`data/`、アップロードディレクトリ）は別途バックアップしてください。 [バックアップと復元](integrate/backup-restore.nomen)をご覧ください。

## 終了コード

| コード | 意味 |
| --- | --- |
| 0 | 成功 |
| 1 | 失敗（stderr を確認） |

スクリプトで `&&` で連結する前に、前のコマンドが本当に 0 を返すことを確認してください——`doctor` も問題を検出したときは 1 を返します。

## CI / コンテナ内

```bash
php bin/nomen upgrade --yes     # 非交互
php bin/nomen doctor || exit 1
```

`install` は対話式です。コンテナでは、環境変数 + インストーラが書き込んだ `installed.php` を使う方が手間いらずです。

## 落とし穴

- **間違ったディレクトリで実行**：`bin/nomen` は `dirname(__DIR__)` に基づいて設定を探します。別の場所から `php /path/bin/nomen` を実行しても動きますが、 その隣に `config/` があることを確認してください。
- **`upgrade` 前にバックアップしていない**：テーブル構造を変更するため、問題が起きたらバックアップに頼るしかありません。
- **`restore` は確認なしで上書きする**：デフォルトでは確認されます。`--yes` はそれをスキップします。スクリプトで `--yes` を使うときは特に注意してください。
- **CLI と FPM で使う PHP が同じではない**：拡張機能やバージョンが違うかもしれません。`which php` とパネルの FPM バージョンを照合してください。

## チェックリスト

- [ ] インストール後に `doctor` を実行した
- [ ] アップグレード前にバックアップした
- [ ] スクリプトで終了コードを確認した
- [ ] `user:passwd` の後にログインできる
