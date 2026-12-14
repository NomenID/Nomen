# 훅: 요청 및 라우팅

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: `docs-internal/docmeta/hooks.json` 및 코드의 `Hooks::filter` / `Hooks::emit` 호출 지점

## 이 그룹의 훅

| 훅 | 유형 | 인수 | 시점 |
|---|---|---|---|
| `request.before` | run | method, path | 라우트 매칭 전(베이스 경로는 이미 제거되었고 `?page=` 패턴도 정규화됨). `false`를 반환하면 플러그인이 자체적으로 응답을 출력했음을 의미하며 더 이상 매칭하지 않습니다. 유지보수 페이지, IP 차단, 사이트 전체 리디렉션에 적합합니다 |
| `route.not_found` | run | method, path | 어떤 라우트도 매칭되지 않아 통합 404가 발생하기 전. `false`를 반환하면 플러그인이 처리했음을 의미합니다(사용자 지정 고정 링크, 이전 주소 리디렉션 등) |

## 호출 지점

### request.before

- 유형: run
- 인수: method, path
- 시점: 라우트 매칭 전(베이스 경로는 이미 제거되었고 `?page=` 패턴도 정규화됨). `false`를 반환하면 플러그인이 자체적으로 응답을 출력했음을 의미하며 더 이상 매칭하지 않습니다. 유지보수 페이지, IP 차단, 사이트 전체 리디렉션에 적합합니다
- 호출 지점:
  - `src/Router.php` (run)

### route.not_found

- 유형: run
- 인수: method, path
- 시점: 어떤 라우트도 매칭되지 않아 통합 404가 발생하기 전. `false`를 반환하면 플러그인이 처리했음을 의미합니다(사용자 지정 고정 링크, 이전 주소 리디렉션 등)
- 호출 지점:
  - `src/Router.php` (run)
