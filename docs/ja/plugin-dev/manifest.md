<h1>マニフェストのフィールド</h1>

`plugin.json` は厳格な JSON です（`//` コメントは書けません。1 行でも書くとプラグイン全体が読み込まれなくなります）。最低限、`name` と `version` と、 `autoload` / `boot` の少なくともどちらか一方が必要です。残りは必要に応じて追加します。

スケルトンのマニフェスト：

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## フィールド一覧

| フィールド | 型 | 説明 |
| --- | --- | --- |
| `name` | 文字列 | 表示名。`/special/version` に列挙されます |
| `version` | 文字列 | プラグイン自身のバージョン番号。コアのバージョンとは無関係 |
| `description` | 文字列 | **英語の原文で書きます**。レンダリング時に `t()` を通ります。訳文は `i18n/<言語>.json` に置きます |
| `license` | 文字列 | SPDX 識別子。例: `Apache-2.0`、`GPL-3.0-only` |
| `author` | 配列 | 作者名。1 つまたは複数 |
| `homepage` | 文字列 | プラグイン紹介ページの URL。`/special/version` からリンクされます |
| `requires.Nomen` | 文字列 | バージョン制約。`>=1.2.0`、`>=1.5` など。満たさない場合はプラグイン全体がスキップされます |
| `requires.php` | 配列 | 必要な PHP 拡張。1 つ欠けてもスキップ。例: `["curl", "fileinfo"]` |
| `autoload` | オブジェクト | PSR-4: 名前空間プレフィックス → ディレクトリ。プラグインのルートからの相対 |
| `boot` | 配列 | `[クラス, メソッド]`。すべての登録が終わった後に 1 回呼ばれます |
| `hooks` | オブジェクト | イベント名 → コールバック。[フック](hooks.nomen) を参照 |
| `nomenCode` | オブジェクト | マニフェスト内で NomenCode のタグ / 関数 / ディレクティブを登録 |
| `provides` | オブジェクト | 自分が発火するフック → 説明。プラグインの slug にドットを付けた形で始める必要があります。[プラグイン独自のフック](hooks.md#プラグイン独自のフック) を参照 |
| `specialPages` | オブジェクト | `/special/<slug>` ページ |
| `adminPages` | オブジェクト | `/admin/<slug>` ページ |
| `mounts` | オブジェクト | 公開マウントポイントの宣言。管理画面の「プラグインのマウントポイント」ページでパスを確認・変更できます |
| `requires.plugins` | オブジェクト | 依存する他のプラグイン。読み込み順を決めます。無いと読み込まれません |
| `requires.message` | 文字列 | NomenCode で前提条件を説明。書かない場合、管理画面が依存関係から自動的に状態を列挙します |
| `permissions` | オブジェクト | 能力（ability）と既定の付与を宣言 |
| `settings` | オブジェクト | 設定フィールドを宣言。コアが検証と保存を担当 |
| `assets` | オブジェクト | 依存関係とページ条件付きでスタイル / スクリプトを宣言 |
| `schedule` | オブジェクト | 定期タスクを宣言 |
| `lifecycle` | オブジェクト | 有効化 / 無効化 / アップグレード / アンインストールのコールバック |

## requires の 2 種類

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

バージョン比較は PHP の `version_compare` を使います。`>=`、`<`、`^` などの書き方はすべて認識されます。クイックビルドのバージョン番号（`1.5.0+qb.20261112`）は比較時に `+` 以降の部分が先に取り除かれるため、qb バージョンに対して開発しても制約を変える必要はありません。

**要件を満たさなくてもエラーページは表示されません**。`error_log` に 1 行書かれるだけで、`php bin/nomen plugins list` には `有効になっていない` か `有効だが読み込みに失敗` と表示されます。プラグインが「反応しない」と感じたら、まずここを見てください。

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

プレフィックスは `\\` で終わる必要があります（JSON ではエスケープされたバックスラッシュ）。クラス `Nomen\Plugin\Example\Hooks` は `src/Hooks.php` に対応します。ファイル名とクラス名は大文字小文字まで完全に一致させる必要があります。Linux は大文字小文字を区別するので、Windows での小文字テストは騙されます。

1 つのプラグインで複数のプレフィックスを登録できます。また、`src/` ディレクトリを一切必要としないプラグインも書けます（純粋なフック関数を `boot` の中に書きます）。

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

登録順序は `autoload` → `hooks` → `provides`（登録のみ） → `specialPages` → `adminPages` → `mounts` → **`boot`** です。なので `boot` の中では登録済みのものを直接使えますが、フック内のコードは `boot` がすでに実行済みだと仮定できません（`boot` が最後に実行されます）。

`boot` に向いていること: ルートの登録（`Plugins::route()`）、管理ページの登録（`Admin::page()`）、コマンドの登録（`Plugins::command()`）、キャッシュドライバの登録（`Cache::registerDriver()`）。

向いていないこと: データベースへの問い合わせ、メール送信、ログ書き込み。`boot` はすべてのリクエストで実行されます。

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- アドレスは `/special/<slug>` で、slug がここでのキーです。
- `title` は英語の原文で書き、レンダリング時に `t()` を通します。
- `access` は `public`、`auth`、`admin`、または `can:bookmarks.manage`（複数の場合は `can:a|b`）にできます。`admin` はログイン済みで管理者であることを要求し、`can:` はログイン済みでその権限を持つことを要求します。満たさない場合はログインページへ 302、または 403 です。
- `handler` は HTML 文字列を返し、コアがそれを特別ページのシェル（`templates/special.php`）に入れます。

詳細は [ページとルート](pages-and-routes.nomen) を参照。

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` に文字列を書くとメニュー文言になり、`false` を書くとメニューに入りません（`/admin/<slug>` に直接アクセスするだけです）。
- `ability` はページの閲覧とデータエンドポイントの呼び出しに必要な権限です。書かない場合は `admin.access` のみを要求します。メニュー、ページのエンドポイント、コントローラーはすべてこれで制限されます。
- `group` はサイドバーのグループ名です。書かないとコアのページと同じフラットな並びになります。
- `order` が小さいほど前に表示されます。

詳細は [管理ページ](admin-pages.nomen) を参照。

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

マウントポイントは**公開入口の宣言**であり、ルートではありません。その役割: 管理画面の「プラグインのマウントポイント」ページでプラグインがどのアドレスを占めているかを確認でき、サイト運営者がパスを変更できます。変更後は `config/plugins/<slug>.json` に書き戻され、プラグインは `Plugins::config()` で読み直します。

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

実際のルートはやはり `boot` 内で `Plugins::route()` を使って登録し、パスは `mountUrl()` から取得します。ハードコードしないでください。

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- 起動時にこの表に従って並べ替えられ、依存されたプラグインが先に読み込まれます。
- 依存関係が未インストール、未有効化、またはバージョン不適合の場合、**このプラグインはまったく読み込まれません**。原因は `error_log` と `plugins list` で確認できます。
- 制約の書き方は `requires.Nomen` と同じ: `>=1.4`、`^1.4`、`~1.4.2`。空文字列は任意のバージョンを意味します。
- 「あれば使う、なくても動く」だけの統合はここに書かないでください。`class_exists` / フックで判断します。

## requires.message

任意です。NomenCode の断片で、なぜこれらのプラグインが必要かを説明します。管理画面の `/special/plugins` が説明文としてレンダリングします。書かない場合: 依存があれば状態ラベル（有効 / 未インストール / バージョンが古すぎる / 読み込み失敗）を列挙し、依存がなければ「前提となるプラグインはありません」と表示します。

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` は英語の原文で書き、レンダリング前に `t()` を通します。翻訳するには、文全体（`{}` 構文を含む）をプラグイン自身の `i18n/<言語>.json` にコピーします。構文は [NomenCode](../nomencode.nomen) を参照。

## nomenCode

プラグインはコアを変更せずに独自の NomenCode 構文を登録できます。インストール、有効化、オートロードが済むと、コアがこの表に従って登録します:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`。コールバックは `($inner, $context)`。
- `functions`: `{references}` / `{references:引数|引数}`。コールバックは `($args, $context)`。
- `directives`: `@cite|...`。値は `NomenCode::registerDirective()` のオプションと同じ。裸で書くには `"bare": true` を書きます。
- コールバックが文字列を返すとプレーンテキストとしてエスケープされ、`['html' => ...]` を返すとそのまま出力されます。
- `boot` 内で `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` を直接呼ぶこともできます。効果は同じです。構文は [NomenCode](../nomencode.nomen) を参照。

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- 能力名は小文字の英字、数字、ドットを使います。コアや他のプラグインと衝突しないよう、プラグインのプレフィックス（`bookmarks.`）を付けることをおすすめします。
- `label` / `description` は辞書キーで、レンダリング時に `t()` を通ります。
- `defaults` は「誰も規定していない」空きだけを埋めます。管理画面で書いたルールも `config/permissions.php` も、これより優先されます。プラグインのアップグレードでデフォルト値が変わっても、サイト運営者が変更した内容が黙って元に戻ることはありません。
- 判定は引き続き権限のみで行います。ルートのミドルウェアに `['can:bookmarks.manage']` を書くか、コードで `Gate::can('bookmarks.manage')` を使います。いずれかの権限には `Gate::canAny()` / `Gate::userCanAny()` またはミドルウェア `can:a|b` を使います。
- 所有権の判定は `boot` で `Permissions::register('bookmarks.edit', [...], $checker)` を呼ぶか、`Permissions::owns()` を直接使います。
- フィルターフック `gate.groups` は外部の情報源に応じてユーザーのグループを追加・削除できます。`permissions.changed` はルール、ロール、カスタムグループ、メンバーシップの変更後に発火し、キャッシュの消去や外部システムとの同期に使います。どちらもサーバー側のプラグインコードでのみ使います。

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| キー | 説明 |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | 値が保存されていないときに使われます。不適法な値は型のデフォルトに戻り、ログに記録されます |
| `label` / `description` | 辞書キー |
| `required` | 空の値で送信された場合、保存を拒否します |
| `secret` | 管理画面からのエクスポート時に再表示されず、マスクだけが表示されます |
| `min` / `max` | 数値フィールドの範囲 |
| `max_length` | 文字列の切り詰め長さ |
| `pattern` | 文字列が一致すべき正規表現。例: `/^[a-z0-9-]+$/` |
| `options` | `enum` の候補値 |

値は `config/plugins/<slug>.settings.json` に保存され、プラグインのディレクトリ内ではありません。プラグインをアップグレードしても上書きされません。読み書き:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

コマンドラインからも変更できます:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- パスはプラグインの `assets/` ディレクトリからの相対です。`styles` は `.css` だけを、`scripts` は `.js` だけを受け付けます。
- `deps` は同種の別ファイルを指して順序を保証します。書き間違えてもログに記録されるだけで、リソースは失われません。
- `when` はパスのワイルドカードで、`*` は任意の文字に一致します。書かない場合は全サイトで読み込まれます。`/admin*` は `/admin` と `/admin/users` の両方に一致します。
- `priority` が小さいものが先に出力されます。比較は依存関係のないリソース同士の間でのみ行われます。
- `boot` 内で `Plugins::style()` / `Plugins::script()` を使った動的登録も引き続きできます。両者はマージされ、重複は取り除かれます。

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- ドットを含まないタスク ID には自動的に `<slug>.` プレフィックスが付きます。`every` は秒単位で、最小 30 です。
- `daily_at` はサイトのタイムゾーンの `HH:MM` を使います。`every` とはどちらか一方を選びます。
- タスクは管理画面の設定ページのタスク一覧に表示され、`php bin/nomen schedule run` でも実行されます。
- より細かい制御（動的登録、条件付きタスクの追加）が必要なら、`schedule.tasks` フックも引き続き使えます。

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- `php bin/nomen plugins enable/disable/upgrade/uninstall` のときだけ実行され、通常のリクエストでは触れられません。
- 順序: マイグレーション → `install`（初回のみ） → `enable`。`enable` は最初のインストールかを示す引数を 1 つ受け取ります。
- `upgrade($from, $to)` はマニフェストのバージョン番号が変わったときだけ呼ばれます。`uninstall($purge)` の `$purge` は、サイト運営者がサイトの設定を消去するよう要求したことを意味します。
- コールバックが例外を投げると有効化 / 無効化は中止され、`enabled` リストは書き込まれません。
- 詳細とロールバック方法は [ライフサイクル](lifecycle.nomen) を参照。

## よくある間違い

| 症状 | 原因 |
| --- | --- |
| プラグイン一覧に `有効だが読み込みに失敗` と表示され、ログが「呼び出し不可」と言っている | `hooks` のクラス名またはメソッド名の書き間違い、あるいは `autoload` プレフィックスが `namespace` と一致していない |
| 変更したのに反映されない | ファイルはあるが `enabled` に追加されていない。または opcache が更新されていない |
| `plugin.json` に `specialPages` を書いたのに 404 | キー名の大文字小文字が問題なければ、`handler` が呼び出し可能か確認してください。特別ページの slug は小文字で一致します |
| 中文サイトでも説明が英語のまま | `i18n/zh-hans.json` にこの項目が無い。`description` のキーは英語の原文そのものです |

設定 / 環境変数を読むとき、0 が正当な値になるキー（スイッチの上限など）では **`?:` でフォールバックしないでください**。PHP では `"0"` は falsy なので、ユーザーが設定した 0 は黙ってデフォルト値に戻り、エラーも見えません。配列の読み取りには `??` を使い、環境変数は明示的な空チェックをします:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
