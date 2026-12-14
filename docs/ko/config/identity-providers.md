# config/identity-providers.php

> 이 페이지는 `code-scripts/docgen.php`로 생성됩니다. 코드를 변경한 후 다시 생성하세요. 직접 수정하면 덮어씁니다.
>
> 출처: `config/identity-providers.php`

타사 로그인용 프리셋입니다. 관리자 화면의 "로그인 방법"에서 각 필드를 덮어쓸 수 있으며, 이 표는 공급자를 새로 만들 때 사용되는 초기값일 뿐입니다. 필드 이름은 각 공급자의 userinfo가 반환하는 JSON 키에 해당합니다.

총 56개 항목.

## github

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | 버튼의 아이콘 URL. 비어 있으면 첫 글자로 대체 |
| `github.name` | — | GitHub | 표시 이름 |
| `github.type` | — | oauth2 | 프로토콜 유형. 현재는 `oauth2`뿐 |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | 인가 페이지 URL. 브라우저가 리디렉션되는 곳 |
| `github.token_url` | — | https://github.com/login/oauth/access_token | 토큰을 교환하는 URL |
| `github.userinfo_url` | — | https://api.github.com/user | 사용자 정보를 가져오는 URL |
| `github.emails_url` | — | https://api.github.com/user/emails | 이메일 목록을 가져오는 URL. 비어 있으면 조회하지 않음 |
| `github.scopes` | — | read:user user:email | 요청하는 스코프. 공백으로 구분 |
| `github.subject_field` | — | id | 사용자 정보에서 고유 ID로 사용하는 필드 |
| `github.email_field` | — | email | 이메일 필드 |
| `github.name_field` | — | name | 표시 이름 필드 |
| `github.avatar_field` | — | avatar_url | 아바타 필드 |
| `github.email_verified_field` | — | '' | "이메일이 검증되었는지"를 나타내는 필드. 비어 있으면 공급자가 반환한 이메일을 신뢰 |
| `github.token_auth` | — | post | 토큰 교환 시 자격 증명을 넣는 위치: `post`는 양식 본문, `basic`은 Authorization 헤더 |

## google

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | 버튼의 아이콘 URL. 비어 있으면 첫 글자로 대체 |
| `google.name` | — | Google | 표시 이름 |
| `google.type` | — | oidc | 프로토콜 유형. 현재는 `oauth2`뿐 |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | 인가 페이지 URL. 브라우저가 리디렉션되는 곳 |
| `google.token_url` | — | https://oauth2.googleapis.com/token | 토큰을 교환하는 URL |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | 사용자 정보를 가져오는 URL |
| `google.emails_url` | — | '' | 이메일 목록을 가져오는 URL. 비어 있으면 조회하지 않음 |
| `google.scopes` | — | openid profile email | 요청하는 스코프. 공백으로 구분 |
| `google.subject_field` | — | sub | 사용자 정보에서 고유 ID로 사용하는 필드 |
| `google.email_field` | — | email | 이메일 필드 |
| `google.name_field` | — | name | 표시 이름 필드 |
| `google.avatar_field` | — | picture | 아바타 필드 |
| `google.email_verified_field` | — | email_verified | "이메일이 검증되었는지"를 나타내는 필드. 비어 있으면 공급자가 반환한 이메일을 신뢰 |
| `google.token_auth` | — | post | 토큰 교환 시 자격 증명을 넣는 위치: `post`는 양식 본문, `basic`은 Authorization 헤더 |

## microsoft

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | 버튼의 아이콘 URL. 비어 있으면 첫 글자로 대체 |
| `microsoft.name` | — | Microsoft | 표시 이름 |
| `microsoft.type` | — | oidc | 프로토콜 유형. 현재는 `oauth2`뿐 |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | 인가 페이지 URL. 브라우저가 리디렉션되는 곳 |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | 토큰을 교환하는 URL |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | 사용자 정보를 가져오는 URL |
| `microsoft.emails_url` | — | '' | 이메일 목록을 가져오는 URL. 비어 있으면 조회하지 않음 |
| `microsoft.scopes` | — | openid profile email | 요청하는 스코프. 공백으로 구분 |
| `microsoft.subject_field` | — | sub | 사용자 정보에서 고유 ID로 사용하는 필드 |
| `microsoft.email_field` | — | email | 이메일 필드 |
| `microsoft.name_field` | — | name | 표시 이름 필드 |
| `microsoft.avatar_field` | — | picture | 아바타 필드 |
| `microsoft.email_verified_field` | — | '' | "이메일이 검증되었는지"를 나타내는 필드. 비어 있으면 공급자가 반환한 이메일을 신뢰 |
| `microsoft.token_auth` | — | post | 토큰 교환 시 자격 증명을 넣는 위치: `post`는 양식 본문, `basic`은 Authorization 헤더 |

## caellabid

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | 버튼의 아이콘 URL. 비어 있으면 첫 글자로 대체 |
| `caellabid.name` | — | CaelLabID | 표시 이름 |
| `caellabid.type` | — | oidc | 프로토콜 유형. 현재는 `oauth2`뿐 |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | 인가 페이지 URL. 브라우저가 리디렉션되는 곳 |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | 토큰을 교환하는 URL |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | 사용자 정보를 가져오는 URL |
| `caellabid.emails_url` | — | '' | 이메일 목록을 가져오는 URL. 비어 있으면 조회하지 않음 |
| `caellabid.scopes` | — | openid profile | 요청하는 스코프. 공백으로 구분 |
| `caellabid.subject_field` | — | sub | 사용자 정보에서 고유 ID로 사용하는 필드 |
| `caellabid.email_field` | — | email | 이메일 필드 |
| `caellabid.name_field` | — | display_name | 표시 이름 필드 |
| `caellabid.avatar_field` | — | avatar | 아바타 필드 |
| `caellabid.email_verified_field` | — | '' | "이메일이 검증되었는지"를 나타내는 필드. 비어 있으면 공급자가 반환한 이메일을 신뢰 |
| `caellabid.token_auth` | — | post | 토큰 교환 시 자격 증명을 넣는 위치: `post`는 양식 본문, `basic`은 Authorization 헤더 |
