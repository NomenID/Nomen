# 데이터 테이블: 사이트와 콘텐츠

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: `database/schema.sql` 및 `docs-internal/docmeta/tables.json`

## 사이트와 콘텐츠

### site_settings

관리자 패널의 "설정" 페이지에서 변경할 수 있는 사이트 설정. 키-값 쌍으로 저장되며 `config/` 안의 같은 이름의 기본값을 덮어씁니다.

| 필드 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `k` | VARCHAR(64) | 아니요 | — | — |
| `v` | TEXT | 아니요 | — | — |

인덱스: 기본 키 `PRIMARY` (k)

### app_meta

사이트 메타데이터. 설치된 버전과 업그레이드 상태를 기록하며, `php bin/nomen upgrade`는 이를 사용해 실행할 마이그레이션이 있는지 판단합니다.

| 필드 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `k` | VARCHAR(64) | 아니요 | — | — |
| `v` | TEXT | 아니요 | — | — |

인덱스: 기본 키 `PRIMARY` (k)

### activity_logs

활동 로그. 로그인, 비밀번호 변경, 관리자 패널 작업이 모두 여기에 기록됩니다. 관리자 패널은 UNID별로 표시하며, 플러그인은 `ActivityLog::record`를 통해 작성합니다.

| 필드 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | BIGINT | 아니요 | — | 자동 증가 기본 키 |
| `unid` | CHAR(26) | 아니요 | — | 외부 ID(26자 ULID. 인터페이스에는 이것만 표시됩니다) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | 아니요 | user | — |
| `actor_id` | INT | 예 | NULL | — |
| `actor_username` | VARCHAR(64) | 예 | NULL | — |
| `action` | VARCHAR(64) | 아니요 | — | — |
| `category` | VARCHAR(32) | 아니요 | — | — |
| `level` | VARCHAR(16) | 아니요 | blue | — |
| `target_type` | VARCHAR(32) | 예 | NULL | — |
| `target_id` | VARCHAR(64) | 예 | NULL | — |
| `target_name` | VARCHAR(255) | 예 | NULL | — |
| `summary` | VARCHAR(255) | 예 | NULL | — |
| `changes` | MEDIUMTEXT | 예 | — | — |
| `ip_address` | VARCHAR(45) | 예 | NULL | 클라이언트 IP |
| `user_agent` | VARCHAR(500) | 예 | NULL | 클라이언트 UA |
| `device_name` | VARCHAR(100) | 예 | NULL | — |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 고유 `uk_unid` (unid); 기본 키 `PRIMARY` (id); 일반 `idx_actor` (actor_type, actor_id, created_at); 일반 `idx_action` (action, created_at); 일반 `idx_category` (category, created_at); 일반 `idx_level` (level, created_at); 일반 `idx_created` (created_at)

### notifications

사이트 내 알림. `notification.created`는 행이 저장된 후에만 트리거됩니다. 이메일 발송 여부는 사용자의 카테고리별 토글에 따라 결정됩니다.

| 필드 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | BIGINT | 아니요 | — | 자동 증가 기본 키 |
| `user_id` | INT | 아니요 | — | 소유 계정(`users.id`) |
| `category` | VARCHAR(20) | 아니요 | — | — |
| `title` | VARCHAR(190) | 아니요 | — | — |
| `body` | TEXT | 아니요 | — | — |
| `link` | VARCHAR(500) | 예 | NULL | — |
| `link_text` | VARCHAR(50) | 예 | NULL | — |
| `dedupe_key` | VARCHAR(64) | 예 | NULL | — |
| `email_sent_at` | DATETIME | 예 | NULL | 시간 |
| `read_at` | DATETIME | 예 | NULL | 시간 |
| `created_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 생성 시간 |

인덱스: 기본 키 `PRIMARY` (id); 고유 `uk_user_dedupe` (user_id, dedupe_key); 일반 `idx_user_read` (user_id, read_at)

### user_notification_settings

알림 카테고리 토글. 기록이 없으면 모두 기본값을 따릅니다. 사용자가 변경한 카테고리의 행만 저장됩니다.

| 필드 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `user_id` | INT | 아니요 | — | 소유 계정(`users.id`) |
| `notify_system_important` | TINYINT | 아니요 | 1 | — |
| `notify_system_general` | TINYINT | 아니요 | 0 | — |
| `notify_system_interact` | TINYINT | 아니요 | 0 | — |
| `updated_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 최종 수정 시간 |

인덱스: 기본 키 `PRIMARY` (user_id)

### cache_items

데이터베이스 캐시 드라이버가 사용하는 테이블. Redis가 구성되지 않은 경우 캐시가 여기에 저장되며, 키별로 만료 시간과 직렬화된 값을 보관합니다.

