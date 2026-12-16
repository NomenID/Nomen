<h1>モバイルの状態とスマートフォンでの確認</h1>

モバイルクライアントがポーリングする状態（確認待ちのログインリクエストなど）は、ひとつのエンドポイント `GET /api/mobile/status` から取得します。プラグインは `mobile.status` フックで独自のセクションを追加します。コアは外枠だけを定義し、どのプラグインにも依存しません。

## エンドポイント

| エンドポイント | 用途 |
| --- | --- |
| `GET /api/mobile/status` | モバイルの状態を集約する。プラグインがセクションを返す |
| `POST /api/mobile/device-token` | アプリのサーバーが OAuth アクセストークンを長期間有効なデバイストークンに交換する |

`/api/mobile/status` は二種類の認証を受け付けます：

- `Authorization: Bearer <access token>`：`mobile.status` スコープ付きの OAuth アクセストークンまたはデバイストークン。
- 同一オリジンのブラウザーセッション：確認ページで使用します。Bearer トークンがない場合にのみ確認します。

クエリの `access_token` は受け付けません。トークンがない場合は 401 を返します。`mobile.status` がないトークンは 403 と `missing_scope: ["mobile.status"]` を返し、クライアントはそれを使って再認可できます。レスポンスには `Cache-Control: no-store` が付き、トークン / セッションごとにレート制限されます。上限を超えると 429 と `poll_after` を返します。

## レスポンス

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` の単位は秒です。最上位の値はアイドル時の推奨値（既定 15）で、処理があるセクションはより小さい値を要求できます（例えば未処理のリクエストがある間は 1–2）。クライアントは存在する値のうち最小のものを使います。報告することがない場合、プラグインはそのセクションを出力しません。`mobile.status` を掛けるプラグインがなくても、レスポンスには `ok` と空の `sections` が含まれます。どれかのコールバックが例外を投げた場合、欠けるのはそのセクションだけです。レスポンス全体が 64 KB を超える場合、末尾からセクションを落として `truncated: true` を付けます。

## スコープ

コアのスコープ表には `mobile.status`（中程度のリスク）があります。プラグインは `oauth.scopes` で独自のスコープを登録します。機密データを読むセクションは、基本の `mobile.status` だけでなく `context.scopes` を自分のスコープで確認する必要があります — そうしないと、プラグインを後から入れたときに古いトークンが新しいデータを自動的に見られるようになります。

## mobile.status フック

通常の `Hooks::filter` では、ひとつのコールバックが例外を投げるとチェーン全体が中断されます。状態の集約はコールバックごとに隔離に行う方式で、実装上は `Hooks::filterIsolated('mobile.status', [], $context)` と等価です：

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` には `user_id`、`scopes`（トークンに付与されたスコープ。セッション認証時はすべてのスコープ）、`via`（`token` / `session`）、`client_id`、`user_agent`、`ip` が入っています。ルール：

- 読み取り専用で副作用なし、JSON にシリアライズ可能。セクションのキーはプラグインのスラッグです。
- 状態エンドポイントに書き込み処理を入れてはいけません（確認 / 取消は引き続きプラグイン自身の POST を使います）。
- 状態レスポンスの結果はリクエストをまたいでキャッシュしません。

## デバイストークン

モバイルアプリはログイン後に ID を直接呼び出せる OAuth アクセストークンを通常持てません。アプリのサーバーは自分のアクセストークンを使い、指定したスコープを持つ長期間有効なデバイストークンと交換できます：

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

`token`（`Authorization: Bearer` に同じように入れて使う）、`token_type`、`expires_in`、`scope` を返します。`scope` を省略すると親トークンの全スコープを引き継ぎます。リクエストできるスコープは親トークンが既に持っているものだけで、不足していると 403 + `missing_scope` を返します。有効期間は `config/app.php` の `device_token_ttl` で制御します（既定 30 日）。通常のアクセストークンと同じテーブルに保存され、同じように失効させられます。

## ポーリングの作法

- フォアグラウンドでのみポーリングします。ページが非表示になったりアプリがバックグラウンドに移ったら止め、戻ったらすぐに一度確認します。
- アイドル時は最上位の `poll_after`（既定 15 秒）を使います。未処理のリクエストがある間はセクションの値（通常 1–2 秒）を使います。
- 429 の場合は `poll_after` / `Retry-After` に従ってバックオフします。失敗時もバックオフします。
- プッシュはありません。ページもアプリも開いていないスマートフォンには届かないので、コンピューターのログインページには QR ログインなどの代替手段を残してください。

## 参考実装

同梱の `device-login` プラグインが完全な例です。コンピューター側の `/device-login/start` でアカウントを入力し、2 桁の数字コードを表示します。スマートフォン側の `/device-login/confirm` またはアプリが `mobile.status` + `device-login` スコープのトークンでポーリングし、`POST /device-login/approve` / `deny` で確認または取消します。
