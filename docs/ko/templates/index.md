# 템플릿 참조

코어 템플릿은 `templates/`에 있습니다. 스킨은 같은 이름의 파일을 덮어쓸 수 있습니다(`skins/<slug>/templates/`). 변수 열은 **코어 코드**의 `Response::view('<템플릿>', [...])` 호출 지점만 집계합니다: 플러그인이 같은 템플릿을 호출하면 자체 변수를 전달하는데, 그것은 집계되지 않습니다. 목록에 키가 하나 빠지면 페이지에서 undefined로 표시됩니다.

| 그룹 | 템플릿 |
|---|---|
| 로그인 및 가입 | [login](auth.md) |
| 로그인 및 가입 | [register](auth.md) |
| 로그인 및 가입 | [register-verify](auth.md) |
| 로그인 및 가입 | [activate](auth.md) |
| 로그인 및 가입 | [2fa-verify](auth.md) |
| 로그인 및 가입 | [authorize](auth.md) |
| 로그인 및 가입 | [fast-pass](auth.md) |
| 계정 복구 | [recovery](recovery.md) |
| 계정 복구 | [recovery-family](recovery.md) |
| 계정 복구 | [recovery-secure](recovery.md) |
| 계정 복구 | [recovery-sent](recovery.md) |
| 페이지 셸 | [app-shell](shell.md) |
| 페이지 셸 | [admin-shell](shell.md) |
| 페이지 셸 | [special](shell.md) |
| 홈페이지 | [home](home.md) |
| 홈페이지 | [home-page](home.md) |
| 홈페이지 | [home-custom](home.md) |
| 공용 파셜 | [_email_list](partial.md) |
| 공용 파셜 | [_lang_picker](partial.md) |
| 공용 파셜 | [_mobile_menu](partial.md) |
| 공용 파셜 | [_site_sky](partial.md) |
