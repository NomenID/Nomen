# 훅: 홈페이지

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 바꾼 뒤 다시 생성하세요. 수동으로 고치면 덮어써집니다.
>
> 출처: `docs-internal/docmeta/hooks.json` 및 코드의 `Hooks::filter` / `Hooks::emit` 호출 지점

## 이 그룹의 훅

| 훅 | 유형 | 인자 | 시점 |
|---|---|---|---|
| `homepage.links` | filter | links | 홈페이지 하단 링크 그룹; 추가한 항목에 `by`(플러그인 표시 이름)가 있으면, 관리자의 «홈페이지» 편집기가 «X가 호스팅»으로 표시합니다 |
| `homepage.sections` | filter | sections, home | 홈페이지 기본 본문 블록; 플러그인이 HTML 조각 배열을 반환합니다 |

## 트리거 지점

### homepage.links

- 유형: filter
- 인자: links
- 시점: 홈페이지 하단 링크 그룹; 추가한 항목에 `by`(플러그인 표시 이름)가 있으면, 관리자의 «홈페이지» 편집기가 «X가 호스팅»으로 표시합니다
- 트리거 지점:
  - `src/Homepage.php` (filter)

### homepage.sections

- 유형: filter
- 인자: sections, home
- 시점: 홈페이지 기본 본문 블록; 플러그인이 HTML 조각 배열을 반환합니다
- 트리거 지점:
  - `templates/home.php` (filter)
