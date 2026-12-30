<h1>사이트 API</h1>

`/nomen-api`는 프로그램이 데이터를 읽기 위한 읽기 전용 인터페이스입니다. 매개변수는 MediaWiki 방식대로 사용합니다: `action=query`에 `meta` / `list` / `titles`를 더합니다. 반환은 항상 JSON이며 형태는 `{...}`로 고정되어 있고 요청 헤더와 협상하지 않습니다. 도움말의 설명, 모듈 설명, 오류 메시지는 사이트 언어와 관계없이 항상 영어입니다.

## 기본 사용법

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| 매개변수 | 설명 |
| --- | --- |
| `action` | `query` / `help` / 플러그인이 등록한 action. 전달하지 않으면 `help`와 동일 |
| `format` | `json`만 지원(다른 값은 400) |
| `meta` | 사이트 수준 정보 모듈 |
| `list` | 목록 모듈로 `limit` / `offset` 지원 |
| `titles` / `prop` | 제목으로 필드를 가져오며, 여러 개는 `\|`로 구분 |

**배열 매개변수는 버려집니다**(`?x[]=1` 같은 것). 모든 값은 문자열로 처리됩니다.

## 핵심 모듈

| 모듈 | 형태 | 내용 |
| --- | --- | --- |
| `meta=siteinfo` | query | 사이트 이름, 주소, 언어, 버전, 로고 |
| `meta=version` | query | 프로그램 버전(`product` / `version` / `url`) |
| `list=allpages` | query | 게시된 Pages 페이지(Pages 플러그인 필요) |
| `list=search` | query | 게시된 페이지 검색(Search 플러그인 필요) |
| `prop=info` | titles | 페이지 메타 정보 |
| `prop=content` | titles | 페이지 본문과 `contentmodel`(`markdown` 또는 `nomencode`) |
| `prop=revisions` | titles | 페이지 기록(Pages 플러그인 필요) |

`allpages` / `info` / `content` / `revisions`는 Pages 플러그인이, `search`는 Search 플러그인이 등록합니다. 플러그인이 없으면 해당 모듈도 없습니다. `meta=siteinfo`의 `siprop`은 `general` / `extensions` / `skins` / `rights`를 받습니다. `rights`는 `groups`도 함께 돌려줍니다.

`allpages`와 `info`의 페이지 항목에는 `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at`, `updated_at`이 들어 있습니다. `prop=revisions`는 최신 순으로 판을 돌려주고, `content=1`이면 각 판의 본문과 형식을 붙입니다. 기록 공개 여부는 Pages의 `history` 설정을 따릅니다.

## 속도 제한 및 권한

- **사이트 전체 120회 / 분 / IP**, 초과 시 429 + `Retry-After`.
- 권한은 `public`(누구나), `admin`(관리자 세션 또는 관리자 OAuth Bearer 토큰), 또는 `users.manage` 같은 능력 이름(세션 또는 OAuth 토큰의 계정이 그 능력을 보유해야 함)입니다.
- 권한 이름을 잘못 쓴 플러그인 모듈은**바로 500**이 되며 기본적으로 통과되지 않습니다.

## 마스터 스위치

백엔드의 "설정"에 있는 `api.nomen_api`. 기본적으로 켜져 있습니다. 끄면 `/nomen-api` 전체가 404를 반환합니다——플러그인이 등록한 모듈도 포함됩니다.

사이트가 외부 프로그램으로 이 인터페이스에 연동하고 있다면 끄기 전에 확인하세요.

## 오류

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | 의미 |
| --- | --- |
| `badvalue` | 잘못된 매개변수(예: `format=xml`) |
| `missingparam` | 필수 매개변수가 없습니다 |
| `nosuchaction` | 그런 action이 없습니다 |
| `unknownmodule` | 그런 meta / list / prop 모듈이 없습니다 |
| `toomanyvalues` | 한 요청에 제목이 너무 많습니다 |
| `ratelimited` | 속도 제한에 걸렸습니다 |
| `api-disabled` | 총 스위치가 꺼져 있습니다 |
| `permissiondenied` | 권한이 부족합니다 |
| `internalerror` | 플러그인이 권한 이름이나 접근 수준을 잘못 적었습니다 |

## 직접 모듈 추가

[플러그인 개발 / 사이트 API](plugin-dev/api.nomen)를 참조하세요.

## 재작성(의사 정적)이 없는 사이트에서

주소는 다음과 같이 바뀝니다:

```
/index.php?page=nomen-api&action=query&list=allpages
```

`page=nomen-api` 부분이 라우트입니다. 뒤의 매개변수는 일반 모드와 동일합니다.

## 버전과 릴리스 소스

이 둘은 `/nomen-api`와 독립된 작은 인터페이스입니다:

| 엔드포인트 | 설명 |
| --- | --- |
| `GET /api/version` | 이 사이트가 실제로 실행 중인 버전(`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | 공식 릴리스 소스. 공식 사이트의 `official` 플러그인이 제공합니다. 일반 사이트에는 기본적으로 없습니다 |

릴리스 소스가 반환하는 내용:

```json
{
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases`는 최신 순이고, `support`는 부 버전별입니다.

`priority`는 `security` / `critical` / `normal` / `feature` 중 하나입니다. 자동 업데이트 규칙은 [자동 업데이트](ops/auto-update.nomen)를 참조하세요.

## 함정

- **`formatversion`**: 반환 형태는 항상 `formatversion=2` 스타일(객체 배열)이며 `formatversion` 매개변수를 인식하지 않습니다.
- **`continue`**: 목록이 모두 담기지 않으면 `continue`가 포함되므로 클라이언트는 그것으로 페이지를 넘기세요. offset을 직접 계산하지 마세요.
- **`titles`에 한 번에 너무 많이 전달하는 것**: 수십 개는 괜찮지만 수천 개는 시간 초과됩니다——여러 번에 나눠 보내세요.
- **`admin` 모듈에 OAuth 토큰 사용**: 토큰은 관리자 계정이 발급한 것이어야 합니다. 일반 사용자의 토큰도 403이 반환됩니다.

## 체크리스트

- [ ] `action=help`가 모듈을 나열할 수 있다
- [ ] 외부 프로그램이 `/nomen-api`를 사용하며 데이터베이스를 직접 읽지 않는다
- [ ] 속도 제한이 충분한지(120회 / 분 / IP)
- [ ] 마스터 스위치를 끄기 전에 협의했다
- [ ] 개인 데이터가 있는 모듈이 모두 `admin`으로 표시되었다
