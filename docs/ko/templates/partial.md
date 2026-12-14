# 템플릿: 공통 부분(partial)

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: 코드의 `Response::view()` 호출 지점과 `docs-internal/docmeta/templates.json`

### _email_list

계정 이메일 목록 부분. 관리자 패널의 사용자 상세에서 렌더링되며, 각 이메일의 검증 상태와 기본 이메일 표시를 보여줍니다.

- 파일: `templates/_email_list.php`
- 변수: `emails`, `maxEmails`, `recoveryMode`
- 참고: `Response::viewPartial`로 문자열로 렌더링하여 JSON에 넣습니다. 별도의 페이지로 표시되지 않습니다.

### _lang_picker

언어 선택기. JS가 없으면 `/special/lang`을 가리키는 일반 링크 모음이며, JS가 있으면 스크립트가 드롭다운으로 업그레이드합니다.

- 파일: `templates/_lang_picker.php`
- 변수: 없음(`include`로 직접 포함하거나, 렌더러가 `$props` 등으로 통째로 전달)
- 참고: 스킨 레이아웃이 `require`로 포함합니다. 변수는 레이아웃 스코프에서 옵니다.

### _mobile_menu

모바일 드로어 메뉴. 언어 진입은 `/special/lang` 경로 하나뿐이며, 홈페이지에는 `rt` 매개변수가 없습니다.

- 파일: `templates/_mobile_menu.php`
- 변수: 없음(`include`로 직접 포함하거나, 렌더러가 `$props` 등으로 통째로 전달)
- 참고: 스킨 레이아웃이 `viewPartial`로 렌더링합니다.

### _site_sky

별이 가득한 하늘 배경. 기본 스킨이 페이지의 맨 아래 레이어로 깔아두며, 별이 없는 스킨은 이 파일을 포함하지 않습니다.

- 파일: `templates/_site_sky.php`
- 변수: 없음(`include`로 직접 포함하거나, 렌더러가 `$props` 등으로 통째로 전달)
- 참고: 스킨 레이아웃이 `require`로 포함합니다. 그 자체는 변수를 받지 않습니다.

