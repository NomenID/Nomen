# 템플릿: 페이지 셸

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 바꾼 뒤 다시 생성하세요. 수동으로 고치면 덮어써집니다.
>
> 출처: 코드의 `Response::view()` 호출 지점과 `docs-internal/docmeta/templates.json`

### app-shell

프런트엔드 Vue 애플리케이션의 셸입니다. 마운트 지점과 초기 데이터만 출력하고, 페이지 내용은 프런트엔드 라우터가 처리합니다.

- 파일: `templates/app-shell.php`
- 변수: `appProps`, `title`

### admin-shell

관리자 Vue 애플리케이션의 셸입니다. 프런트엔드와 마찬가지로 마운트 지점 + 초기 데이터이며, 레이아웃은 스킨의 `admin-app.php`가 제공합니다.

- 파일: `templates/admin-shell.php`
- 변수: `appProps`

### special

특수 페이지의 셸입니다. 버전 페이지, 라이선스 페이지, 플러그인 페이지 — 모든 `/special/<slug>` 페이지가 이 계층을 사용합니다.

- 파일: `templates/special.php`
- 변수: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: true를 넘기면 페이지 제목을 렌더링하지 않습니다 (Pages 플러그인이 사용합니다)
  - `pageClass`: 컨테이너에 추가되는 클래스, 예: `special-page--docs`
  - `extraCss`: 추가 스타일시트 주소 배열
