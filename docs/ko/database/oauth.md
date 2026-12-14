# 데이터 테이블: OAuth 및 오픈 플랫폼

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하면 됩니다. 수동 편집은 덮어써집니다.
>
> 출처: `database/schema.sql` 및 `docs-internal/docmeta/tables.json`

## OAuth 및 오픈 플랫폼

### oauth_clients

OAuth 애플리케이션입니다. `client_id` / `client_secret`, 콜백 허용 목록, 허용된 scope, 소속 개발자가 모두 이 테이블에 있습니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `client_id` | VARCHAR(64) | 아니요 | — | 공개 앱 식별자로, 인증 링크에 표시됩니다 |
| `client_secret` | VARCHAR(128) | 아니요 | — | 앱 시크릿. 해시만 저장되며, 생성 시 사이트 관리자에게 한 번만 표시됩니다 |
| `client_type` | VARCHAR(20) | 아니요 | confidential | — |
| `pkce_required` | TINYINT(1) | 아니요 | 0 | — |
| `name` | VARCHAR(128) | 아니요 | — | — |
| `icon` | VARCHAR(255) | 예 | NULL | — |
| `description` | TEXT | 예 | — | — |
| `homepage_url` | VARCHAR(512) | 예 | NULL | — |
| `logo_url` | VARCHAR(512) | 예 | NULL | — |
| `redirect_uris` | TEXT | 아니요 | — | 콜백 URL 허용 목록. 여러 개는 줄바꿈으로 구분하며 바이트 단위로 완전히 일치해야 합니다 |
| `scopes` | VARCHAR(512) | 아니요 | openid profile email | — |
| `owner_id` | INT | 예 | NULL | — |
| `developer_id` | INT | 예 | NULL | 소속 개발자(`developers.id`) |
| `created_by_bot_key` | CHAR(26) | 예 | NULL | 만든 BotKey(`bot_keys.key_uid` 저장). 이 BotKey가 만든 콘텐츠는 이 BotKey에 귀속됩니다 |
| `status` | TINYINT(1) | 아니요 | 1 | 상태 표시 |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |
| `updated_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 마지막 수정 시간 |

인덱스: 기본 키 `PRIMARY`(id), 고유 `client_id`(client_id), 일반 `idx_client_id`(client_id), 일반 `owner_id`(owner_id), 일반 `idx_developer_id`(developer_id)

### oauth_authorization_codes

일회용 인증 코드입니다. 유효 기간 10분. 토큰으로 교환하면 즉시 무효화되며, 하나의 코드는 한 번만 사용할 수 있습니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `code` | VARCHAR(128) | 아니요 | — | — |
| `client_id` | VARCHAR(64) | 아니요 | — | 소속 애플리케이션(`oauth_clients.client_id`) |
| `user_id` | INT | 아니요 | — | 소속 계정(`users.id`) |
| `redirect_uri` | VARCHAR(512) | 아니요 | — | — |
| `scopes` | VARCHAR(512) | 아니요 | — | — |
| `code_challenge` | VARCHAR(256) | 예 | NULL | — |
| `code_challenge_method` | VARCHAR(10) | 예 | NULL | — |
| `nonce` | VARCHAR(255) | 예 | NULL | — |
| `expires_at` | DATETIME | 아니요 | — | 시간 |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 기본 키 `PRIMARY`(id), 고유 `code`(code), 일반 `idx_code`(code), 일반 `idx_expires`(expires_at), 일반 `client_id`(client_id), 일반 `user_id`(user_id)

### oauth_access_tokens

발급된 액세스 토큰입니다. 테이블에는 해시만 있으며, 평문은 발급 시 한 번만 애플리케이션에 반환됩니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `token_hash` | VARCHAR(128) | 아니요 | — | — |
| `client_id` | VARCHAR(64) | 아니요 | — | 소속 애플리케이션(`oauth_clients.client_id`) |
| `user_id` | INT | 아니요 | — | 소속 계정(`users.id`) |
| `scopes` | VARCHAR(512) | 아니요 | — | — |
| `expires_at` | DATETIME | 아니요 | — | 시간 |
| `revoked` | TINYINT(1) | 아니요 | 0 | — |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 기본 키 `PRIMARY`(id), 고유 `token_hash`(token_hash), 일반 `idx_token_hash`(token_hash), 일반 `idx_expires`(expires_at), 일반 `client_id`(client_id), 일반 `user_id`(user_id)

### oauth_refresh_tokens

리프레시 토큰입니다. 마찬가지로 해시만 저장되며, 한 번 리프레시하면 이전 것은 즉시 무효화되고 새것이 발급됩니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `token_hash` | VARCHAR(128) | 아니요 | — | — |
| `access_token_id` | INT | 아니요 | — | — |
| `client_id` | VARCHAR(64) | 아니요 | — | 소속 애플리케이션(`oauth_clients.client_id`) |
| `user_id` | INT | 아니요 | — | 소속 계정(`users.id`) |
| `scopes` | VARCHAR(512) | 아니요 | — | — |
| `expires_at` | DATETIME | 아니요 | — | 시간 |
| `revoked` | TINYINT(1) | 아니요 | 0 | — |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 기본 키 `PRIMARY`(id), 고유 `token_hash`(token_hash), 일반 `idx_token_hash`(token_hash), 일반 `access_token_id`(access_token_id), 일반 `client_id`(client_id), 일반 `user_id`(user_id)

### developers

앱 개발자 프로필입니다. 오픈 플랫폼에서 한 개발자는 여러 애플리케이션을 소유할 수 있으며, 애플리케이션은 `developer_id`로 그 개발자를 가리킵니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `user_id` | INT | 아니요 | — | 소속 계정(`users.id`) |
| `name` | VARCHAR(128) | 아니요 | — | — |
| `icon` | VARCHAR(255) | 예 | NULL | — |
| `api_token_hash` | VARCHAR(128) | 예 | NULL | — |
| `status` | TINYINT(1) | 아니요 | 1 | 상태 표시 |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |
| `updated_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 마지막 수정 시간 |

인덱스: 기본 키 `PRIMARY`(id), 고유 `uk_user`(user_id)

### user_authorizations

사용자가 애플리케이션에 부여한 인증 기록입니다. "이미 인증했으면 다시 확인할 필요 없음"을 판정하고, 사용자가 설정 페이지에서 취소할 수 있게 하는 데 사용합니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `user_id` | INT | 아니요 | — | 소속 계정(`users.id`) |
| `client_id` | VARCHAR(64) | 아니요 | — | 소속 애플리케이션(`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | 아니요 | — | — |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |
| `updated_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 마지막 수정 시간 |

인덱스: 기본 키 `PRIMARY`(id), 고유 `uk_user_client`(user_id, client_id), 일반 `client_id`(client_id)

### user_app_subjects

앱 수준 sub의 매핑입니다. OIDC의 `sub`는 애플리케이션별로 생성되며, 같은 사람이라도 애플리케이션이 다르면 다른 값을 받습니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `user_id` | INT | 아니요 | — | 소속 계정(`users.id`) |
| `client_id` | VARCHAR(64) | 아니요 | — | 소속 애플리케이션(`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | 아니요 | — | 해당 애플리케이션에서 보이는 사용자 번호. 전역적으로 고유하며 계정 이름 변경에도 바뀌지 않습니다 |
| `created_at` | TIMESTAMP | 예 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 기본 키 `PRIMARY`(id), 고유 `uq_user_client`(user_id, client_id), 고유 `uq_subject`(subject_id), 일반 `client_id`(client_id)