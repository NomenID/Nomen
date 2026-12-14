<h1>フック</h1>

フックはコアが意図的に開けた接続口で、二種類あります：`run` は「何かが起きたので通知する」、`filter` は「この値をまだ変更できる」という意味です。

**パスワード検証、二段階認証、復旧の審査といった「通過できるかどうか」は、依然としてコアが決定します**。プラグインがユーザーの代わりに検証を免除することはできません。 IP、デバイス、リスクスコアに応じて「このログインを先に遮るかどうか」を決めたいときは、`auth.login.pre` / `auth.register.pre` を使います： それらは許可・拒否・追加の人間による検証要求しかできず、パスワードを取得できず、第二要素を迂回することもできません。

## 二つの意味

|  | コールバックが受け取るもの | コールバックが返すもの | 影響を受けるもの |
| --- | --- | --- | --- |
| `run` | イベント引数 | `null` / `true` は続行、`false` は中断 | 後続のコールバックのみ |
| `filter` | 現在の値 + コンテキスト引数 | `null` は変更せず、その他の値は置き換え | コアが受け取る結果 |

`run` のコールバックは**`null`、`true`、`false` しか返せません**。配列や文字列など他の値を返すと `UnexpectedValueException` が投げられ、リクエスト全体が 500 になります——これは最も踏みやすい落とし穴で、`return $this->log(...)` のような書き方は間違いです。

`run` のイベントはデフォルトで中断可能です（最初に `false` を返したコールバックが後続のすべてのコールバックを止めます）。`abortable: false` と宣言されたイベントで `false` を返すと、直接 `RuntimeException` が投げられます。

## マニフェストへの登録

三つの書き方があります。優先度はデフォルトで 10、数字が小さいほど先に実行されます：

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

コード内（`boot` の中）に書くこともできます：

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

マニフェストで表現できるならコードは書きません：コード内の登録は発見しにくく、調査時に二箇所を確認しなければなりません。

## 他人のコールバックを外す・置き換える

プラグイン同士で相手のコードを変更する必要はありません。後から読み込まれた方が、相手が登録したものを外せます：

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` は実際に外せたかどうかを返します。エイリアス（`Hooks::alias()`）で登録された旧名も一緒に扱われるので、二箇所で外す必要はありません。

コアの挙動を置き換えるには、`Hooks::EARLY` に自分の実装を登録し、コアのコールバックを `remove()` します。コアのコールバックの出自は `core` と表示され、`php bin/nomen hooks` で各イベントに誰がいるか確認できます。

優先度の定数：`Hooks::EARLY`（5）、`Hooks::DEFAULT_PRIORITY`（10）、`Hooks::LATE`（20）。数字のままでも書けます。

## コールバック内でコンテキストを判定する

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`：現在のリクエスト内での発火回数（中断された回も含みます）。
- `Hooks::doing($event)`：今このイベントのコールバックスタック内にいるかどうか（入れ子発火のときに役立ちます）。
- `Hooks::current()`：現在実行中のイベント名。コールバックの外では `null` を返します。

## all：すべてのイベントを監視するフック

トラブルシューティング、計測、統計のときにイベントごとに登録する必要はありません：

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

すべてのイベントの発生前に呼び出され、イベント名と引数の配列を受け取ります。**戻り値は常に無視され**、中断もできません——値を変更したいなら個別のイベントに登録してください。 `all` 自身が再び `all` を発火することはなく、再帰は起きません。

## filter の書き方

最初の引数が現在の値、以降の引数がコンテキストです：

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

`null` を返すと変更しないことを意味します。「他人に先に変更させて、自分は最後に仕上げたい」場合は `priority` を大きめにします。

**`filter` の戻り値はそのまま使用されます**。`meta.tags` や `layout.head` のようなフックに文字列を入れるときは、中のユーザー入力は 自分でエスケープしなければなりません：`htmlspecialchars()`。

## よく使うフック

