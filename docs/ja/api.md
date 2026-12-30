<h1>サイト API</h1>

`/nomen-api` は、プログラムがデータを読み取るための読み取り専用インターフェースです。パラメータは MediaWiki の流儀に従います：`action=query` に `meta` / `list` / `titles` を組み合わせます。 返り値は常に JSON で、形状は `{...}` に固定されており、リクエストヘッダーとは交渉しません。 ヘルプの説明、モジュールの説明、エラーメッセージは、サイトの言語にかかわらず常に英語です。

## 基本的な使い方

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| パラメータ | 説明 |
| --- | --- |
| `action` | `query` / `help` / プラグインが登録した action。省略すると `help` と同じ |
| `format` | `json` のみ対応（他の値は 400） |
| `meta` | サイトレベルの情報モジュール |
| `list` | リストモジュール。`limit` / `offset` に対応 |
| `titles` / `prop` | タイトルでフィールドを取得。複数は `\|` で区切る |

**配列パラメータは破棄されます**（`?x[]=1` のようなもの）。すべての値は文字列として扱われます。

## コアモジュール

| モジュール | 形状 | 内容 |
| --- | --- | --- |
| `meta=siteinfo` | query | サイト名、アドレス、言語、バージョン、ロゴ |
| `meta=version` | query | プログラムのバージョン（`product` / `version` / `url`） |
| `list=allpages` | query | 公開済みの Pages ページ（Pages プラグインが必要） |
| `list=search` | query | 公開ページを検索（Search プラグインが必要） |
| `prop=info` | titles | ページのメタ情報 |
| `prop=content` | titles | ページ本文と `contentmodel`（`markdown` または `nomencode`） |
| `prop=revisions` | titles | ページの履歴（Pages プラグインが必要） |

`allpages` / `info` / `content` / `revisions` は Pages プラグイン、`search` は Search プラグインが登録します。プラグインがないとそのモジュールはありません。 `meta=siteinfo` の `siprop` は `general` / `extensions` / `skins` / `rights` を受け付けます。`rights` は `groups` も返します。

`allpages` と `info` の各ページ項目には `slug`、`title`、`summary`、`url`、`status`、`sort_order`、`created_at`、`updated_at` が含まれます。`prop=revisions` は新しい順に版を返し、`content=1` で各版の本文と形式が付きます。履歴の公開範囲は Pages の `history` 設定に従います。

## レート制限と権限

- **サイト全体で 120 回 / 分 / IP**、超えると 429 + `Retry-After`。
- 権限は `public`（誰でも）、`admin`（管理者セッションまたは管理者の OAuth Bearer トークン）、または `users.manage` のような権限名（セッションまたは OAuth トークンのアカウントがその権限を持つこと）です。
- 権限名を書き間違えたプラグインモジュールは**そのまま 500** になり、既定で通されることはありません。

## マスタースイッチ

バックエンドの「設定」にある `api.nomen_api`。既定ではオン。オフにすると `/nomen-api` 全体が 404 を返します——プラグインが登録したモジュールも含みます。

サイトが外部プログラムからこのインターフェースに接続している場合は、オフにする前に確認してください。

## エラー

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | 意味 |
| --- | --- |
| `badvalue` | パラメータが不正（例: `format=xml`） |
| `missingparam` | 必須パラメータがありません |
| `nosuchaction` | その action はありません |
| `unknownmodule` | その meta / list / prop モジュールはありません |
| `toomanyvalues` | 1 回のリクエストのタイトルが多すぎます |
| `ratelimited` | レート制限に達しました |
| `api-disabled` | マスタースイッチがオフです |
| `permissiondenied` | 権限が足りません |
| `internalerror` | プラグインが権限名またはアクセスレベルを間違えて書いています |

## 独自のモジュールを追加する

[プラグイン開発 / サイト API](plugin-dev/api.nomen) を参照してください。

## リライト（偽静的）のないサイトでは

アドレスは次のようになります：

```
/index.php?page=nomen-api&action=query&list=allpages
```

`page=nomen-api` の部分がルートです。後ろのパラメータは通常モードと同じです。

## バージョンとリリースソース

これらは `/nomen-api` とは別の小さなインターフェースです：

| エンドポイント | 説明 |
| --- | --- |
| `GET /api/version` | このサイトが実際に動かしているバージョン（`product` / `version` / `url`） |
| `GET /official-api/releases/latest` | 公式リリースソース。公式サイトの `official` プラグインが提供します。通常のサイトには既定ではありません |

リリースソースは次を返します：

```json
{
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` は新しい順、`support` はマイナー版ごとです。

`priority` は `security` / `critical` / `normal` / `feature` のいずれかです。自動更新のルールは [自動更新](ops/auto-update.nomen) を参照してください。

## 落とし穴

- **`formatversion`**：返る形状は常に `formatversion=2` スタイル（オブジェクトの配列）で、`formatversion` パラメータは受け付けません。
- **`continue`**：リストが収まらないときは `continue` が付くので、クライアントはそれでページ送りしてください。offset を自分で計算しないでください。
- **`titles` に一度に渡しすぎる**：数十個なら問題ありませんが、千を超えるとタイムアウトします——分割してください。
- **`admin` モジュールに OAuth トークンを使う**：トークンは管理者アカウントが発行したものでなければなりません。一般ユーザーのトークンでも同様に 403 になります。

## チェックリスト

- [ ] `action=help` でモジュールを一覧できる
- [ ] 外部プログラムは `/nomen-api` を使い、データベースを直接読んでいない
- [ ] レート制限で足りているか（120 回 / 分 / IP）
- [ ] マスタースイッチをオフにする前に周知した
- [ ] プライベートデータを持つモジュールはすべて `admin` に設定した
