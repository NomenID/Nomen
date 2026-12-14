# 데이터베이스 테이블: 계정 복구 및 가족

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하세요. 수동으로 수정해도 덮어써집니다.
>
> 출처: `database/schema.sql` 및 `docs-internal/docmeta/tables.json`

## 계정 복구 및 가족

### account_recovery_requests

계정 복구 신청 티켓입니다. 사용자가 입력한 정보, 업로드한 증빙 자료, 관리자의 검토 결과, 일회용 복구 토큰이 모두 여기에 있습니다.

| 열 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `unid` | CHAR(26) | 아니요 | — | 대외 식별자(26자리 ULID. 인터페이스에는 이것만 표시됩니다) |
| `user_id` | INT | 아니요 | — | 소속 계정(`users.id`) |
| `username` | VARCHAR(64) | 아니요 | — | — |
| `account_email` | VARCHAR(255) | 예 | NULL | — |
| `birth_date_input` | DATE | 예 | NULL | — |
| `gender_input` | VARCHAR(32) | 예 | NULL | — |
| `birth_date_match` | TINYINT(1) | 예 | NULL | — |
| `gender_match` | TINYINT(1) | 예 | NULL | — |
| `description` | TEXT | 예 | — | — |
| `contact_email` | VARCHAR(255) | 아니요 | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | 아니요 | pending | 상태 표시 |
| `admin_note` | TEXT | 예 | — | — |
| `skip_extra_methods` | TINYINT(1) | 아니요 | 0 | — |
| `reviewed_by` | INT | 예 | NULL | — |
| `reviewed_at` | DATETIME | 예 | NULL | 시각 |
| `recovery_token_hash` | CHAR(128) | 예 | NULL | — |
| `recovery_token_expires_at` | DATETIME | 예 | NULL | 시각 |
| `recovery_token_used_at` | DATETIME | 예 | NULL | 시각 |
| `completed_at` | DATETIME | 예 | NULL | 시각 |
| `admin_email_notify_at` | DATETIME | 예 | NULL | 시각 |
| `ip_address` | VARCHAR(45) | 예 | NULL | 클라이언트 IP |
| `user_agent` | VARCHAR(500) | 예 | NULL | 클라이언트 사용자 에이전트 |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시각 |

인덱스: 고유 `uk_unid`(unid); 기본 키 `PRIMARY`(id); 일반 `idx_user`(user_id); 일반 `idx_status_created`(status, created_at); 일반 `idx_token`(recovery_token_hash)

### family_groups

가족 그룹입니다. `guardians` 선택 기능을 활성화한 경우에만 사용되며, 미성년자 계정은 하나의 가족 그룹에 속합니다.

| 열 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `unid` | CHAR(26) | 아니요 | — | 대외 식별자(26자리 ULID. 인터페이스에는 이것만 표시됩니다) |
| `status` | VARCHAR(16) | 아니요 | unclaimed | 상태 표시 |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시각 |
| `claimed_at` | DATETIME | 예 | NULL | 시각 |
| `updated_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 마지막 수정 시각 |

인덱스: 고유 `uk_unid`(unid); 기본 키 `PRIMARY`(id)

### family_members

가족 구성원과 후견 관계입니다. 누가 누구의 후견인인지, 초대가 수락되었는지, 관계가 해제되었는지를 기록합니다.

| 열 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | INT | 아니요 | — | 자동 증가 기본 키 |
| `group_id` | INT | 아니요 | — | — |
| `kind` | VARCHAR(8) | 아니요 | — | — |
| `user_id` | INT | 예 | NULL | 소속 계정(`users.id`) |
| `email` | VARCHAR(255) | 예 | NULL | — |
| `relationship` | VARCHAR(16) | 예 | NULL | — |
| `status` | VARCHAR(16) | 아니요 | — | 상태 표시 |
| `consent_at` | DATETIME | 예 | NULL | 시각 |
| `release_requested_at` | DATETIME | 예 | NULL | 시각 |
| `independent_at` | DATETIME | 예 | NULL | 시각 |
| `independent_reason` | VARCHAR(16) | 예 | NULL | — |
| `left_at` | DATETIME | 예 | NULL | 시각 |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시각 |
| `updated_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 마지막 수정 시각 |

인덱스: 기본 키 `PRIMARY`(id); 일반 `idx_group`(group_id); 일반 `idx_user_kind`(user_id, kind); 일반 `idx_guardian_email`(email)
