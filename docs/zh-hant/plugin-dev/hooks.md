<h1>鉤子</h1>

鉤子是核心主動開的口子，分兩種：`run` 是「事情發生了，通知一下」，`filter` 是「這個值你還能改」。

**密碼驗證、兩步驗證、復原審核這些「能不能過」仍由核心決定**，外掛不能替使用者免驗證通過。 需要依 IP、裝置、風險分決定「這次登入要不要先攔一下」時，用 `auth.login.pre` / `auth.register.pre`： 它們只能放行、拒絕或要求補一次人機驗證，拿不到密碼，也不能繞過第二因素。

## 兩種語意

|  | 回呼能拿到 | 回呼返回 | 誰受影響 |
| --- | --- | --- | --- |
| `run` | 事件參數 | `null` / `true` 繼續，`false` 中斷 | 只影響後面的回呼 |
| `filter` | 目前值 + 上下文參數 | `null` 不改，其他值替換 | 核心拿到的結果 |

`run` 的回呼**只能回傳 `null`、`true` 或 `false`**。回傳陣列、字串這類別的值會拋出 `UnexpectedValueException`，整個請求 500——這是最容易踩的坑，`return $this->log(...)` 這種寫法就是錯的。

`run` 的事件預設可以中斷（第一個回傳 `false` 的回呼會停掉後面的所有回呼）。宣告成 `abortable: false` 的事件裡 回傳 `false` 會直接拋出 `RuntimeException`。

## 在清單裡登記

三種寫法，優先級預設 10，數字越小越先跑：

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

也可以寫在程式碼裡（`boot` 裡）：

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

清單裡能表達的就不用寫程式碼：程式碼裡的註冊更難發現，排查時得翻兩處。

## 摘掉、替換別人的回呼

外掛之間不用改對方程式碼，誰後載入誰就能把對方掛的東西摘掉：

```php
use Nomen\Src\Hooks;

// 按回調摘，不管當時用的什麼優先級
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某個優先級上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整個事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` 會回傳是否真的摘到了。別名（`Hooks::alias()`）註冊的舊名字會一起算，不用兩處都摘。

替換核心行為就是在 `Hooks::EARLY` 上掛自己的實作，再 `remove()` 掉核心那個回呼。核心回呼的來源標成 `core`，`php bin/nomen hooks` 能看到每個事件上有誰。

優先級常數：`Hooks::EARLY`（5）、`Hooks::DEFAULT_PRIORITY`（10）、`Hooks::LATE`（20）。數字照樣能寫。

## 回呼裡判斷上下文

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己觸發的，別再嵌套一遍
    }

    // 這個事件在這次請求裏第幾次跑；做「只處理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`：目前請求裡的觸發次數，含被中斷的那次。
- `Hooks::doing($event)`：是不是正在這個事件的回呼堆疊裡（巢狀觸發時有用）。
- `Hooks::current()`：目前執行的事件名稱，不在回呼裡時回傳 `null`。

## all：一個看所有事件的鉤子

除錯、埋點、統計時不用挨個事件掛：

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

它在每個事件觸發前呼叫，拿到事件名稱和參數陣列。**回傳值一律忽略**，也不能中斷——想改值還是掛具體事件。 `all` 本身不會再觸發 `all`，不會遞迴。

## filter 的寫法

第一個參數是目前值，後面的參數是上下文：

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

回傳 `null` 表示不改。想「讓別人先改、我最後收尾」就把 `priority` 寫大一點。

**`filter` 的回傳值會被原樣使用**，所以往 `meta.tags`、`layout.head` 這類鉤子裡塞字串時，裡面的使用者輸入 必須自己跳脫：`htmlspecialchars()`。

## 常用的幾個

### `auth.notice` / `homepage.sections`：往頁面裡塞東西

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 別人已經寫了，不覆蓋
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` 在登入頁和註冊頁的頁首下方，PHP 和 Vue 兩條渲染都生效，是「掛一條公告」最省事的位置。 `homepage.sections` 是陣列，回傳 HTML 片段陣列，會附加到預設首頁內文。

### `nav.items`：往導覽裡加連結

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

PHP 佈局和 Vue 外殼共用這份結果，加一次兩邊都有。`href` 必須是站內地址或完整的絕對地址。

### `user.registered` / `user.login.succeeded`：記自己的一份

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用戶 {$userId}");
}
```

`run` 的回呼**沒有回傳值**就是回傳 `null`，別寫 `return true;` 以外的表達式。

### `meta.tags`：加 meta 標籤

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

`og:` 開頭的按 `property` 輸出，其餘按 `name`。值會被跳脫一次。

### `oauth.authorize.quick`：跳過確認頁

