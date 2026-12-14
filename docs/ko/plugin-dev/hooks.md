<h1>훅</h1>

훅은 코어가 의도적으로 열어 둔 통로이며, 두 종류가 있습니다. `run`은 "일이 발생했으니 알려 준다"이고, `filter`는 "이 값은 아직 바꿀 수 있다"입니다.

**비밀번호 검증, 2단계 인증, 복구 심사 같은 "통과 여부"는 여전히 코어가 결정합니다**. 플러그인은 사용자를 대신해 검증 없이 통과시킬 수 없습니다. IP, 기기, 위험도에 따라 "이번 로그인을 먼저 막을지"를 정해야 할 때는 `auth.login.pre` / `auth.register.pre`를 사용하세요. 이 훅은 통과시키거나, 거부하거나, 사람 확인 검증을 한 번 더 요구할 수 있을 뿐입니다. 비밀번호는 얻을 수 없고, 두 번째 요소를 우회할 수도 없습니다.

## 두 가지 의미

|  | 콜백이 받는 것 | 콜백이 반환하는 것 | 영향을 받는 대상 |
| --- | --- | --- | --- |
| `run` | 이벤트 매개변수 | `null` / `true` 계속, `false` 중단 | 뒤에 오는 콜백에만 영향 |
| `filter` | 현재 값 + 컨텍스트 매개변수 | `null`이면 그대로, 그 외 값은 교체 | 코어가 받는 결과 |

`run` 콜백은 **`null`, `true`, `false`만 반환할 수 있습니다**. 배열이나 문자열 같은 다른 값을 반환하면 `UnexpectedValueException`이 발생해 요청 전체가 500이 됩니다. 가장 자주 밟는 함정이며, `return $this->log(...)` 같은 작성 방식이 바로 틀린 예입니다.

`run` 이벤트는 기본적으로 중단할 수 있습니다(처음 `false`를 반환한 콜백이 뒤의 모든 콜백을 멈춥니다). `abortable: false`로 선언된 이벤트에서는 `false`를 반환하면 바로 `RuntimeException`이 던져집니다.

## 매니페스트에 등록하기

세 가지 작성 방식이 있습니다. 우선순위 기본값은 10이고, 숫자가 작을수록 먼저 실행됩니다:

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

코드로도 작성할 수 있습니다(`boot` 안에서):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

매니페스트로 표현할 수 있는 것은 코드로 작성하지 마세요. 코드 안의 등록은 찾기 어려워서, 문제를 추적할 때 두 곳을 다 뒤져야 합니다.

## 다른 플러그인의 콜백 제거·교체

