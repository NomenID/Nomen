# 데이터 테이블: 타사 로그인

> 이 페이지는 `code-scripts/docgen.php`로 생성됩니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: `database/schema.sql` 및 `docs-internal/docmeta/tables.json`

## 타사 로그인

### identity_providers

타사 로그인 제공자 설정입니다. GitHub / Google / Microsoft / CaelLabID가 기본 제공되며, 직접 OAuth2 제공자를 추가할 수도 있습니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `slug` | VARCHAR(32) | 아니요 | — | — |
| `name` | VARCHAR(64) | 아니요 | — | — |
| `logo` | VARCHAR(255) | 아니요 | '' | — |
| `type` | VARCHAR(16) | 아니요 | oauth2 | — |
| `client_id` | VARCHAR(255) | 아니요 | '' | 소속 애플리케이션 (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | 아니요 | '' | — |
| `authorize_url` | VARCHAR(500) | 아니요 | '' | — |
| `token_url` | VARCHAR(500) | 아니요 | '' | — |
| `userinfo_url` | VARCHAR(500) | 아니요 | '' | — |
| `emails_url` | VARCHAR(500) | 아니요 | '' | — |
| `scopes` | VARCHAR(500) | 아니요 | '' | — |
| `subject_field` | VARCHAR(64) | 아니요 | sub | — |
| `email_field` | VARCHAR(64) | 아니요 | email | — |
| `name_field` | VARCHAR(64) | 아니요 | name | — |
| `avatar_field` | VARCHAR(64) | 아니요 | picture | — |
| `email_verified_field` | VARCHAR(64) | 아니요 | '' | — |
| `token_auth` | VARCHAR(8) | 아니요 | post | — |
| `extra_authorize_params` | VARCHAR(500) | 아니요 | '' | — |
| `enabled` | TINYINT(1) | 아니요 | 1 | — |
| `sort_order` | INT | 아니요 | 0 | — |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |
| `updated_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 마지막 수정 시간 |

인덱스: 기본 키 `PRIMARY`(id); 고유 `uk_identity_providers_slug`(slug)

### user_identities

사용자와 타사 신원 간의 연결 관계입니다. 한 계정은 여러 제공자에 연결할 수 있으며, 이메일이 검증된 신원만 같은 이메일의 계정으로 자동 병합됩니다.

| 필드 | 유형 | NULL 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | BIGINT | 아니요 | — | 자동 증가 기본 키 |
| `user_id` | INT | 아니요 | — | 소속 계정 (`users.id`) |
| `provider_id` | INT | 아니요 | — | — |
| `subject` | VARCHAR(191) | 아니요 | — | — |
| `email` | VARCHAR(255) | 예 | NULL | — |
| `display_name` | VARCHAR(191) | 예 | NULL | — |
| `avatar_url` | VARCHAR(500) | 예 | NULL | — |
| `raw` | MEDIUMTEXT | 예 | — | — |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |
| `updated_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 마지막 수정 시간 |

인덱스: 기본 키 `PRIMARY`(id); 고유 `uk_user_identities_provider_subject`(provider_id, subject); 고유 `uk_user_identities_user_provider`(user_id, provider_id); 일반 `idx_user_identities_user`(user_id)
