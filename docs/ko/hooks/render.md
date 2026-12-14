# 훅: 페이지 렌더링 및 내비게이션

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하면 됩니다. 수동으로 수정하면 덮어씁니다.
>
> 출처: `docs-internal/docmeta/hooks.json` 및 코드의 `Hooks::filter` / `Hooks::emit` 호출 지점

## 이 그룹의 훅

| 훅 | 유형 | 매개변수 | 시점 |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | 최종 푸터 HTML(config/footer.php 또는 스킨 partial 렌더링 후) |
| `footer.links` | filter | links, brand, layout | 푸터 링크 배열 |
| `layout.body.end` | filter | html, layout | 레이아웃 `</body>` 앞 |
| `layout.body.start` | filter | html, layout | 레이아웃 `<body>` 뒤 |
| `layout.head` | filter | html, layout | 레이아웃 `</head>` 앞. 반환값은 그대로 출력됩니다(코어가 여기서 먼저 generator / 버전 / 스킨 / 언어 meta를 넣습니다) |
| `meta.robots` | filter | directives, layout, path | head의 robots meta를 조립할 때. 지시 배열(예: `['noindex']`)을 반환하며, 빈 배열은 출력하지 않음을 의미합니다. 관리 레이아웃은 기본적으로 `noindex, nofollow`를 사용하며, 플러그인은 경로별로 허용하거나 `noarchive` 같은 지시를 추가할 수 있습니다 |
| `meta.tags` | filter | tags, layout | 페이지 head의 meta를 조립한 후. `og:`로 시작하는 것은 `property`로, 나머지는 `name`으로 출력됩니다 |
| `nav.items` | filter | items, userId | 사이트 내비게이션을 조립한 후(PHP 레이아웃과 Vue 셸이 공유) |
| `viewer.props` | filter | viewer, userId, user | SPA의 viewer 데이터를 조립한 후 |

## 트리거 지점

### footer.html

- 유형: filter
- 매개변수: html, layout, brand, links
- 시점: 최종 푸터 HTML(config/footer.php 또는 스킨 partial 렌더링 후)
- 트리거 지점:
  - `src/Footer.php` (filter)

### footer.links

- 유형: filter
- 매개변수: links, brand, layout
- 시점: 푸터 링크 배열
- 트리거 지점:
  - `src/Footer.php` (filter)

### layout.body.end

- 유형: filter
- 매개변수: html, layout
- 시점: 레이아웃 `</body>` 앞
- 트리거 지점: 스킨 레이아웃 쪽에서 트리거하며, 소스 코드는 스킨 자체 저장소에 있습니다

### layout.body.start

- 유형: filter
- 매개변수: html, layout
- 시점: 레이아웃 `<body>` 뒤
- 트리거 지점: 스킨 레이아웃 쪽에서 트리거하며, 소스 코드는 스킨 자체 저장소에 있습니다

### layout.head

- 유형: filter
- 매개변수: html, layout
- 시점: 레이아웃 `</head>` 앞. 반환값은 그대로 출력됩니다(코어가 여기서 먼저 generator / 버전 / 스킨 / 언어 meta를 넣습니다)
- 트리거 지점: 스킨 레이아웃 쪽에서 트리거하며, 소스 코드는 스킨 자체 저장소에 있습니다

### meta.robots

- 유형: filter
- 매개변수: directives, layout, path
- 시점: head의 robots meta를 조립할 때. 지시 배열(예: `['noindex']`)을 반환하며, 빈 배열은 출력하지 않음을 의미합니다. 관리 레이아웃은 기본적으로 `noindex, nofollow`를 사용하며, 플러그인은 경로별로 허용하거나 `noarchive` 같은 지시를 추가할 수 있습니다
- 트리거 지점:
  - `src/Meta.php` (filter)

### meta.tags

- 유형: filter
- 매개변수: tags, layout
- 시점: 페이지 head의 meta를 조립한 후. `og:`로 시작하는 것은 `property`로, 나머지는 `name`으로 출력됩니다
- 트리거 지점:
  - `src/Meta.php` (filter)

### nav.items

- 유형: filter
- 매개변수: items, userId
- 시점: 사이트 내비게이션을 조립한 후(PHP 레이아웃과 Vue 셸이 공유)
- 트리거 지점:
  - `src/Nav.php` (filter)

### viewer.props

- 유형: filter
- 매개변수: viewer, userId, user
- 시점: SPA의 viewer 데이터를 조립한 후
- 트리거 지점:
  - `src/AppData.php` (filter)