| 필드 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `k` | VARCHAR(191) | 아니요 | — | — |
| `v` | MEDIUMTEXT | 아니요 | — | — |
| `expires_at` | INT | 아니요 | — | 시간 |

인덱스: 기본 키 `PRIMARY` (k); 일반 `idx_expires_at` (expires_at)

### scheduled_tasks

예약 작업의 실행 상태. 작업마다 한 행씩, 간격, 다음 실행 시간, 점유 잠금, 마지막 결과를 기록하며 모든 시간 열은 Unix 타임스탬프입니다.

| 필드 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `name` | VARCHAR(64) | 아니요 | — | 작업 ID. 코어는 `core.tick`, 플러그인은 `slug.name`을 사용합니다 |
| `interval_seconds` | INT | 아니요 | 300 | 작업이 선언한 간격. 관리자 패널 표시 전용이며, 실제 실행 시점은 `next_run_at`로 결정됩니다 |
| `next_run_at` | BIGINT | 아니요 | 0 | 다음 실행 기한. 0이면 다음 하트비트에서 실행됩니다 |
| `running_until` | BIGINT | 아니요 | 0 | 점유 잠금의 만료 시간. 0이면 유휴 상태입니다 |
| `last_run_at` | BIGINT | 아니요 | 0 | 마지막 실행 시작 시간입니다 |
| `last_finished_at` | BIGINT | 아니요 | 0 | 마지막 실행 종료 시간입니다 |
| `last_status` | VARCHAR(16) | 아니요 | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | 아니요 | '' | 마지막 실패의 오류 메시지. 성공하면 지워집니다 |
| `failures` | INT | 아니요 | 0 | 연속 실패 횟수. 성공하면 0으로 초기화됩니다 |

인덱스: 기본 키 `PRIMARY` (name)

### scheduled_queue

일회성 작업 큐. `Schedule::soon()`이 작업 ID, payload, 기한을 여기에 기록하며, 다음 하트비트에서 실행합니다. 콜백은 `schedule.handlers`에 등록되며, 클로저는 저장되지 않습니다.

| 필드 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | BIGINT | 아니요 | — | 자동 증가 기본 키 |
| `task` | VARCHAR(64) | 아니요 | — | 큐 작업 ID. `schedule.handlers`에 등록된 콜백에 해당합니다 |
| `payload` | MEDIUMTEXT | 아니요 | — | JSON 문자열. 콜백이 받는 데이터입니다 |
| `due_at` | BIGINT | 아니요 | 0 | 기한(Unix 타임스탬프)입니다 |
| `created_at` | BIGINT | 아니요 | 0 | 큐 입력 시간입니다 |
| `claimed_until` | BIGINT | 아니요 | 0 | 실행 잠금의 만료 시간. 0이면 유휴 상태입니다 |
| `status` | VARCHAR(16) | 아니요 | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | 아니요 | '' | 마지막 실패의 오류 메시지입니다 |
| `finished_at` | BIGINT | 아니요 | 0 | 종료 시간. 0이면 아직 완료되지 않았습니다 |

인덱스: 기본 키 `PRIMARY` (id); 일반 `idx_scheduled_queue_due` (status, due_at); 일반 `idx_scheduled_queue_task` (task)

### scheduled_runs

스케줄러가 최근에 실행한 내용. 일반 작업과 큐 작업은 각각 한 행씩 기록되며, `Schedule::recentRuns()`와 `Schedule::running()`이 이 테이블을 읽습니다. 7일이 지난 기록은 하트비트가 정리합니다.

| 필드 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `id` | BIGINT | 아니요 | — | 자동 증가 기본 키 |
| `task` | VARCHAR(64) | 아니요 | — | 작업 ID |
| `kind` | VARCHAR(16) | 아니요 | task | `task`(일반 작업) / `queue`(일회성 큐 작업) |
| `started_at` | BIGINT | 아니요 | 0 | 시작 시간입니다 |
| `finished_at` | BIGINT | 아니요 | 0 | 종료 시간. 0이면 아직 실행 중입니다 |
| `status` | VARCHAR(16) | 아니요 | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | 아니요 | '' | 실패 메시지와 소요 시간. 성공하면 소요 시간만 표시됩니다 |

인덱스: 기본 키 `PRIMARY` (id); 일반 `idx_scheduled_runs_started` (started_at); 일반 `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

플러그인 마이그레이션 실행 기록. `php bin/nomen plugins migrate`는 테이블과 파일 이름으로 어떤 것이 이미 실행되었는지 판단합니다.

| 필드 | 타입 | Null 허용 | 기본값 | 설명 |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | 아니요 | — | — |
| `filename` | VARCHAR(191) | 아니요 | — | — |
| `applied_at` | DATETIME | 아니요 | CURRENT_TIMESTAMP | 시간 |

인덱스: 기본 키 `PRIMARY` (plugin, filename)
