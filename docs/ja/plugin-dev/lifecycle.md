<h1>有効化、無効化、アンインストール、アップグレード</h1>

プラグインディレクトリを `plugins/` に置くだけでは「インストール済み」にすぎません。インストール処理をいつ実行し、設定をいつ削除するかは、次の4つのコマンドが決めます：

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` は `config/plugins.php` の `enabled` 配列を変更し、変更前に `config/plugins.php.bak` のコピーを残します。ファイル内のコメントや他の設定はそのまま保持されます。そのファイルを手で編集しても有効化できますが、マイグレーションとライフサイクルのコールバックはスキップされます。

## enable 做了什么

1. `requires` をチェック：Nomen のバージョン、PHP 拡張、`requires.plugins` 内の依存関係がすでに有効化されている必要があります。
1. `plugins/<slug>/database/migrations/*.sql` を実行します。
1. 初回の有効化時はマニフェストの `lifecycle.install` を呼び出し、次に `lifecycle.enable` を呼び出します。
1. slug を `config/plugins.php` に書き込みます。
1. `config/plugins/state.json` にインストールしたバージョンと時刻を記録します。

いずれかのステップが失敗すると中断され、`enabled` は書き込まれません。マイグレーションが失敗した場合は SQL エラーがそのまま表示されるので、まず SQL を修正してから再試行してください。

## disable 做了什么

`lifecycle.disable` を呼び出し、その後 `enabled` から slug を外します。**データと設定は残ります**。再度 `enable` しても `install` は再実行されません（バージョン番号は `state.json` に残っているため）。

## uninstall 做了什么

先に `disable` を実行している必要があり、実行していないと拒否されます。`lifecycle.uninstall($purge)` を呼び出します。このコマンドは**プラグインディレクトリを削除しません**。コードのディレクトリは自分で削除します（またはデプロイ／パッケージングのフローで掃除します）：

- デフォルトではプラグインのコードだけを削除し、`config/plugins/<slug>.json` と `<slug>.settings.json` は両方残します。
- `--purge` を付けた場合のみ、この2つのサイト設定ファイルを削除し、`state.json` から記録も取り除きます。
- **データテーブルは決して自動では削除されません。** 誤って実行しても何年分ものデータを持ち去らないようにするためです。テーブルを掃除するなら自分で SQL を書いてください。

## upgrade 做了什么

`state.json` に記録されたバージョンと `plugin.json` の `version` を1つずつ比較します：

1. バージョンが上がっている場合のみ処理し、ダウングレードと同一バージョンはスキップします。
1. 新しく追加されたマイグレーションを実行します。
1. `lifecycle.upgrade($from, $to)` を呼び出します。
1. `state.json` を更新し、`plugin.upgraded` を発生させます。

slug を付けない場合は、有効化されているすべてのプラグインをアップグレードします。コアの自動更新はプラグインのマイグレーションをそのついでに実行しますが、`lifecycle.upgrade` のコールバックは呼び出しません。プラグインが自分のバージョン間でデータを移す必要がある場合は、更新後に一度 `php bin/nomen plugins upgrade` を実行してください。

## 状态文件

`config/plugins/state.json`：

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

サイトに付随するもので、プラグインディレクトリの中にはありません。プラグインを上書きしたり再インストールしたりしても失われません。このファイルを削除すると「何をインストールしたか忘れた」ことになり、次回の `enable` で `install` が再実行されます。

## 生命周期钩子

有効化／無効化などの操作は外に向けてもイベントであり、他のプラグインがそれに合わせて処理できます：

| フック | タイミング | パラメータ |
| --- | --- | --- |
| `plugin.installed` | 初回の有効化、`install` コールバックの後 | `slug, manifest` |
| `plugin.enabled` | 有効化完了、`enabled` が書き戻された後 | `slug, manifest, firstTime` |
| `plugin.disabled` | 無効化完了後 | `slug, manifest` |
| `plugin.uninstalled` | アンインストール後 | `slug, purge` |
| `plugin.upgraded` | バージョンアップグレード完了後 | `slug, from, to, manifest` |

コールバックを書くときの注意：これらのフックはコマンドライン（または今後接続されるバックグラウンド操作）でのみ発生します。ログイン中のユーザーがいるとは想定しないでください。

## 回滚

- 有効化を壊してしまった場合：`php bin/nomen plugins disable <slug>` を実行するか、`plugins.php.bak` を上書きで戻します。
- マイグレーションを壊してしまった場合：マイグレーションファイルはすでに `plugin_migrations` テーブルに記録されているため、SQL を直しても再実行されません。まずテーブル構造を手動でロールバックし、次に `plugin_migrations` 内の該当行を削除して、もう一度 `enable` を実行します。
- アップグレードを壊してしまった場合：旧バージョンのプラグインディレクトリに戻し、`state.json` の `installed_version` を旧バージョン番号に戻してから、`plugins upgrade` をもう一度実行します（旧バージョンに対応するマイグレーションがない場合はそのままスキップされます）。
