<h1>検索</h1>

検索はパッケージ同梱のプラグイン（`plugins/search/`）で、**デフォルトでは有効になっていません**。検索対象は Pages プラグインの公開済みページで、下書きは表示されません。

## 有効にする

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

`base_path` がマウントポイントです。管理画面の「接続ポイント」からも変更できます。

## エンジン

| `engine` | 説明 |
| --- | --- |
| `db`（デフォルト） | `pages` テーブルに対して `LIKE` を実行。タイトル一致が上位に来ます。何もインストール不要 |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | OpenSearch と同じ。設定は `elasticsearch` セクションに書きます |

外部エンジンに接続できないときは**自動で `db` にフォールバック**し、ログに 1 行書くだけ。検索ボックスが 500 になることはありません。

## インデックス構築

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` はインデックス構築不要です。`--fresh` にはウィンドウ期間があります（先に消してから入れる）。大規模サイトがゼロ中断をどう実現するかは [検索バックエンド](integrate/search-backends.nomen) を参照。

## API

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

`query.search` の `total`、`engine`、`results` を返します（`slug` / `title` / `summary` / `excerpt` / `url`）。

## 詳細

設定項目、キャッシュ、中国語の分かち書き、再構築ウィンドウ: [公式プラグイン / Search](plugins/search.nomen) と [検索バックエンド](integrate/search-backends.nomen) を参照。