플러그인끼리 상대 코드를 고칠 필요가 없습니다. 나중에 로드된 쪽이 상대가 걸어 둔 것을 떼어 낼 수 있습니다:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()`는 실제로 떼어 냈는지 여부를 반환합니다. 별칭(`Hooks::alias()`)으로 등록한 옛 이름도 함께 처리되므로, 두 곳을 모두 떼어 낼 필요가 없습니다.

코어 동작을 교체하려면 `Hooks::EARLY`에 자신의 구현을 걸고, 코어의 콜백을 `remove()`로 떼어 내면 됩니다. 코어 콜백의 출처는 `core`로 표시되며, `php bin/nomen hooks`로 각 이벤트에 누가 있는지 볼 수 있습니다.

우선순위 상수: `Hooks::EARLY`(5), `Hooks::DEFAULT_PRIORITY`(10), `Hooks::LATE`(20). 숫자로도 그대로 쓸 수 있습니다.

## 콜백 안에서 컨텍스트 판단하기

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

- `Hooks::did($event)`: 현재 요청 안의 트리거 횟수입니다. 중단된 그 횟수도 포함합니다.
- `Hooks::doing($event)`: 지금 이 이벤트의 콜백 스택 안에 있는지 여부입니다(중첩 트리거일 때 유용합니다).
- `Hooks::current()`: 현재 실행 중인 이벤트 이름입니다. 콜백 밖에서는 `null`을 반환합니다.

## all: 모든 이벤트를 보는 훅

디버깅, 계측, 통계 작업을 할 때 이벤트마다 일일이 걸지 않아도 됩니다:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

이 훅은 모든 이벤트가 트리거되기 전에 호출되며, 이벤트 이름과 매개변수 배열을 받습니다. **반환 값은 무조건 무시되며** 중단도 할 수 없습니다. 값을 바꾸려면 역시 구체적인 이벤트에 거세요. `all` 자체가 다시 `all`을 트리거하지 않아 재귀하지 않습니다.

## filter 작성법

첫 번째 매개변수는 현재 값이고, 그 뒤의 매개변수는 컨텍스트입니다:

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

`null`을 반환하면 바꾸지 않는다는 뜻입니다. "남이 먼저 바꾸고 내가 마지막에 마무리"하고 싶다면 `priority`를 크게 적으세요.

**`filter`의 반환 값은 그대로 사용됩니다**. 따라서 `meta.tags`, `layout.head` 같은 훅에 문자열을 넣을 때, 그 안의 사용자 입력은 반드시 직접 이스케이프해야 합니다: `htmlspecialchars()`.

## 자주 쓰는 훅 몇 가지

### `auth.notice` / `homepage.sections`: 페이지에 무언가 넣기

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice`는 로그인 페이지와 가입 페이지의 헤더 아래에서, PHP와 Vue 두 렌더링 경로 모두에 적용됩니다. "공지 하나 걸기"에 가장 편한 위치입니다. `homepage.sections`는 배열이며, HTML 조각 배열을 반환하면 기본 홈페이지 본문 뒤에 추가됩니다.

### `nav.items`: 내비게이션에 링크 추가하기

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

PHP 레이아웃과 Vue 셸이 이 결과를 함께 사용하므로 한 번만 추가하면 양쪽 모두에 반영됩니다. `href`는 사이트 내부 주소 또는 완전한 절대 주소여야 합니다.

### `user.registered` / `user.login.succeeded`: 나만의 기록 남기기

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

`run` 콜백에서 **반환 값이 없으면** `null`을 반환하는 것과 같습니다. `return true;` 외의 표현식은 쓰지 마세요.

### `meta.tags`: meta 태그 추가하기

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

`og:`로 시작하는 것은 `property`로 출력되고, 나머지는 `name`으로 출력됩니다. 값은 한 번 이스케이프됩니다.

### `oauth.authorize.quick`: 확인 페이지 건너뛰기

제품 정책 훅이며, 받는 첫 번째 매개변수는 `null`입니다:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

반환한 문자열은 `spicallogin` 매개변수로 연동 상대에게 전달되므로, 그 안에 사용자 정보를 넣지 마세요. 판단 로직은 반드시 직접 명확히 작성해야 하며, 기본적으로 `null`을 반환하는 것이 가장 안전합니다.

이미 승인된 앱은 바로 리디렉션됩니다(사용자가 이전에 동의를 눌렀다면). 아직 승인되지 않은 앱은 먼저 중간 페이지(체크 표시 애니메이션)를 보여준 뒤 자동으로 제출하며, 중간 페이지에는 `spicallogin`이 포함되지 않아 연동 상대가 다시 한 번 알림을 띄우지 않습니다.

### `oauth.authorize.quick.settings`: 중간 페이지의 설정 입구

중간 페이지에는 "설정에서 언제든 빠른 로그인을 끌 수 있습니다"라는 문구가 있습니다. 이 훅은 그 링크가 어디를 가리킬지 결정합니다:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

`oauth.authorize.quick`가 빠른 로그인을 승인하고 중간 페이지를 렌더링해야 할 때만 트리거됩니다. 코어에는 어떤 플러그인의 설정 페이지 주소도 하드코딩되어 있지 않습니다.

### `oauth.scopes`: 플러그인이 자신의 scope 추가하기

"scope =\> 승인 페이지 설명" 표 전체를 반환합니다. 코어에는 `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`가 내장되어 있고, 플러그인은 자신의 항목만 추가하면 됩니다. 승인 페이지, 앱 등록, OIDC 발견 문서가 모두 함께 읽습니다:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

