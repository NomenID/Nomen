<h1>Bot 키</h1>

스크립트, CI 작업 또는 AI 도구용 제한 키입니다. 키는 이 사이트에서만 발급됩니다. 리소스 사이트는 키를 받으면 이곳으로 돌아와 검증합니다. 이 사이트는 리소스 사이트를 대신해 실제 작업을 실행하지 않습니다.

선택 기능이며 기본적으로 꺼져 있습니다. 켜는 방법: `config/installed.php`의 `features`에 `'botkeys' => true`를 추가하거나 `FEATURE_BOTKEYS=1`을 설정합니다. 새로 설치한 사이트는 설치 마법사의 «확장» 단계에서 체크할 수 있습니다.

## 키

- 형식: `clbk_` + 43자리 무작위 문자열. 생성 시 한 번만 표시되며 데이터베이스에는 SHA-256 해시만 저장됩니다.
- 각 키는 한 사용자에게 속하며 여러 플랫폼을 동시에 커버할 수 있습니다(이 사이트 / 에코시스템 사이트). 각 플랫폼은 자체 scope 세트와 선택적 리소스 허용 목록을 가집니다.
- 유효 기간은 발급 시 고정되며 이후에는 조회만 가능합니다: 일 단위(기본 30, 옵션 1 / 7 / 30 / 90), 지정된 종료 날짜, 또는 무기한(사이트 구성 `ttl.allow_never`가 꺼져 있으면 이 옵션이 사라집니다). 기본 상한은 90일이며 `ttl.max_days`는 최대 365까지 올릴 수 있습니다.
- 만료된 키는 자동으로 해지됩니다: 스케줄러가 매시간 유효 기간이 지난 키를 `expired`로 표시합니다. 검증 엔드포인트는 애초에 만료 키를 거부하므로 이 단계는 목록의 상태 표시를 정확하게 유지하기 위한 것입니다.
- 발급 후 이름, 플랫폼, 권한, 리소스 허용 목록, «전체 액세스» 스위치를 변경할 수 있습니다. 이미 해지되거나 만료된 키는 이름만 변경할 수 있습니다.
- 전체 액세스는 키별 스위치입니다: 켜면 해당 키 범위 내의 쓰기 작업이 작업별 승인 없이 직접 실행됩니다(파괴적 작업도 포함). 발급 시와 편집 시 모두 5초 위험 경고를 끝까지 읽어야 하며 카운트다운은 프런트엔드에만 있습니다.
- 해지는 즉시 적용됩니다. 해지 또는 만료 후 페이지에서 «삭제»할 수 있습니다 — 키의 행만 삭제되며 활동 로그와 승인 기록은 남습니다.
- 진입 경로: **설정 → Bot keys**(`/settings/bot`). `/bot`은 새 주소로 리디렉션하며 승인 페이지는 여전히 `/bot/approvals/{uid}`에 있습니다.

키 발급 및 관리 웹 페이지에는 `features.botkeys`가 켜져 있어야 합니다. OAuth 앱이 사용자에게 키를 발급하려면 `bot.keys`를 앱의 클라이언트 scope에 등록하고 `config/botkeys.php`의 `clients`에서 해당 audience에 매핑해야 합니다(플러그인도 `bot.clients` 훅으로 등록할 수 있습니다 — 아래 «확장 지점» 참조). 앱이 발급한 키는 그 앱 자신의 플랫폼에만 남을 수 있으며 사용자도 페이지에서 다른 플랫폼으로 옮길 수 없습니다.

`bot.keys`는 권한 부여 페이지에서 **높은 위험**으로 표시됩니다: 기본적으로 체크되어 있지 않으며 체크하려면 제출 전에 한 번 더 확인이 필요합니다. 위험 등급은 [OpenID Connect](oidc.nomen)의 «scope와 위험»에 있습니다. 빠른 로그인 플러그인이 설치된 사이트에서는 퍼스트파티 앱이 확인 페이지 전체를 건너뛰므로 사용자는 이 알림을 볼 수 없습니다.

## 사용자가 어떻게 사용하는지

**설정 → Bot keys**를 열고 이름을 입력하고 플랫폼을 체크하고 각 플랫폼에서 «리소스 → 수준» 순으로 권한을 선택합니다(없음 / 읽기 / 쓰기, 쓰기는 읽기를 포함). 필요하면 사이트 허용 목록을 체크하고 마지막으로 유효 기간을 선택합니다. 이 키의 쓰기 작업을 승인 없이 하려면 «전체 액세스 허용»을 켜고 5초 경고를 읽은 후 확인합니다. 키는 한 번만 표시됩니다.

