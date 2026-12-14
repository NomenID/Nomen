# config/app.php

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 바꾼 뒤 다시 생성하면 됩니다. 손으로 고쳐도 덮어써집니다.
>
> 출처: `config/app.php`

프레임워크의 메인 설정: 버전 번호, 보안 매개변수, 세션 유효 기간, 속도 제한 임계값, 선택 기능 스위치, 데이터베이스 및 Redis 연결. 대부분의 키는 `.env` 또는 설치 프로그램이 생성한 `config/installed.php`로 덮어쓸 수 있습니다. 표의 «기본값»은 둘 다 설정되지 않았을 때 사용되는 폴백입니다.

총 59개 항목.

## Basics

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `name` | — | ← brand.name | `config/brand.php`의 `name`에서 가져옴 |
| `version` | — | 1.17.3 | 버전 번호. 전체 저장소에서 이 한 곳뿐입니다. 릴리스할 때 여기서 바꾸며, 패키징 스크립트가 여기서 패키지 이름을 가져옵니다 |
| `base_url` | — | ← brand.base_url | `config/brand.php`의 `base_url`에서 가져옴 |

## Security

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | 경고: pepper는 모든 비밀번호 해시의 일부입니다. 서비스 시작 후에는 절대 바꾸면 안 됩니다. 바꾸면 기존 비밀번호가 모두 검증 불가능해지고 되돌릴 방법도 없습니다. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | 현재 미사용. 향후 사용을 위해 보관. |
| `csrf_enabled` | — | true | CSRF 토큰을 검증할지 여부. 평소에는 끄지 마세요. 끄면 모든 양식이 사이트 간 보호 없이 동작합니다 |

## Session

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `session_lifetime` | — | 7200 | 로그아웃한 방문자의 쿠키 수명: 2시간 |
| `session_name` | — | ← brand.session_name | `config/brand.php`의 `session_name`에서 가져옴 |
| `login_ttl` | — | 2592000 | 로그인 후 기본 수명: 30일간 활동이 없으면 다시 로그인해야 하며, 방문할 때마다 연장됩니다. |
| `login_max_ttl` | — | 7776000 | 로그인 시점부터의 상한선: 90일 후 새 로그인이 필요합니다. |
| `login_captcha_threshold` | — | 5 | 로그인 보호: IP당 분당 로그인 시도 횟수가 이 값 이상이면 캡차 필요 |
| `login_ip_hard_limit` | — | 20 | IP당 분당 로그인 시도 횟수의 상한선. 이보다 많으면 거부 |
| `two_factor_pending_ttl` | — | 600 | 대기 중인 2차 인증 세션의 수명(초) |
| `login_failed_method_ttl` | — | 900 | 로그인 페이지가 «이 방법을 이미 시도했다»를 기억하는 시간(초). 이후 힌트가 사라져 다음 날 돌아와도 혼란스럽지 않습니다. |
| `support_email` | — | ← brand.support_email | 사용자에게 표시되는 공개 연락처 주소. 여기에 개인 관리자 메일함을 넣지 마세요. |
| `admin_notify_email` | — | ← brand.admin_notify_email | «새 티켓» 관리자 알림 수신처: 관리자 본인의 메일함으로, support_email과 분리됩니다. 알림은 아래 admin_notify_window에 따라 모아서 보내며, 티켓마다 메일을 보내지 않습니다. |
| `recovery_ctx_ttl` | — | 7200 | 이의 제기 페이지에서 계정 복구의 계정 컨텍스트 수명(초) |
| `recovery_submit_limit` | — | 5 | IP당 이의 제기 제출 횟수 |
| `recovery_submit_window` | — | 3600 | 위 제한의 집계 창(초) |
| `recovery_token_ttl` | — | 604800 | 복구 로그인 링크의 수명(초) |
| `recovery_attach_max_bytes` | — | 1048576 | 이미지당 증빙 제한(1MB, 더 큰 파일은 거부) |
| `recovery_attach_max_count` | — | 5 | 이의 제기당 최대 이미지 수 |
| `recovery_attach_tmp_ttl` | — | 7200 | 제출되지 않은 준비된 이미지를 보관하는 시간(초) |
| `recovery_upload_limit` | — | 40 | IP당 시간당 업로드 횟수 |
| `recovery_upload_window` | — | 3600 | 위 업로드 횟수 제한의 통계 창(초) |
| `admin_notify_window` | — | 86400 | «새 티켓» 관리자 알림의 제한 창(초). 창 하나는 사이트 전체가 공유합니다. 창의 첫 티켓은 즉시 요약 메일을 보내고, 같은 창의 이후 티켓은 메일 없이 저장되어 다음 창에 포함됩니다. 86400 = 하루 최대 한 통(요청된 기본값). 더 빠른 알림이 필요하면 낮추세요. |