scope는 "가져올 수 있는지"만 담당합니다. 데이터는 `userinfo.claims`(`/api/userinfo`) 또는 `oidc.claims`(id\_token)에서 직접 추가해야 합니다. 앱 쪽에서도 등록할 때 이 scope를 체크해야 하며, 그렇지 않으면 승인 요청 안의 scope가 버려집니다.

## 로그인 / 가입 리스크 관리: `auth.login.pre` / `auth.register.pre`

이 둘은 "한 번 막아 보는" 훅이며, 배열 하나를 반환합니다:

| 키 | 설명 |
| --- | --- |
| `decision` | `allow`(통과), `block`(거부), `challenge`(사람 확인 검증 요구), `degraded`(의존 서비스 사용 불가) |
| `message` | 사용자에게 보여 줄 완성된 문구. 비워 두면 코어가 내장된 기본 문구를 사용합니다 |
| `payload` | AJAX 실패 응답에만 병합되며, 프런트엔드가 직접 처리하도록 합니다(예: 작업 증명 트리거) |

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

`auth.login.pre`는 비밀번호, 이메일 인증 코드, 타사 로그인을 모두 커버합니다. `auth.register.pre`는 코어 가입 페이지와 타사 최초 계정 생성까지 커버합니다. `context`에는 `identifier`, `accounts`(`id` / `username` / `email`만 포함), `ip`, `user_agent`가 들어 있으며, **비밀번호는 없습니다**. `challenge`를 반환하면 이 클라이언트의 다음 시도에서 이미지 보안 문자를 요구하게 됩니다.

리스크 관리 서비스 자체를 사용할 수 없을 때는 명확히 한 가지 전략을 선택하세요. `allow`(통과) 또는 `degraded`(거부하고 서비스 사용 불가를 안내)를 반환합니다. 예외가 훅 밖으로 새어 나가지 않게 하세요. 그러면 모든 사람의 로그인이 500이 됩니다.

실패 횟수를 기록하고 리스크 관리 결과를 보고하려면 `auth.login.failed`(`message, userId, context`)를 사용하세요. 로그인 성공에는 `user.login.succeeded`, 가입 성공에는 `user.registered`를 사용합니다.

`auth.page`(`page, context`)는 로그인 / 가입 / 임시 키 페이지가 렌더링되기 전에 트리거되며, 기기 쿠키 설정이나 챌린지 상태 사전 배치에 적합합니다. 이 훅은 해당 페이지가 실제로 렌더링될 때만 실행되며, 모든 요청에서 실행되지 않습니다.

## 비밀번호 / 복구 절차 가로채기: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

이 세 훅은 로그인 리스크 관리와 같은 결정 형태를 쓰지만, **`challenge`는 없습니다**. 비밀번호와 복구 절차에는 사람 확인 검증 입구가 없기 때문입니다. `decision`은 `allow`(통과), `block`(이번 작업 중단), `degraded`(의존 서비스 사용 불가)만 가능하며, `message`는 완성된 문구이고, `payload`는 AJAX 실패 응답에만 병합됩니다.

`user.password.change.pre`는 비밀번호가 새 해시로 기록되기 전에 트리거되며, 네 가지 입구를 커버합니다. `context.source`로 구분하세요: `settings`(설정 페이지에서 비밀번호 변경), `recovery`(복구 절차에서 비밀번호 변경), `email_code`(이메일 인증 코드로 재설정), `admin`(관리자 재설정, `admin_id` / `admin_username`도 추가로 제공). `context.new_password`는 **평문 새 비밀번호**라서 약한 비밀번호 / 유출 목록 대조에 적합합니다. 플러그인은 이를 로그에 남기지 않도록 주의하세요. 길이, 비밀번호 확인, 기존 비밀번호 검증은 모두 그 전에 끝나며, 플러그인이 막는 것은 "검증은 통과했지만 정책상 허용되지 않는" 경우입니다.

`recovery.submit.pre`는 복구 신청이 데이터베이스에 기록되고 알림이 발송되기 전에 트리거됩니다. `context`에는 `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip`, `user_agent`가 있습니다. 막으면 신청 페이지로 돌아가며 이미 입력한 내용이 유지되고, 티켓은 생성되지 않습니다.