각 플랫폼의 권한 표 아래에는 고정된 행 «이 BotKey가 만든 콘텐츠»가 있으며 항상 체크되어 있고 해제할 수 없습니다. 이 행은 이 키가 도달할 수 있는 리소스만 넓힐 뿐 추가 권한을 부여하지 않습니다: 읽기만 선택하면 자신이 만든 것도 읽기 전용이며 쓰기 권한이 있으면 자신이 만든 것은 사이트 허용 목록의 제한을 받지 않습니다.

목록에는 각 키의 상태(활성 / 만료 / 해지), 플랫폼, 권한 요약, 생성 시간, 만료 시간, 마지막 사용 시간이 표시됩니다. 활성 키는 편집하거나 해지할 수 있고 만료되거나 해지된 키는 삭제할 수 있습니다.

기본적으로 봇의 쓰기 호출은 직접 실행되지 않습니다: 봇은 `202`와 승인 주소를 받고, 사용자가 `/bot/approvals/{uid}`에서 요약을 검토한 뒤 승인하면 서버가 저장된 입력을 실행하고 봇이 결과를 폴링합니다. 키에 전체 액세스가 있으면 이 단계는 건너뜁니다.

승인 전에는 본인 확인이 필요합니다: 2FA를 켠 경우 최근 10분 이내에 검증을 거쳤어야 하고, 끈 경우 최근 10분 이내에 다시 로그인했어야 합니다.

## 이 사이트의 예시 scope

코어에는 «이 사이트 작업» 세트 하나만 내장되어 있으며 제3자 사이트 업무는 포함되지 않습니다:

| scope | 리소스 그룹 | 수준 | 할 수 있는 일 |
| --- | --- | --- | --- |
| `site.authorizations.read` | 권한 부여된 앱 | 읽기 | 현재 사용자가 권한을 부여한 앱을 나열 |
| `site.authorizations.revoke` | 권한 부여된 앱 | 쓰기 | 앱의 권한 부여와 토큰을 해지 |
| `site.apps.read` | 개발자 앱 | 읽기 | 자신이 소유한 오픈 플랫폼 앱을 나열 |
| `site.apps.write` | 개발자 앱 | 쓰기 | 자신이 소유한 오픈 플랫폼 앱을 생성 / 수정 / 삭제 |

모든 쓰기는 승인을 거칩니다: 봇이 `POST /bot-api/v1/actions`를 호출하면 `202`와 승인 주소를 받고, 사용자가 승인하면 서버가 저장된 입력을 실행하며 봇이 `GET /bot-api/v1/operations/{uid}`를 폴링합니다.

키를 통해 만든 오픈 플랫폼 앱은 `oauth_clients.created_by_bot_key`에 키의 uid를 기록합니다. `apps.list` 응답에서 `owned_by_key`가 어떤 앱을 이 키가 직접 만들었는지 표시합니다.

## 확장 지점

코어는 네 가지 — 플랫폼, 권한, 리소스, 승인 — 모두에 훅을 남겨 두어 플러그인이 코어 코드를 건드릴 필요가 없습니다:

| 훅 | 유형 | 용도 |
| --- | --- | --- |
| `bot.scopes` | filter | 에코시스템 플랫폼용 audience / scope를 추가하거나 label / risk / group을 변경 |
| `bot.clients` | filter | 사이트 구성을 건드리지 않고 «OAuth 클라이언트 → 발급 가능한 플랫폼» 매핑을 추가 |
| `bot.resources` | filter | 플랫폼의 리소스 목록을 인수하며 `null`을 반환할 때만 구성의 provider를 사용 |
| `bot.resource.allowed` | filter | `sites` 외의 리소스 유형(프로젝트 / 리포지토리 / 채널)을 검증 |
| `bot.key.create` | filter | 생성 전에 `plan`(이름, 플랫폼, 유효 기간, `full_access`)을 확인 / 수정하거나 예외를 던져 거부 |
| `bot.action` | filter | 이 사이트의 작업을 등록, 교체, 제거 |
| `bot.action.approval` | filter | 작업이 이번에 승인이 필요한지 결정 |
| `bot.approval.ttl` | filter | 승인 유효 기간 조정(60–3600초) |
| `bot.verify` | filter | 검증 응답이 리소스 사이트로 돌아가기 전에 판정을 변경 |

