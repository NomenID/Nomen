<h1>Hook</h1>

Hook là những điểm nối do phần lõi chủ động mở ra, gồm hai loại: `run` là «sự việc đã xảy ra, thông báo một tiếng», còn `filter` là «giá trị này bạn vẫn có thể sửa».

**Các «được hay không được» — kiểm tra mật khẩu, xác thực hai yếu tố, xét duyệt khôi phục — vẫn do phần lõi quyết định**, plugin không thể cho người dùng vượt qua xác thực. Khi cần quyết định theo IP, thiết bị, mức rủi ro xem «lần đăng nhập này có nên chặn lại trước không», hãy dùng `auth.login.pre` / `auth.register.pre`: chúng chỉ có thể cho phép, từ chối hoặc yêu cầu thêm một lần captcha; không lấy được mật khẩu, cũng không thể bỏ qua yếu tố thứ hai.

## Hai ngữ nghĩa

|  | Callback nhận được gì | Callback trả về gì | Ai bị ảnh hưởng |
| --- | --- | --- | --- |
| `run` | Tham số sự kiện | `null` / `true` — tiếp tục, `false` — dừng lại | Chỉ ảnh hưởng các callback phía sau |
| `filter` | Giá trị hiện tại + tham số bối cảnh | `null` — không đổi, giá trị khác thay thế | Kết quả mà phần lõi nhận được |

Callback của `run` **chỉ được trả về `null`, `true` hoặc `false`**. Trả về giá trị khác — mảng, chuỗi… — sẽ ném `UnexpectedValueException` và cả yêu cầu bị lỗi 500; đây là cái bẫy dễ dính nhất, cách viết như `return $this->log(...)` là sai.

Sự kiện của `run` mặc định có thể dừng giữa chừng (callback đầu tiên trả về `false` sẽ chặn tất cả callback phía sau). Trong sự kiện khai báo `abortable: false`, trả về `false` sẽ ném thẳng `RuntimeException`.

## Khai báo trong manifest

Ba cách viết; ưu tiên mặc định là 10, số càng nhỏ chạy càng trước:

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

Cũng có thể khai báo trong mã (trong `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

Những gì manifest thể hiện được thì không cần viết mã: khai báo trong mã khó phát hiện hơn, lúc gỡ lỗi phải xem hai chỗ.

## Gỡ bỏ, thay thế callback của plugin khác

Giữa các plugin không cần sửa mã của nhau: plugin nạp sau có thể gỡ bỏ thứ plugin kia đã treo vào:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` trả về việc có thực sự gỡ được không. Các tên cũ đăng ký qua bí danh (`Hooks::alias()`) được tính chung, không cần gỡ ở cả hai chỗ.

Thay thế hành vi của phần lõi nghĩa là treo bản triển khai của mình vào `Hooks::EARLY` rồi gỡ bằng `remove()` callback của phần lõi. Nguồn của callback phần lõi được đánh dấu `core`; `php bin/nomen hooks` cho thấy mỗi sự kiện có những ai.

Hằng số ưu tiên: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). Số vẫn viết được.

## Xác định bối cảnh trong callback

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

- `Hooks::did($event)`: số lần kích hoạt trong yêu cầu hiện tại, kể cả lần bị dừng.
- `Hooks::doing($event)`: có đang trong ngăn xếp callback của sự kiện này không (hữu ích khi kích hoạt lồng nhau).
- `Hooks::current()`: tên sự kiện đang thực thi; ngoài callback trả về `null`.

## all: hook xem tất cả sự kiện

Khi gỡ lỗi, theo dõi, thống kê thì không cần treo từng sự kiện một:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Nó được gọi trước mỗi sự kiện kích hoạt, nhận tên sự kiện và mảng tham số. **Giá trị trả về luôn bị bỏ qua**, cũng không dừng được — muốn đổi giá trị thì vẫn phải treo vào sự kiện cụ thể. Bản thân `all` không kích hoạt lại `all`, không bị đệ quy.

## Cách viết filter

Tham số đầu tiên là giá trị hiện tại, các tham số sau là bối cảnh:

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

Trả về `null` nghĩa là không sửa. Muốn «để người khác sửa trước, mình chốt cuối» thì viết `priority` lớn hơn một chút.

**Giá trị trả về của `filter` được dùng nguyên xi**, nên khi nhét chuỗi vào các hook như `meta.tags`, `layout.head`, dữ liệu người dùng bên trong phải tự escape: `htmlspecialchars()`.

## Một vài hook hay dùng

