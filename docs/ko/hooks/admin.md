# 후크: 관리자

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: `docs-internal/docmeta/hooks.json` 및 코드의 `Hooks::filter` / `Hooks::emit` 호출 지점

## 이 그룹의 후크

| 후크 | 유형 | 인수 | 시점 |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | 앱 상세 정보가 반환되기 전 |
| `admin.apps.list` | filter | apps | 앱 목록이 반환되기 전 |
| `admin.dashboard.cards` | filter | cards, stats | 대시보드 통계 카드 |
| `admin.dashboard.data` | filter | data, admin | 대시보드 전체 데이터가 반환되기 전 |
| `admin.dashboard.news` | filter | items, context | 대시보드 뉴스 카드 |
| `admin.dashboard.online` | filter | online | 대시보드 온라인 사용자 |
| `admin.dashboard.recent_logs` | filter | rows | 대시보드 최근 활동 |
| `admin.dashboard.site` | filter | site | 대시보드 사이트 정보 블록 |
| `admin.dashboard.stats` | filter | stats, context | 대시보드 통계가 조합된 후 (context.today는 사이트 시간대의 오늘 00:00 UTC) |
| `admin.logs.rows` | filter | rows | 활동 로그 목록이 반환되기 전 |
| `admin.menu.items` | filter | items | 관리자 사이드바 메뉴가 조합된 후 |
| `admin.mounts.list` | filter | mounts | 마운트 지점 목록이 반환되기 전 |
| `admin.permissions.grid` | filter | grid | 관리자의 «권한» 페이지 행렬 데이터가 조합된 후. 반환된 배열이 그대로 API 응답으로 사용됩니다 |
| `admin.plugin.page.body` | filter | html, slug, page, tab | 플러그인 관리자 페이지가 출력되기 전 |
| `admin.recovery.detail` | filter | payload, request, user | 복구 티켓 상세 정보가 반환되기 전 |
| `admin.settings.data` | filter | payload | 사이트 설정 페이지 데이터 |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | 사이트 설정이 저장된 후 |
| `admin.shell.props` | filter | props, adminId | 관리자 SPA 초기 데이터 |
| `admin.site_health.tests` | filter | tests, context | 사이트 상태 테스트 목록 |
| `admin.user.created` | run | userId, adminId | 관리자가 관리자 영역에서 계정을 직접 만든 후 |
| `admin.user.detail` | filter | payload, userId, user, admin | 사용자 상세 정보가 반환되기 전 |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | 관리자 영역에서 사용자의 그룹이 변경된 후. `groups`는 새 그룹 이름 목록이고 `oldGroups`는 변경 전의 것입니다 |
| `admin.user.role_changed` | run | userId, role, adminId | 관리자가 관리자 역할을 부여하거나 회수한 후 |
| `admin.user.status_changed` | run | userId, status, adminId | 관리자가 계정을 활성화하거나 비활성화한 후 |
| `admin.users.data` | filter | data, admin | 사용자 목록 전체 데이터가 반환되기 전 |
| `admin.users.filters` | filter | filters, context | 사용자 목록 필터 옵션 |
| `admin.users.query` | filter | query, admin | 사용자 목록 쿼리 전 (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | 사용자 목록이 반환되기 전 |
| `admin.users.sorts` | filter | sorts, context | 사용자 목록 정렬 옵션 |

## 호출 지점

### admin.apps.detail

- 유형: filter
- 인수: app, clientId
- 시점: 앱 상세 정보가 반환되기 전
- 호출 지점:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- 유형: filter
- 인수: apps
- 시점: 앱 목록이 반환되기 전
- 호출 지점:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- 유형: filter
- 인수: cards, stats
- 시점: 대시보드 통계 카드
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- 유형: filter
- 인수: data, admin
- 시점: 대시보드 전체 데이터가 반환되기 전
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- 유형: filter
- 인수: items, context
- 시점: 대시보드 뉴스 카드
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- 유형: filter
- 인수: online
- 시점: 대시보드 온라인 사용자
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- 유형: filter
- 인수: rows
- 시점: 대시보드 최근 활동
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- 유형: filter
- 인수: site
- 시점: 대시보드 사이트 정보 블록
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- 유형: filter
- 인수: stats, context
- 시점: 대시보드 통계가 조합된 후 (context.today는 사이트 시간대의 오늘 00:00 UTC)
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- 유형: filter
- 인수: rows
- 시점: 활동 로그 목록이 반환되기 전
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- 유형: filter
- 인수: items
- 시점: 관리자 사이드바 메뉴가 조합된 후
- 호출 지점:
  - `src/Admin.php` (filter)

### admin.mounts.list

- 유형: filter
- 인수: mounts
- 시점: 마운트 지점 목록이 반환되기 전
- 호출 지점:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- 유형: filter
- 인수: grid
- 시점: 관리자의 «권한» 페이지 행렬 데이터가 조합된 후. 반환된 배열이 그대로 API 응답으로 사용됩니다
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- 유형: filter
- 인수: html, slug, page, tab
- 시점: 플러그인 관리자 페이지가 출력되기 전
- 호출 지점:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- 유형: filter
- 인수: payload, request, user
- 시점: 복구 티켓 상세 정보가 반환되기 전
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- 유형: filter
- 인수: payload
- 시점: 사이트 설정 페이지 데이터
- 호출 지점:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- 유형: run
- 인수: policy, backend, adminId, apiEnabled
- 시점: 사이트 설정이 저장된 후
- 호출 지점:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- 유형: filter
- 인수: props, adminId
- 시점: 관리자 SPA 초기 데이터
- 호출 지점:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- 유형: filter
- 인수: tests, context
- 시점: 사이트 상태 테스트 목록
- 호출 지점:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- 유형: run
- 인수: userId, adminId
- 시점: 관리자가 관리자 영역에서 계정을 직접 만든 후
- 호출 지점:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- 유형: filter
- 인수: payload, userId, user, admin
- 시점: 사용자 상세 정보가 반환되기 전
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- 유형: run
- 인수: userId, groups, oldGroups, actorId
- 시점: 관리자 영역에서 사용자의 그룹이 변경된 후. `groups`는 새 그룹 이름 목록이고 `oldGroups`는 변경 전의 것입니다
- 호출 지점:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- 유형: run
- 인수: userId, role, adminId
- 시점: 관리자가 관리자 역할을 부여하거나 회수한 후
- 호출 지점:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- 유형: run
- 인수: userId, status, adminId
- 시점: 관리자가 계정을 활성화하거나 비활성화한 후
- 호출 지점:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- 유형: filter
- 인수: data, admin
- 시점: 사용자 목록 전체 데이터가 반환되기 전
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- 유형: filter
- 인수: filters, context
- 시점: 사용자 목록 필터 옵션
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- 유형: filter
- 인수: query, admin
- 시점: 사용자 목록 쿼리 전 (select / from / where / params / order / limit / offset)
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- 유형: filter
- 인수: rows
- 시점: 사용자 목록이 반환되기 전
- 호출 지점:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- 유형: filter
- 인수: sorts, context
- 시점: 사용자 목록 정렬 옵션
- 호출 지점:
  - `controllers/AdminController.php` (filter)

