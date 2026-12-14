<h1>요청이 지나가는 길</h1>

방문자가 링크를 클릭한 순간부터 브라우저가 HTML을 받을 때까지 중간에 고정된 십수 단계가 있다. "왜 여기서 안 먹히지" "왜 다른 페이지로 튕기지"를 조사할 때는 이 순서대로 대조해 보는 편이 여기저기 `var_dump`를 넣는 것보다 빠르다.

## 단계

| # | 어디서 | 무슨 일 |
| --- | --- | --- |
| 1 | nginx | 정적 파일은 그대로 응답하고, `try_files`가 나머지 요청을 `public/index.php`에 넘긴다 |
| 2 | `public/index.php` | 설치 여부를 판단하고, 설치되지 않았으면 `/nomen-install/`로 302 |
| 3 | 위와 같음 | `src/I18n.php`를 로드한다. 전역 `t()`가 여기서 정의된다 |
| 4 | 위와 같음 | 보안 응답 헤더를 출력한다(nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | 쿠키를 읽고, 세션을 복원하고, `login_ttl` / `login_max_ttl`에 따라 연장할지 판단 |
| 6 | `I18n::init()` | 언어를 결정한다: `?lang` \> 계정 설정 \> 쿠키 \> 브라우저 \> 사이트 기본값 |
| 7 | `Plugins::boot()` | `config/plugins.php`를 읽고, `requires`를 검증하고, autoload／훅／특수 페이지／관리 페이지／마운트 지점을 등록한 뒤 각 플러그인의 `boot`를 호출 |
| 8 | 코어 `Nav::add()` 등 | 코어 내비게이션과 관리 메뉴를 등록 |
| 9 | 두 개의 관문 | 이메일 미인증 → `/activate`; 복구 모드 → `/recovery/secure` |
| 10 | `new Router()` | 플러그인 라우트를 먼저 넣고 코어 라우트를 나중에 넣는다(같은 이름이면 코어가 덮어씀). 관리 페이지 플러그인 라우트는 코어보다 앞 |
| 11 | `Router::dispatch()` | 정확히 일치 → 매개변수 일치 → 둘 다 안 맞으면 404 |
| 12 | 컨트롤러 | DB를 조회하고, CSRF를 검증하고, 데이터를 준비 |
| 13 | `Response::view()` | `Skins::template()`가 템플릿을 찾는다 → `$content`로 렌더링 → `Skins::layoutFile()`가 레이아웃을 찾는다 → 출력 |
| 14 | `Url::filterHtml()` | URL 재작성이 없는 모드에서는 사이트 내 링크를 고쳐 쓴 뒤 브라우저에 넘긴다 |

## 두 개의 관문(9단계)

이 두 구간은 라우팅**보다 먼저** 실행되므로 플러그인 페이지도 그 관할 안에 있다.

**이메일 인증 관문**: 로그인했지만 수신 주소를 하나도 인증하지 않은 계정은 활성화 절차 자체의 페이지를 제외하고 전부 `/activate`로 302한다. 화이트리스트는 `/activate*`, `/logout`, `/settings/emails/verify*`.

두 가지 예외는 막지 않는다:

- `/nomen-api*`: 사이트 API는 토큰으로 스스로 권한을 판단한다. 활성화 페이지로 튕기면 프로그램으로 접근할 수 없다.
- `/.well-known/openid-configuration`과 `/oidc/*`: OIDC의 discovery 문서와 공개 키는 익명으로 접근 가능해야 한다.

**복구 모드 관문**: 계정이 보안 복구 절차에 들어가면 **페이지형 GET**은 전부 `/recovery/secure`로 끌어당기고, 통과시키는 것은 `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`뿐이다. POST / AJAX는 막지 않는다——복구 동작 자체가 POST이므로 막으면 인터페이스가 무용지물이 된다.

플러그인에서 직접 이 두 상태를 판단하려면:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## 라우트 순서

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

플러그인 라우트가 먼저 등록되지만, 나중에 등록되는 코어가 **같은 이름의 정확 일치 경로**로 덮어쓴다. 그래서:

- 플러그인은 `/login`, `/oauth/*` 같은 코어 진입점을 덮을 수 없다——의도된 동작이다;
- 반대로 플러그인은 아주 넓은 와일드카드 라우트 하나로 수많은 주소를 가로챌 수 있는데, 그러지 말 것.

## 렌더링

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: 현재 스킨 → 기본 스킨 → 코어 `templates/`.
1. `extract($data)` 후 템플릿을 `require`하고 `$content`로 버퍼링한다.
1. `Skins::layoutFile('default')`: 현재 스킨 → **기본 스킨**(코어 폴백이 없으므로 스킨은 반드시 세 개의 레이아웃을 갖춰야 한다).
1. 레이아웃을 버퍼링해 출력하고, 전체를 `Url::filterHtml()`에 통과시킨다——URL 재작성이 없는 모드에서만 사이트 내 링크를 바꾼다.

`Response::viewPartial()`은 첫 번째와 두 번째 단계만 거치고 레이아웃을 씌우지 않은 채 문자열을 바로 반환한다. 플러그인이 자체 조각을 조립할 때 이걸 쓴다.

## 훅은 어느 단계에 있나

| 훅 | 시점 |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | 컨트롤러 안에서, 세션 변경 전후 |
| `nav.items` | 레이아웃이 `Nav::items()`를 호출할 때 |
| `layout.head` / `layout.body.start` / `layout.body.end` | 레이아웃 렌더링 시(스킨이 호출) |
| `footer.links` / `footer.html` | `Footer::render()` |
| `homepage.sections` / `homepage.links` | 홈페이지 렌더링 |
| `admin.*` | `/api/admin/*`가 데이터를 반환하기 전 |
| `meta.tags` | head 안의 meta 조립이 끝난 뒤 |

전체 목록은 [훅 참조](../hooks/index.nomen)를 보라.

## 문제 조사 순서

문제가 생기면 먼저 어느 단계인지 짚는다:

| 현상 | 대략 어느 단계 |
| --- | --- |
| 계속 `/activate`로 302 | 9단계 이메일 관문 |
| 계속 `/recovery/secure`로 302 | 9단계 복구 모드 |
| 404인데 주소는 맞음 | 11단계에서 매칭 실패(플러그인 라우트 미등록? URL 재작성이 설정되지 않았나?) |
| 500이고 페이지가 순수 텍스트뿐 | `ErrorPage` 폴백. 오류 로그를 보라 |
| 스타일이 로드되지 않음 | 1단계(nginx가 `/plugin-assets/`를 막음) 또는 13단계(리소스 미등록) |
| 사이트 내 링크가 전부 `?page=`가 됨 | URL 재작성이 없는 모드가 켜져 있음. 정상 |
