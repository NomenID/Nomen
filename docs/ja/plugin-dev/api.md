<h1>サイト API</h1>

`/nomen-api` は外部プログラムがデータを取得するための読み取り専用インターフェースで、パラメータは MediaWiki の慣例に従います: `action=query` に `meta` / `list` / `titles` を組み合わせます。 コアにはサイト情報とバージョンのモジュールがあり、ページに関するモジュールは Pages プラグインが自分で登録します。ほかのプラグインも同じように `boot` で自分のモジュールを付けられます。

## 登録

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

4 つの登録メソッドは同じシグネチャ `(name, callback, access, description, parameters)` です。`parameters` はパラメータ名と英語の説明を対応付け、`action=help` にそのまま出ます。説明とエラーメッセージは英語で書いてください — API の出力は翻訳されません。権限には 3 つの値があります:

| 値 | 読めるのは誰 |
| --- | --- |
| `public` | 匿名で読める |
| `admin` | 管理者セッション、または管理者 OAuth トークン付きの `Authorization: Bearer` |
| ケイパビリティ名（例: `users.manage`） | セッションまたはトークンに対応するアカウントがこのケイパビリティを持つ（先に `Permissions::register()` で登録する） |

**権限名を間違えると直接 500 になります**、public として公開されることはありません。これは意図的です: 権限判定のエラーは大きく鳴らなければなりません。

ケイパビリティ名はプラグインの `boot()` 内で登録すると、管理画面の「権限」ページに列が 1 つ増え、どのグループに与えるかはサイト管理者が決めます:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## 4 種類のモジュール

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

返した配列がそのままレスポンスボディになります。

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

返した配列は `query` に合成されます。`continue` キーはトップレベルに持ち上げられ（MediaWiki と同じ）、クライアントはそれでページ送りします。

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

コアは `titles` の順序に従って `query.pages` を組み立て、返り値に無いものには `missing` を付けます。**順序はコアが保証します**、あなたは配列を渡すだけでいいです。

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

`query` と同じ階層に合成され、「サイトレベルの小さな統計」に適しています。

## パラメータ

`$params` には結合済みの生の文字列パラメータ（`$_GET` + `$_POST`）が入ります。`limit`、`offset` などは自分で解析して範囲を絞ってください。**送られていないキーがあるものとして扱わないこと** — すべてに既定値を付けてください。`prop` コールバックだけが分割済みの `titles` 配列（`|` 区切り）を受け取ります。

`limit` には自分で上限をかけてください。1 回のリクエストでテーブル全体を引っ張り出させないでください——API は公開されており、スキャンされます。

## エラー

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

出力は統一:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` は直接 `exit` するので、`return` は不要です。

## 書き込み操作

コアは **読み取り** 権限だけを担当します。書き込みインターフェースを提供するなら、自分で検証してください:

- セッション + CSRF: `Api::requireAdmin()` が権限を担当、CSRF は自分で `Csrf::verify()`
- Bearer トークン: 自分で設計し、`oauth_access_tokens` 内の他人のトークンを流用しない

書き込みインターフェースを `/nomen-api` に置くのは慎重に: その総スイッチは「読み取り専用データ」向けに設計されており、管理者がオフにするとあなたの書き込みインターフェースも一緒に消えます。 書き込み操作が必要なら、通常は別の通常ルートを立てる方が明確です。

## 総スイッチ

管理画面の「設定」に `api.nomen_api` があり、デフォルトでオンです。オフにすると `/nomen-api` 全体が 404 を返します、登録したモジュールも含めて。

`action=help` はインストール済みの全モジュールを、説明・権限・パラメータの説明付きで一覧します。**説明（4 番目の引数）とパラメータの説明（5 番目の引数）を英語で書きましょう**。説明とエラーメッセージは `t()` を通しません。

## 試す

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

ローカルに擬似静的（URL 書き換え）がない場合、パスは `/index.php?page=nomen-api&action=...` です（[擬似静的なしモード](../config.nomen) を参照）。

## チェックリスト

- [ ] すべてのモジュールに説明があり、`action=help` で読み取れる
- [ ] `limit` に上限がある
- [ ] `titles` を一度に 200 個渡してもクラッシュしない（分割クエリ）
- [ ] 公開モジュールにユーザーのプライバシーがない（メール、IP、内部 id を漏らさない）
