# 데이터베이스 테이블: 계정 및 신원

> 이 페이지는 `code-scripts/docgen.php`로 생성됩니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: `database/schema.sql` 및 `docs-internal/docmeta/tables.json`

## 계정 및 신원

### users

계정의 기본 테이블. 계정마다 한 행씩 있으며, 비밀번호 해시, 상태, 역할, TOTP 스위치가 모두 여기에 있습니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `unid` | CHAR(26) | 아니요 | — | 공개 식별자(26자 ULID. UI에는 이것만 표시됨) |
| `oauth_id` | VARCHAR(100) | 예 | NULL | 초기 타사 로그인에서 남은 외부 ID. 이후 연동은 `user_identities`를 거칩니다 |
| `username` | VARCHAR(32) | 아니요 | — | 로그인 이름, 고유함. UI는 `display_name`을 우선 표시합니다 |
| `email` | VARCHAR(255) | 예 | NULL | 기본 이메일(이전 필드. 다중 이메일의 실제 데이터는 `user_emails`에 있음) |
| `country` | CHAR(2) | 예 | NULL | 국가 / 지역 코드. 선택 기능 `country`를 켰을 때만 수집합니다 |
| `birth_date` | DATE | 예 | NULL | 생년월일. 동의 연령 판정에 사용됩니다 |
| `gender` | VARCHAR(30) | 예 | NULL | 성별. 허용 값은 `config/genders.php`에 정의 |
| `locale` | VARCHAR(16) | 예 | NULL | 계정의 언어 설정. 브라우저 언어보다 우선합니다 |
| `skin` | VARCHAR(32) | 예 | NULL | 계정이 선택한 스킨. 로그인하지 않은 기기는 사이트 기본값을 사용 |
| `timezone` | VARCHAR(64) | 예 | NULL | 개인 시간대(IANA 이름). 비어 있으면 `config/time.php`의 사이트 시간대를 따릅니다 |
| `dashboard_order` | TEXT | 예 | — | — |
| `admin_columns` | TEXT | 예 | — | 관리자 사용자 목록의 열 설정(JSON 배열). 관리 영역에서만 읽히며 프론트엔드에는 영향 없음 |
| `password_hash` | VARCHAR(255) | 아니요 | '' | 비밀번호 해시(`config/app.php`의 pepper가 섞여 있음) |
| `display_name` | VARCHAR(64) | 예 | NULL | 표시 이름. 비어 있으면 UI에서 사용자 이름으로 대체 |
| `avatar` | VARCHAR(512) | 예 | NULL | 아바타 URL. 업로드된 것은 `public/assets/avatars/`에 저장 |
| `bio` | TEXT | 예 | — | 개인 소개 |
| `email_verified` | TINYINT(1) | 아니요 | 0 | 기본 이메일 검증 여부. 미검증 계정은 `/activate`에서 차단됩니다 |
| `email_send_disabled` | TINYINT(1) | 아니요 | 0 | — |
| `email_verify_token` | VARCHAR(64) | 예 | NULL | 가입 활성화 토큰(일회용) |
| `email_verify_token_expires_at` | DATETIME | 예 | NULL | 활성화 토큰의 만료 시간 |
| `email_verify_last_sent_at` | DATETIME | 예 | NULL | 활성화 이메일을 마지막으로 재전송한 시각. 스로틀링에 사용 |
| `pending_email` | VARCHAR(255) | 예 | NULL | 이메일 변경 시 임시 보관되는 새 주소. 검증 후에만 `user_emails`에 기록 |
| `pending_email_token` | VARCHAR(64) | 예 | NULL | 이메일 변경 확인 토큰 |
| `pending_email_token_expires_at` | DATETIME | 예 | NULL | 이메일 변경 토큰의 만료 시간 |
| `status` | TINYINT(1) | 아니요 | 1 | 1 활성, 0 비활성. 비활성 계정은 로그인 시 항상 거부됩니다 |
| `role` | ENUM('USER','ADMIN') | 아니요 | user | `user` 또는 `admin` |
| `created_by` | INT | 예 | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | 아니요 | new_device | 2단계 인증 정책: `every_login`은 매번 로그인 시 요구, `new_device`는 새 기기에서만 |
| `two_factor_disabled` | TINYINT(1) | 아니요 | 0 | — |
| `last_login_at` | DATETIME | 예 | NULL | 마지막 로그인 시간. 로그인 성공 시에만 기록 |
| `last_login_ip` | VARCHAR(45) | 예 | NULL | 마지막 로그인 IP |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |
| `updated_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 마지막 수정 시간 |
| `password_reset_code` | VARCHAR(6) | 예 | NULL | — |
| `password_reset_code_expires_at` | DATETIME | 예 | NULL | 시간 |

인덱스: 고유 `uk_unid` (unid); 기본 키 `PRIMARY` (id); 고유 `username` (username); 고유 `email` (email); 고유 `uk_oauth_id` (oauth_id); 일반 `idx_email` (email); 일반 `idx_username` (username); 일반 `idx_email_verify_token` (email_verify_token); 일반 `idx_pending_email_token` (pending_email_token); 일반 `idx_created_by` (created_by)

### user_activity

마지막 활동 시간과 IP. 로그인한 요청이 `config/activity.php`의 스로틀 간격으로 기록합니다. 관리자 온라인 목록도 이 테이블을 읽으며 `users.updated_at`은 변경하지 않습니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `user_id` | INT | 아니요 | — | 소유 계정 (`users.id`) |
| `last_active_at` | DATETIME | 아니요 | — | 시간 |
| `last_active_ip` | VARCHAR(45) | 예 | NULL | 마지막 활동 시점의 IP. 관리자 상세 페이지에서만 표시 |

인덱스: 기본 키 `PRIMARY` (user_id); 일반 `idx_last_active` (last_active_at)

### user_emails

계정에 속한 이메일. 계정 하나에 여러 이메일을 등록할 수 있고 그중 하나가 기본입니다. 로그인, 알림, 복구는 모두 여기의 검증 상태를 참조합니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `user_id` | INT | 아니요 | — | 소유 계정 (`users.id`) |
| `email` | VARCHAR(255) | 아니요 | — | — |
| `is_primary` | TINYINT(1) | 아니요 | 0 | — |
| `verified` | TINYINT(1) | 아니요 | 0 | — |
| `verify_token` | VARCHAR(64) | 예 | NULL | — |
| `verify_token_expires_at` | DATETIME | 예 | NULL | 시간 |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |
| `verified_at` | DATETIME | 예 | NULL | 시간 |
| `secondary_email` | VARCHAR(255) | 예 | — | — |

인덱스: 기본 키 `PRIMARY` (id); 고유 `uniq_user_email` (user_id, email); 고유 `uniq_secondary_email` (secondary_email); 일반 `idx_email` (email)

### pending_registrations

활성화 대기 중인 가입. 가입 양식을 작성한 후 활성화 링크를 클릭하기 전에 여기에 임시 보관되며, 활성화되거나 만료되면 삭제됩니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | BIGINT | 아니요 | — | 자동 증가 기본 키 |
| `email` | VARCHAR(255) | 아니요 | — | — |
| `username` | VARCHAR(32) | 아니요 | — | — |
| `password_hash` | VARCHAR(255) | 아니요 | — | 비밀번호 해시(`config/app.php`의 pepper가 섞여 있음) |
| `country` | CHAR(2) | 예 | NULL | — |
| `birth_date` | DATE | 예 | NULL | — |
| `gender` | VARCHAR(30) | 예 | NULL | — |
| `is_under_16` | TINYINT(1) | 아니요 | 0 | — |
| `code_hash` | CHAR(128) | 아니요 | — | — |
| `attempts` | TINYINT | 아니요 | 0 | — |
| `last_sent_at` | DATETIME | 예 | NULL | 시간 |
| `expires_at` | DATETIME | 아니요 | — | 시간 |
| `ip_address` | VARCHAR(45) | 예 | NULL | 클라이언트 IP |
| `user_agent` | VARCHAR(500) | 예 | NULL | 클라이언트 사용자 에이전트 |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |
| `updated_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 마지막 수정 시간 |