### `auth.notice` / `homepage.sections`: nhét nội dung vào trang

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` nằm dưới phần đầu của trang đăng nhập và đăng ký, hiệu lực trên cả hai đường render PHP và Vue; là chỗ tiện nhất để «treo một thông báo». `homepage.sections` là mảng: trả về mảng các đoạn HTML, sẽ được nối thêm vào nội dung trang chủ mặc định.

### `nav.items`: thêm liên kết vào điều hướng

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

Bố cục PHP và khung Vue dùng chung kết quả này, thêm một lần là có ở cả hai. `href` phải là địa chỉ nội bộ của trang hoặc địa chỉ tuyệt đối đầy đủ.

### `user.registered` / `user.login.succeeded`: ghi lại một bản riêng

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

Callback `run` **không có giá trị trả về** tức là trả về `null`; đừng viết biểu thức nào ngoài `return true;`.

### `meta.tags`: thêm thẻ meta

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Các khóa bắt đầu bằng `og:` được xuất theo `property`, còn lại theo `name`. Giá trị sẽ được escape một lần.

### `oauth.authorize.quick`: bỏ qua trang xác nhận

Đây là hook chính sách sản phẩm; tham số đầu tiên nhận được là `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

Chuỗi trả về sẽ được gửi cho bên tích hợp như tham số `spicallogin`, nên đừng đưa thông tin người dùng vào đó. Logic quyết định phải tự viết rõ ràng; mặc định trả về `null` là an toàn nhất.

Ứng dụng đã được ủy quyền sẽ chuyển hướng thẳng (người dùng từng bấm đồng ý); ứng dụng chưa ủy quyền sẽ hiện trang trung gian (hiệu ứng đánh dấu) rồi tự động gửi. Trang trung gian không kèm `spicallogin`, để bên tích hợp khỏi hiện thêm một lần nhắc.

### `oauth.authorize.quick.settings`: lối vào cài đặt từ trang trung gian

Trên trang trung gian có câu «có thể tắt đăng nhập nhanh bất cứ lúc nào trong cài đặt»; hook này quyết định liên kết trỏ đến đâu:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Chỉ kích hoạt khi `oauth.authorize.quick` đã duyệt đăng nhập nhanh và cần render trang trung gian. Phần lõi không cứng hóa địa chỉ trang cài đặt của bất kỳ plugin nào.

### `oauth.scopes`: plugin bổ sung scope riêng

Trả về bảng đầy đủ «scope =\> mô tả trên trang ủy quyền». Phần lõi có sẵn `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`; plugin chỉ cần thêm mục của mình — trang ủy quyền, đăng ký ứng dụng và tài liệu discovery OIDC đều đọc chung bảng này:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

Scope chỉ lo «có lấy được hay không»; dữ liệu phải tự thêm vào `userinfo.claims` (`/api/userinfo`) hoặc `oidc.claims` (id\_token). Phía ứng dụng còn phải tích chọn scope này lúc đăng ký, nếu không nó sẽ bị vứt đi trong yêu cầu ủy quyền.

## Kiểm soát rủi ro đăng nhập / đăng ký: `auth.login.pre` / `auth.register.pre`

Đây là các hook «chặn lại một nhịp», trả về một mảng:

| Khóa | Ý nghĩa |
| --- | --- |
| `decision` | `allow` (cho phép), `block` (từ chối), `challenge` (yêu cầu captcha), `degraded` (dịch vụ phụ thuộc không khả dụng) |
| `message` | Thông báo hoàn chỉnh hiển thị cho người dùng; để trống thì phần lõi dùng văn bản dự phòng có sẵn |
| `payload` | Chỉ gộp vào phản hồi AJAX thất bại, cho frontend tự xử lý (ví dụ kích hoạt proof-of-work) |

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

`auth.login.pre` bao phủ đăng nhập bằng mật khẩu, mã email và đăng nhập bên thứ ba; `auth.register.pre` bao phủ trang đăng ký của phần lõi và lần tạo tài khoản đầu tiên qua bên thứ ba. `context` cung cấp `identifier`, `accounts` (chỉ `id` / `username` / `email`), `ip`, `user_agent` — **không có mật khẩu**. Trả về `challenge` sẽ buộc client này lần thử tiếp theo phải nhập captcha hình ảnh.

Khi bản thân dịch vụ kiểm soát rủi ro không khả dụng, phải chọn rõ một chiến lược: trả về `allow` (cho phép) hoặc `degraded` (từ chối và báo dịch vụ không khả dụng). Đừng để ngoại lệ tràn ra ngoài hook — nó sẽ đánh sập đăng nhập của tất cả mọi người thành 500.