몇 가지 규칙:

- **리소스 목록**: `bot.resources`의 초기값은 `null`입니다. 플러그인이 배열을 반환하면 인수합니다(빈 배열은 플랫폼에 선택 가능한 리소스가 없고 provider에 요청하지 않음을 뜻합니다). `null`을 반환할 때만 `config/botkeys.php`의 `provider`를 사용합니다. 플러그인의 새 플랫폼은 `bot.scopes`에 `resources.label`만 있으면 발급 페이지가 해당 블록을 렌더링합니다.
- **sites 외 리소스**: `bot.resource.allowed`는 코어가 계산한 부울 값을 받아 허용하거나 거부할 수 있습니다. 리소스 사이트가 `/bot-api/verify`를 호출할 때도 `resource` 문자열 하나만 전달하며, 해석 방식은 플러그인과 리소스 사이트가 협의합니다.
- **생성 전 검사**: `bot.key.create`가 반환한 `plan`은 코어가 다시 검증합니다 — 플러그인은 이를 이용해 존재하지 않는 scope를 추가하거나, 클라이언트에 다른 플랫폼을 붙이거나, 유효 기간을 사이트 상한 이상으로 늘릴 수 없습니다.
- **승인 정책**: `BotActions::register()`의 6번째 인자는 `'always'` / `'never'` / 콜백이 될 수 있습니다. 기본은 위험도를 따릅니다(읽기는 직접 실행, 쓰기와 파괴적 작업은 승인 필요). `bot.action.approval`이 마지막 관문이며 `false`를 반환하면 파괴적 작업도 직접 실행되므로 연결하기 전에 잘 생각하세요.
- **전체 액세스**: 키에 `full_access`가 있으면 기본 승인이 완전히 건너뛰어집니다(파괴적 포함). 플러그인은 그래도 `bot.action.approval`에서 `true`를 반환해 작업을 승인으로 되돌릴 수 있습니다. 이 스위치는 키의 scope를 넓히지 않으며 매번 사람에게 묻는 것을 멈출 뿐입니다.
- **이벤트 보존**: 스케줄러가 매시간 `events.retention_days`에 따라 `bot_events`를 정리합니다(기본 90일, `0`은 정리 안 함).

## 리소스 사이트용 구성

사이트 전용 파일 `config/botkeys.php`(업그레이드 시 덮어쓰지 않음):

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- `scopes`의 키가 리소스 사이트가 인식하는 scope입니다. 리소스 사이트에도 동일한 카탈로그가 있으며 양쪽 모두 이 사이트의 `/bot-api/scopes?audience=...` 응답을 기준으로 합니다.
- `group` / `level`은 선택 사항입니다: 작성하면 권한 표의 한 행으로 합쳐지고 `level`은 `read` 또는 `write`가 됩니다. 작성하지 않으면 기존 배치처럼 scope마다 한 행이 됩니다. `own`은 코어가 자동으로 추가하므로 여기서 선언할 필요가 없습니다.
- `resources`는 «사이트별 선택»이 필요한 audience에만 작성합니다. `provider`는 리소스 사이트의 읽기 전용 목록 엔드포인트이며 요청에는 `X-Bot-Key`가 포함됩니다(값은 `provider_key_env`가 가리키는 환경 변수에서 옵니다).
- `clients`는 어떤 OAuth 앱이 어떤 audience에 키를 발급할 수 있는지 결정합니다. 등록되지 않은 클라이언트는 `bot.keys`를 받지 못합니다.

## 검증 엔드포인트

리소스 사이트는 자체 OAuth `client_id` / `client_secret`으로 Basic 인증을 수행합니다:

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