### `auth.notice` / `homepage.sections`：ページに何かを差し込む

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` はログインページと登録ページのヘッダー下部に表示され、PHP と Vue の両方のレンダリングで有効です。「お知らせを掲示する」のに最も手軽な場所です。 `homepage.sections` は配列で、HTML 断片の配列を返すとデフォルトのホームページ本文に追加されます。

### `nav.items`：ナビゲーションにリンクを追加する

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

PHP レイアウトと Vue シェルがこの結果を共有するので、一度追加すれば両方に反映されます。`href` はサイト内アドレスか完全な絶対 URL でなければなりません。

### `user.registered` / `user.login.succeeded`：自分用の記録を残す

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

`run` のコールバックは**戻り値なし**なら `null` を返したことになります。`return true;` 以外の式は書かないでください。

### `meta.tags`：meta タグを追加する

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

`og:` で始まるものは `property` として出力され、それ以外は `name` として出力されます。値は一度エスケープされます。

### `oauth.authorize.quick`：確認ページをスキップする

これは製品ポリシーのフックで、受け取る最初の引数は `null` です：

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

返した文字列は `spicallogin` パラメータとして連携先に送られるので、そこにユーザー情報を入れないでください。判定ロジックは自分で明確に書く必要があり、 デフォルトで `null` を返すのが最も安全です。

すでに認可済みのアプリは直接リダイレクトされます（ユーザーが以前に同意をクリックした場合）。まだ認可されていないアプリは、まず中間ページ（チェックマークのアニメーション）を表示してから自動送信します。 中間ページには `spicallogin` が付かないので、連携先がもう一度プロンプトを表示することはありません。

### `oauth.authorize.quick.settings`：中間ページの設定入口

中間ページには「設定ですぐにクイックログインをオフにできます」という文言があり、このフックはリンクの行き先を決めます：

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

`oauth.authorize.quick` がクイックログインを許可し、かつ中間ページをレンダリングするときだけ発火します。コアはどのプラグインの設定ページのアドレスもハードコードしません。

### `oauth.scopes`：プラグインが自分の scope を追加する

「scope =\> 認可ページの説明」の完全なテーブルを返します。コアは `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys` を内蔵しており、プラグインは自分のエントリを追加するだけです。認可ページ、アプリ登録、OIDC ディスカバリ文書のすべてがそれを読み取ります：

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

scope は「取得できるかどうか」だけを担当し、データは `userinfo.claims`（`/api/userinfo`）か `oidc.claims`（id\_token）で自分で追加する必要があります。 アプリ側も登録時にこの scope にチェックを入れる必要があります。そうしないと、認可リクエスト内の scope は破棄されます。

## ログイン / 登録のリスク制御：`auth.login.pre` / `auth.register.pre`

この二つは「遮る」ためのフックで、配列を返します：

| キー | 説明 |
| --- | --- |
| `decision` | `allow`（許可）、`block`（拒否）、`challenge`（人間による検証を要求）、`degraded`（依存するサービスが利用不可） |
| `message` | ユーザーに表示する完成済みの文言。空のままにするとコアが内蔵のフォールバック文言を使います |
| `payload` | AJAX 失敗レスポンスにのみ含まれ、フロントエンドが自分で処理します（例：proof-of-work のトリガー） |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` はパスワード、メール検証コード、サードパーティログインをカバーします；`auth.register.pre` はコアの登録ページとサードパーティによる初回アカウント作成をカバーします。 `context` には `identifier`、`accounts`（`id` / `username` / `email` のみ）、`ip`、`user_agent` が渡され、 **パスワードはありません**。`challenge` を返すと、このクライアントの次の試行で画像 CAPTCHA が要求されます。

リスク制御サービス自体が利用できないときは、戦略を明確に選ぶ必要があります：`allow`（許可）か `degraded`（拒否してサービス利用不可と表示）を返します。 例外をフックの外に漏らさないでください——全員のログインが 500 になってしまいます。

失敗回数を記録したりリスク制御の結果を報告したりするには `auth.login.failed`（`message, userId, context`）を使います。ログイン成功には `user.login.succeeded`、登録成功には `user.registered` を使います。

`auth.page`（`page, context`）はログイン / 登録 / 一時キーのページをレンダリングする前に発火し、デバイス cookie の設置やチャレンジ状態の事前設定に向いています。 これらのページが実際にレンダリングされるときだけ実行され、すべてのリクエストで実行されるわけではありません。

