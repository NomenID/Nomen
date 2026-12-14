<h1>사이트 상태</h1>

관리자 페이지의 “사이트 상태”(`/admin/site-health`)는 PHP, 확장 기능, 데이터베이스, 마이그레이션, 디렉터리 권한, 예약 작업, 메일, 사이트 주소, 캐시, 자동 업데이트, Nomen 지원, Opcache, 디스크, 비밀번호 해시, 플러그인 의존성을 하나의 체크리스트로 모아 보여 줍니다. PHP 버전 항목은 동시에 PHP2Shell (CVE-2026-109618 / CVE-2026-109619)도 검사하며, 영향을 받는 경우 업그레이드 또는 사이트 중단 안내와 참조 링크를 표시합니다. “비밀번호 해시”는 실제로 해시를 계산하고 검증하며, 그 과정에서 여전히 이전 알고리즘을 사용하는 계정 수를 집계합니다. 호스트에 Argon2가 없거나 메모리 부족으로 자동으로 bcrypt로 전환되는 경우에는 그에 대한 힌트를 표시합니다. 각 결과는 세 단계로 나뉩니다:

| 상태 | 의미 |
| --- | --- |
| `critical` | 이미 사용에 영향을 주므로 먼저 처리 |
| `recommended` | 운영에는 지장이 없지만 변경 권장 |
| `good` | 정상 |

페이지에서 언제든 “다시 확인”을 클릭할 수 있으며, 개요 페이지에도 요약 카드가 있습니다. 각 검사는 기본적으로 접혀 있으며, 펼치면 전체 설명, 참조 링크, “이 항목 무시”를 볼 수 있습니다.

## 검사 항목 무시하기

무시된 검사는 전체 상태에 반영되지 않고 그룹 목록에도 나타나지 않으며, 페이지 하단의 “무시된 검사”에만 남아 언제든 복원할 수 있습니다. 무시 규칙은 `site_settings`의 `health.ignored`(JSON 배열)에 저장됩니다. 플러그인이 비활성화되면 해당 검사 항목은 실행할 수 없지만, 무시 목록에는 남아 있어 복원하기 쉽습니다.

무시는 알림을 멈출 뿐 어떤 것도 바꾸지 않습니다. PHP 버전이나 데이터베이스 마이그레이션 같은 검사는 무시해도 문제 자체는 남아 있습니다.

## 플러그인으로 검사 항목 추가

`admin.site_health.tests` 필터로 추가합니다. 형식은 다음과 같습니다:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id`는 소문자로 시작하며 `a-z0-9._-`만 사용할 수 있고 최대 64자입니다. `status`가 세 단계 중 하나가 아니면 `good`로 처리됩니다. `label` / `description`는 최종 문구를 그대로 지정하며 번역은 플러그인이 담당합니다. `links`는 펼쳐진 항목에 표시됩니다.

## 개요 페이지의 카드

개요 페이지의 “사이트 상태”, “Redis”, “플러그인”, “뉴스”, “활동” 카드는 위아래로 이동할 수 있으며, 순서는 관리자별로 저장됩니다 (`users.dashboard_order`). 상단의 숫자 통계는 고정된 위치에 유지됩니다. 플러그인은 뉴스 카드에 항목을 추가할 수 있습니다:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