Muốn ghi số lần thất bại, báo cáo kết quả kiểm soát rủi ro thì dùng `auth.login.failed` (`message, userId, context`). Đăng nhập thành công dùng `user.login.succeeded`, đăng ký thành công dùng `user.registered`.

`auth.page` (`page, context`) kích hoạt trước khi render trang đăng nhập / đăng ký / khóa tạm thời — thích hợp để đặt cookie thiết bị, chuẩn bị sẵn trạng thái thử thách. Nó chỉ chạy khi các trang này thực sự được render, không phải mỗi yêu cầu.

## Chặn trong quy trình mật khẩu / khôi phục: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Ba hook này dùng cùng một hình dạng quyết định với kiểm soát rủi ro đăng nhập, nhưng **không có `challenge`** — quy trình mật khẩu và khôi phục không có cửa captcha. `decision` chỉ có thể là `allow` (cho phép), `block` (dừng thao tác này), `degraded` (dịch vụ phụ thuộc không khả dụng); `message` là thông báo hoàn chỉnh, `payload` chỉ gộp vào phản hồi AJAX thất bại.

`user.password.change.pre` kích hoạt trước khi ghi hash mới của mật khẩu, bao phủ bốn lối vào, phân biệt qua `context.source`: `settings` (đổi mật khẩu ở trang cài đặt), `recovery` (đổi mật khẩu trong quy trình khôi phục), `email_code` (đặt lại bằng mã email), `admin` (quản trị viên đặt lại; ngoài ra còn cho `admin_id` / `admin_username`). `context.new_password` là **mật khẩu mới dạng văn bản thuần**, tiện để so mật khẩu yếu / đối chiếu cơ sở dữ liệu rò rỉ; plugin phải tự chú ý đừng ghi nó vào log. Phần lõi đã chạy xong các kiểm tra độ dài, xác nhận mật khẩu và mật khẩu cũ; plugin chặn trường hợp «kiểm tra đạt nhưng chính sách không cho phép».

`recovery.submit.pre` kích hoạt trước khi ghi đơn khôi phục vào cơ sở dữ liệu và gửi thông báo; `context` có `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip`, `user_agent`. Bị chặn sẽ quay lại trang đơn và giữ nguyên nội dung đã điền, không tạo phiếu.

`recovery.review.pre` kích hoạt trước khi quản trị viên duyệt / từ chối / gửi lại liên kết khôi phục; `context.action` là `approve` / `reject` / `resend`; ngoài ra còn cho `request` (dòng phiếu), `user` (dòng tài khoản), `admin_id`, `admin_username`, `note`. Thích hợp cho các chính sách trang như «phiếu rủi ro cao phải hai người xét duyệt».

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

## Captcha: `auth.human_check`

Nếu trang muốn thay captcha số học của phần lõi bằng PoW, thử thách bên thứ ba… hãy dùng filter này:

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

- `required`: lần này có cần captcha không; khi `false` trang không hiển thị ô nhập.
- `verified`: plugin đã hoàn tất xác minh con người; khi `true` phần lõi không kiểm tra captcha nữa.
- `context.page` là `login` / `register`; `context.stage` là `render` (render trang) / `verify` (lúc gửi).
- Giá trị mặc định là hành vi gốc của phần lõi: đăng nhập quyết theo tần suất IP, đăng ký luôn yêu cầu. Trả về không phải mảng hoặc ném ngoại lệ đều xử lý theo giá trị mặc định.

## SEO và tiêu đề phản hồi

### `meta.robots`: kiểm soát noindex

Trả về mảng chỉ thị. Bố cục trang quản trị mặc định đã là `noindex, nofollow`; các trang khác có thể quyết theo đường dẫn:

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

Các chỉ thị được ghép thành `<meta name="robots" content="noindex, nofollow">`; mảng rỗng nghĩa là không xuất ra thẻ này. `meta.tags` cũng có thể sửa `robots`, nhưng `meta.robots` rõ ràng hơn; khi quyết theo đường dẫn hãy ưu tiên dùng nó.

### `http.headers`: các tiêu đề phản hồi như CSP, HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` là `view` / `json` / `redirect`. Mảng giá trị sẽ gửi thành nhiều tiêu đề cùng tên; ký tự xuống dòng trong tên và giá trị tiêu đề bị loại bỏ.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): trước khi xuất toàn bộ HTML của trang, thích hợp để chèn tập lệnh phân tích, đổi liên kết đồng loạt.
- `robots.txt` (`body`): trả về toàn bộ nội dung; có thể thêm `Disallow`.
- `sitemap.xml` (`xml`): trả về toàn bộ XML.

## Vòng đời yêu cầu

