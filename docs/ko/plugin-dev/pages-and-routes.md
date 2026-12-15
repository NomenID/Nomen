<h1>페이지와 라우트</h1>

플러그인이 외부에 주소를 제공하는 방법은 세 가지이며, 용도가 각각 다릅니다:

| 방법 | 주소 | 적합한 용도 |
| --- | --- | --- |
| 특수 페이지 | `/special/<slug>` | 상태 페이지, 설명 페이지, 관리자용 확인 페이지 |
| 마운트 포인트 + 라우트 | 직접 정합니다. 기본값은 `/example` | 플러그인의 공식 진입점. 사이트 관리자가 경로를 바꿀 수 있음 |
| 라우트만 등록 | 고정 경로 | 내부 API, 리소스 제공, 콜백 주소 |

## 특수 페이지

매니페스트에 등록하기만 하면 되고, 라우트를 작성할 필요는 없습니다:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

slug에는 슬래시를 포함할 수 있습니다. `"pages/allpages"`는 `/special/pages/allpages`가 되며, 플러그인 고유의 접두사를 쓸 필요도 없습니다.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- 처리 함수는 **HTML 문자열**을 반환합니다. 코어가 이를 `templates/special.php` 셸에 넣습니다(제목과 브레드크럼은 셸이 처리합니다).
- `access`는 `public`, `auth`, `admin`, 또는 `can:bookmarks.manage`입니다(여러 개면 `can:a|b`). `auth`는 로그인하지 않았으면 돌아갈 주소와 함께 로그인 페이지로 302합니다. `admin`은 비관리자도 막습니다. `can:`는 로그인했으며 해당 능력을 보유해야 합니다.
- `styles`는 페이지 head에 들어갈 추가 스타일시트 주소 목록입니다. 스타일 파일은 라우트나 마운트 포인트로 직접 내보내야 합니다.
- `title`은 영어 원문 그대로 작성하고, 렌더링할 때 `t()`를 통과시킵니다.

특수 페이지의 장점은 관리할 것이 없다는 점입니다. 주소가 고정되고, 내비게이션에 자리를 차지하지 않으며, 셸이 사이트 스킨과 일치합니다. **특수 페이지로 충분하다면 라우트를 직접 만들지 마세요.**

## 마운트 포인트 + 라우트

마운트 포인트는 "이 플러그인이 어떤 공개 주소를 차지하는지"를 선언합니다. 사이트 관리자는 백엔드의 "접근 지점" 페이지에서 확인하고 변경할 수 있습니다:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config`는 `config/plugins/<slug>.json` 안의 키 이름을 가리킵니다. 관리자가 경로를 바꾸면 그 파일에 기록되고, 플러그인이 다시 읽습니다:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()`은 플러그인이 설치되어 있지 않으면 `null`을 반환합니다. 자신의 사이트 안에서 쓸 때는 기본값으로 폴백하면 됩니다.

라우트는 `boot` 안에서 등록하고, 경로는 `basePath()`에서 가져옵니다:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### 경로 매개변수

`{name}`은 한 세그먼트(`/` 포함하지 않음)에 매칭되고, `{path:.*}`는 여러 세그먼트에 매칭됩니다. 매개변수는 **이름**으로 처리 함수에 전달됩니다:

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

이름은 `{}` 안의 것과 완전히 일치해야 합니다. `$name`으로 쓰고 라우트에는 `{slug}`가 있으면 매개변수 오류가 납니다.

작성 방식은 두 가지입니다:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### 미들웨어

세 번째 인자는 미들웨어 배열입니다:

| 이름 | 효과 |
| --- | --- |
| `auth` | 로그인하지 않은 사용자를 `/login`으로 302 이동시키고 돌아올 주소를 붙임 |
| `admin` | `auth` 위에 관리자 권한을 추가로 요구하며, 아니면 403 |
| `can:<능력>` | 현재 사용자가 해당 능력을 보유해야 하며, 아니면 403; 여러 개면 `can:a\|b`로 쓰고 하나만 통과하면 됩니다 |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

POST 처리 함수에서는 CSRF를 스스로 검증해야 합니다(`Csrf::verify()`). 라우트 계층에서는 이 작업을 하지 않습니다.

## 두 개의 전역 게이트

이메일 미인증과 "복구 모드"라는 두 게이트는 라우트보다 먼저 실행됩니다:

- 이메일 미인증 계정은 `/activate`로 302 이동합니다. 플러그인 페이지는 허용 목록에 없으므로, **미인증 사용자에게 페이지를 제공하려고 하지 마세요**.
- 복구 모드가 활성화되면 일반 페이지는 차단되지만, 플러그인의 POST 엔드포인트는 계속 접근할 수 있습니다. 정말 막아야 하는 곳은 스스로 판단합니다:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## 라우트의 순서

플러그인 라우트는 코어 라우트**보다 먼저** 등록되며, 같은 이름의 정확한 경로는 코어가 덮어씁니다. 따라서:

- 주소를 덮어쓰고 싶어도 플러그인은 할 수 없습니다(의도된 동작입니다);
- 아주 넓은 와일드카드 라우트(예: `/{path:.*}`)를 만들면 코어 주소를 모두 가로채게 되니 하지 마세요.

## 정적 리소스

두 종류입니다:

1. `assets/` 디렉터리 + `/plugin-assets/<slug>/<path>` — 코어가 이미 등록해 두었으므로 스타일만 등록하면 됩니다:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. 라우트를 직접 등록해 파일을 내보내는 경우(권한 판단이 필요하거나 파일이 `assets/` 밖에 있을 때). 코어의 `/plugin-assets/`는 허용 목록에 있는 유형(css, js, 이미지, 폰트, json)만 내보내며, 경로는 `assets/` 밖으로 나갈 수 없습니다.

자세한 내용은 [템플릿과 리소스](templates-and-assets.nomen)를 참조하세요.

## 하나의 완전한 예제

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')`는 사이트 기본 레이아웃을 사용합니다. 플러그인 자체 레이아웃을 쓰고 싶다면 `'@<slug>/<布局名>'`으로 작성하며, 스킨이 여전히 덮어쓸 수 있습니다.
