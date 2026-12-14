# 데이터 테이블: Bot 키

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하면 됩니다. 수동으로 수정하면 덮어써집니다.
>
> 출처: `database/schema.sql` 및 `docs-internal/docmeta/tables.json`

## Bot 키

### bot_keys

BotKey 기본 테이블. 원본 키의 SHA-256 해시만 저장합니다. 플랫폼, scope, 리소스 허용 목록, 만료 시간이 모두 여기에 있습니다. 키 하나로 여러 플랫폼을 동시에 다룰 수 있습니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `key_uid` | CHAR(26) | 아니요 | — | 외부 식별 번호(26자리 ULID). URL과 로그에서 사용되며 해시는 노출되지 않습니다 |
| `token_hash` | VARCHAR(128) | 아니요 | — | 원본 키의 SHA-256 해시. 평문은 생성 시 한 번만 반환됩니다 |
| `token_prefix` | VARCHAR(16) | 아니요 | — | 키 접두사. 페이지에서 어떤 키인지 식별하는 데 사용되며 검증에는 참여하지 않습니다 |
| `user_id` | INT | 아니요 | — | 소유 계정(`users.id`) |
| `name` | VARCHAR(80) | 아니요 | — | — |
| `audience` | VARCHAR(32) | 아니요 | — | 기본 플랫폼(여러 개일 때는 첫 번째). 전체 목록은 scopes의 키를 참조 |
| `scopes` | TEXT | 아니요 | — | 플랫폼 → scope 목록의 JSON 매핑. 예: `{"local":["site.apps.read","own"]}`. 이전 데이터는 scope 배열이며, 읽을 때 audience에 따라 환산됩니다 |
| `resources` | TEXT | 예 | NULL | 플랫폼별로 그룹화된 리소스 허용 목록(JSON, 예: `{"space":{"sites":["my-site"]}}`). 이전 데이터는 `{"sites":[...]}`입니다 |
| `full_access` | TINYINT(1) | 아니요 | 0 | — |
| `created_by_client_id` | VARCHAR(64) | 예 | NULL | 발급한 OAuth 앱. 비어 있지 않으면 이 키는 해당 플랫폼에만 머무를 수 있습니다 |
| `expires_at` | DATETIME | 아니요 | — | 일시 |
| `last_used_at` | DATETIME | 예 | NULL | 일시 |
| `last_ip` | VARCHAR(45) | 예 | NULL | — |
| `revoked_at` | DATETIME | 예 | NULL | 일시 |
| `revoked_reason` | VARCHAR(16) | 예 | NULL | `manual` = 수동 폐기, `expired` = 만료 시 자동 폐기 |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |
| `updated_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 마지막 수정 시간 |

인덱스: 기본 키 `PRIMARY`(id); 고유 `uk_bot_keys_uid`(key_uid); 고유 `uk_bot_keys_hash`(token_hash); 일반 `idx_bot_keys_user`(user_id); 일반 `idx_bot_keys_expires`(expires_at)

### bot_approvals

이 사이트의 BotKey 승인 이벤트. payload와 해시는 생성 시 고정되며, 승인 후 실행되는 것은 바로 이 내용입니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `approval_uid` | CHAR(26) | 아니요 | — | — |
| `key_id` | INT | 아니요 | — | — |
| `key_uid` | CHAR(26) | 아니요 | — | — |
| `user_id` | INT | 아니요 | — | 소유 계정(`users.id`) |
| `audience` | VARCHAR(32) | 아니요 | — | — |
| `scope` | VARCHAR(96) | 아니요 | — | — |
| `action` | VARCHAR(64) | 아니요 | — | — |
| `summary` | TEXT | 아니요 | — | — |
| `payload` | TEXT | 아니요 | — | — |
| `payload_hash` | CHAR(64) | 아니요 | — | 작업 + 입력 내용의 SHA-256. 승인과 실행 모두 이를 기준으로 합니다 |
| `status` | VARCHAR(16) | 아니요 | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | 예 | NULL | — |
| `user_agent` | VARCHAR(255) | 예 | NULL | 클라이언트 UA |
| `expires_at` | DATETIME | 아니요 | — | 일시 |
| `decided_at` | DATETIME | 예 | NULL | 일시 |
| `decided_ip` | VARCHAR(45) | 예 | NULL | — |
| `executed_at` | DATETIME | 예 | NULL | 일시 |
| `result` | MEDIUMTEXT | 예 | NULL | — |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 기본 키 `PRIMARY`(id); 고유 `uk_bot_approvals_uid`(approval_uid); 일반 `idx_bot_approvals_key`(key_id); 일반 `idx_bot_approvals_user_status`(user_id, status); 일반 `idx_bot_approvals_hash`(payload_hash); 일반 `idx_bot_approvals_expires`(expires_at)

### bot_events

BotKey의 경량 이벤트 로그. 키 호출, 승인, 실행 결과, 출발지 IP를 기록합니다. 원본 키는 저장되지 않습니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | BIGINT | 아니요 | — | 자동 증가 기본 키 |
| `key_id` | INT | 예 | NULL | — |
| `key_uid` | CHAR(26) | 예 | NULL | — |
| `user_id` | INT | 예 | NULL | 소유 계정(`users.id`) |
| `audience` | VARCHAR(32) | 아니요 | '' | — |
| `scope` | VARCHAR(96) | 아니요 | '' | — |
| `action` | VARCHAR(64) | 아니요 | '' | — |
| `status` | VARCHAR(16) | 아니요 | '' | 상태 표시 |
| `detail` | TEXT | 예 | NULL | — |
| `ip` | VARCHAR(45) | 예 | NULL | — |
| `user_agent` | VARCHAR(255) | 예 | NULL | 클라이언트 UA |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 기본 키 `PRIMARY`(id); 일반 `idx_bot_events_user`(user_id); 일반 `idx_bot_events_key`(key_id); 일반 `idx_bot_events_created`(created_at)
