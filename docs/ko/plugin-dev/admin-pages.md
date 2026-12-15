<h1>관리자 페이지</h1>

관리자 셸은 Vue 단일 페이지 애플리케이션이며, 플러그인 페이지는 여전히 **서버가 반환하는 HTML**입니다. 프런트엔드가 `/api/admin/plugin/<slug>`에서 `{title, description, tabs, body}`를 가져와 `body`를 패널에 넣습니다. 따라서 플러그인은 Vue를 알 필요가 없고, HTML만 출력하면 됩니다.

## 등록

매니페스트에 작성합니다:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

또는 `boot`에 코드를 작성합니다(동일):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| 필드 | 설명 |
| --- | --- |
| `title` | 페이지 이름. 영어 원문 그대로 쓰고, 렌더링할 때 `t()`를 통과시킵니다 |
| `description` | 페이지 이름 아래의 설명 줄. 역시 `t()`를 통과시킵니다 |
| `handler` | HTML 문자열을 반환합니다 |
| `menu` | 문자열 = 메뉴 텍스트. `false` = 메뉴에 넣지 않고, `/admin/<slug>`로 직접 접근만 가능 |
| `ability` | 선택 사항. 페이지 조회와 데이터 엔드포인트 호출에 필요한 능력(예: `bookmarks.manage`). 쓰지 않으면 `admin.access`만 요구합니다. 메뉴, `/api/admin/plugin/<slug>`, 컨트롤러 모두 이 값으로 막힙니다 |
| `group` | 사이드바 그룹 이름. 쓰지 않으면 코어 페이지와 함께 나란히 표시됩니다 |
| `order` | 작을수록 앞에 옵니다. 코어 페이지는 10~30을 사용합니다 |

slug에는 `a-z`, `0-9`와 하이픈만 쓸 수 있으며, 잘못 쓰면 로그에 한 항목이 남고 페이지가 등록되지 않습니다. 폼 제출 POST 엔드포인트의 라우트를 직접 등록할 때도 같은 능력 미들웨어를 붙여야 하며, 페이지 엔드포인트에만 차단을 걸지 마세요.

## 탭

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

`tabs`가 있으면 `handler`는 사용되지 않습니다. 프런트엔드가 `?tab=<id>`를 바꿔 JSON을 다시 가져오므로, 각 탭의 handler는 독립적으로 렌더링할 수 있어야 합니다.

## 폼

폼에 `data-admin-ajax`를 추가하면 제출은 셸이 처리합니다. 폼의 `action`으로 POST하고, 성공하면 패널이 자동으로 새로고침됩니다.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- 먼저 확인 대화상자를 띄우려면: `data-admin-confirm="Delete this bookmark?"`(텍스트는 이스케이프되므로 문구를 직접 씁니다).
- 처리 후 관리자 페이지로 돌아가려면: 폼에 `<input type="hidden" name="_return" value="admin">`을 넣고 컨트롤러에서 스스로 판단합니다.
- **CSRF는 필수**. `Csrf::field()`가 숨김 필드를 출력하고, 처리 함수에서 `Csrf::verify()`를 호출합니다.
- `/admin/...`을 가리키는 링크는 SPA가 처리합니다. 외부 링크에는 `target="_blank"`를 추가합니다.

## 스타일

관리자 화면에 클래스 세트가 내장되어 있으니 그대로 쓰고, 따로 복사하지 마세요:

| 클래스 | 용도 |
| --- | --- |
| `a-card` | 흰색 카드 컨테이너 |
| `a-table` | 테이블 |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | 버튼 |
| `a-input` / `a-select` / `a-textarea` | 폼 컨트롤 |
| `a-field` | 레이블 + 컨트롤 래퍼 |
| `a-tabs` | 탭 바 |
| `a-empty` | 빈 상태 |

추가 CSS / JS가 필요하면:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

둘 다 관리자 레이아웃에서만 출력됩니다. 경로는 사이트 루트 기준이며, 플러그인 디렉터리가 아닙니다.

## 코어 관리자 페이지 수정

관리자 화면의 모든 목록은 `filter`를 열어두므로 플러그인이 데이터에 무언가를 추가할 수 있습니다(코어 필드의 의미는 지울 수 없음):