## パスワード / 復旧フローの遮断：`user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

この三つのフックはログインのリスク制御と同じ決定の形を使いますが、**`challenge` はありません**——パスワードと復旧のフローには人間による検証の入口がありません。 `decision` は `allow`（許可）、`block`（この操作を中止）、`degraded`（依存するサービスが利用不可）のいずれかだけです。 `message` は完成済みの文言で、`payload` は AJAX 失敗レスポンスにのみ含まれます。

`user.password.change.pre` はパスワードが新しいハッシュとして書き込まれる前に発火し、四つの入口をカバーします。`context.source` で区別します： `settings`（設定ページでのパスワード変更）、`recovery`（復旧フローでのパスワード変更）、`email_code`（メール検証コードでのリセット）、 `admin`（管理者によるリセット。さらに `admin_id` / `admin_username` が渡されます）。 `context.new_password` は**平文の新しいパスワード**で、弱いパスワードや流出リストとの照合に向いています。プラグインはこれをログに書かないよう注意してください。 長さ、パスワード確認、旧パスワードの検証はすべてその前にコアが実行済みで、プラグインが遮るのは「検証は通るがポリシーが許可しない」ケースです。

`recovery.submit.pre` は復旧申立がデータベースに書き込まれ、通知が送られる前に発火します。`context` には `user_id`、`username`、 `account_email`、`contact_email`、`description`、`birth_match` / `gender_match`、 `attachments`、`ip`、`user_agent` があります。遮られると申立ページに戻り、入力済みの内容は保持され、チケットは作成されません。

`recovery.review.pre` は管理者が復旧リンクを承認 / 拒否 / 再送する前に発火します。`context.action` は `approve` / `reject` / `resend` で、さらに `request`（チケットの行）、`user`（アカウントの行）、 `admin_id`、`admin_username`、`note` が渡されます。「高リスクのチケットは二人での再確認が必須」といったサイトポリシーに適しています。

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## 人間による検証：`auth.human_check`