這是產品策略鉤子，拿到的第一個參數是 `null`：

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方應用，走普通確認流程
    }

    return 'example-quick-login';          // 非空 = 免確認，回調地址會帶 spicallogin=<這個值>
}
```

回傳的字串會被當成 `spicallogin` 參數發給串接方，所以別在裡面放使用者資訊。判定邏輯必須自己寫清楚， 預設回傳 `null` 是最安全的。

已經授權過的應用會直接重新導向（使用者之前點過同意）；還沒授權過的會先顯示中間頁（打勾動畫）再自動提交， 中間頁不會帶 `spicallogin`，免得串接方再彈一次提示。

### `oauth.authorize.quick.settings`：中間頁的設定入口

中間頁上有一句「可以隨時在設定裡關掉快速登入」，這個鉤子決定連結指向哪裡：

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站內路徑；空串 = 不顯示鏈接
}
```

只有 `oauth.authorize.quick` 批了快速登入、並且要渲染中間頁時才會觸發。核心裡不寫死任何外掛的設定頁地址。

### `oauth.scopes`：外掛補自己的 scope

回傳完整的「scope =\> 授權頁描述」表。核心內建 `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`，外掛加自己的條目即可；授權頁、應用登記和 OIDC 探索文件會一起讀到：

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

scope 只負責「能不能拿到」，資料要在 `userinfo.claims`（`/api/userinfo`）或 `oidc.claims`（id\_token）裡自己加。 應用側還要在登記時勾選這個 scope，否則授權請求裡的它會被丟掉。

## 登入 / 註冊風控：`auth.login.pre` / `auth.register.pre`

這兩個是「攔一下」的鉤子，回傳一個陣列：

| 鍵 | 說明 |
| --- | --- |
| `decision` | `allow`（放行）、`block`（拒絕）、`challenge`（要求人機驗證）、`degraded`（依賴的服務不可用） |
| `message` | 顯示給使用者的成品文案；留空時核心用內建的備用文案 |
| `payload` | 只併入 AJAX 失敗回應，給前端自己處理（例如觸發工作量證明） |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密碼登錄，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登錄嘗試被拒絕，請稍後再試',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` 涵蓋密碼、信箱驗證碼和第三方登入；`auth.register.pre` 涵蓋核心註冊頁和第三方首次建號。 `context` 裡給的是 `identifier`、`accounts`（只有 `id` / `username` / `email`）、`ip`、`user_agent`， **沒有密碼**。回傳 `challenge` 會讓這台客戶端下一次嘗試要求圖片驗證碼。

風控服務自己不可用時要明確選一種策略：回傳 `allow`（放行）或 `degraded`（拒絕並提示服務不可用）。 別讓異常冒到鉤子外面——那會把所有人的登入打成 500。

要記錄失敗次數、回報風控結果，用 `auth.login.failed`（`message, userId, context`）。登入成功用 `user.login.succeeded`，註冊成功用 `user.registered`。

`auth.page`（`page, context`）在登入 / 註冊 / 臨時金鑰頁渲染前觸發，適合放裝置 cookie、預置挑戰狀態。 它只在這些頁面被真正渲染時跑，不是每個請求都跑。

## 密碼 / 復原流程的攔截：`user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

這三個鉤子跟登入風控用同一套決策形狀，但**沒有 `challenge`**——密碼和復原流程沒有人機驗證入口。 `decision` 只能是 `allow`（放行）、`block`（中止這次操作）、`degraded`（依賴的服務不可用）， `message` 是成品文案，`payload` 只併入 AJAX 失敗回應。

`user.password.change.pre` 在密碼寫入新雜湊之前觸發，涵蓋四個入口，看 `context.source` 區分： `settings`（設定頁改密）、`recovery`（復原流程改密）、`email_code`（信箱驗證碼重設）、 `admin`（管理員重設，另外給 `admin_id` / `admin_username`）。 `context.new_password` 是**明文新密碼**，適合做弱密碼 / 外洩庫比對；外掛自己注意別把它寫進日誌。 核心的長度、確認密碼、舊密碼驗證都在這之前跑完，外掛攔的是「驗證通過但策略不允許」的情況。

`recovery.submit.pre` 在復原申訴寫入資料庫、發通知之前觸發，`context` 有 `user_id`、`username`、 `account_email`、`contact_email`、`description`、`birth_match` / `gender_match`、 `attachments`、`ip`、`user_agent`。攔下來會回到申訴頁並保留已填內容，不產生工單。

`recovery.review.pre` 在管理員通過 / 拒絕 / 重發復原連結之前觸發，`context.action` 是 `approve` / `reject` / `resend`，另外給 `request`（工單列）、`user`（帳號列）、 `admin_id`、`admin_username`、`note`。適合做「高風險工單必須雙人複核」這類站台策略。

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理員重置不走普通用戶的密碼策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '這個密碼出現在泄露庫裏，換一個',
    ];
}
```

## 人機驗證：`auth.human_check`

如果站台想用 PoW、第三方挑戰這類方案替代核心的算術驗證碼，用這個 filter：

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不顯示驗證碼
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已經通過，跳過驗證碼
    }

    return $check;
}
```

- `required`：這次要不要驗證碼；`false` 時頁面不顯示輸入框。
- `verified`：外掛已經完成人機驗證；`true` 時核心不再驗證驗證碼。
- `context.page` 是 `login` / `register`，`context.stage` 是 `render`（渲染頁面）/ `verify`（提交時）。
- 預設值是核心原來的行為：登入依 IP 頻率決定，註冊始終要求。回傳非陣列或異常都按預設值處理。

