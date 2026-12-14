# config/time.php

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: `config/time.php`

시간 및 시간대: 사이트 영역(IANA 이름 또는 고정 오프셋), 사용자가 자신의 시간대를 선택할 수 있는지 여부, 이전 데이터를 UTC로 변환할 때 사용하는 소스 시간대, 특수 규칙이 필요할 때의 `resolver` 콜백. 데이터베이스에는 항상 UTC로 저장됩니다.

총 4개 항목입니다.

## 구성 항목

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | 업그레이드 시 이전 데이터가 이 시간대를 사용하여 한 번만 UTC로 변환됩니다. 기존 사이트를 업그레이드하기 전에 이전 데이터가 실제로 사용했던 시간대로 설정하세요. 새로 설치한 사이트는 신경 쓸 필요가 없습니다. 비워 두면 먼저 `timezone`을 사용하고, 그것도 기본 UTC라면 PHP 시작 전 기본 시간대를 폴백으로 사용합니다. MySQL 서버 시간대와 PHP가 다르면 반드시 명시적으로 작성해야 합니다. 변환 전에 데이터베이스가 자동으로 백업되고 `app_meta`에 표시가 기록됩니다. 한 번만 실행됩니다. |
| `resolver` | — | null | 사용자 정의 시간대 규칙: 현재 UTC 시점을 받아 `DateTimeZone` 또는 영역 이름/오프셋 문자열을 반환합니다. 기록 날짜나 특수 DST를 기준으로 로직을 작성할 때 적합합니다. null/잘못된 값을 반환하면 `timezone`으로 폴백합니다. |