`recovery.review.pre`는 관리자가 복구 링크를 승인 / 거부 / 재발송하기 전에 트리거됩니다. `context.action`은 `approve` / `reject` / `resend`이며, 그 외에 `request`(티켓 행), `user`(계정 행), `admin_id`, `admin_username`, `note`가 제공됩니다. "고위험 티켓은 반드시 두 명이 검토" 같은 사이트 정책에 적합합니다.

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

## 사람 확인 검증: `auth.human_check`

사이트가 PoW나 타사 챌린지 같은 방식을 코어의 산술 보안 문자 대신 쓰고 싶다면, 이 filter를 사용하세요:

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

- `required`: 이번에 보안 문자가 필요한지 여부입니다. `false`면 페이지에 입력 상자가 표시되지 않습니다.
- `verified`: 플러그인이 이미 사람 확인을 마쳤는지 여부입니다. `true`면 코어가 보안 문자를 다시 검증하지 않습니다.
- `context.page`는 `login` / `register`이고, `context.stage`는 `render`(페이지 렌더링) / `verify`(제출 시)입니다.
- 기본값은 코어의 기존 동작입니다. 로그인은 IP 빈도에 따라 결정되고, 가입은 항상 요구됩니다. 배열이 아닌 값을 반환하거나 예외가 발생하면 모두 기본값으로 처리됩니다.

## SEO와 응답 헤더

### `meta.robots`: noindex 제어

지시어 배열을 반환합니다. 관리자 레이아웃은 기본적으로 이미 `noindex, nofollow`입니다. 다른 페이지는 경로에 따라 결정할 수 있습니다:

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

지시어는 `<meta name="robots" content="noindex, nofollow">`로 조립됩니다. 빈 배열은 이 항목을 출력하지 않는다는 뜻입니다. `meta.tags`로도 `robots`를 바꿀 수 있지만, `meta.robots`가 더 명확하므로 경로에 따라 판단할 때는 이쪽을 우선 사용하세요.

### `http.headers`: CSP, HSTS 같은 응답 헤더

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind`는 `view` / `json` / `redirect`입니다. 값의 배열은 같은 이름의 헤더 여러 개로 전송되며, 헤더 이름과 값 안의 줄바꿈은 제거됩니다.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html`(`html, layout`): 전체 페이지 HTML이 출력되기 전에 실행되며, 분석 스크립트 주입이나 링크 일괄 수정에 적합합니다.
- `robots.txt`(`body`): 전체 본문을 반환하며, `Disallow`를 추가할 수 있습니다.
- `sitemap.xml`(`xml`): 전체 XML을 반환합니다.

## 요청 수명 주기

이 훅들은 특정 기능을 다루지 않고, **요청 자체**의 접합점을 제공합니다:

| 훅 | 유형 | 매개변수 | 용도 |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | 라우트 매칭 전. `false`를 반환하면 이미 응답을 출력했으므로 더 이상 매칭하지 않습니다 |
| `route.not_found` | run | `method, path` | 매칭된 라우트가 없어 통일된 404를 내보내기 전. `false`를 반환하면 처리했다는 뜻입니다 |
| `api.request` | filter | `params` | `/nomen-api` 매개변수가 병합된 후, 검증 전. 매개변수를 바꿀 수 있습니다 |
| `api.response` | filter | `data` | `/nomen-api` 정상 응답이 인코딩되기 전 |

`request.before`는 유지보수 페이지, IP 차단, 사이트 전체 리디렉션에 적합합니다. `route.not_found`는 커스텀 고정 링크, 옛 주소 리디렉션에 적합합니다. 둘 다 `false`를 반환할 때는 **반드시 직접 응답을 보내야 합니다**(`Response::redirect()` / `Response::view()` / `echo` 모두 가능). 그렇지 않으면 방문자는 빈 200을 보게 됩니다.

## 계정 변경 알림