인덱스: 기본 키 `PRIMARY` (id); 고유 `uk_email` (email); 일반 `idx_expires` (expires_at)

### user_devices

로그인한 기기. `device_id`로 구분하며 IP와 UA를 기록합니다. `trusted_at`이 비어 있지 않으면 사이트 관리자 또는 사용자가 이 기기를 신뢰했음을 뜻합니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `user_id` | INT | 아니요 | — | 소유 계정 (`users.id`) |
| `device_id` | VARCHAR(64) | 아니요 | — | — |
| `device_name` | VARCHAR(200) | 아니요 | '' | — |
| `ip_address` | VARCHAR(45) | 아니요 | '' | 클라이언트 IP |
| `user_agent` | TEXT | 예 | — | 클라이언트 사용자 에이전트 |
| `first_seen_at` | TIMESTAMP | 예 | CURRENT_TIMESTAMP | 시간 |
| `last_seen_at` | TIMESTAMP | 예 | NULL | 시간 |
| `trusted_at` | TIMESTAMP | 예 | NULL | 시간 |

인덱스: 기본 키 `PRIMARY` (id); 고유 `uk_device` (user_id, device_id)

### user_biometrics

WebAuthn / 생체 인식 자격 증명. 공개 키는 여기에 저장되고 개인 키는 사용자 기기에 남습니다. 로그인 시 서명 검증을 한 번 수행합니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | BIGINT | 아니요 | — | 자동 증가 기본 키 |
| `user_id` | INT | 아니요 | — | 소유 계정 (`users.id`) |
| `credential_id` | TEXT | 아니요 | — | — |
| `public_key` | TEXT | 아니요 | — | — |
| `sign_count` | INT | 예 | 0 | — |
| `transports` | TEXT | 예 | — | — |
| `device_type` | VARCHAR(50) | 예 | NULL | — |
| `revoked` | TINYINT | 예 | 0 | — |
| `created_at` | DATETIME | 예 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 기본 키 `PRIMARY` (id); 일반 `idx_user_id` (user_id)

