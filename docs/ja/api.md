<h1>サイト API</h1>

`/nomen-api` は、プログラムがデータを読み取るための読み取り専用インターフェースです。パラメータは MediaWiki の流儀に従います：`action=query` に `meta` / `list` / `titles` を組み合わせます。 返り値は常に JSON で、形状は `{...}` に固定されており、リクエストヘッダーとは交渉しません。

## 基本的な使い方

```bash
# 列出所有模块
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面内容
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'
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
| `meta=siteinfo` | query | サイト名、アドレス、言語、バージョン、スキン、プラグイン一覧 |
| `meta=version` | query | プログラムのバージョン、PHP バージョン、データベースの種類 |
| `list=allpages` | query | 公開済みの Pages ページ（Pages プラグインが必要） |
| `prop=info` | titles | ページのメタ情報 |
| `prop=content` | titles | ページ本文（Markdown） |

`allpages` / `info` / `content` は Pages プラグインが登録するもので、Pages をインストールしていないとこの三つはありません。

## レート制限と権限

- **サイト全体で 120 回 / 分 / IP**、超えると 429 + `Retry-After`。
- モジュールには二段階の権限：`public`（匿名）と `admin`（管理者セッション、または管理者の OAuth Bearer トークン）。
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
| `badvalue` | パラメータが不正（たとえば `format=xml`） |
| `nosuchaction` | その action は存在しない |
| `ratelimited` | レート制限が発動した |
| `api-disabled` | マスタースイッチがオフ |
| `permissiondenied` | 管理者が必要 |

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
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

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
