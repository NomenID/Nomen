# 템플릿: 홈페이지

> 이 페이지는 `code-scripts/docgen.php`로 생성됩니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: 코드의 `Response::view()` 호출 지점 및 `docs-internal/docmeta/templates.json`

### home

기본 홈페이지. 순수 PHP 출력; 제목, 부제목, 버튼은 사이트 설정에서 읽고, 본문 섹션은 `homepage.sections` 훅이 결정합니다.

- 파일: `templates/home.php`
- 변수: `home`, `brand`, `urls`, `links`

### home-page

홈페이지가 Pages 페이지를 가리킬 때의 래퍼. 페이지 본문을 추가 레이아웃 없이 사이트 셸에 넣습니다.

- 파일: `templates/home-page.php`
- 변수: `page`, `html`

### home-custom

사용자 정의 홈페이지 템플릿의 래퍼. `config/home-*.php`가 반환한 HTML을 직접 임베드합니다. 공식 사이트는 이를 사용해 `home-nomenid.php`를 마운트합니다.

- 파일: `templates/home-custom.php`
- 변수: `body`