## SEO 與標頭

### `meta.robots`：控制 noindex

回傳指令陣列。後台佈局預設已經是 `noindex, nofollow`；其他頁面可按路徑決定：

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

指令會拼成 `<meta name="robots" content="noindex, nofollow">`，空陣列表示不輸出這一條。 `meta.tags` 也能改 `robots`，但 `meta.robots` 更明確，依路徑判斷時優先用它。

### `http.headers`：CSP、HSTS 這類回應標頭

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` 是 `view` / `json` / `redirect`。值的陣列會發成多條同名標頭；標頭名稱和值裡的換行會被清掉。

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html`（`html, layout`）：整頁 HTML 輸出前，適合注入分析腳本、統一改連結。
- `robots.txt`（`body`）：回傳完整內文，可以追加 `Disallow`。
- `sitemap.xml`（`xml`）：回傳完整 XML。

## 請求生命週期

這幾個鉤子不管具體功能，給的是**請求本身**的接縫：

| 鉤子 | 類型 | 參數 | 用法 |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | 路由匹配之前；回傳 `false` 表示你已經輸出回應，不再匹配 |
| `route.not_found` | run | `method, path` | 沒有路由命中、統一 404 之前；回傳 `false` 表示你處理了 |
| `api.request` | filter | `params` | `/nomen-api` 參數合併之後、驗證之前；可改參數 |
| `api.response` | filter | `data` | `/nomen-api` 正常回應編碼之前 |

`request.before` 適合維護頁面、IP 攔截、全站跳轉；`route.not_found` 適合自訂固定連結、舊地址跳轉。 兩者回傳 `false` 時**必須自己把回應發出去**（`Response::redirect()` / `Response::view()` / `echo` 都行）， 否則訪客會看到一個空白 200。

## 帳號變更通知

`user.password.changed`（`userId, source`）、`user.email.changed`（`userId, oldEmail, newEmail`）、 `user.profile.changed`（`userId, profile, before`）、`user.avatar.changed`（`userId, oldAvatar, newAvatar`）、 `user.deleted`（`userId, username, email`）在對應動作成功後觸發。`source` 是 `settings` / `recovery` / `email_code`，需要區分改密來源時用它。頭像鉤子給的是檔名，不帶 `/assets/avatars/` 前綴。 這些鉤子跑在資料庫寫入之後，刪帳號的在刪除之前。

## 外掛自己的鉤子

外掛也可以開自己的鉤子，讓別的外掛接。先在 `plugin.json` 裡宣告：

```json
{
    "provides": {
        "bookmarks.saved": "書籤保存之後",
        "bookmarks.page.rendered": {
            "description": "書籤頁正文渲染完之後",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

值寫字串就是一句說明；寫物件可以帶上 `type`（`run` / `filter`）、`args`、`since`。

規則：

- 鉤子名必須以外掛 slug 加點開頭（`bookmarks.`），核心會給不合規的名字記一條日誌並跳過。
- 宣告只是登記，真正觸發還是呼叫 `Hooks::run()` / `Hooks::filter()`：

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- 也可以在 `boot` 裡用程式碼登記，效果一樣：

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '書籤保存之後',
]);
```

- 別的外掛按普通鉤子訂閱，寫在清單 `hooks` 裡或 `boot` 裡都行。
- `php bin/nomen hooks` 會列出核心鉤子目錄（類型、參數）、**執行時**的監聽者、外掛宣告了哪些鉤子、 哪些已棄用；`php bin/nomen hooks bookmarks.saved` 看單個鉤子的類型、參數和監聽者。 核心目錄由 `src/HookCatalog.php` 提供，docgen 從 `hooks.json` 產生，CI 會檢查它是否過期。

### 改名與棄用：`Hooks::alias()`

鉤子名要改時，別直接把舊名字刪掉——老外掛會靜默失效。加一條別名：

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

兩個方向都生效：觸發新名字時舊監聽者照跑，觸發舊名字時新監聽者也照跑，第一次用到舊名字會往 `error_log` 寫一條棄用提示。**參數必須保持相容**，別名只換名字，不換參數順序和含義。

## 全部鉤子

依領域分組的完整清單（類型、參數、時機、觸發檔案）在 [鉤子參考](../hooks/index.nomen)。那份是產生的， 程式碼裡刪了鉤子而文件沒跟上時 CI 會報錯。

## 除錯

先確認外掛載入了：

```bash
php bin/nomen plugins list
```

再看鉤子有沒有登記上。最快的辦法是臨時在自己回呼的第一行寫：

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` 寫進伺服器錯誤日誌，不會出現在頁面上。除錯完記得刪掉。

如果鉤子在 Vue 渲染的頁面上沒生效，先分清是哪條渲染路徑：`auth.notice` 兩條路徑都走， `admin.*` 那批只影響 `/api/admin/*` 回傳的資料，頁面上的快取或前端狀態可能讓你看成沒生效。