| 훅 | 받는 것 | 추가하는 것 |
| --- | --- | --- |
| `admin.menu.items` | 사이드바 메뉴 항목 | 사용자 정의 메뉴 항목(`pages` 등록표에 들어가지 않는 종류) |
| `admin.dashboard.stats` | 개요 페이지의 통계 숫자 | 사이트 기준에 맞춰 특수 계정을 빼기 |
| `admin.dashboard.cards` | 개요 페이지의 통계 카드 | 플러그인 자체의 카운터 카드 |
| `admin.dashboard.online` | 온라인 사용자 | 온라인 목록 필터링 |
| `admin.dashboard.recent_logs` | 최근 활동 | 최근 로그 필터링 |
| `admin.dashboard.site` | 개요 페이지의 사이트 정보 블록 | 실행 상태, 버전 같은 보완 정보 |
| `admin.dashboard.news` | 개요 페이지의 뉴스 카드 | 플러그인 자체의 공지 / 소식 |
| `admin.dashboard.data` | 개요 데이터 전체 | 마지막 보루: 필드 또는 페이지네이션 수정 |
| `admin.site_health.tests` | 사이트 상태 검사 목록 | 플러그인 자체의 상태 검사 |
| `admin.users.query` | 사용자 목록 쿼리 | `where` / `from` / `order` 추가 |
| `admin.users.filters` | 사용자 목록 필터 옵션 | 필터 옵션 추가 |
| `admin.users.sorts` | 사용자 목록 정렬 옵션 | 정렬 방식 추가 |
| `admin.users.rows` | 사용자 목록 행 | 사용자마다 데이터 한 열 추가 |
| `admin.users.data` | 사용자 목록 데이터 전체 | 마지막 보루: 필드 또는 페이지네이션 수정 |
| `admin.user.detail` | 사용자 상세 payload | 상세 페이지에 블록 하나 추가 |
| `admin.apps.list` / `admin.apps.detail` | 앱 목록 / 상세 | 위와 동일 |
| `admin.logs.rows` | 활동 로그 행 | 위와 동일 |
| `admin.settings.data` | 설정 페이지 데이터 | 설정 페이지에 섹션 추가 |
| `admin.settings.saved` | 저장된 설정 값 | 그에 따라 저장하거나 캐시를 비우기 |
| `admin.plugin.page.body` | 플러그인 관리자 페이지의 HTML | 다른 플러그인의 페이지에 무언가 추가(드물게 사용) |

### 사용자 목록 쿼리

`admin.users.query`는 `select`, `from`, `where`, `params`, `order`, `limit`, `offset`과 `search` / `filter` / `sort` / `page`를 받아 같은 구조를 반환합니다. `where`는 SQL 조각 배열, `params`는 명명된 플레이스홀더입니다. `from`과 `order`는 그대로 SQL에 들어가므로 안전성은 플러그인이 스스로 보장해야 합니다. 연결 테이블로 필터링할 때는 `EXISTS`를 쓰고, 1대다 JOIN을 하지 마세요. 페이지네이션 합계가 중복됩니다. 필터 옵션은 `admin.users.filters`에 추가하고, 쿼리에서는 `filter`에 따라 해당 `where`를 추가합니다.

### 사이트 상태 검사 형식

`admin.site_health.tests`에 추가하는 각 항목:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description`은 플러그인이 스스로 번역합니다. 코어는 분류와 표시만 담당합니다.

개요 페이지의 뉴스 항목(`admin.dashboard.news`)은 `{id, title, date, url, priority, summary}`를 사용합니다. `priority`는 `security` / `critical` / `normal` / `feature`이며, 배지 색상에만 영향을 줍니다.

`admin.users.rows`에 필드를 추가할 때 주의: **민감한 값을 넣지 마세요**. 관리자 목록은 CSV로 내보내집니다.

## 완전한 예제

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

`save`의 주소는 `/admin/...` 페이지가 아니라 일반 POST 라우트이며, `boot`에서 등록합니다:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

관리자 폼의 POST 대상은 어떤 주소든 될 수 있습니다. `data-admin-ajax`는 JSON을 반환하기만 하면 됩니다.
