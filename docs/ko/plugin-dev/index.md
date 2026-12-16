<h1>플러그인 작성하기</h1>

플러그인은 `plugins/<slug>/` 디렉터리 안에 `plugin.json`이 들어 있는 것입니다. 플러그인 설치는 코어 코드를 바꾸지 않습니다. `plugins/`에 넣고 `php bin/nomen plugins enable <slug>`로 활성화하면 됩니다(디렉터리 이름이 `config/plugins.php`의 `enabled`에 기록됩니다).

이 글은 스켈레톤 저장소에서 시작해 동작하는 플러그인으로 하나씩 바꿔 나갑니다. 뒤의 글들에서 매니페스트, 훅, 페이지, 관리 페이지, 템플릿, 프런트엔드 슬롯, 마이그레이션, API, 다국어를 각각 다룹니다.

## 1. 스켈레톤 가져오기

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

아니면 디렉터리를 그대로 복사해도 됩니다. 스켈레톤에는 이미 특수 페이지 하나, 훅 하나, 스타일시트 하나가 들어 있습니다:

```
example/
├── plugin.json            清單
├── src/Plugin.php         boot + 鉤子處理函數
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

활성화합니다:

```bash
php bin/nomen plugins enable example
```

이 단계에서 플러그인 자신의 마이그레이션을 실행하고 매니페스트의 `install` / `enable` 콜백을 호출한 다음 `config/plugins.php`를 기록합니다. 그 파일의 `enabled` 배열을 직접 고쳐도 같은 효과이며 콜백만 건너뜁니다.

`/special/example`에 접속하면 스켈레톤이 기본으로 제공하는 작은 표를 볼 수 있습니다. 로그인 페이지 위쪽에 안내 줄이 하나 더 생깁니다.

```bash
php bin/nomen plugins list
```

모든 플러그인과 세 가지 상태를 나열합니다: `활성화됨` / `비활성화됨` / `활성화됐지만 로드 실패`. 로드에 실패한 줄 위에는 보통 원인 줄도 하나 있습니다. 예: `Nomen >=1.5.0 필요, 현재 1.3.10`.

## 2. 요청이 들어오면 어떤 일이 벌어지나

1. `public/index.php`가 `Plugins::boot()`를 호출합니다.
1. `config/plugins.php`의 `enabled`를 읽고 `requires.plugins`에 따라 순서를 정한 뒤 각 `plugins/<slug>/plugin.json`을 읽습니다.
1. `requires`(Nomen 버전, PHP 확장, 의존하는 플러그인)를 검증합니다. 충족하지 않으면 건너뛰고 `error_log`에 한 줄을 남기며 페이지에는 아무것도 표시하지 않습니다.
1. `autoload`의 PSR-4 접두사를 등록하고 `hooks`, `provides`, `permissions`, `settings`, 페이지, 마운트 지점, `assets`, `schedule`을 연결한 다음 마지막으로 `boot`를 호출합니다.
1. 코어 라우트는 플러그인 라우트 뒤에 등록되므로 플러그인은 `/login`, `/oauth/*` 같은 진입점을 덮어쓸 수 없습니다.

`boot`는 한 번만 실행되며 라우트, 관리 페이지, CLI 명령 등록에 적합합니다. `boot` 안에서 데이터베이스 조회, 메일 발송, 로그 작성을**하지 마세요**. 모든 요청마다 실행되기 때문입니다.

## 3. 첫 번째 변경: 슬러그 바꾸기

스켈레톤의 슬러그는 `example`입니다. 자신의 이름(예: `bookmarks`)으로 바꾸려면 네 곳을 고쳐야 합니다:

| 위치 | 바꿀 내용 |
| --- | --- |
| 디렉터리 이름 | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, `autoload` 접두사, `boot`와 훅 안의 클래스 이름 |
| `src/Plugin.php` | `namespace Nomen\Plugin\Bookmarks;` 줄 |
| `Assets` 등록 | `Plugins::style('bookmarks', 'bookmarks.css')`, 리소스 파일 이름도 함께 |

네임스페이스 접두사는 관례상 `Nomen\Plugin\<첫 글자를 대문자로 한 슬러그>`이며 디렉터리는 `src/`입니다. 클래스 이름과 파일 이름이 맞아야 PSR-4가 찾을 수 있습니다.

## 4. 이 페이지 바꾸기

`src/Plugin.php`의 `renderStatus()`는 HTML 문자열을 반환하고 코어가 그것을 특수 페이지 셸에 넣습니다:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<템플릿>', $데이터)`는 `templates/status.php`를 렌더링하고 결과를 문자열로 반환합니다. 데이터는 연관 배열로 전달하며 템플릿 안에서 바로 변수로 사용합니다(`extract()`된 상태).

템플릿의 모든 출력은 이스케이프해야 합니다. 필수입니다:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. 문구를 바꾸면 사전도 바꿔야 한다

`t()`의 키는**영어 원문 그대로**이며 짧은 식별자가 아닙니다. `t('Bookmarks')`는 영어 사이트에서는 그대로 출력되고, 중국어 사이트에서는 `i18n/zh-hans.json`에서 `"Bookmarks"`에 해당하는 번역을 찾습니다. 없으면 영어 원문으로 폴백합니다.

따라서 문구를 하나 추가하려면 두 가지를 합니다: 코드에 `t('English sentence.')`를 쓰고, 그 문장을 `i18n/en.json`(키=값)과 `i18n/zh-hans.json`(키=중국어 번역)에 추가합니다. 다른 언어가 빠져도 영어로 폴백될 뿐 오류가 나지 않습니다.

## 6. 디버깅

- **흰 화면 / 500**: PHP 오류 로그를 확인합니다(`/www/wwwlogs/<도메인>.error.log`, 로컬에서는 `php -S` 출력). 플러그인 로드 실패가 반드시 치명적 오류는 아니며 `plugins list`에 표시됩니다.
- **바꿔도 반영이 안 됨**: opcache가 켜져 있고 타임스탬프 검증이 꺼져 있으면 PHP-FPM을 reload합니다. 순수 PHP 파일은 저장 후 새로 고침하면 보통 바로 반영됩니다.
- **라우트 404**: `Plugins::route()`는 `boot` 안에서만 유효합니다. `plugin.json`에 마운트 지점을 선언해도 라우트 등록은 직접 해야 합니다.
- **훅이 안 돎**: 먼저 `php bin/nomen plugins list`로 플러그인이 `활성화됨`인지 확인하고, 매니페스트 `hooks`의 클래스 이름과 메서드 이름이 맞게 적혔는지 확인합니다.

## 7. 하지 말아야 할 일

- **코어 테이블을 ALTER하지 마세요.** 코어 테이블 구조는 플러그인 API가 아니며 업그레이드 때 바뀝니다. 데이터를 저장하려면 플러그인 자신의 테이블을 사용하세요( [마이그레이션과 명령](migrations.nomen) 참조).
- **`vendor/`를 플러그인 디렉터리에 넣지 마세요.** 의존성은 프로젝트 루트에 설치하고 플러그인은 오토로더를 그대로 사용합니다.
- **비밀키, 토큰, 비밀번호를 `ActivityLog`나 알림 본문에 적지 마세요.** 관리자 영역과 CSV 내보내기 둘 다 그것들을 내보냅니다.
- **플러그인은 전체 권한 PHP로 실행됩니다**. 사이트 코드와 같은 권한입니다. 신뢰하는 플러그인만 설치하세요.

## 다음 단계

| 보고 싶은 것 | 어디로 |
| --- | --- |
| `plugin.json`의 각 필드 | [매니페스트 필드](manifest.nomen) |
| 설명 작성, 문법 등록 | [NomenCode](../nomencode.nomen) |
| 훅을 걸어 동작 바꾸기 | [훅](hooks.nomen) |
| 페이지, 라우트, 공개 진입점 추가 | [페이지와 라우트](pages-and-routes.nomen) |
| 관리 페이지 추가 | [관리 페이지](admin-pages.nomen) |
| 프런트엔드 페이지에 UI 달기 | [프런트엔드 슬롯](ui-slots.nomen) |
| 템플릿과 정적 리소스 | [템플릿과 리소스](templates-and-assets.nomen) |
| 테이블 생성, 마이그레이션 실행, 명령 등록 | [마이그레이션과 명령](migrations.nomen) |
| 활성화, 비활성화, 제거, 업그레이드 | [라이프사이클](lifecycle.nomen) |
| `/nomen-api`에 모듈 추가 | [사이트 API](api.nomen) |
| 다국어 | [다국어](i18n.nomen) |
| 모바일 상태 폴링 | [모바일 상태 및 휴대폰 확인](mobile-status.nomen) |
| 릴리스 | [릴리스](release.nomen) |
