# 훅: OAuth 및 OIDC

> 이 페이지는 `code-scripts/docgen.php`로 생성됩니다. 코드를 변경한 후 다시 생성하면 됩니다. 수동 수정은 덮어써집니다.
>
> 출처: `docs-internal/docmeta/hooks.json` 및 코드의 `Hooks::filter` / `Hooks::emit` 호출 지점

## 이 그룹의 훅

| 훅 | 유형 | 매개변수 | 시점 |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | 인증 코드가 발급된 후; `silent`는 이번에 확인 페이지를 거치지 않았음을 나타냅니다(이미 승인되었거나, `prompt=none`이거나, 플러그인이 빠른 경로를 승인한 경우) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | 인증 요청 판단 단계; 비어 있지 않은 문자열을 반환하면 = 요청이 확인 없이 코드를 직접 발급하며, 콜백에 `spicallogin=<返回值>`이 포함됩니다(`null`을 반환하면 일반 확인 절차를 따릅니다). 이미 승인된 애플리케이션은 직접 리디렉션됩니다. 승인되지 않은 경우 중간 페이지(체크 애니메이션 + 자동 제출)로 이동합니다. 이는 제품 정책 훅이며, 확인 단계를 건너뛸지 여부는 플러그인이 판단합니다 |
| `oauth.authorize.quick.settings` | filter | '', userId, client | 플러그인이 빠른 로그인을 승인했지만 앱이 아직 승인되지 않아 중간 페이지를 렌더링할 때 트리거됩니다. 사이트 내 경로(/로 시작)를 반환하면 「빠른 로그인을 끄는 곳」에 대한 링크가 됩니다. 빈 문자열을 반환하면 링크가 표시되지 않습니다(사이트 내 경로만 허용되며 외부 주소는 무시됩니다) |
| `oauth.scopes` | filter | scopes | 부여 가능한 OAuth scope 목록(승인 페이지, 앱 등록, OIDC 발견 문서)을 읽을 때; 플러그인은 「scope => 설명」 형식으로 자체 항목을 추가하며, 해당 데이터는 `userinfo.claims` / `oidc.claims`에 자체적으로 추가해야 합니다 |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | access token이 발급된 후(`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | 해지 엔드포인트가 처리를 완료한 후 |
| `oidc.claims` | filter | claims, user, scopes | id_token의 claims가 조립된 후; `/api/userinfo`는 이 훅을 사용하지 않습니다 |
| `userinfo.claims` | filter | claims, user, scopes | `/api/userinfo`가 claims를 조립한 후 |

## 트리거 지점

### oauth.authorize.approved

- 유형: run
- 매개변수: userId, clientId, scope, silent
- 시점: 인증 코드가 발급된 후; `silent`는 이번에 확인 페이지를 거치지 않았음을 나타냅니다(이미 승인되었거나, `prompt=none`이거나, 플러그인이 빠른 경로를 승인한 경우)
- 트리거 지점:
  - `controllers/OAuthController.php`(run, 2곳)

### oauth.authorize.quick

- 유형: filter
- 매개변수: null, userId, client, scopes
- 시점: 인증 요청 판단 단계; 비어 있지 않은 문자열을 반환하면 = 요청이 확인 없이 코드를 직접 발급하며, 콜백에 `spicallogin=<返回值>`이 포함됩니다(`null`을 반환하면 일반 확인 절차를 따릅니다). 이미 승인된 애플리케이션은 직접 리디렉션됩니다. 승인되지 않은 경우 중간 페이지(체크 애니메이션 + 자동 제출)로 이동합니다. 이는 제품 정책 훅이며, 확인 단계를 건너뛸지 여부는 플러그인이 판단합니다
- 트리거 지점:
  - `controllers/OAuthController.php`(filter)

### oauth.authorize.quick.settings

- 유형: filter
- 매개변수: '', userId, client
- 시점: 플러그인이 빠른 로그인을 승인했지만 앱이 아직 승인되지 않아 중간 페이지를 렌더링할 때 트리거됩니다. 사이트 내 경로(/로 시작)를 반환하면 「빠른 로그인을 끄는 곳」에 대한 링크가 됩니다. 빈 문자열을 반환하면 링크가 표시되지 않습니다(사이트 내 경로만 허용되며 외부 주소는 무시됩니다)
- 트리거 지점:
  - `controllers/OAuthController.php`(filter)

### oauth.scopes

- 유형: filter
- 매개변수: scopes
- 시점: 부여 가능한 OAuth scope 목록(승인 페이지, 앱 등록, OIDC 발견 문서)을 읽을 때; 플러그인은 「scope => 설명」 형식으로 자체 항목을 추가하며, 해당 데이터는 `userinfo.claims` / `oidc.claims`에 자체적으로 추가해야 합니다
- 트리거 지점:
  - `src/OAuthClients.php`(filter)

### oauth.token.issued

- 유형: run
- 매개변수: userId, clientId, scopes, grantType
- 시점: access token이 발급된 후(`authorization_code` / `refresh_token`)
- 트리거 지점:
  - `controllers/OAuthController.php`(run, 2곳)

### oauth.token.revoked

- 유형: run
- 매개변수: tokenTypeHint
- 시점: 해지 엔드포인트가 처리를 완료한 후
- 트리거 지점:
  - `controllers/OAuthController.php`(run)

### oidc.claims

- 유형: filter
- 매개변수: claims, user, scopes
- 시점: id_token의 claims가 조립된 후; `/api/userinfo`는 이 훅을 사용하지 않습니다
- 트리거 지점:
  - `src/Oidc.php`(filter)

### userinfo.claims

- 유형: filter
- 매개변수: claims, user, scopes
- 시점: `/api/userinfo`가 claims를 조립한 후
- 트리거 지점:
  - `controllers/ApiController.php`(filter)