Các hook này không lo chức năng cụ thể, chúng cho các điểm nối của **bản thân yêu cầu**:

| Hook | Loại | Tham số | Cách dùng |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | Trước khi khớp route; trả về `false` nghĩa là bạn đã xuất phản hồi, không khớp nữa |
| `route.not_found` | run | `method, path` | Không route nào trúng, trước khi 404 thống nhất; trả về `false` nghĩa là bạn đã xử lý |
| `api.request` | filter | `params` | Sau khi gộp tham số `/nomen-api`, trước khi kiểm tra; có thể sửa tham số |
| `api.response` | filter | `data` | Trước khi mã hóa phản hồi bình thường của `/nomen-api` |

`request.before` thích hợp cho trang bảo trì, chặn theo IP, chuyển hướng toàn trang; `route.not_found` thích hợp cho liên kết cố định tùy chỉnh, chuyển hướng địa chỉ cũ. Khi cả hai trả về `false` thì **bạn phải tự gửi phản hồi đi** (`Response::redirect()` / `Response::view()` / `echo` đều được), không thì khách truy cập sẽ thấy một trang 200 trống.

## Thông báo thay đổi tài khoản

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`), `user.deleted` (`userId, username, email`) kích hoạt sau khi hành động tương ứng thành công. `source` là `settings` / `recovery` / `email_code`, dùng nó khi cần phân biệt nguồn đổi mật khẩu. Hook avatar đưa tên tệp, không kèm tiền tố `/assets/avatars/`. Các hook này chạy sau khi ghi vào cơ sở dữ liệu; hook xóa tài khoản chạy trước khi xóa.

## Hook của riêng plugin

Plugin cũng có thể mở hook riêng cho plugin khác bắt. Trước tiên khai báo trong `plugin.json`:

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

Giá trị viết dạng chuỗi là một câu mô tả; viết dạng đối tượng có thể kèm `type` (`run` / `filter`), `args`, `since`.

Quy tắc:

- Tên hook phải bắt đầu bằng slug của plugin cộng dấu chấm (`bookmarks.`); phần lõi sẽ ghi log và bỏ qua những tên không hợp lệ.
- Khai báo chỉ là đăng ký; kích hoạt thực sự vẫn là gọi `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- Cũng có thể đăng ký bằng mã trong `boot`, hiệu quả tương tự:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Plugin khác đăng ký như hook thường, viết trong manifest `hooks` hoặc trong `boot` đều được.
- `php bin/nomen hooks` liệt kê danh mục hook của phần lõi (loại, tham số), các listener ở **thời điểm chạy**, plugin đã khai báo những hook nào, hook nào đã không dùng nữa; `php bin/nomen hooks bookmarks.saved` xem loại, tham số và listener của một hook. Danh mục phần lõi do `src/HookCatalog.php` cung cấp; docgen sinh ra từ `hooks.json`, CI sẽ kiểm tra nó có quá hạn không.

### Đổi tên và không dùng nữa: `Hooks::alias()`

Khi cần đổi tên hook, đừng xóa tên cũ thẳng tay — plugin cũ sẽ âm thầm hỏng. Thêm một bí danh:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Hiệu lực cả hai chiều: kích hoạt tên mới thì listener cũ vẫn chạy, kích hoạt tên cũ thì listener mới cũng chạy; lần đầu dùng tên cũ sẽ ghi một thông báo không dùng nữa vào `error_log`. **Tham số phải giữ tương thích** — bí danh chỉ đổi tên, không đổi thứ tự và ý nghĩa tham số.

## Tất cả các hook

Danh sách đầy đủ nhóm theo lĩnh vực (loại, tham số, thời điểm, tệp kích hoạt) nằm ở [tham khảo hook](../hooks/index.nomen). Bản đó được sinh tự động; nếu xóa hook trong mã mà tài liệu chưa theo kịp, CI sẽ báo lỗi.

## Gỡ lỗi

Trước tiên xác nhận plugin đã được nạp:

```bash
php bin/nomen plugins list
```

Rồi xem hook đã được đăng ký chưa. Cách nhanh nhất là tạm thời viết ở dòng đầu callback của mình:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` ghi vào log lỗi của máy chủ, không xuất hiện trên trang. Gỡ lỗi xong nhớ xóa.

Nếu hook không có hiệu lực trên trang do Vue render, trước tiên phân biệt đường render nào: `auth.notice` chạy cả hai đường, `admin.*` chỉ ảnh hưởng dữ liệu mà `/api/admin/*` trả về; bộ nhớ đệm trên trang hoặc trạng thái frontend có thể khiến bạn tưởng là không có hiệu lực.