## OAuth

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | 인가 코드 수명: 10분 |
| `access_token_ttl` | — | 3600 | 액세스 토큰 수명: 1시간 |
| `refresh_token_ttl` | — | 15552000 | 리프레시 토큰 수명: 180일 |
| `token_hash_algorithm` | — | sha512 | 토큰 해시 알고리즘(기존 SHA-256 행도 검증 가능하게 유지) |

## features

선택 기능: 모두 기본적으로 꺼져 있어 사이트는 필요한 것만 켭니다. guardians — 가족·미성년자 보호(부모 동의, 부모 이메일, 가족 페이지); country — 가입 시 국가 / 지역 요청(IP 사전 입력 포함). 설치 프로그램의 «확장 프로그램» 단계에서 켤 수 있으며, 이후에는 config/installed.php의 features 섹션을 편집하거나 환경 변수를 사용하세요.

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `features.guardians` | — | 꺼짐(FEATURE_* 또는 `installed.php`로 켜기) | 가족·미성년자 보호: 부모 동의, 부모 이메일, 가족 페이지 |
| `features.country` | — | 꺼짐(FEATURE_* 또는 `installed.php`로 켜기) | 가입 시 국가 / 지역 입력(IP 사전 입력 포함) |
| `features.botkeys` | — | 꺼짐(FEATURE_* 또는 `installed.php`로 켜기) | — |

## 기타

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | 로그아웃 상태에서 브라우저 언어가 어느 것과도 일치하지 않을 때의 폴백 언어. 설치 프로그램의 «사이트» 단계에서 설정합니다. |
| `language_allow_switch` | — | true | 꺼져 있으면 사이트는 항상 기본 언어를 사용합니다. 언어 선택기, ?lang=, 계정별 설정이 동작을 멈춥니다. |

## Database

드라이버는 mysql / mariadb / sqlite입니다. SQLite는 path를 사용하며, 프로젝트 루트 기준입니다. 나머지 필드는 무시됩니다.

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`; `sqlite`를 쓰면 `path`만 봅니다 |
| `db.host` | `DB_HOST` | 127.0.0.1 | MySQL 호스트명 또는 IP |
| `db.port` | `DB_PORT` | 3306 | MySQL 포트 |
| `db.name` | `DB_NAME` | nomen | 데이터베이스 이름 |
| `db.user` | `DB_USER` | nomen | 데이터베이스 계정. 데이터베이스마다 전용 계정을 쓰고 root는 사용하지 마세요 |
| `db.pass` | `DB_PASS` | '' | 데이터베이스 비밀번호 |
| `db.path` | `DB_PATH` | database/nomen.sqlite | SQLite 파일 경로. 상대 경로는 프로젝트 루트 기준으로 계산 |

## Redis

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Redis 호스트명 또는 IP |
| `redis.port` | `REDIS_PORT` | 6379 | Redis 포트 |
| `redis.db` | `REDIS_DB` | 0 | Redis 데이터베이스 번호. 다른 프로그램과 인스턴스를 공유할 때는 비켜 두세요 |
| `redis.password` | `REDIS_PASSWORD` | '' | Redis 비밀번호. 비밀번호가 없으면 비워 두세요 |

## Cache

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | 파일 캐시 디렉터리 제한. 오래된 항목부터 제거됩니다. 0 = 무제한. |

## OAuth scopes

사용 가능한 OAuth 스코프

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `scopes.openid` | — | 기본 프로필 | `sub`(신원 식별자)만 제공 |
| `scopes.profile` | — | 사용자 이름, 표시 이름, 아바타 | 표시 이름과 아바타 |
| `scopes.email` | — | 검증된 이메일 | 검증된 이메일 |
| `scopes.gender` | — | 성별 | — |
| `scopes.birthdate` | — | 생년월일 | — |
| `scopes.bot.keys` | — | 사용자를 대신해 봇 키 생성 및 관리 | — |

## scope_risks

인가 페이지의 위험 등급(low / medium / high). 적지 않은 항목은 코어 기본값을 사용합니다(OAuthClients 참고): 신원 계열 낮음, 연락처·프로필 계열 중간, 사용자를 대신해 동작할 수 있는 것은 높음. 플러그인이 추가한 스코프는 기본적으로 high입니다.

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## 기타

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | WebAuthn의 RP ID. 브라우저 주소창의 사이트와 일치해야 합니다 |
| `webauthn_rp_name` | — | ← brand.name | WebAuthn 팝업에 표시되는 사이트 이름 |