サイトがコアの算数 CAPTCHA を PoW やサードパーティのチャレンジといった方式で置き換えたい場合は、この filter を使います：

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`：今回 CAPTCHA が必要かどうか。`false` のときページは入力欄を表示しません。
- `verified`：プラグインがすでに人間による検証を完了しているかどうか。`true` のときコアは CAPTCHA を検証しません。
- `context.page` は `login` / `register`、`context.stage` は `render`（ページのレンダリング）/ `verify`（送信時）です。
- デフォルト値はコアの元の挙動です：ログインは IP の頻度で決まり、登録は常に要求されます。配列以外を返したり例外が起きたりした場合はデフォルト値として扱われます。

## SEO とレスポンスヘッダー

### `meta.robots`：noindex を制御する

ディレクティブの配列を返します。管理画面のレイアウトはデフォルトですでに `noindex, nofollow` です。他のページはパスに応じて決められます：

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

ディレクティブは `<meta name="robots" content="noindex, nofollow">` に組み立てられます。空の配列はこの行を出力しないことを意味します。 `meta.tags` でも `robots` を変更できますが、`meta.robots` の方が明確なので、パスで判断するときはそちらを優先してください。

### `http.headers`：CSP、HSTS などのレスポンスヘッダー

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` は `view` / `json` / `redirect` です。値の配列は同名のヘッダーを複数送信します。ヘッダー名と値の中の改行は除去されます。

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html`（`html, layout`）：ページ全体の HTML を出力する前。解析スクリプトの注入やリンクの一括変更に適しています。
- `robots.txt`（`body`）：完全な本文を返します。`Disallow` を追加できます。
- `sitemap.xml`（`xml`）：完全な XML を返します。

## リクエストのライフサイクル

これらのフックは特定の機能に関わらず、**リクエスト自体**の接続口を提供します：

| フック | タイプ | 引数 | 用途 |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | ルーティングのマッチ前。`false` を返すとレスポンスをすでに出力したことを意味し、マッチしません |
| `route.not_found` | run | `method, path` | ルートが一つも一致せず、統一 404 になる前。`false` を返すと自分で処理したことを意味します |
| `api.request` | filter | `params` | `/nomen-api` のパラメータをマージした後、検証の前。パラメータを変更できます |
| `api.response` | filter | `data` | `/nomen-api` の通常レスポンスをエンコードする前 |

`request.before` はメンテナンスページ、IP ブロック、サイト全体のリダイレクトに適しています；`route.not_found` はカスタム固定リンクや旧アドレスのリダイレクトに適しています。 両方で `false` を返すときは**自分でレスポンスを送信しなければなりません**（`Response::redirect()` / `Response::view()` / `echo` のどれでも構いません）。 そうしないと訪問者に空白の 200 が表示されます。

## アカウント変更の通知

`user.password.changed`（`userId, source`）、`user.email.changed`（`userId, oldEmail, newEmail`）、 `user.profile.changed`（`userId, profile, before`）、`user.avatar.changed`（`userId, oldAvatar, newAvatar`）、 `user.deleted`（`userId, username, email`）は、それぞれ対応する操作の成功後に発火します。`source` は `settings` / `recovery` / `email_code` で、パスワード変更の発生元を区別したいときに使います。アバターのフックが渡すのはファイル名で、`/assets/avatars/` プレフィックスは付きません。 これらのフックはデータベース書き込みの後に実行され、アカウント削除のものは削除の前に実行されます。

## プラグイン自身のフック

プラグインは自分自身のフックを開設して、他のプラグインが接続できるようにすることもできます。まず `plugin.json` で宣言します：

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

値が文字列なら説明文になります。オブジェクトを書くと `type`（`run` / `filter`）、`args`、`since` を付けられます。

ルール：

- フック名はプラグインの slug にドットを付けた形で始まる必要があります（`bookmarks.`）。コアは不適合な名前をログに記録してスキップします。
- 宣言はあくまで登録で、実際の発火は `Hooks::run()` / `Hooks::filter()` を呼び出します：

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- `boot` の中でコードで登録することもでき、効果は同じです：

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- 他のプラグインは普通のフックと同じように購読し、マニフェストの `hooks` に書くか `boot` に書くかはどちらでも構いません。
- `php bin/nomen hooks` はコアのフックカタログ（タイプ、引数）、**実行時**のリスナー、プラグインが宣言したフック、非推奨のものを列挙します；`php bin/nomen hooks bookmarks.saved` で単一フックのタイプ、引数、リスナーを確認できます。 コアのカタログは `src/HookCatalog.php` が提供し、docgen は `hooks.json` から生成し、CI が古くなっていないか検査します。

### リネームと非推奨化：`Hooks::alias()`

フック名を変更するとき、古い名前を直接削除しないでください——古いプラグインが静かに動作しなくなります。エイリアスを一つ追加します：

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

両方向で有効です：新しい名前で発火すると古いリスナーも実行され、古い名前で発火すると新しいリスナーも実行されます。初めて古い名前が使われると `error_log` に非推奨の警告が書き込まれます。**引数は互換性を保たなければなりません**。エイリアスは名前を変えるだけで、引数の順序と意味は変えません。

## すべてのフック

ドメインごとにグループ化された完全な一覧（タイプ、引数、タイミング、発火元ファイル）は [フックのリファレンス](../hooks/index.nomen) にあります。それは生成物で、 コードからフックが削除されたのにドキュメントが追従していないと CI がエラーを報告します。

## デバッグ

まずプラグインが読み込まれていることを確認します：

```bash
php bin/nomen plugins list
```

次にフックが登録されているか確認します。一番早い方法は、自分のコールバックの先頭行に一時的に次のように書くことです：

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` はサーバーのエラーログに書き込まれ、ページには表示されません。デバッグが終わったら削除するのを忘れないでください。

フックが Vue でレンダリングされたページで効かない場合は、まずどのレンダリング経路かを区別します：`auth.notice` は両方の経路を通ります。 `admin.*` の一群は `/api/admin/*` が返すデータにしか影響せず、ページのキャッシュやフロントエンドの状態が効いていないように見えることがあります。
