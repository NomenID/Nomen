<h1>권한 모델</h1>

Nomen에서 «누가 무엇을 할 수 있는가»는 **그룹 + 능력** 체계입니다. 판정은 능력만 묻고 역할은 묻지 않습니다. 이 둘을 헷갈리면 «로그인하면 볼 수 있다»거나 «관리자 페이지는 플러그인이 아무렇게나 만질 수 있다»고 쉽게 착각하게 됩니다.

참고 시스템 세 개에서 각각 한 가지씩 가져왔습니다. 능력 판정은 WordPress(`current_user_can`), 그룹 합산은 MediaWiki(`$wgGroupPermissions`), 플러그인 선언은 Flarum(확장이 스스로 ability를 등록)에서 왔습니다.

## 3계층 구조

| 계층 | 어디에 있나 | 누가 바꾸나 |
| --- | --- | --- |
| 능력 ability | 코드에 등록, 예: `users.manage` | 코어와 플러그인 |
| 그룹 group | 기본 제공 그룹은 `config/permissions.php`에 선언하고, 관리자 페이지에서 만든 그룹은 `permission_groups`에 저장합니다. 규칙 덮어쓰기는 `group_rules` 테이블에 씁니다 | 사이트 관리자 |
| 사용자의 그룹 | `user_groups` 테이블 | 관리자 페이지의 사용자 상세 페이지 / CLI |

한 사용자는 동시에 여러 그룹에 속할 수 있고 능력은 합쳐집니다. 기본 그룹은 `config/permissions.php`에 있습니다:

- `*`: 암시적 그룹, 모든 요청자(로그인하지 않은 사용자 포함). 민감한 능력을 여기에 두지 마세요.
- `user`: 암시적 그룹; 로그인했고 상태가 정상인 모든 계정이 자동으로 포함됩니다.
- `administrator`: 관리자, 기본적으로 `*`(플러그인이 나중에 등록할 능력까지 전부).

`users.role`은 아직 있지만 호환 스냅샷일 뿐입니다. 판정은 그룹 기준이고, 마이그레이션을 실행하지 않은 옛 DB에서는 `role = 'admin'`이 `administrator` 그룹 소속으로 간주됩니다. `user:promote` / `user:demote`와 관리자 페이지의 «관리자 부여»는 모두 양쪽을 함께 변경합니다.

## 판정

```php
Gate::can('users.manage');
Gate::can('pages.edit', $page);
Gate::allows('logs.view');
Gate::userCan($userId, 'logs.view');
Gate::userCanAny($userId, ['users.view', 'users.manage']); // 어떤 능력이든 하나만 통과하면 됨
```

규칙은 다음과 같은 순서입니다:

1. 사용자의 모든 그룹을 합집합합니다. **어느 그룹이든 해당 능력을 명시적으로 deny하면 거부**되고, 그렇지 않으면 어느 그룹이 allow하면 통과합니다.
1. 어떤 그룹도 이 능력을 언급하지 않음 → 기본 거부.
1. checker가 등록된 능력은 그룹 판정을 통과한 뒤에도 checker를 거쳐야 합니다(«이 레코드가 내 것인가»).
1. `gate.check` 필터 훅이 마지막으로 플러그인에게 한 표를 줍니다.

판정 결과는 요청별로 캐시되고 세션에는 들어가지 않습니다. **그룹이나 규칙을 바꾸면 현재 세션에 즉시 반영**되며 다시 로그인할 필요가 없습니다.

## 조회와 개인정보

보는 것도 권한이며, 읽기와 쓰기는 분리되어 있습니다:

| 능력 | 볼 수 있는 것 / 할 수 있는 것 |
| --- | --- |
| `users.view` | 사용자 목록과 기본 정보 |
| `users.view.private` | 이메일, 생일, 국가/지역, 성별, 로그인 / 활성 IP, 그리고 로그인 방식, 승인된 앱, 복구 기록, 가족 관계 |
| `users.manage` | 계정 생성, 활성화/비활성화, 비밀번호 재설정, 발송 스위치, 2단계 인증 정책 |
| `users.groups` | 사용자의 그룹과 administrator 여부 변경 |
| `permissions.manage` | 권한 그리드와 사용자 지정 그룹 조회 및 변경 |