`user.password.changed`(`userId, source`), `user.email.changed`(`userId, oldEmail, newEmail`), `user.profile.changed`(`userId, profile, before`), `user.avatar.changed`(`userId, oldAvatar, newAvatar`), `user.deleted`(`userId, username, email`)는 각각 해당 작업이 성공한 뒤 트리거됩니다. `source`는 `settings` / `recovery` / `email_code`이며, 비밀번호 변경 출처를 구분해야 할 때 사용합니다. 아바타 훅은 `/assets/avatars/` 접두사가 없는 파일 이름을 전달합니다. 이 훅들은 데이터베이스 쓰기 이후에 실행되며, 계정 삭제 훅만 삭제 이전에 실행됩니다.

## 플러그인 자신의 훅

플러그인도 자신의 훅을 열어 다른 플러그인이 연결하게 할 수 있습니다. 먼저 `plugin.json`에서 선언하세요:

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

값에 문자열을 쓰면 설명 한 줄입니다. 객체를 쓰면 `type`(`run` / `filter`), `args`, `since`를 넣을 수 있습니다.

규칙:

- 훅 이름은 플러그인 slug와 점으로 시작해야 합니다(`bookmarks.`). 코어는 규칙에 맞지 않는 이름에 대해 로그를 한 줄 남기고 건너뜁니다.
- 선언은 등록일 뿐입니다. 실제 트리거는 여전히 `Hooks::run()` / `Hooks::filter()`를 호출합니다:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- `boot`에서 코드로 등록할 수도 있으며, 효과는 같습니다:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- 다른 플러그인은 일반 훅처럼 구독하며, 매니페스트의 `hooks`에 쓰든 `boot`에 쓰든 상관없습니다.
- `php bin/nomen hooks`는 코어 훅 목록(유형, 매개변수), **실행 중**인 리스너, 플러그인이 선언한 훅, 폐기된 훅을 나열합니다. `php bin/nomen hooks bookmarks.saved`로 개별 훅의 유형, 매개변수, 리스너를 확인할 수 있습니다. 코어 목록은 `src/HookCatalog.php`가 제공하며, docgen이 `hooks.json`에서 생성하고 CI가 최신 여부를 검사합니다.

### 이름 변경과 폐기: `Hooks::alias()`

훅 이름을 바꿔야 할 때 옛 이름을 바로 삭제하지 마세요. 오래된 플러그인이 조용히 작동을 멈춥니다. 별칭을 하나 추가하세요:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

두 방향 모두 적용됩니다. 새 이름을 트리거하면 옛 리스너도 그대로 실행되고, 옛 이름을 트리거하면 새 리스너도 실행됩니다. 옛 이름이 처음 사용될 때 `error_log`에 폐기 안내가 한 줄 기록됩니다. **매개변수는 호환성을 유지해야 합니다**. 별칭은 이름만 바꾸며, 매개변수의 순서와 의미는 바꾸지 않습니다.

## 모든 훅

도메인별로 그룹화된 전체 목록(유형, 매개변수, 시점, 트리거 파일)은 [훅 참조](../hooks/index.nomen)에 있습니다. 그 문서는 생성된 것이며, 코드에서 훅을 지웠는데 문서가 따라가지 못하면 CI가 오류를 보고합니다.

## 디버깅

먼저 플러그인이 로드되었는지 확인하세요:

```bash
php bin/nomen plugins list
```

그다음 훅이 등록되었는지 확인하세요. 가장 빠른 방법은 자신의 콜백 첫 줄에 임시로 다음과 같이 쓰는 것입니다:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log`는 서버 오류 로그에 기록되며 페이지에는 나타나지 않습니다. 디버깅이 끝나면 삭제하는 것을 잊지 마세요.

훅이 Vue 렌더링 페이지에서 적용되지 않는다면, 먼저 어느 렌더링 경로인지 구분하세요. `auth.notice`는 두 경로 모두를 거치지만, `admin.*` 그룹은 `/api/admin/*`가 반환하는 데이터에만 영향을 줍니다. 페이지의 캐시나 프런트엔드 상태 때문에 적용되지 않은 것처럼 보일 수 있습니다.
