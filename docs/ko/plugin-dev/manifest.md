<h1>매니페스트 필드</h1>

`plugin.json`은 엄격한 JSON입니다(`//` 주석을 쓸 수 없습니다. 한 줄만 잘못 써도 플러그인 전체가 로드되지 않습니다). 최소한 `name`, `version`과 `autoload` / `boot` 중 하나 이상이 필요합니다. 나머지는 필요에 따라 추가합니다.

스켈레톤의 매니페스트:

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## 필드 개요

| 필드 | 유형 | 설명 |
| --- | --- | --- |
| `name` | 문자열 | 표시 이름, `/special/version`에 나열됨 |
| `version` | 문자열 | 플러그인 자신의 버전 번호, 코어 버전과 무관 |
| `description` | 문자열 | **영어 원문으로 작성**하세요. 렌더링 시 `t()`를 거칩니다. 번역은 `i18n/<언어>.json`에 둡니다 |
| `license` | 문자열 | SPDX 식별자, 예: `Apache-2.0`, `GPL-3.0-only` |
| `author` | 배열 | 작성자 이름, 하나 이상 |
| `homepage` | 문자열 | 플러그인 소개 페이지 URL, `/special/version`에서 링크됨 |
| `requires.Nomen` | 문자열 | 버전 제약, 예: `>=1.2.0`, `>=1.5`. 충족하지 않으면 플러그인 전체가 건너뜀 |
| `requires.php` | 배열 | 필요한 PHP 확장, 하나라도 없으면 건너뜀. 예: `["curl", "fileinfo"]` |
| `autoload` | 객체 | PSR-4: 네임스페이스 접두사 → 디렉터리, 플러그인 루트 기준 |
| `boot` | 배열 | `[클래스, 메서드]`, 모든 등록이 끝난 뒤 한 번 호출됨 |
| `hooks` | 객체 | 이벤트 이름 → 콜백, [훅](hooks.nomen) 참조 |
| `nomenCode` | 객체 | 매니페스트에서 NomenCode 태그 / 함수 / 디렉티브 등록 |
| `provides` | 객체 | 자신이 발생시키는 훅 → 설명. 플러그인 slug에 점을 붙인 형태로 시작해야 함. [플러그인 자체 훅](hooks.md#플러그인-자체-훅) 참조 |
| `specialPages` | 객체 | `/special/<slug>` 페이지 |
| `adminPages` | 객체 | `/admin/<slug>` 페이지 |
| `mounts` | 객체 | 공개 마운트 지점 선언. 관리자 페이지의 «플러그인 마운트 지점» 페이지에서 경로를 보고 바꿀 수 있음 |
| `requires.plugins` | 객체 | 의존하는 다른 플러그인, 로드 순서를 결정. 없으면 로드되지 않음 |
| `requires.message` | 문자열 | NomenCode로 전제 조건 설명. 작성하지 않으면 관리자 페이지가 의존성에 따라 상태를 자동으로 나열함 |
| `permissions` | 객체 | 능력(ability)과 기본 허가 선언 |
| `settings` | 객체 | 설정 필드 선언, 코어가 검증과 저장을 담당 |
| `assets` | 객체 | 의존성과 페이지 조건을 포함한 스타일 / 스크립트 선언 |
| `schedule` | 객체 | 예약 작업 선언 |
| `lifecycle` | 객체 | 활성화 / 비활성화 / 업그레이드 / 제거 콜백 |

## requires의 두 종류

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

버전 비교는 PHP의 `version_compare`를 사용합니다. `>=`, `<`, `^` 같은 형식은 모두 인식됩니다. quick-build 버전 번호(`1.5.0+qb.20261112`)는 비교 시 `+` 이후 부분이 먼저 제거되므로, qb 버전을 대상으로 개발해도 제약을 바꿀 필요가 없습니다.

**요구사항을 충족하지 못해도 오류 페이지는 표시되지 않습니다**. `error_log`에 한 줄만 남고, `php bin/nomen plugins list`에는 `활성화되지 않음` 또는 `활성화되었지만 로드 실패`로 표시됩니다. 플러그인이 "반응이 없다"고 느껴지면 여기부터 보세요.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

접두사는 `\\`로 끝나야 합니다(JSON에서 이스케이프된 백슬래시). 클래스 `Nomen\Plugin\Example\Hooks`는 `src/Hooks.php`에 대응합니다. 파일 이름과 클래스 이름은 대소문자까지 완전히 같아야 합니다. Linux는 대소문자를 구분하므로, Windows에서 소문자로 테스트하면 속을 수 있습니다.

플러그인 하나에 여러 접두사를 등록할 수 있고, `src/` 디렉터리가 전혀 필요 없는 플러그인을 작성할 수도 있습니다(`boot` 안에 순수 훅 함수를 작성).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

등록 순서: `autoload` → `hooks` → `provides`(등록만) → `specialPages` → `adminPages` → `mounts` → **`boot`**. 따라서 `boot` 안에서는 이미 등록된 것을 직접 사용할 수 있지만, 훅 안의 코드는 `boot`가 이미 실행됐다고 가정할 수 없습니다(`boot`는 마지막에 실행됩니다).

`boot`에 적합한 작업: 라우트 등록(`Plugins::route()`), 관리자 페이지 등록(`Admin::page()`), 명령 등록(`Plugins::command()`), 캐시 드라이버 등록(`Cache::registerDriver()`).

부적합한 작업: 데이터베이스 조회, 메일 발송, 로그 작성. `boot`는 모든 요청에서 실행됩니다.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- 주소는 `/special/<slug>`이며, slug가 여기서의 키입니다.
- `title`은 영어 원문으로 작성하고 렌더링 시 `t()`를 거칩니다.
- `access`는 `public`, `auth`, `admin`, 또는 `can:bookmarks.manage`일 수 있습니다(여러 개면 `can:a|b`). `admin`은 로그인한 관리자여야 하고, `can:`는 로그인했으며 해당 능력을 보유해야 합니다. 그렇지 않으면 로그인 페이지로 302 또는 403.
- `handler`는 HTML 문자열을 반환하고, 코어가 이를 특별 페이지 셸(`templates/special.php`)에 넣습니다.

자세한 내용은 [페이지와 라우트](pages-and-routes.nomen) 참조.

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu`에 문자열을 쓰면 메뉴 문구가 되고, `false`를 쓰면 메뉴에 들어가지 않습니다(`/admin/<slug>`로 직접 접근만 가능).
- `ability`는 페이지 조회와 데이터 엔드포인트 호출에 필요한 능력입니다. 쓰지 않으면 `admin.access`만 요구합니다. 메뉴, 페이지 엔드포인트, 컨트롤러 모두 이 값으로 막힙니다.
- `group`은 사이드바 그룹 이름입니다. 작성하지 않으면 코어 페이지와 함께 평평하게 늘어섭니다.
- `order`가 작을수록 앞에 표시됩니다.

자세한 내용은 [관리자 페이지](admin-pages.nomen) 참조.

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

마운트 지점은 **공개 진입점의 선언**이지 라우트가 아닙니다. 하는 일: 관리자 페이지의 «플러그인 마운트 지점» 페이지에서 플러그인이 어떤 주소를 차지하는지 확인할 수 있고 사이트 소유자가 경로를 바꿀 수 있습니다. 변경 후 `config/plugins/<slug>.json`에 다시 쓰이며, 플러그인은 `Plugins::config()`로 다시 읽습니다.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

실제 라우트는 여전히 `boot`에서 `Plugins::route()`로 등록하고, 경로는 `mountUrl()`에서 가져옵니다. 하드코딩하지 마세요.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- 시작 시 이 표에 따라 정렬되며, 의존되는 플러그인이 먼저 로드됩니다.
- 의존성이 설치되지 않았거나, 활성화되지 않았거나, 버전을 충족하지 않으면 **이 플러그인은 전혀 로드되지 않습니다**. 이유는 `error_log`와 `plugins list`에서 볼 수 있습니다.
- 제약 표기는 `requires.Nomen`과 동일: `>=1.4`, `^1.4`, `~1.4.2`. 빈 문자열은 아무 버전이나 의미합니다.
- "있으면 쓰고, 없어도 잘 돌아가는" 통합은 여기에 넣지 마세요. `class_exists` / 훅으로 판단합니다.

## requires.message

선택 항목입니다. 왜 이 플러그인들이 필요한지 설명하는 NomenCode 조각입니다. 관리자 페이지 `/special/plugins`가 이를 설명 텍스트로 렌더링합니다. 작성하지 않으면: 의존성이 있으면 상태 라벨(활성화됨 / 설치되지 않음 / 버전이 너무 오래됨 / 로드 실패)을 나열하고, 의존성이 없으면 «필요한 플러그인이 없습니다»를 표시합니다.

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message`는 영어 원문으로 작성하고 렌더링 전에 `t()`를 거칩니다. 번역하려면 문장 전체(`{}` 문법 포함)를 플러그인 자신의 `i18n/<언어>.json`에 복사하세요. 문법은 [NomenCode](../nomencode.nomen) 참조.

## nomenCode

플러그인은 코어를 건드리지 않고 자신만의 NomenCode 문법을 등록할 수 있습니다. 설치, 활성화, 오토로드 연결이 끝나면 코어가 이 표에 따라 등록합니다:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`, 콜백 `($inner, $context)`.
- `functions`: `{references}` / `{references:인수|인수}`, 콜백 `($args, $context)`.
- `directives`: `@cite|...`, 값은 `NomenCode::registerDirective()`의 옵션과 동일. 장식 없이 쓰려면 `"bare": true`를 작성.
- 콜백이 문자열을 반환하면 일반 텍스트로 이스케이프되고, `['html' => ...]`을 반환하면 그대로 출력됩니다.
- `boot`에서 `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()`를 직접 호출할 수도 있습니다. 효과는 동일합니다. 문법은 [NomenCode](../nomencode.nomen) 참조.

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- 능력 이름은 소문자, 숫자, 점을 사용합니다. 코어나 다른 플러그인과 충돌하지 않도록 플러그인 접두사(`bookmarks.`)를 붙이는 것을 권장합니다.
- `label` / `description`은 사전 키이며, 렌더링 시 `t()`를 거칩니다.
- `defaults`는 "아무도 규정하지 않은" 빈자리만 채웁니다. 관리자 페이지에서 작성한 규칙과 `config/permissions.php`가 모두 이를 덮어씁니다. 플러그인 업그레이드로 기본값이 바뀌어도 사이트 소유자가 바꾼 내용이 조용히 되돌려지지 않습니다.
- 판별은 여전히 능력만으로 합니다. 라우트 미들웨어에 `['can:bookmarks.manage']`를 쓰거나 코드에서 `Gate::can('bookmarks.manage')`를 씁니다. 어떤 능력이든은 `Gate::canAny()` / `Gate::userCanAny()` 또는 미들웨어 `can:a|b`를 씁니다.
- 소유권 판별은 `boot`에서 `Permissions::register('bookmarks.edit', [...], $checker)`를 호출하거나 `Permissions::owns()`를 바로 사용합니다.
- 필터 훅 `gate.groups`는 외부 소스에 따라 사용자의 그룹을 추가/제거할 수 있습니다. `permissions.changed`는 규칙, 역할, 사용자 지정 그룹, 멤버십 소속이 변경된 뒤 발생하며 캐시 정리나 외부 시스템 동기화에 사용합니다. 둘 다 서버 측 플러그인 코드에서만 씁니다.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| 키 | 설명 |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | 값이 저장된 적 없을 때 사용됨. 잘못된 값은 타입 기본값으로 돌아가고 로그에 기록됨 |
| `label` / `description` | 사전 키 |
| `required` | 빈 값으로 제출하면 저장을 거부함 |
| `secret` | 관리자 내보내기에서 다시 표시되지 않고 마스크만 보임 |
| `min` / `max` | 숫자 필드의 범위 |
| `max_length` | 문자열 잘라내기 길이 |
| `pattern` | 문자열이 일치해야 하는 정규식, 예: `/^[a-z0-9-]+$/` |
| `options` | `enum`의 후보 값 |

값은 `config/plugins/<slug>.settings.json`에 저장되며 플러그인 디렉터리 안이 아닙니다. 플러그인을 업그레이드해도 덮어쓰이지 않습니다. 읽기와 쓰기:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

명령줄에서도 변경할 수 있습니다:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- 경로는 플러그인의 `assets/` 디렉터리 기준입니다. `styles`는 `.css`만, `scripts`는 `.js`만 받습니다.
- `deps`는 같은 종류의 다른 파일을 가리켜 순서를 보장합니다. 잘못 적어도 로그에만 남고 리소스가 사라지지 않습니다.
- `when`은 경로 와일드카드로, `*`는 아무 문자나 일치합니다. 작성하지 않으면 전체 사이트에서 로드됩니다. `/admin*`은 `/admin`과 `/admin/users` 둘 다에 일치합니다.
- `priority`가 작은 것이 먼저 출력됩니다. 비교는 의존 관계가 없는 리소스 사이에서만 이뤄집니다.
- `boot`에서 `Plugins::style()` / `Plugins::script()`로 동적 등록도 계속할 수 있습니다. 두 방식은 병합되고 중복이 제거됩니다.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- 점이 없는 작업 id에는 자동으로 `<slug>.` 접두사가 붙습니다. `every`는 초 단위이며 최소 30입니다.
- `daily_at`은 사이트 시간대의 `HH:MM`을 사용합니다. `every`와 둘 중 하나를 고릅니다.
- 작업은 관리자 설정 페이지의 작업 목록에 나타나며 `php bin/nomen schedule run`으로도 실행됩니다.
- 더 많은 제어(동적 등록, 조건부 작업 추가)가 필요하면 `schedule.tasks` 훅을 계속 사용할 수 있습니다.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- `php bin/nomen plugins enable/disable/upgrade/uninstall` 때만 실행되며 일반 요청은 건드리지 않습니다.
- 순서: 마이그레이션 → `install`(첫 번째만) → `enable`. `enable`는 첫 설치인지 알려주는 인수를 하나 받습니다.
- `upgrade($from, $to)`는 매니페스트 버전 번호가 바뀌었을 때만 호출됩니다. `uninstall($purge)`의 `$purge`는 사이트 소유자가 사이트 설정을 지우라고 요청했음을 의미합니다.
- 콜백이 예외를 던지면 활성화 / 비활성화가 중단되고 `enabled` 목록이 작성되지 않습니다.
- 자세한 내용과 롤백 방법은 [수명 주기](lifecycle.nomen) 참조.

## 흔한 실수

| 증상 | 원인 |
| --- | --- |
| 플러그인 목록에 `활성화되었지만 로드 실패`로 표시되고 로그가 "호출 불가"라고 함 | `hooks`의 클래스명 또는 메서드명 오타, 또는 `autoload` 접두사가 `namespace`와 일치하지 않음 |
| 바꿨는데 반영되지 않음 | 파일은 있지만 `enabled`에 추가되지 않았거나, opcache가 갱신되지 않았음 |
| `plugin.json`에 `specialPages`를 썼는데 404 | 키 이름의 대소문자가 문제없다면 `handler`가 호출 가능한지 확인. 특별 페이지 slug는 소문자로 일치함 |
| 중국어 사이트에서 설명이 여전히 영어 | `i18n/zh-hans.json`에 이 항목이 없음. `description`의 키는 영어 원문 그 자체임 |

설정 / 환경 변수를 읽을 때, 0이 유효한 값인 키(스위치 상한 등)에서는 **`?:`로 폴백하지 마세요**. PHP에서 `"0"`은 falsy이므로, 사용자가 설정한 0이 조용히 기본값으로 돌아가고 오류도 보이지 않습니다. 배열 읽기에는 `??`를, 환경 변수에는 명시적 빈 값 검사를 사용합니다:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