사용자 목록과 상세 정보에는 `users.view`, `users.manage`, `users.groups` 중 하나가 필요합니다. `users.view.private`가 없으면 서버가 비공개 필드를 바로 제거하며 이메일 검색도 사용할 수 없습니다. 로그는 여전히 별도로 `logs.view`가 필요하고, 개요 페이지의 로그, 온라인 사용자, 사이트 상태, Redis, 통계 카드도 각자의 능력에 따라 표시됩니다.

## 라우트 미들웨어

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);
```

미들웨어가 없는 라우트는 공개이며 익명으로 접근할 수 있습니다. 미들웨어 이름을 잘못 쓰면 500이 나고 기본적으로 허용되지 않습니다. `can:pages.view|pages.manage`는 어떤 능력이든 하나만 통과하면 된다는 뜻입니다.

관리자 페이지 자체의 엔드포인트는 능력별로 나뉘었습니다. 사용자 목록과 상세에는 `users.view`, `users.manage`, `users.groups`, 로그 페이지에는 `logs.view`, 설정 페이지에는 `settings.manage`, 권한 페이지에는 `permissions.manage`가 필요합니다… 셸 `/admin`에는 `admin.access`만 필요합니다. `administrator` 그룹은 `*`이므로 관리자가 보는 것은 이전과 같습니다.

## 사이트 API

`Api::action/list/meta/prop`의 세 번째 인자:

| access | 누구 |
| --- | --- |
| `public` | 익명으로 읽기 가능 |
| `admin` | `admin.access`: 관리자 세션, 또는 **관리자**의 OAuth Bearer 토큰 |
| 능력 이름(예: `users.manage`) | 세션 또는 토큰의 사용자가 그 능력을 보유 |

access 이름을 잘못 쓰면 500이 나고, 기본적으로 통과시키지 않습니다.

## OAuth / OIDC의 스코프

| scope | 무엇을 주는가 |
| --- | --- |
| `openid` | `sub`(앱 단위 식별자) |
| `profile` | 닉네임, 아바타 |
| `email` | 검증된 이메일 |

**스코프는 앱이 보는 것이지 사용자에게 보이는 권한이 아닙니다**. 이 능력 체계와는 직교하는 차원입니다. 사용자가 확인 페이지에서 보는 것은 이 몇 가지뿐입니다. «사용자가 비밀번호를 바꿀 수 있는가» 같은 것은 스코프의 관할이 아닙니다.

`sub`는 앱별로 생성되므로(`user_app_subjects`) 같은 사용자라도 앱마다 다른 신원입니다. 앱끼리 이 값으로 계정을 연결할 수 없습니다.

## 플러그인: 능력을 선언하고, 스스로 관리자를 판단하지 마세요

플러그인은 자신의 능력을 등록합니다(`boot()`에서 호출):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',
    'description' => 'Create and edit documentation pages',
]);

Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

«자신의 콘텐츠만 다루기»에는 준비된 `Permissions::owns()`를 쓰고 클로저를 직접 작성하지 마세요. 이것은 필드로 리소스 작성자를 비교하며, 관리 권한이 있는 사람도 통과시킬 수 있습니다:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

두 번째 인자에 관리 능력 이름을 넣으면 보유자가 남의 콘텐츠도 편집할 수 있고, 비워 두면 작성자 본인만 인정됩니다. `owns()`는 배열과 객체 모두 받습니다.

그리고:

```php
Gate::can('pages.edit', $page)
```

이 열은 관리자 페이지의 «권한» 페이지에 자동으로 나타납니다. 사이트 관리자가 어느 그룹에 부여하느냐에 따라 그 그룹만 쓸 수 있습니다. **플러그인은 코어를 고칠 필요도, 관리자 페이지에 스위치를 넣을 필요도 없습니다**.

플러그인은 자신의 리소스 귀속을 스스로 검증해야 합니다. `Gate`가 답하는 것은 «이런 종류의 것을 건드릴 수 있는가»이지 «이 레코드가 당신 것인가»가 아닙니다. 후자는 checker를 쓰거나 쿼리에서 `WHERE user_id = :me`로 처리합니다:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**권한을 초과하는 가장 흔한 작성 방식**은 id를 가져온 뒤 귀속을 검증하지 않고 삭제하는 것입니다. 위 코드의 핵심은 `$row['user_id'] !== $userId` 줄입니다.

플러그인이 권한 체계에 연결되는 진입점:

- 관리 페이지에는 `ability`를 적습니다(매니페스트의 `adminPages.<slug>.ability` 또는 `Admin::page()['ability']`). 메뉴, 엔드포인트 라우트, 컨트롤러 모두 이 값으로 막힙니다.
- 특수 페이지의 `access`에는 `can:bookmarks.manage`(또는 `can:a|b`)를 적을 수 있으며, 로그인과 관리자 판별을 직접 작성할 필요가 없습니다.
- 코드에서는 `Gate::canAny()` / `Gate::userCanAny()`로 “어떤 능력이든”을 판별하고, `Permissions::canManageTarget()` / `canGrantGroup()`로 작업 경계를 판별합니다.
- 필터 훅 `gate.groups`는 판별 전에 사용자의 그룹을 추가/제거합니다(SSO 매핑, 외부 디렉터리). `permissions.changed`는 규칙, 역할, 사용자 지정 그룹, 멤버십 소속이 변경된 뒤 발생하며 캐시 정리나 외부 시스템 동기화에 사용합니다.
- 사용자 지정 그룹과 규칙은 관리자 엔드포인트를 쓰거나 `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()`를 호출할 수 있습니다(현재 작업자 id를 전달하며, 검증은 관리자 페이지와 동일).

## 사전 정의 역할

사이트 관리자가 능력을 한 칸씩 체크할 필요는 없습니다. `config/permissions.php`의 `roles` 섹션이 자주 쓰는 조합에 이름을 붙입니다(예: `moderator` = 사용자 관리 + 복구 검토 + 로그 보기). 관리자 페이지의 «권한» 페이지에서 그룹 + 역할을 고르면 한 번의 클릭으로 적용됩니다.

적용은 역할의 능력을 그 그룹의 allow 규칙으로 한 줄씩 쓰는 것이며, **추가만 하고 삭제는 하지 않습니다**. 적용한 뒤에도 특정 항목은 따로 바꿀 수 있습니다. 그리드와 같은 검증을 거칩니다. 암시적 그룹과 superadmin 그룹은 적용되지 않고, 보호된 능력은 여전히 sudo가 있어야 부여할 수 있습니다. 역할 정의를 바꿔도 다음 적용에만 영향을 주며, 이미 적용된 그룹을 되돌아가 수정하지 않습니다.

## 사용자 지정 그룹

관리자 페이지의 “권한” 화면에서 사용자 지정 그룹을 새로 만들고 이름을 바꾸고 삭제할 수 있습니다(`permission_groups`에 저장). 기본 제공 그룹은 여전히 설정에 적습니다. 빈 그룹만 삭제할 수 있으며, 기본 제공 그룹과 `superadmin`은 삭제할 수 없습니다. 규칙은 평소대로 `group_rules`에 적습니다.

## 위임 경계

관리자가 곧 권한 관리자인 것은 아닙니다. 모든 동작은 능력과 범위를 모두 충족해야 합니다:

- 권한 그리드를 변경하려면 `permissions.manage`가 필요합니다. 부여는 자신이 가진 능력만 가능하며(와일드카드는 현재 등록된 능력으로 펼쳐 하나씩 검사), 자신의 능력을 넘는 그룹의 규칙은 변경할 수 없습니다. 보호된 능력은 여전히 `sudo.access`만 인정합니다.
- 그룹을 변경하려면 `users.groups`가 필요합니다. 자신이 커버할 수 있는 그룹만 추가할 수 있고, 자신의 능력보다 높은 계정은 변경할 수 없으며(슈퍼 관리자 제외), 자신의 그룹은 변경할 수 없고, 마지막 root는 해제할 수 없습니다.
- 계정 수정(비밀번호 재설정, 2단계 인증 정책, 비활성화 등)의 대상 계정은 작업자보다 권한이 높을 수 없습니다. 관리자 삭제에는 여전히 `users.delete.any`가 필요합니다.

## 사용자가 볼 수 있는 것

사용자는 «설정 → 내가 할 수 있는 일»에서 그룹에 따라 얻는 능력 목록을 보고 이 사이트에서 자신의 계정이 무엇을 할 수 있는지 알 수 있습니다. 귀속 판정이 붙은 능력은 «내 콘텐츠만»으로 표시되고 판정 세부 사항은 펼치지 않습니다. 보호된 능력은 표시하지 않습니다.

## 명령줄

```bash
php bin/nomen group:list
php bin/nomen group:list alice
php bin/nomen group:assign alice support
php bin/nomen group:remove alice support
php bin/nomen perms:list
php bin/nomen group:assign alice administrator
```

관리자 페이지의 그리드에서는 `administrator` 그룹을 «아무것도 허용 안 함»으로 바꿀 수 있습니다. 그게 사이트 관리자의 자유입니다. 정말 잠기면 마지막 명령으로 구출하세요.

## 가족과 미성년자

`guardians` 기능을 켜면 **관계**라는 층이 하나 더 생깁니다. 이것은 능력이 아닙니다:

- 미성년자 계정은 가족 그룹에 속합니다. 보호자는 아이의 일부 정보를 볼 수 있고 아이를 대신해 동의할 수 있습니다.
- 아이 계정에 자체 검증 이메일이 없으면, 부모의 확인(`consent_at`)도 검증 게이트를 통과한 것으로 칩니다.
- 이 관계는 `family_members`에 저장되고, `FamilyHelper`에 준비된 판단 함수가 있습니다.

«보호자만 볼 수 있는» 것을 만드는 플러그인은 `FamilyHelper`를 쓰세요. 관계 판단을 SQL로 직접 작성하지 마세요.

## 이것이 아닌 것

- **훅은 권한이 아닙니다**. `run` 훅이 `false`를 반환하면 이후 콜백을 중단할 수 있지만, «이 사람이 로그인할 수 있는가»를 판정하는 데는 쓸 수 없습니다.
- **스킨은 권한이 아닙니다**. 스킨은 생김새만 정합니다. 템플릿이 받는 데이터는 컨트롤러가 줍니다. 스킨은 버튼 하나를 숨길 수 있지만 API는 숨길 수 없습니다.
- **메뉴 숨기기는 권한이 아닙니다**. `menu => false`는 사이드바에 안 나오게 할 뿐입니다. 주소는 여전히 접근할 수 있고, 막으려면 미들웨어나 `access`를 추가해야 합니다.
- **`users.role`은 권한의 원천이 아닙니다**. 호환 스냅샷이고 판정은 그룹을 봅니다. 둘이 어긋나면 그룹과 `role`의 합집합이 우선합니다.

## 체크리스트

- [ ] 데이터를 바꾸는 모든 라우트에 `auth`(또는 더 엄격한 것)가 있다
- [ ] 모든 POST가 `Csrf::verify()`를 호출한다
- [ ] id로 데이터를 가져올 때마다 귀속을 검증한다
- [ ] 관리 API는 미들웨어(`can:xxx` / `admin`)를 쓰고, 함수 안에 `if (!isAdmin()) return 404;`를 손으로 쓰지 않는다
- [ ] 비공개 필드를 조회하는 엔드포인트에는 `users.view.private`가 별도로 필요하며, “관리자 페이지에 들어갈 수 있으면 볼 수 있다”는 뜻이 아닙니다
- [ ] 부여 관련 작업은 작업자에게 이 능력이 있는지, 대상 계정이 자신보다 높은지 확인하며, 메뉴나 역할 이름만 보지 않습니다
- [ ] 플러그인의 새 기능은 능력을 등록하고, 사이트 관리자가 직접 설정하게 하지 않는다
- [ ] 비공개 리소스에 대한 무단 접근은 403이 아니라 404를 반환한다