### user_totp_secrets

2단계 인증(TOTP)의 시크릿과 활성 상태. 시크릿은 별도 테이블에 있으며, 행 하나를 삭제하면 해당 계정의 2단계 인증이 꺼집니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `user_id` | INT | 아니요 | — | 소유 계정 (`users.id`) |
| `secret` | VARCHAR(64) | 아니요 | — | — |
| `verified` | TINYINT(1) | 아니요 | 0 | — |
| `created_at` | TIMESTAMP | 예 | CURRENT_TIMESTAMP | 생성 시간 |
| `updated_at` | TIMESTAMP | 예 | CURRENT_TIMESTAMP | 마지막 수정 시간 |

인덱스: 기본 키 `PRIMARY` (id); 고유 `uk_user` (user_id)

### user_recovery_codes

예비 복구 코드. 각 코드는 한 번만 사용할 수 있고, 사용 후 시각이 기록됩니다. 모두 소진되면 다시 생성해야 합니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `user_id` | INT | 아니요 | — | 소유 계정 (`users.id`) |
| `code_hash` | VARCHAR(255) | 아니요 | — | — |
| `batch_id` | VARCHAR(32) | 아니요 | — | — |
| `used_at` | TIMESTAMP | 예 | NULL | 시간 |
| `created_at` | TIMESTAMP | 예 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 기본 키 `PRIMARY` (id); 일반 `idx_user` (user_id); 일반 `idx_user_used` (user_id, used_at); 일반 `idx_batch` (batch_id)

### user_temp_keys

임시 키. 비밀번호 입력이 불편한 상황을 위해 발급되는 일회용 자격 증명으로, 만료되면 더 이상 유효하지 않습니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `user_id` | INT | 아니요 | — | 소유 계정 (`users.id`) |
| `key_hash` | VARCHAR(255) | 아니요 | — | — |
| `label` | VARCHAR(50) | 예 | NULL | — |
| `expires_at` | DATETIME | 아니요 | — | 시간 |
| `last_used_at` | DATETIME | 예 | NULL | 시간 |
| `created_at` | DATETIME | 예 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 기본 키 `PRIMARY` (id); 일반 `idx_user_temp_keys_user` (user_id); 일반 `idx_user_temp_keys_expires` (expires_at)

### user_groups

사용자와 권한 그룹의 소속 관계. 한 사용자는 동시에 여러 그룹에 속할 수 있고 능력은 합집합이 됩니다. 암시적 그룹(`*` / `user`)은 여기에 기록되지 않습니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `user_id` | INT | 아니요 | — | 계정 ID. `users.id`에 해당 |
| `grp` | VARCHAR(64) | 아니요 | — | 그룹 이름. 그룹과 기본 부여는 `config/permissions.php`에 정의 |
| `granted_by` | INT | 아니요 | 0 | 부여를 실행한 계정의 ID. 0은 설치 프로그램 또는 명령줄이 기록했음을 뜻함 |
| `granted_at` | TIMESTAMP | 아니요 | CURRENT_TIMESTAMP | 부여 시간 |

인덱스: 기본 키 `PRIMARY` (user_id, grp); 일반 `idx_user_groups_grp` (grp)

### group_rules

관리자 «권한» 페이지에서 작성하는 덮어쓰기 규칙. `config/permissions.php`의 기본값보다 우선하며, 행 하나를 삭제하면 설정으로 돌아갑니다.

> `allowed` = 0은 명시적 거부이며 다른 어떤 그룹의 허용보다 우선합니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | 아니요 | — | 그룹 이름 |
| `ability` | VARCHAR(128) | 아니요 | — | 능력 이름(예: `users.manage`). 와일드카드 `*`와 `users.*`도 지원 |
| `allowed` | TINYINT | 아니요 | 1 | 1 허용, 0 거부 |
| `updated_at` | TIMESTAMP | 아니요 | CURRENT_TIMESTAMP | 마지막 수정 시간 |

인덱스: 기본 키 `PRIMARY` (grp, ability)

### permission_groups

관리자 페이지의 “권한” 화면에서 새로 만든 사용자 지정 권한 그룹; 기본 제공 그룹은 여전히 `config/permissions.php`에 정의합니다.

> 멤버십은 `user_groups`, 능력 규칙은 `group_rules`에 있습니다. 빈 그룹만 삭제할 수 있습니다.

| 열 | 유형 | NULL 가능 | 기본값 | 설명 |
|---|---|---|---|---|
| `name` | VARCHAR(64) | 아니요 | — | 그룹 이름, 고유; 소문자, 숫자, 하이픈 |
| `label` | VARCHAR(191) | 아니요 | — | 관리자 페이지에 표시되는 그룹 이름 |
| `created_by` | INT | 아니요 | 0 | 생성자 계정 id |
| `created_at` | TIMESTAMP | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 기본 키 `PRIMARY` (name)