응답:

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes`와 `key.resources`에는 호출자의 플랫폼만 포함됩니다. `key.uid`는 리소스 사이트가 «이것을 어떤 키가 만들었는지» 기록하는 기준이며 `can_manage_own`은 단순히 `own`이 목록에 있는지 여부입니다. 유효하지 않거나 만료되거나 해지된 키는 `200` + `{"active": false}`를 반환하고 잘못된 클라이언트 자격 증명은 `401`을 반환합니다. `sub`와 `id`는 모두 호출 클라이언트별로 생성되는 앱 범위의 주체이며 `/api/userinfo`와 일치합니다.

## 리소스 사이트 통합 체크리스트

1. Nomen / ID 관리자에서 리소스 사이트의 OAuth 클라이언트에 `bot.keys`를 추가합니다.
1. `config/botkeys.php`의 `audiences` 아래에 scope 카탈로그를 정의하고 `clients`에서 클라이언트를 audience에 매핑합니다.
1. 리소스 사이트는 `client_id` / `client_secret`을 서버 측 구성에만 저장합니다.
1. 모든 요청에서 먼저 `/bot-api/verify`를 scope와 resource를 모두 포함해 호출합니다.
1. `user.sub`를 리소스 사이트의 로컬 계정에 매핑합니다. 로컬 계정이 없으면 사용자에게 한 번 로그인하라고 안내합니다.
1. 리소스를 만들 때 `key.uid`를 작성자로 저장합니다. 수정 / 삭제 가능 여부를 판단할 때 `scope_ok` 외에도 «이 키가 만들었는지» 확인합니다.
1. 쓰기 작업을 큐에 넣고 `202` + 승인 주소를 반환합니다. 실행 전에 키와 페이로드 해시를 다시 검증합니다.
1. 승인 페이지에 작업 요약, 소스 IP, 키 접두사를 표시하고 승인 전에 최근 로그인을 요구합니다.
1. 이벤트를 기록하되 원시 키는 절대 기록하지 않습니다.

## 문제 해결

| 증상 | 먼저 확인 |
| --- | --- |
| `active:false` | 키가 만료되거나 해지되었거나 이 플랫폼이 키에 없음 |
| `scope_ok:false` | 요청한 scope가 키의 해당 플랫폼 권한에 없음 |
| `resource_ok:false` | 리소스가 발급 시 체크한 허용 목록에 없고 이 키가 만든 것도 아님 |
| 401 | 리소스 사이트의 `client_id` / `client_secret`이 틀림 |
| 503 | 리소스 사이트가 검증 엔드포인트에 연결할 수 없거나 자체 구성이 완전하지 않음 |
| 사용자가 일치하지 않음 | 사용자가 리소스 사이트에 로그인한 적이 없거나 `sub` 매핑이 없음 |
| 목록의 상태가 틀림 | 스케줄러가 실행되지 않음: crontab이 매분 `php bin/nomen schedule run`을 호출해야 함 |

## 플러그인 훅

- `bot.scopes`: audience / scope를 추가 또는 수정.
- `bot.clients`: OAuth 클라이언트 → 플랫폼 매핑을 추가.
- `bot.resources`: 발급 페이지의 리소스 목록을 인수하며 `null`을 반환하면 provider를 사용.
- `bot.resource.allowed`: `sites` 외의 리소스 유형을 검증.
- `bot.key.create`: 생성 전에 검증 / 강화하며 예외를 던져 거부할 수 있음.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: 발급, 편집, 해지, 삭제 이후.
- `bot.verify`: 검증 응답을 반환하기 전에 판정을 바꿀 수 있음.
- `bot.action`: 이 사이트의 작업을 등록 또는 교체.
- `bot.action.approval`: 이 작업에 승인이 필요한지 결정.
- `bot.approval.ttl`: 승인 유효 기간을 조정.
- `bot.approval.decide`: 사용자가 승인하거나 거부한 후.
- `bot.event`: 이벤트가 기록된 후.

## 보안 경계

- 원시 키는 정확히 한 번만 표시되며 로그나 활동 기록에 기록되지 않습니다.
- BotKey는 OAuth 토큰이 아닙니다. `/api/userinfo`, 비밀번호 변경, 2FA, 관리 엔드포인트가 이를 받아들이지 않습니다.
- 플랫폼, 권한, 리소스 허용 목록은 발급 후 강화할 수 있습니다. 유효 기간은 연장할 수 없으니 새 키를 발급하세요.
- 모든 쓰기 작업에는 승인이 필요하며 승인은 입력의 SHA-256 해시에 묶여 있습니다. 승인 후 내용을 바꿔도 효과가 없습니다.
- 각 AI 도구에 별도의 키를 주고 최소 scope와 최단 유효 기간으로 발급한 뒤 작업이 끝나면 해지하세요.
