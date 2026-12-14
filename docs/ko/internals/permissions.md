<h1>권한 모델</h1>

Nomen에서 «누가 무엇을 할 수 있는가»는 **그룹 + 능력** 체계입니다. 판정은 능력만 묻고 역할은 묻지 않습니다. 이 둘을 헷갈리면 «로그인하면 볼 수 있다»거나 «관리자 페이지는 플러그인이 아무렇게나 만질 수 있다»고 쉽게 착각하게 됩니다.

참고 시스템 세 개에서 각각 한 가지씩 가져왔습니다. 능력 판정은 WordPress(`current_user_can`), 그룹 합산은 MediaWiki(`$wgGroupPermissions`), 플러그인 선언은 Flarum(확장이 스스로 ability를 등록)에서 왔습니다.

## 3계층 구조

| 계층 | 어디에 있나 | 누가 바꾸나 |
| --- | --- | --- |
| 능력 ability | 코드에 등록, 예: `users.manage` | 코어와 플러그인 |
| 그룹 group | `config/permissions.php`에서 선언; 관리자 페이지의 규칙이 `group_rules` 테이블을 덮어씀 | 사이트 관리자 |
| 사용자의 그룹 | `user_groups` 테이블 | 관리자 페이지의 사용자 상세 페이지 / CLI |

한 사용자는 동시에 여러 그룹에 속할 수 있고 능력은 합쳐집니다. 기본 그룹은 `config/permissions.php`에 있습니다:

- `*`: 암시적 그룹, 모든 요청자(로그인하지 않은 사용자 포함). 민감한 능력을 여기에 두지 마세요.
- `user`: 암시적 그룹; 로그인했고 상태가 정상인 모든 계정이 자동으로 포함됩니다.
- `administrator`: 관리자, 기본적으로 `*`(플러그인이 나중에 등록할 능력까지 전부).

`users.role`은 아직 있지만 호환 스냅샷일 뿐입니다. 판정은 그룹 기준이고, 마이그레이션을 실행하지 않은 옛 DB에서는 `role = 'admin'`이 `administrator` 그룹 소속으로 간주됩니다. `user:promote` / `user:demote`와 관리자 페이지의 «관리자 부여»는 모두 양쪽을 함께 변경합니다.

## 판정

```php
Gate::can('users.manage');                  // 当前会话
Gate::can('pages.edit', $page);             // 带上下文，走插件注册的 checker
Gate::allows('logs.view');                  // 模板友好别名
Gate::userCan($userId, 'logs.view');        // 指定用户（OAuth 令牌、CLI、后台）
```

규칙은 다음과 같은 순서입니다:

1. 사용자의 모든 그룹을 합집합합니다. **어느 그룹이든 해당 능력을 명시적으로 deny하면 거부**되고, 그렇지 않으면 어느 그룹이 allow하면 통과합니다.
1. 어떤 그룹도 이 능력을 언급하지 않음 → 기본 거부.
1. checker가 등록된 능력은 그룹 판정을 통과한 뒤에도 checker를 거쳐야 합니다(«이 레코드가 내 것인가»).
1. `gate.check` 필터 훅이 마지막으로 플러그인에게 한 표를 줍니다.

판정 결과는 요청별로 캐시되고 세션에는 들어가지 않습니다. **그룹이나 규칙을 바꾸면 현재 세션에 즉시 반영**되며 다시 로그인할 필요가 없습니다.

## 라우트 미들웨어

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);                 // 登录就行
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);       // 旧写法，等价 can:admin.access
```

미들웨어가 없는 라우트는 공개되어 익명으로 접근할 수 있습니다. 미들웨어 이름을 잘못 쓰면 500이 나고, 기본적으로 통과시키지 않습니다.

관리자 페이지 자체의 API는 능력별로 나뉘어 있습니다. 사용자 페이지는 `users.manage`, 로그 페이지는 `logs.view`, 설정 페이지는 `settings.manage`가 필요합니다…… 껍데기 `/admin`은 `admin.access`만 필요합니다. `administrator` 그룹이 `*`이므로 관리자가 보는 것은 이전과 같습니다.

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
    'label' => 'Manage pages',            // 词典键，后台网格里显示
    'description' => 'Create and edit documentation pages',
]);

// 带归属判定的能力：组授权通过后，还要过这个闭包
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
Gate::can('pages.edit', $page)   // false：不是作者
```

이 열은 관리자 페이지의 «권한» 페이지에 자동으로 나타납니다. 사이트 관리자가 어느 그룹에 부여하느냐에 따라 그 그룹만 쓸 수 있습니다. **플러그인은 코어를 고칠 필요도, 관리자 페이지에 스위치를 넣을 필요도 없습니다**.

플러그인은 자신의 리소스 귀속을 스스로 검증해야 합니다. `Gate`가 답하는 것은 «이런 종류의 것을 건드릴 수 있는가»이지 «이 레코드가 당신 것인가»가 아닙니다. 후자는 checker를 쓰거나 쿼리에서 `WHERE user_id = :me`로 처리합니다:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    // 不是自己的：给 404 而不是 403，别让人试探出「这条存在」
    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**권한을 초과하는 가장 흔한 작성 방식**은 id를 가져온 뒤 귀속을 검증하지 않고 삭제하는 것입니다. 위 코드의 핵심은 `$row['user_id'] !== $userId` 줄입니다.

## 사전 정의 역할

사이트 관리자가 능력을 한 칸씩 체크할 필요는 없습니다. `config/permissions.php`의 `roles` 섹션이 자주 쓰는 조합에 이름을 붙입니다(예: `moderator` = 사용자 관리 + 복구 검토 + 로그 보기). 관리자 페이지의 «권한» 페이지에서 그룹 + 역할을 고르면 한 번의 클릭으로 적용됩니다.

적용은 역할의 능력을 그 그룹의 allow 규칙으로 한 줄씩 쓰는 것이며, **추가만 하고 삭제는 하지 않습니다**. 적용한 뒤에도 특정 항목은 따로 바꿀 수 있습니다. 그리드와 같은 검증을 거칩니다. 암시적 그룹과 superadmin 그룹은 적용되지 않고, 보호된 능력은 여전히 sudo가 있어야 부여할 수 있습니다. 역할 정의를 바꿔도 다음 적용에만 영향을 주며, 이미 적용된 그룹을 되돌아가 수정하지 않습니다.

## 사용자가 볼 수 있는 것

사용자는 «설정 → 내가 할 수 있는 일»에서 그룹에 따라 얻는 능력 목록을 보고 이 사이트에서 자신의 계정이 무엇을 할 수 있는지 알 수 있습니다. 귀속 판정이 붙은 능력은 «내 콘텐츠만»으로 표시되고 판정 세부 사항은 펼치지 않습니다. 보호된 능력은 표시하지 않습니다.

## 명령줄

```bash
php bin/nomen group:list                       # 组、成员数、各组生效能力
php bin/nomen group:list alice                 # 某人在哪些组
php bin/nomen group:assign alice support       # 加进组
php bin/nomen group:remove alice support       # 移出组
php bin/nomen perms:list                       # 全部已注册能力
php bin/nomen group:assign alice administrator # 把自己锁在门外时的救命命令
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
- [ ] 플러그인의 새 기능은 능력을 등록하고, 사이트 관리자가 직접 설정하게 하지 않는다
- [ ] 비공개 리소스에 대한 무단 접근은 403이 아니라 404를 반환한다
