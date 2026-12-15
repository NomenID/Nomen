# 후크: 콘텐츠 및 사이트 API

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하면 됩니다. 수동으로 수정하면 덮어써집니다.
>
> 출처: `docs-internal/docmeta/hooks.json` 및 코드의 `Hooks::filter` / `Hooks::emit` 호출 지점

## 이 그룹의 후크

| 후크 | 유형 | 매개변수 | 시점 |
|---|---|---|---|
| `activity.levels` | filter | levels | 활동 로그를 쓰기 / 표시하기 전; 플러그인이 「동작 이름 => white\|blue\|amber\|red」로 자체 색상을 추가합니다 |
| `api.request` | filter | params | `/nomen-api` 매개변수(`$_GET` + `$_POST`) 병합 및 유형 필터링 후, format / action 검증 전; 매개변수를 변경하거나 action별로 분기할 수 있습니다 |
| `api.response` | filter | data | `/nomen-api` 정상 응답이 JSON으로 인코딩되기 전; 오류 응답(`api.error`)은 여기를 거치지 않습니다 |
| `api.siteinfo` | filter | info, siprops, params | `/nomen-api`의 siteinfo 조립이 완료된 후 |
| `app.shell.props` | filter | props, userId, page | 애플리케이션 영역 SPA 셸이 전체 props(viewer / brand / footerHtml / csrf / locales / page)를 조립한 뒤; `/api/app/*`와 첫 화면이 같은 것을 공유하며, `page`는 현재 페이지의 page / data 배열입니다. non-null을 반환하면 props 전체가 대체됩니다 |
| `asset.base_url` | filter | base, kind, config | `Assets::url()`이 리소스 유형의 기본 주소를 결정할 때; `base`는 `config/assets.php`와 `asset.kinds`로 계산한 접두사(빈 문자열 = 사이트 상대 경로), `config`는 읽어들인 설정 배열입니다. non-null을 반환하면 기본 주소를 덮어씁니다 |
| `asset.deleted` | run | kind, file, context | 로컬의 오래된 파일이 실제로 삭제된 후; 현재 아바타 변경 시 발생하며 `context`에 user_id가 있습니다 |
| `asset.kinds` | filter | kinds | 업로드 리소스 유형 표를 읽을 때; `kinds`는 유형 => 사이트 기본 접두사 매핑(기본값 avatars / develops / recovery)입니다. 플러그인은 유형을 추가하거나 접두사를 바꿀 수 있습니다 |
| `asset.stored` | run | kind, file, context | 업로드한 파일이 기록된 후; `file`은 `/assets/<kind>/` 기준 상대 경로(복구 첨부는 `요청 id/파일 이름`), `context`에는 출처 정보가 있습니다(아바타는 user_id / previous, 복구 첨부는 request_id / name) |
| `asset.url` | filter | url, kind, path, context | 업로드 리소스 URL을 생성할 때(아바타, 앱 / 로그인 아이콘, 계정 복구 첨부 파일); `url`은 조립된 최종 주소, `kind`는 `avatars` / `develops` / `recovery`, `path`는 `/assets/<kind>/` 기준 상대 경로, `context`에는 `base`(외부 접두사, 빈 문자열 = 사이트 상대)가 있습니다. non-null을 반환하면 최종 URL을 대체합니다 |
| `bot.action` | filter | actions | 이 사이트 BotKey의 동작 목록 조립 완료 후; 플러그인이 동작을 등록, 교체 또는 제거할 수 있습니다 |
| `bot.action.approval` | filter | needs, action, key, input | 동작이 승인 절차를 거칠지 결정하기 전; true를 반환하면 승인을 강제하고, false를 반환하면 바로 실행합니다(destructive 동작도 바로 실행됩니다) |
| `bot.approval.decide` | run | approval, approved | 사용자가 BotKey 승인 하나를 승인하거나 거부한 후 |
| `bot.approval.ttl` | filter | seconds, key, scope, action | 승인 이벤트를 생성할 때; 유효 기간을 조정하며, 코어가 60–3600초로 제한합니다 |
| `bot.clients` | filter | clients | 「OAuth 클라이언트 → 발급 가능한 플랫폼」 매핑을 읽을 때; 플러그인이 사이트 설정을 바꾸지 않고 자체 클라이언트를 추가할 수 있습니다 |
| `bot.event` | run | event | BotKey 이벤트가 기록된 후; `event`는 원본 배열입니다(원본 키는 포함되지 않음) |
| `bot.key.create` | filter | plan, user, clientId | BotKey 생성 전; `plan`에 name / platforms / expires_at / full_access가 포함되며, 플러그인이 조건을 강화하거나 예외를 던져 거부할 수 있고, 변경 후에도 코어가 다시 검증합니다 |
| `bot.key.created` | run | key, user | BotKey가 데이터베이스에 기록된 후; `key`는 데이터베이스 행입니다(원본 키는 포함되지 않음). 플러그인은 이 단계에서 알림이나 동기화를 수행할 수 있습니다 |
| `bot.key.deleted` | run | key, userId | 이미 폐기되었거나 만료된 BotKey가 삭제된 후; 활동 로그와 승인 기록은 그대로 유지됩니다 |
| `bot.key.revoked` | run | key | BotKey가 폐기된 후 |
| `bot.key.updated` | run | key, before, userId | BotKey의 이름 / 플랫폼 / 권한을 변경한 후; `before`는 변경 전의 publicRow입니다 |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | 키가 특정 리소스를 조작할 수 있는지 검증할 때; sites가 아닌 리소스 유형(프로젝트 / 저장소 / 채널)은 이 확장을 사용합니다 |
| `bot.resources` | filter | items, audience, user, meta | 발급 페이지가 특정 플랫폼의 리소스 목록을 조립할 때; 배열을 반환하면(비어 있어도 됨) 플러그인이 담당하고, null을 반환해야 사이트 설정의 provider를 사용합니다 |
| `bot.scopes` | filter | audiences | BotKey의 audience / scope 목록 조립 완료 후; 플러그인이 생태계 사이트의 scope를 추가하거나 label / risk를 수정할 수 있습니다 |
| `bot.verify` | filter | result, key, client | 리소스 사이트가 BotKey 검증 응답을 조립 완료하고 반환하기 전; 플러그인이 판정을 바꿀 수 있습니다(IP 대역, 위험 수준) |
| `brand.data` | filter | data | `Brand::all()`가 처음 `config/brand.php`를 불러온 뒤; `data`는 전체 브랜드 설정 배열이며, 배열을 반환하면 대체됩니다. 한 번만 필터링하고 캐시합니다 |
| `error.page` | filter | html, code, message, id | 독립 오류 페이지가 HTML을 생성한 뒤 출력 전(`ErrorPage::show()` / 처리되지 않은 예외 / 치명적 오류); `id`는 5xx이고 디버그 모드가 아닐 때만 있습니다. 문자열을 반환하면 페이지 HTML 전체가 대체됩니다 |
| `gate.check` | filter | allowed, ability, userId, context | `Gate::userCan()`이 그룹 판정을 계산한 후; 플러그인이 판정을 바꿀 수 있고(IP 대역별, 사이트 스위치별), 부울 값을 반환해 결과를 덮어씁니다 |
| `gate.groups` | filter | groups, userId | `Gate::userGroups()`가 데이터베이스 그룹을 읽은 뒤 권한을 판별하기 전; `groups`는 그룹 이름 목록(익명은 `*`만)이며, 플러그인은 외부 소스에 따라 그룹을 추가/제거할 수 있습니다(기업 SSO 매핑, IP 대역 신원 등). 배열을 반환하면 대체됩니다. 잘못된 그룹 이름은 무시됩니다 |
| `http.headers` | filter | headers, kind | 응답 출력 전; `kind`는 `view` / `json` / `redirect`입니다. `名称 => 值` 배열을 반환하며, 값이 배열이면 같은 이름의 헤더를 여러 개 보냅니다. 헤더만 추가하고 상태 코드는 바꾸지 않습니다 |
| `login.methods` | filter | methods | 로그인 페이지가 로그인 방식을 조립할 때; 플러그인이 항목을 반환해 자체 로그인 방식을 등록합니다(id / label 완성된 문구 / url 진입점 / logo 선택 사항 / by 플러그인 표시 이름). 로그인 페이지에서 독립 옵션으로 렌더링되며 기본 방식으로 설정할 수 있습니다 |
| `nomencode.cache.key` | filter | key, text, context | NomenCode 파싱 전; 사용자 지정 캐시 키를 반환하며, 기본적으로 지시문 표와 본문 해시로 생성됩니다 |
| `nomencode.cache.ttl` | filter | ttl, context | NomenCode 파싱 전; 캐시할 초 수를 반환하며, 0이면 이번에는 캐시하지 않습니다. `context`는 호출자가 전달한 컨텍스트입니다 |
| `nomencode.directives` | filter | directives | NomenCode 지시문 표를 조립할 때; `name => ['bare' => bool, 'strip' => bool]` 또는 name 목록을 반환하며, 등록된 지시문만 파싱됩니다 |
| `nomencode.functions` | filter | functions | NomenCode 함수 표를 조립할 때; `name => callable`을 반환하며, 플러그인이 네이티브 `{name:arg\|arg}` 함수를 추가할 수 있습니다 |
| `nomencode.link` | filter | url, target, context | 네이티브 내부 링크 `{link:目标}` 파싱 시; URL 문자열을 반환하며, null을 반환하면 파싱되지 않았음을 의미합니다(빨간 링크로 렌더링) |
| `nomencode.link.cache.key` | filter | key, target, context | 내부 링크 파싱 캐시 키; 컨텍스트가 파싱 결과에 영향을 줄 때 이를 키에 추가합니다 |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | 내부 링크 파싱 캐시; 초 수를 반환하며, 0이면 이번에는 캐시하지 않습니다 |
| `nomencode.parse` | filter | parsed, context | NomenCode 파싱이 완료되거나 캐시에 적중한 후; `text` / `directives` 구조를 반환하며 결과를 다시 쓸 수 있습니다 |
| `nomencode.render` | filter | html, context | NomenCode가 HTML로 렌더링된 후, 반환 전; 전체 결과를 변경할 수 있습니다 |
| `nomencode.render.cache.key` | filter | key, text, context | NomenCode 렌더링 캐시 키; 컨텍스트가 출력에 영향을 줄 때 이를 키에 추가합니다 |
| `nomencode.render.cache.ttl` | filter | ttl, context | NomenCode 렌더링 캐시; 초 수를 반환하며, 0이면 이번에는 캐시하지 않습니다 |
| `nomencode.tags` | filter | tags | NomenCode 태그 표를 조립할 때; `name => callable`을 반환하며, 플러그인이 네이티브 `{name}...{/name}` 태그를 추가할 수 있습니다 |
| `nomencode.template` | filter | template, name, context | `{{名称\|参数}}`을 펼칠 때 템플릿 본문을 가져옵니다. 매개변수는 템플릿 이름과 컨텍스트이며, 문자열을 반환하면 본문 소스로 사용하고, null을 반환하면 해당 템플릿이 없음을 의미합니다(원문 유지) |
| `nomencode.template.signature` | filter | signature | 템플릿 본문이 변경된 후 이전 파싱 / 렌더링 캐시를 무효화합니다. 현재 템플릿 버전을 나타낼 수 있는 문자열을 반환합니다 |
| `pages.admin.editor.extras` | filter | html, page | Pages 플러그인 관리자 화면의 Markdown 편집기 아래에서 반환 값을 그대로 출력하여 편집기에 추가 양식 조각을 넣는 데 사용합니다 |
| `pages.content.before_save` | filter | data, existing, isNew | Pages 플러그인이 데이터베이스에 기록하기 전, 필드를 변경할 수 있습니다 |
| `pages.content.deleted` | run | pageId, page, userId | Pages 플러그인이 삭제하기 전 |
| `pages.content.saved` | run | pageId, data, isNew, userId | Pages 플러그인이 저장한 후 |
| `permissions.changed` | run | event, context | 권한 규칙 / 역할 적용 / 사용자 지정 그룹 / 사용자 그룹 소속 변경이 데이터베이스에 저장된 뒤; `event`는 `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`이고, `context`에는 group, ability, allowed, label, user_id, actor_id 등 해당 필드가 들어 있습니다. 플러그인은 이를 바탕으로 캐시를 정리하거나 외부 시스템을 동기화할 수 있습니다 |
| `plugin.disabled` | run | slug, manifest | 플러그인 비활성화가 완료되고 enabled 목록이 다시 기록된 후; 데이터와 설정이 모두 남아 있습니다 |
| `plugin.enabled` | run | slug, manifest, firstTime | 플러그인 활성화가 완료되고 enabled 목록이 다시 기록된 후; `firstTime`은 처음 설치하는지 여부를 나타냅니다 |
| `plugin.installed` | run | slug, manifest | 플러그인이 처음 활성화되고 install 콜백이 끝난 후(`plugins enable`; 모든 요청마다가 아님) |
| `plugin.settings.saved` | run | slug, changed, before | 플러그인 설정이 성공적으로 기록된 후; `changed`는 실제로 변경된 키만 포함하며, `before`는 저장 전의 전체 값입니다 |
| `plugin.uninstalled` | run | slug, purge | 플러그인을 제거한 후; `purge`가 true이면 이 사이트의 구성 파일이 삭제되었음을 의미합니다 |
| `plugin.upgraded` | run | slug, from, to, manifest | 플러그인 버전 번호가 변경되고 마이그레이션과 upgrade 콜백이 끝난 후(`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | 관리자가 복구 티켓을 검토할 때(승인 / 거부 / 링크 재전송) 동작을 실행하기 전; `context`에는 action(`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent가 있습니다 |
| `recovery.submit.pre` | filter | screen, context | 복구 신청을 데이터베이스에 기록하고 알림을 보내기 전; `context`에는 user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent가 있습니다. block하면 신청 페이지로 돌아가며 이미 입력한 내용이 유지됩니다 |
| `response.html` | filter | html, layout | 페이지 레이아웃 렌더링이 끝나고 `Url::filterHtml` 이후, 출력 전; 분석 스크립트 주입, 전체 사이트 링크 변경 같은 전체 페이지 처리를 위한 것입니다 |
| `response.json` | filter | data, status, context | `Response::json()`가 인코딩하여 출력하기 전; Response를 거치는 모든 JSON 엔드포인트(/api/app/*, 관리자 엔드포인트, 업로드 응답, 인증 코드 포함)가 여기를 거칩니다. `context`는 method / path / ajax입니다. non-null을 반환하면 응답 데이터가 대체되고 상태 코드는 여기서 바꾸지 않습니다 |
| `response.minify` | filter | enabled, layout | 페이지 HTML 출력 전; false를 반환하면 태그 사이 공백과 들여쓰기 압축을 건너뛰며, `pre` / `textarea` / `script` / `style` 안의 내용은 영향을 받지 않습니다 |
| `response.redirect` | filter | url, status, context | `Response::redirect()`가 Location 헤더를 보내기 전; `url`은 이미 `Url::to()`를 거쳤고 `context`는 method / path / ajax입니다. 비어 있지 않은 문자열을 반환하면 최종 리디렉트 주소가 대체됩니다 |
| `robots.txt` | filter | body | `/robots.txt` 출력 전; 전체 본문을 반환합니다 |
| `schedule.budget` | filter | budget | `schedule run` 시작 시; 이번 하트비트가 사용할 수 있는 초 수를 반환하며, 하한은 5초입니다 |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | `Schedule::soon()`이 작업을 대기열 표에 기록한 후; `rowId`는 대기열 행 id입니다 |
| `schedule.handlers` | filter | handlers | 일회성 대기열 작업을 실행하기 전; `id => callable(payload)`를 반환하며, 등록된 작업만 `Schedule::soon()`으로 다음 1분 안에 예약할 수 있습니다 |
| `schedule.run.after` | run | lines | `schedule run` 종료 시; `lines`는 이번에 출력할 로그 줄입니다 |
| `schedule.run.before` | run | budget | `schedule run`이 시작되고 작업을 실행하기 전; `budget`은 이번의 시간 예산입니다 |
| `schedule.task.after` | run | id, source, status, error, seconds | 일반 작업 또는 대기열 작업이 실행된 후; `status`는 `ok` / `skipped` / `error`입니다 |
| `schedule.task.before` | run | id, source, payload | 일반 작업 또는 대기열 작업을 실행하기 전; `source`는 `task` / `queue`이며, false를 반환하면 이번 작업을 건너뜁니다 |
| `schedule.tasks` | filter | tasks | 예약 작업 목록을 조립할 때(`schedule run`, 관리자 설정 페이지); 항목을 반환해 플러그인 자체 작업을 등록하며, id는 `slug.name`, 간격은 `every`(초) 또는 `daily_at`(HH:MM), `run`은 콜백입니다 |
| `site.settings.get` | filter | value, key, default | `Settings::get()`가 단일 사이트 설정을 읽을 때; `value`는 데이터베이스 값 또는 기본값이고, `key`는 설정 이름, `default`는 전달된 기본값입니다. non-null을 반환하면 결과가 대체됩니다 |
| `sitemap.xml` | filter | xml | `/sitemap.xml` 출력 전; 전체 XML을 반환합니다 |
| `sudo.commands` | filter | commands, actorId | sudo 터미널 명령 표를 조립할 때(관리자 터미널, `php bin/nomen sudo`); 「명령 이름 => 표 항목」을 반환해 자체 명령을 추가하며, 표 항목의 `run`은 `(Commander $shell, array $args, array $flags)`, `actorId`는 현재 계정입니다 |
| `update.completed` | run | from, to, info | 자동 업데이트 성공 후 첫 번째 정상 사이트 요청(플러그인이 새 코드로 시작됨); 업데이트 프로세스 중에는 트리거되지 않으며, 한 번의 업데이트에 한 번만 트리거됩니다 |
| `update.preflight` | filter | reason, offer, current | 자동 업데이트가 패키지를 다운로드하고 검증한 뒤 파일을 덮어쓰기 전; 비어 있지 않은 문자열을 반환하면 이번 업데이트를 중단합니다(이 시점에는 플러그인이 여전히 이전 코드이며, 파일과 데이터베이스가 모두 온전하므로 중단해도 안전합니다) |
| `upload.allowed_mimes` | filter | mimes, kind, context | 업로드가 실제 MIME을 검사하기 전(아바타 kind=avatars, 앱 / 로그인 아이콘 kind=develops, 복구 첨부 kind=recovery); 허용할 MIME 배열을 반환하며, 빈 배열이나 배열이 아니면 기본값으로 처리합니다 |
| `upload.max_bytes` | filter | bytes, kind, context | 업로드 파일 크기 상한 검사 전; `bytes`는 기본 / 설정 상한(아바타와 아이콘 2MB, 복구 첨부는 `config/recovery.php` 읽음)이며, 양의 정수를 반환하면 덮어씁니다. 0이나 숫자가 아니면 기본값으로 처리합니다 |
| `view.data` | filter | data, template, layout | `Response::view()`가 템플릿을 렌더링하기 전; `data`는 템플릿 변수 배열이며 추가, 삭제, 수정할 수 있습니다. 반환값이 배열이 아니면 원래 데이터로 렌더링합니다 |

## 트리거 지점

### activity.levels

- 유형: filter
- 매개변수: levels
- 시점: 활동 로그를 쓰기 / 표시하기 전; 플러그인이 「동작 이름 => white|blue|amber|red」로 자체 색상을 추가합니다
- 트리거 지점:
  - `src/ActivityLog.php`(filter)

### api.request

- 유형: filter
- 매개변수: params
- 시점: `/nomen-api` 매개변수(`$_GET` + `$_POST`) 병합 및 유형 필터링 후, format / action 검증 전; 매개변수를 변경하거나 action별로 분기할 수 있습니다
- 트리거 지점:
  - `src/Api.php`(filter)

### api.response

- 유형: filter
- 매개변수: data
- 시점: `/nomen-api` 정상 응답이 JSON으로 인코딩되기 전; 오류 응답(`api.error`)은 여기를 거치지 않습니다
- 트리거 지점:
  - `src/Api.php`(filter)

### api.siteinfo

- 유형: filter
- 매개변수: info, siprops, params
- 시점: `/nomen-api`의 siteinfo 조립이 완료된 후
- 트리거 지점:
  - `src/Api/Core.php`(filter)

### app.shell.props

- 유형: filter
- 매개변수: props, userId, page
- 시점: 애플리케이션 영역 SPA 셸이 전체 props(viewer / brand / footerHtml / csrf / locales / page)를 조립한 뒤; `/api/app/*`와 첫 화면이 같은 것을 공유하며, `page`는 현재 페이지의 page / data 배열입니다. non-null을 반환하면 props 전체가 대체됩니다
- 트리거 지점:
  - `src/AppData.php`(filter)

### asset.base_url

- 유형: filter
- 매개변수: base, kind, config
- 시점: `Assets::url()`이 리소스 유형의 기본 주소를 결정할 때; `base`는 `config/assets.php`와 `asset.kinds`로 계산한 접두사(빈 문자열 = 사이트 상대 경로), `config`는 읽어들인 설정 배열입니다. non-null을 반환하면 기본 주소를 덮어씁니다
- 트리거 지점:
  - `src/Assets.php`(filter)

### asset.deleted

- 유형: run
- 매개변수: kind, file, context
- 시점: 로컬의 오래된 파일이 실제로 삭제된 후; 현재 아바타 변경 시 발생하며 `context`에 user_id가 있습니다
- 트리거 지점:
  - `src/Assets.php`(run)

### asset.kinds

- 유형: filter
- 매개변수: kinds
- 시점: 업로드 리소스 유형 표를 읽을 때; `kinds`는 유형 => 사이트 기본 접두사 매핑(기본값 avatars / develops / recovery)입니다. 플러그인은 유형을 추가하거나 접두사를 바꿀 수 있습니다
- 트리거 지점:
  - `src/Assets.php`(filter)

### asset.stored

- 유형: run
- 매개변수: kind, file, context
- 시점: 업로드한 파일이 기록된 후; `file`은 `/assets/<kind>/` 기준 상대 경로(복구 첨부는 `요청 id/파일 이름`), `context`에는 출처 정보가 있습니다(아바타는 user_id / previous, 복구 첨부는 request_id / name)
- 트리거 지점:
  - `src/Assets.php`(run)

### asset.url

- 유형: filter
- 매개변수: url, kind, path, context
- 시점: 업로드 리소스 URL을 생성할 때(아바타, 앱 / 로그인 아이콘, 계정 복구 첨부 파일); `url`은 조립된 최종 주소, `kind`는 `avatars` / `develops` / `recovery`, `path`는 `/assets/<kind>/` 기준 상대 경로, `context`에는 `base`(외부 접두사, 빈 문자열 = 사이트 상대)가 있습니다. non-null을 반환하면 최종 URL을 대체합니다
- 트리거 지점:
  - `src/Assets.php`(filter)

### bot.action

- 유형: filter
- 매개변수: actions
- 시점: 이 사이트 BotKey의 동작 목록 조립 완료 후; 플러그인이 동작을 등록, 교체 또는 제거할 수 있습니다
- 트리거 지점:
  - `src/BotActions.php`(filter)

### bot.action.approval

- 유형: filter
- 매개변수: needs, action, key, input
- 시점: 동작이 승인 절차를 거칠지 결정하기 전; true를 반환하면 승인을 강제하고, false를 반환하면 바로 실행합니다(destructive 동작도 바로 실행됩니다)
- 트리거 지점:
  - `src/BotActions.php`(filter, 2곳)

### bot.approval.decide

- 유형: run
- 매개변수: approval, approved
- 시점: 사용자가 BotKey 승인 하나를 승인하거나 거부한 후
- 트리거 지점:
  - `src/BotApprovals.php`(run)

### bot.approval.ttl

- 유형: filter
- 매개변수: seconds, key, scope, action
- 시점: 승인 이벤트를 생성할 때; 유효 기간을 조정하며, 코어가 60–3600초로 제한합니다
- 트리거 지점:
  - `src/BotApprovals.php`(filter)

### bot.clients

- 유형: filter
- 매개변수: clients
- 시점: 「OAuth 클라이언트 → 발급 가능한 플랫폼」 매핑을 읽을 때; 플러그인이 사이트 설정을 바꾸지 않고 자체 클라이언트를 추가할 수 있습니다
- 트리거 지점:
  - `src/BotScopes.php`(filter)

### bot.event

- 유형: run
- 매개변수: event
- 시점: BotKey 이벤트가 기록된 후; `event`는 원본 배열입니다(원본 키는 포함되지 않음)
- 트리거 지점:
  - `src/BotEvents.php`(run)

### bot.key.create

- 유형: filter
- 매개변수: plan, user, clientId
- 시점: BotKey 생성 전; `plan`에 name / platforms / expires_at / full_access가 포함되며, 플러그인이 조건을 강화하거나 예외를 던져 거부할 수 있고, 변경 후에도 코어가 다시 검증합니다
- 트리거 지점:
  - `src/BotKeys.php`(filter)

### bot.key.created

- 유형: run
- 매개변수: key, user
- 시점: BotKey가 데이터베이스에 기록된 후; `key`는 데이터베이스 행입니다(원본 키는 포함되지 않음). 플러그인은 이 단계에서 알림이나 동기화를 수행할 수 있습니다
- 트리거 지점:
  - `src/BotKeys.php`(run)

### bot.key.deleted

- 유형: run
- 매개변수: key, userId
- 시점: 이미 폐기되었거나 만료된 BotKey가 삭제된 후; 활동 로그와 승인 기록은 그대로 유지됩니다
- 트리거 지점:
  - `src/BotKeys.php`(run)

### bot.key.revoked

- 유형: run
- 매개변수: key
- 시점: BotKey가 폐기된 후
- 트리거 지점:
  - `src/BotKeys.php`(run)

### bot.key.updated

- 유형: run
- 매개변수: key, before, userId
- 시점: BotKey의 이름 / 플랫폼 / 권한을 변경한 후; `before`는 변경 전의 publicRow입니다
- 트리거 지점:
  - `src/BotKeys.php`(run)

### bot.resource.allowed

- 유형: filter
- 매개변수: allowed, key, resource, audience
- 시점: 키가 특정 리소스를 조작할 수 있는지 검증할 때; sites가 아닌 리소스 유형(프로젝트 / 저장소 / 채널)은 이 확장을 사용합니다
- 트리거 지점:
  - `src/BotScopes.php`(filter)

### bot.resources

- 유형: filter
- 매개변수: items, audience, user, meta
- 시점: 발급 페이지가 특정 플랫폼의 리소스 목록을 조립할 때; 배열을 반환하면(비어 있어도 됨) 플러그인이 담당하고, null을 반환해야 사이트 설정의 provider를 사용합니다
- 트리거 지점:
  - `src/BotScopes.php`(filter)

### bot.scopes

- 유형: filter
- 매개변수: audiences
- 시점: BotKey의 audience / scope 목록 조립 완료 후; 플러그인이 생태계 사이트의 scope를 추가하거나 label / risk를 수정할 수 있습니다
- 트리거 지점:
  - `src/BotScopes.php`(filter)

### bot.verify

- 유형: filter
- 매개변수: result, key, client
- 시점: 리소스 사이트가 BotKey 검증 응답을 조립 완료하고 반환하기 전; 플러그인이 판정을 바꿀 수 있습니다(IP 대역, 위험 수준)
- 트리거 지점:
  - `controllers/BotApiController.php`(filter)

### brand.data

- 유형: filter
- 매개변수: data
- 시점: `Brand::all()`가 처음 `config/brand.php`를 불러온 뒤; `data`는 전체 브랜드 설정 배열이며, 배열을 반환하면 대체됩니다. 한 번만 필터링하고 캐시합니다
- 트리거 지점:
  - `src/Brand.php`(filter)

### error.page

- 유형: filter
- 매개변수: html, code, message, id
- 시점: 독립 오류 페이지가 HTML을 생성한 뒤 출력 전(`ErrorPage::show()` / 처리되지 않은 예외 / 치명적 오류); `id`는 5xx이고 디버그 모드가 아닐 때만 있습니다. 문자열을 반환하면 페이지 HTML 전체가 대체됩니다
- 트리거 지점:
  - `src/ErrorPage.php`(filter)

### gate.check

- 유형: filter
- 매개변수: allowed, ability, userId, context
- 시점: `Gate::userCan()`이 그룹 판정을 계산한 후; 플러그인이 판정을 바꿀 수 있고(IP 대역별, 사이트 스위치별), 부울 값을 반환해 결과를 덮어씁니다
- 트리거 지점:
  - `src/Gate.php`(filter)

### gate.groups

- 유형: filter
- 매개변수: groups, userId
- 시점: `Gate::userGroups()`가 데이터베이스 그룹을 읽은 뒤 권한을 판별하기 전; `groups`는 그룹 이름 목록(익명은 `*`만)이며, 플러그인은 외부 소스에 따라 그룹을 추가/제거할 수 있습니다(기업 SSO 매핑, IP 대역 신원 등). 배열을 반환하면 대체됩니다. 잘못된 그룹 이름은 무시됩니다
- 트리거 지점:
  - `src/Gate.php`(filter)

### http.headers

- 유형: filter
- 매개변수: headers, kind
- 시점: 응답 출력 전; `kind`는 `view` / `json` / `redirect`입니다. `名称 => 值` 배열을 반환하며, 값이 배열이면 같은 이름의 헤더를 여러 개 보냅니다. 헤더만 추가하고 상태 코드는 바꾸지 않습니다
- 트리거 지점:
  - `src/Response.php`(filter)

### login.methods

- 유형: filter
- 매개변수: methods
- 시점: 로그인 페이지가 로그인 방식을 조립할 때; 플러그인이 항목을 반환해 자체 로그인 방식을 등록합니다(id / label 완성된 문구 / url 진입점 / logo 선택 사항 / by 플러그인 표시 이름). 로그인 페이지에서 독립 옵션으로 렌더링되며 기본 방식으로 설정할 수 있습니다
- 트리거 지점:
  - `src/LoginMethods.php`(filter)

### nomencode.cache.key

- 유형: filter
- 매개변수: key, text, context
- 시점: NomenCode 파싱 전; 사용자 지정 캐시 키를 반환하며, 기본적으로 지시문 표와 본문 해시로 생성됩니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.cache.ttl

- 유형: filter
- 매개변수: ttl, context
- 시점: NomenCode 파싱 전; 캐시할 초 수를 반환하며, 0이면 이번에는 캐시하지 않습니다. `context`는 호출자가 전달한 컨텍스트입니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.directives

- 유형: filter
- 매개변수: directives
- 시점: NomenCode 지시문 표를 조립할 때; `name => ['bare' => bool, 'strip' => bool]` 또는 name 목록을 반환하며, 등록된 지시문만 파싱됩니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.functions

- 유형: filter
- 매개변수: functions
- 시점: NomenCode 함수 표를 조립할 때; `name => callable`을 반환하며, 플러그인이 네이티브 `{name:arg|arg}` 함수를 추가할 수 있습니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.link

- 유형: filter
- 매개변수: url, target, context
- 시점: 네이티브 내부 링크 `{link:目标}` 파싱 시; URL 문자열을 반환하며, null을 반환하면 파싱되지 않았음을 의미합니다(빨간 링크로 렌더링)
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.link.cache.key

- 유형: filter
- 매개변수: key, target, context
- 시점: 내부 링크 파싱 캐시 키; 컨텍스트가 파싱 결과에 영향을 줄 때 이를 키에 추가합니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.link.cache.ttl

- 유형: filter
- 매개변수: ttl, target, context
- 시점: 내부 링크 파싱 캐시; 초 수를 반환하며, 0이면 이번에는 캐시하지 않습니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.parse

- 유형: filter
- 매개변수: parsed, context
- 시점: NomenCode 파싱이 완료되거나 캐시에 적중한 후; `text` / `directives` 구조를 반환하며 결과를 다시 쓸 수 있습니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.render

- 유형: filter
- 매개변수: html, context
- 시점: NomenCode가 HTML로 렌더링된 후, 반환 전; 전체 결과를 변경할 수 있습니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.render.cache.key

- 유형: filter
- 매개변수: key, text, context
- 시점: NomenCode 렌더링 캐시 키; 컨텍스트가 출력에 영향을 줄 때 이를 키에 추가합니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.render.cache.ttl

- 유형: filter
- 매개변수: ttl, context
- 시점: NomenCode 렌더링 캐시; 초 수를 반환하며, 0이면 이번에는 캐시하지 않습니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.tags

- 유형: filter
- 매개변수: tags
- 시점: NomenCode 태그 표를 조립할 때; `name => callable`을 반환하며, 플러그인이 네이티브 `{name}...{/name}` 태그를 추가할 수 있습니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### nomencode.template

- 유형: filter
- 매개변수: template, name, context
- 시점: `{{名称|参数}}`을 펼칠 때 템플릿 본문을 가져옵니다. 매개변수는 템플릿 이름과 컨텍스트이며, 문자열을 반환하면 본문 소스로 사용하고, null을 반환하면 해당 템플릿이 없음을 의미합니다(원문 유지)
- 트리거 지점:
  - `src/NomenCode/Templates.php`(filter)

### nomencode.template.signature

- 유형: filter
- 매개변수: signature
- 시점: 템플릿 본문이 변경된 후 이전 파싱 / 렌더링 캐시를 무효화합니다. 현재 템플릿 버전을 나타낼 수 있는 문자열을 반환합니다
- 트리거 지점:
  - `src/NomenCode.php`(filter)

### pages.admin.editor.extras

- 유형: filter
- 매개변수: html, page
- 시점: Pages 플러그인 관리자 화면의 Markdown 편집기 아래에서 반환 값을 그대로 출력하여 편집기에 추가 양식 조각을 넣는 데 사용합니다
- 참고: Pages 플러그인 자체의 후크이며, 코어가 트리거하지 않습니다. Pages를 활성화하지 않으면 이 후크가 없습니다.
- 트리거 지점: Pages 플러그인 쪽에서 트리거하며, 소스 코드는 자체 저장소에 있습니다

### pages.content.before_save

- 유형: filter
- 매개변수: data, existing, isNew
- 시점: Pages 플러그인이 데이터베이스에 기록하기 전, 필드를 변경할 수 있습니다
- 트리거 지점: Pages 플러그인 쪽에서 트리거하며, 소스 코드는 자체 저장소에 있습니다

### pages.content.deleted

- 유형: run
- 매개변수: pageId, page, userId
- 시점: Pages 플러그인이 삭제하기 전
- 트리거 지점: Pages 플러그인 쪽에서 트리거하며, 소스 코드는 자체 저장소에 있습니다

### pages.content.saved

- 유형: run
- 매개변수: pageId, data, isNew, userId
- 시점: Pages 플러그인이 저장한 후
- 트리거 지점: Pages 플러그인 쪽에서 트리거하며, 소스 코드는 자체 저장소에 있습니다

### permissions.changed

- 유형: run
- 매개변수: event, context
- 시점: 권한 규칙 / 역할 적용 / 사용자 지정 그룹 / 사용자 그룹 소속 변경이 데이터베이스에 저장된 뒤; `event`는 `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`이고, `context`에는 group, ability, allowed, label, user_id, actor_id 등 해당 필드가 들어 있습니다. 플러그인은 이를 바탕으로 캐시를 정리하거나 외부 시스템을 동기화할 수 있습니다
- 트리거 지점:
  - `src/Permissions.php`(run, 8곳)

### plugin.disabled

- 유형: run
- 매개변수: slug, manifest
- 시점: 플러그인 비활성화가 완료되고 enabled 목록이 다시 기록된 후; 데이터와 설정이 모두 남아 있습니다
- 트리거 지점:
  - `src/PluginLifecycle.php`(run)

### plugin.enabled

- 유형: run
- 매개변수: slug, manifest, firstTime
- 시점: 플러그인 활성화가 완료되고 enabled 목록이 다시 기록된 후; `firstTime`은 처음 설치하는지 여부를 나타냅니다
- 트리거 지점:
  - `src/PluginLifecycle.php`(run)

### plugin.installed

- 유형: run
- 매개변수: slug, manifest
- 시점: 플러그인이 처음 활성화되고 install 콜백이 끝난 후(`plugins enable`; 모든 요청마다가 아님)
- 트리거 지점:
  - `src/PluginLifecycle.php`(run)

### plugin.settings.saved

- 유형: run
- 매개변수: slug, changed, before
- 시점: 플러그인 설정이 성공적으로 기록된 후; `changed`는 실제로 변경된 키만 포함하며, `before`는 저장 전의 전체 값입니다
- 트리거 지점:
  - `src/PluginSettings.php`(run)

### plugin.uninstalled

- 유형: run
- 매개변수: slug, purge
- 시점: 플러그인을 제거한 후; `purge`가 true이면 이 사이트의 구성 파일이 삭제되었음을 의미합니다
- 트리거 지점:
  - `src/PluginLifecycle.php`(run)

### plugin.upgraded

- 유형: run
- 매개변수: slug, from, to, manifest
- 시점: 플러그인 버전 번호가 변경되고 마이그레이션과 upgrade 콜백이 끝난 후(`plugins upgrade`)
- 트리거 지점:
  - `src/PluginLifecycle.php`(run)

### recovery.review.pre

- 유형: filter
- 매개변수: screen, context
- 시점: 관리자가 복구 티켓을 검토할 때(승인 / 거부 / 링크 재전송) 동작을 실행하기 전; `context`에는 action(`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent가 있습니다
- 트리거 지점:
  - `controllers/AdminController.php`(filter)

### recovery.submit.pre

- 유형: filter
- 매개변수: screen, context
- 시점: 복구 신청을 데이터베이스에 기록하고 알림을 보내기 전; `context`에는 user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent가 있습니다. block하면 신청 페이지로 돌아가며 이미 입력한 내용이 유지됩니다
- 트리거 지점:
  - `controllers/RecoveryController.php`(filter)

### response.html

- 유형: filter
- 매개변수: html, layout
- 시점: 페이지 레이아웃 렌더링이 끝나고 `Url::filterHtml` 이후, 출력 전; 분석 스크립트 주입, 전체 사이트 링크 변경 같은 전체 페이지 처리를 위한 것입니다
- 트리거 지점:
  - `src/Response.php`(filter)

### response.json

- 유형: filter
- 매개변수: data, status, context
- 시점: `Response::json()`가 인코딩하여 출력하기 전; Response를 거치는 모든 JSON 엔드포인트(/api/app/*, 관리자 엔드포인트, 업로드 응답, 인증 코드 포함)가 여기를 거칩니다. `context`는 method / path / ajax입니다. non-null을 반환하면 응답 데이터가 대체되고 상태 코드는 여기서 바꾸지 않습니다
- 트리거 지점:
  - `src/Response.php`(filter)

### response.minify

- 유형: filter
- 매개변수: enabled, layout
- 시점: 페이지 HTML 출력 전; false를 반환하면 태그 사이 공백과 들여쓰기 압축을 건너뛰며, `pre` / `textarea` / `script` / `style` 안의 내용은 영향을 받지 않습니다
- 트리거 지점:
  - `src/Response.php`(filter)

### response.redirect

- 유형: filter
- 매개변수: url, status, context
- 시점: `Response::redirect()`가 Location 헤더를 보내기 전; `url`은 이미 `Url::to()`를 거쳤고 `context`는 method / path / ajax입니다. 비어 있지 않은 문자열을 반환하면 최종 리디렉트 주소가 대체됩니다
- 트리거 지점:
  - `src/Response.php`(filter)

### robots.txt

- 유형: filter
- 매개변수: body
- 시점: `/robots.txt` 출력 전; 전체 본문을 반환합니다
- 트리거 지점:
  - `public/index.php`(filter)

### schedule.budget

- 유형: filter
- 매개변수: budget
- 시점: `schedule run` 시작 시; 이번 하트비트가 사용할 수 있는 초 수를 반환하며, 하한은 5초입니다
- 트리거 지점:
  - `src/Schedule.php`(filter)

### schedule.enqueued

- 유형: run
- 매개변수: id, payload, dueAt, rowId
- 시점: `Schedule::soon()`이 작업을 대기열 표에 기록한 후; `rowId`는 대기열 행 id입니다
- 트리거 지점:
  - `src/Schedule.php`(run)

### schedule.handlers

- 유형: filter
- 매개변수: handlers
- 시점: 일회성 대기열 작업을 실행하기 전; `id => callable(payload)`를 반환하며, 등록된 작업만 `Schedule::soon()`으로 다음 1분 안에 예약할 수 있습니다
- 트리거 지점:
  - `src/Schedule.php`(filter)

### schedule.run.after

- 유형: run
- 매개변수: lines
- 시점: `schedule run` 종료 시; `lines`는 이번에 출력할 로그 줄입니다
- 트리거 지점:
  - `src/Schedule.php`(run)

### schedule.run.before

- 유형: run
- 매개변수: budget
- 시점: `schedule run`이 시작되고 작업을 실행하기 전; `budget`은 이번의 시간 예산입니다
- 트리거 지점:
  - `src/Schedule.php`(run)

### schedule.task.after

- 유형: run
- 매개변수: id, source, status, error, seconds
- 시점: 일반 작업 또는 대기열 작업이 실행된 후; `status`는 `ok` / `skipped` / `error`입니다
- 트리거 지점:
  - `src/Schedule.php`(run, 2곳)

### schedule.task.before

- 유형: run
- 매개변수: id, source, payload
- 시점: 일반 작업 또는 대기열 작업을 실행하기 전; `source`는 `task` / `queue`이며, false를 반환하면 이번 작업을 건너뜁니다
- 트리거 지점:
  - `src/Schedule.php`(run, 2곳)

### schedule.tasks

- 유형: filter
- 매개변수: tasks
- 시점: 예약 작업 목록을 조립할 때(`schedule run`, 관리자 설정 페이지); 항목을 반환해 플러그인 자체 작업을 등록하며, id는 `slug.name`, 간격은 `every`(초) 또는 `daily_at`(HH:MM), `run`은 콜백입니다
- 트리거 지점:
  - `src/Schedule.php`(filter)

### site.settings.get

- 유형: filter
- 매개변수: value, key, default
- 시점: `Settings::get()`가 단일 사이트 설정을 읽을 때; `value`는 데이터베이스 값 또는 기본값이고, `key`는 설정 이름, `default`는 전달된 기본값입니다. non-null을 반환하면 결과가 대체됩니다
- 트리거 지점:
  - `src/Settings.php`(filter)

### sitemap.xml

- 유형: filter
- 매개변수: xml
- 시점: `/sitemap.xml` 출력 전; 전체 XML을 반환합니다
- 트리거 지점:
  - `public/index.php`(filter)

### sudo.commands

- 유형: filter
- 매개변수: commands, actorId
- 시점: sudo 터미널 명령 표를 조립할 때(관리자 터미널, `php bin/nomen sudo`); 「명령 이름 => 표 항목」을 반환해 자체 명령을 추가하며, 표 항목의 `run`은 `(Commander $shell, array $args, array $flags)`, `actorId`는 현재 계정입니다
- 트리거 지점:
  - `src/Sudo/Commands.php`(filter)

### update.completed

- 유형: run
- 매개변수: from, to, info
- 시점: 자동 업데이트 성공 후 첫 번째 정상 사이트 요청(플러그인이 새 코드로 시작됨); 업데이트 프로세스 중에는 트리거되지 않으며, 한 번의 업데이트에 한 번만 트리거됩니다
- 트리거 지점:
  - `src/AutoUpdate.php`(run)

### update.preflight

- 유형: filter
- 매개변수: reason, offer, current
- 시점: 자동 업데이트가 패키지를 다운로드하고 검증한 뒤 파일을 덮어쓰기 전; 비어 있지 않은 문자열을 반환하면 이번 업데이트를 중단합니다(이 시점에는 플러그인이 여전히 이전 코드이며, 파일과 데이터베이스가 모두 온전하므로 중단해도 안전합니다)
- 트리거 지점:
  - `src/AutoUpdate.php`(filter)

### upload.allowed_mimes

- 유형: filter
- 매개변수: mimes, kind, context
- 시점: 업로드가 실제 MIME을 검사하기 전(아바타 kind=avatars, 앱 / 로그인 아이콘 kind=develops, 복구 첨부 kind=recovery); 허용할 MIME 배열을 반환하며, 빈 배열이나 배열이 아니면 기본값으로 처리합니다
- 트리거 지점:
  - `src/IconUpload.php`(filter)
  - `controllers/DashboardController.php`(filter)
  - `controllers/RecoveryController.php`(filter)

### upload.max_bytes

- 유형: filter
- 매개변수: bytes, kind, context
- 시점: 업로드 파일 크기 상한 검사 전; `bytes`는 기본 / 설정 상한(아바타와 아이콘 2MB, 복구 첨부는 `config/recovery.php` 읽음)이며, 양의 정수를 반환하면 덮어씁니다. 0이나 숫자가 아니면 기본값으로 처리합니다
- 트리거 지점:
  - `src/IconUpload.php`(filter)
  - `controllers/DashboardController.php`(filter)
  - `controllers/RecoveryController.php`(filter)

### view.data

- 유형: filter
- 매개변수: data, template, layout
- 시점: `Response::view()`가 템플릿을 렌더링하기 전; `data`는 템플릿 변수 배열이며 추가, 삭제, 수정할 수 있습니다. 반환값이 배열이 아니면 원래 데이터로 렌더링합니다
- 트리거 지점:
  - `src/Response.php`(filter)
