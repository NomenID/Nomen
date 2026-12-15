# 데이터 구조

테이블 구조는 `database/schema.sql`을 기준으로 하며, 이 페이지는 그 파일에서 생성됩니다. SQLite 버전은 `database/schema.sqlite.sql`에 있고, 업그레이드는 `database/migrations/` 아래의 증분 스크립트를 사용합니다(`php bin/nomen upgrade`가 실행합니다).

| 그룹 | 테이블 | 설명 |
|---|---|---|
| 계정 및 신원 | [users](account.md) | 계정의 기본 테이블. 한 행이 한 계정이며, 비밀번호 해시, 상태, 역할, TOTP 켜기/끄기가 모두 여기에 있습니다. |
| 계정 및 신원 | [user_activity](account.md) | 마지막 활성 시간과 IP. 로그인된 요청은 `config/activity.php`의 스로틀 간격에 따라 기록되며, 관리자 온라인 목록도 이 테이블을 읽고 `users.updated_at`은 변경하지 않습니다. |
| 계정 및 신원 | [user_emails](account.md) | 계정에 연결된 이메일. 한 계정에 여러 이메일을 등록할 수 있고 그중 하나가 기본 이메일입니다. 로그인, 알림, 복구는 여기의 인증 상태로 판단합니다. |
| 계정 및 신원 | [pending_registrations](account.md) | 활성화 대기 중인 등록. 등록 양식을 작성했지만 활성화 링크를 클릭하기 전에는 여기에 임시 저장되며, 활성화되거나 만료되면 삭제됩니다. |
| 계정 및 신원 | [user_devices](account.md) | 로그인한 적 있는 기기. `device_id`로 구분하고 IP와 UA를 기록합니다. `trusted_at`이 비어 있지 않으면 사이트 관리자 또는 사용자가 이 기기를 신뢰했음을 의미합니다. |
| 계정 및 신원 | [user_biometrics](account.md) | WebAuthn / 생체 인식 자격 증명. 공개 키는 여기에 저장되고 개인 키는 사용자 기기에 있으며, 로그인 시 서명 검증을 한 번 수행합니다. |
| 계정 및 신원 | [user_totp_secrets](account.md) | 2단계 인증(TOTP)의 키와 활성화 상태. 키는 별도 테이블에 있으며, 한 행을 삭제하면 그 계정의 2단계 인증이 꺼집니다. |
| 계정 및 신원 | [user_recovery_codes](account.md) | 예비 복구 코드. 각 코드는 한 번만 사용할 수 있고, 사용 후 시간을 표시하며, 모두 소진하면 다시 생성해야 합니다. |
| 계정 및 신원 | [user_temp_keys](account.md) | 임시 키. 비밀번호 입력이 불편한 상황을 위한 일회용 자격 증명으로, 만료되면 더 이상 유효하지 않습니다. |
| 계정 및 신원 | [user_groups](account.md) | 사용자와 권한 그룹의 소속. 한 사용자는 동시에 여러 그룹에 속할 수 있고 권한은 합집합으로 적용됩니다. 암시적 그룹(`*` / `user`)은 여기에 기록되지 않습니다. |
| 계정 및 신원 | [group_rules](account.md) | 관리자 "권한" 페이지에서 작성하는 재정의 규칙으로, `config/permissions.php`의 기본값보다 우선합니다. 한 행을 삭제하면 설정으로 되돌아갑니다. |
| 계정 및 신원 | [permission_groups](account.md) | 관리자 페이지의 “권한” 화면에서 새로 만든 사용자 지정 권한 그룹; 기본 제공 그룹은 여전히 `config/permissions.php`에 정의합니다. |
| OAuth 및 개방형 플랫폼 | [oauth_clients](oauth.md) | OAuth 애플리케이션. `client_id` / `client_secret`, 콜백 허용 목록, 허용된 scope, 소속 개발자가 모두 이 테이블에 있습니다. |
| OAuth 및 개방형 플랫폼 | [oauth_authorization_codes](oauth.md) | 일회용 인가 코드. 유효 기간은 10분이며, 토큰으로 교환하면 즉시 무효화됩니다. 하나의 코드는 한 번만 교환할 수 있습니다. |
| OAuth 및 개방형 플랫폼 | [oauth_access_tokens](oauth.md) | 발급된 액세스 토큰. 테이블에는 해시만 있고, 평문은 발급할 때 한 번만 애플리케이션에 반환됩니다. |
| OAuth 및 개방형 플랫폼 | [oauth_refresh_tokens](oauth.md) | 리프레시 토큰. 역시 해시만 저장합니다. 한 번 리프레시하면 이전 것은 즉시 무효화되고 새것이 발급됩니다. |
| OAuth 및 개방형 플랫폼 | [developers](oauth.md) | 애플리케이션 개발자 프로필. 개방형 플랫폼에서 한 개발자가 여러 애플리케이션을 소유할 수 있으며, 애플리케이션은 `developer_id`로 역참조합니다. |
| OAuth 및 개방형 플랫폼 | [user_authorizations](oauth.md) | 사용자의 애플리케이션에 대한 인가 기록. "한 번 인가했으면 다시 확인할 필요 없음"을 판정하고, 사용자가 설정 페이지에서 철회할 수 있도록 하는 데 사용합니다. |
| OAuth 및 개방형 플랫폼 | [user_app_subjects](oauth.md) | 앱 수준 sub의 매핑. OIDC의 `sub`는 앱별로 생성되며, 같은 사람도 다른 앱에서는 다른 값을 받습니다. |
| Bot 키 | [bot_keys](bot.md) | BotKey 기본 테이블. 원본 키의 SHA-256 해시만 저장하며, 플랫폼, scope, 리소스 허용 목록, 만료 시간이 모두 여기에 있습니다. 하나의 키가 여러 플랫폼을 동시에 커버할 수 있습니다. |
| Bot 키 | [bot_approvals](bot.md) | 이 사이트의 BotKey 승인 이벤트. payload와 해시는 생성 시 고정되며, 승인 후 실행되는 것은 바로 이 내용입니다. |
| Bot 키 | [bot_events](bot.md) | BotKey의 가벼운 이벤트 로그. 키 호출, 승인, 실행 결과, 출처 IP를 기록합니다. 원본 키는 데이터베이스에 들어가지 않습니다. |
| 타사 로그인 | [identity_providers](identity.md) | 타사 로그인 제공자 구성. GitHub / Google / Microsoft / CaelLabID는 기본 제공되며, OAuth2 제공자를 직접 추가할 수도 있습니다. |
| 타사 로그인 | [user_identities](identity.md) | 사용자와 타사 신원의 바인딩 관계. 한 계정에 여러 제공자를 연결할 수 있으며, 이메일이 인증된 것만 같은 이메일 계정으로 자동 병합됩니다. |
| 계정 복구 및 가족 | [account_recovery_requests](recovery.md) | 계정 복구 신청 티켓. 사용자가 작성한 정보, 업로드한 증빙 자료, 관리자의 검토 결론, 일회용 복구 토큰이 모두 여기에 있습니다. |
| 계정 복구 및 가족 | [family_groups](recovery.md) | 가족 그룹. 선택 기능인 `guardians`를 활성화한 경우에만 사용되며, 미성년 계정은 하나의 가족 그룹에 속합니다. |
| 계정 복구 및 가족 | [family_members](recovery.md) | 가족 구성원과 후견 관계. 누가 누구의 후견인지, 초대를 수락했는지, 관계가 해제되었는지를 기록합니다. |
| 사이트 및 콘텐츠 | [site_settings](site.md) | 관리자 "설정" 페이지에서 변경할 수 있는 사이트 설정. 키-값 쌍으로 저장되며 `config/`의 같은 이름 기본값을 덮어씁니다. |
| 사이트 및 콘텐츠 | [app_meta](site.md) | 사이트 메타 정보. 설치된 버전과 업그레이드 상태를 기록하며, `php bin/nomen upgrade`는 이를 기준으로 실행할 마이그레이션이 있는지 판단합니다. |
| 사이트 및 콘텐츠 | [activity_logs](site.md) | 활동 로그. 로그인, 비밀번호 변경, 관리 작업이 모두 여기에 기록됩니다. 관리자 페이지는 UNID로 표시하고 플러그인은 `ActivityLog::record`로 기록합니다. |
| 사이트 및 콘텐츠 | [notifications](site.md) | 사이트 내 알림. 데이터베이스에 들어간 후에야 `notification.created`가 발생합니다. 이메일을 보낼지는 사용자의 카테고리별 스위치가 결정합니다. |
| 사이트 및 콘텐츠 | [user_notification_settings](site.md) | 알림 카테고리의 스위치. 기록이 없으면 전부 기본값을 따르며, 사용자가 변경한 카테고리의 행만 저장됩니다. |
| 사이트 및 콘텐츠 | [cache_items](site.md) | 데이터베이스 캐시 드라이버가 사용하는 테이블. Redis를 설정하지 않으면 캐시가 여기에 저장되며, key별로 만료 시간과 직렬화된 값을 보관합니다. |
| 사이트 및 콘텐츠 | [scheduled_tasks](site.md) | 예약 작업의 실행 상태. 작업마다 한 행씩이며, 간격, 다음 실행 시간, 보유 중인 잠금, 마지막 결과를 기록합니다. 시간 열은 모두 Unix 타임스탬프입니다. |
| 사이트 및 콘텐츠 | [scheduled_queue](site.md) | 일회성 작업 큐. `Schedule::soon()`이 작업 id, payload, 만료 시간을 여기에 기록하고 다음 하트비트에서 실행합니다. 콜백은 `schedule.handlers`에 등록하며 클로저는 저장하지 않습니다. |
| 사이트 및 콘텐츠 | [scheduled_runs](site.md) | 스케줄러가 최근에 실행한 것. 일반 작업과 큐 작업이 각각 한 행씩 기록되며, `Schedule::recentRuns()`와 `Schedule::running()`이 이 테이블을 읽습니다. 7일이 지난 기록은 하트비트가 정리합니다. |
| 사이트 및 콘텐츠 | [plugin_migrations](site.md) | 플러그인 마이그레이션의 실행 기록. `php bin/nomen plugins migrate`는 테이블과 파일 이름으로 어떤 것이 이미 실행됐는지 판단합니다. |
