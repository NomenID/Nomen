<h1>OpenID Connect</h1>

Nomen은 OAuth 2.0과 OpenID Connect를 모두 제공합니다. 연동하는 쪽이 받는 것은 "이 사용자가 누구인가"이며, 사이트의 다른 데이터에는 일절 관여하지 않습니다:

- 신원만 필요하고 직접 `/api/userinfo`를 호출할 수 있다면: OAuth 2.0 권한 부여 코드 플로우를 사용하세요.
- 표준 OIDC 클라이언트: 발견 문서를 읽고 `id_token`에서 신원을 직접 가져옵니다. 인터페이스를 다시 호출할 필요가 없습니다.

**스위치가 필요 없습니다**: PHP에 openssl 확장이 있으면 항상 사용할 수 있습니다. openssl이 없으면 일반 OAuth만 제공되고 `id_token`은 발급되지 않습니다.

## 먼저 앱을 만드세요

관리자 패널의 "앱" 섹션에서 만들거나, 개방형 플랫폼(`open-platform` 설치 시)에서 개발자가 직접 만들게 할 수 있습니다. 채워야 할 것이 두 가지입니다:

| 필드 | 설명 |
| --- | --- |
| 콜백 주소 | 권한 부여 코드가 전달되는 곳. **바이트 단위로 일치해야 하며**, 슬래시 하나만 더 있어도 안 됩니다 |
| scope | 신청을 허용할 scope에 체크 |

만든 뒤 `client_id`와 `client_secret`을 받습니다. **secret은 한 번만 표시됩니다**. 잃어버리면 재설정뿐입니다. PKCE가 필요한 앱은 앱에서 "PKCE 강제"를 체크할 수 있습니다(`oauth_clients.pkce_required`).

CaelLabID도 그중 하나의 인스턴스이며, 개방형 플랫폼은 [https://id.caellab.com/open](https://id.caellab.com/open)에 있습니다. 다른 Nomen 인스턴스는 예제의 도메인을 자신의 것으로 바꾸면 됩니다.

## scope와 위험

권한 부여 페이지는 위험 등급별로 배치됩니다: 낮은 위험은 기본적으로 체크되어 있고, 중간·높은 위험은 기본적으로 체크되지 않아 사용자가 직접 체크해야 합니다. 중간 또는 높은 위험을 체크하면 제출 전에 한 번 더 확인이 뜹니다.

| scope | 위험 | 부여되는 것 |
| --- | --- | --- |
| `openid` | 낮음 | 항상 부여되며 `sub`만 |
| `profile` | 낮음 | 사용자 이름, 표시 이름, 아바타 |
| `email` | 중간 | 검증된 이메일 |
| `gender` | 중간 | 성별 |
| `birthdate` | 중간 | 생년월일, `YYYY-MM-DD` |
| `country` | 중간 | 국가 / 지역 (`ISO 3166-1 alpha-2`) |
| `bot.keys` | 높음 | 사용자를 대신해 Bot 키를 발급하며, 키가 사용자를 대신해 쓸 수 있음 |

등급은 `config/app.php`의 `scope_risks`에서 변경하며 `low` / `medium` / `high`만 인정합니다. 플러그인이 추가한 scope가 위험을 선언하지 않으면 `high`로 계산됩니다. 변경 후 발견 문서의 scope 목록이 따라가지 않는다면 여기가 빠진 것입니다.

`quick-central-login`이 설치된 사이트에서는 퍼스트파티 앱이 확인을 통째로 건너뜁니다 — "이 앱은 이 사이트 자신의 것"이라는 설계이며, 사용자 측에 남는 힌트는 콜백 안의 `spicallogin`뿐입니다.

## 엔드포인트

| 주소 | 용도 |
| --- | --- |
| `/.well-known/openid-configuration` | 발견 문서: 엔드포인트, scope, 서명 알고리즘. 표준 클라이언트는 보통 이것만 읽습니다 |
| `/oidc/jwks.json` | `id_token`의 서명 공개 키(RS256), `kid` 포함 |
| `/oauth/authorize` | 권한 부여 페이지(OAuth와 OIDC 공용) |
| `/oauth/token` | 권한 부여 코드를 토큰으로 교환, 토큰 갱신 |
| `/api/userinfo` | 사용자 정보 읽기(Bearer) |
| `/api/token-info` | 토큰이 유효한지 확인 |
| `/oauth/revoke` | 토큰 취소 |

발견 문서의 `issuer`는 `base_url`에서 가져오며, 연동하는 쪽은 `iss`를 이를 기준으로 검증합니다.

**nginx는 `/.well-known/`을 통과시켜야 합니다**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

빠뜨렸을 때의 증상: "발견 문서만 404, 나머지 엔드포인트는 정상" — OIDC를 구현하지 않은 것으로 오인되기 쉽습니다.

## 권한 부여 코드 플로우

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

사용자가 확인하면 돌아옵니다:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state`는 반드시 검증**해야 합니다. 안 하면 CSRF입니다.
- **`spicallogin`은 "빠른 로그인" 표시에 불과합니다**. 값을 비교하지 마세요(사이트마다 다릅니다). 보이면 힌트로 취급하세요.
- `code`는 **10분** 동안 유효하며 한 번 쓰면 즉시 무효화됩니다.

토큰으로 교환:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

`client_id` / `client_secret`을 폼에 넣는 방법도 있으며 둘 다 지원합니다. 응답:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## 토큰

| 종류 | 유효 기간 |
| --- | --- |
| 권한 부여 코드 | 10분 |
| access\_token | 1시간 |
| refresh\_token | 180일. **한 번 갱신하면 이전 것은 즉시 무효** |

토큰은 해시로만 저장됩니다. 발급된 후에는 사이트 자신도 원문을 얻을 수 없습니다. 취소는 `POST /oauth/revoke`(`token` + 선택적 `token_type_hint=access_token|refresh_token`)로 하며 항상 200을 반환합니다. 클라이언트 인증: `client_id` + `client_secret`(기밀 클라이언트) 또는 `client_id`만(공개 클라이언트), Basic 인증도 가능.

갱신 시 새 `refresh_token`의 유효 기간은 다시 180일부터 계산됩니다.

## id\_token

`id_token`은 RS256으로 서명된 JWT이며 `kid`가 JWKS와 대응합니다.

| claim | 언제 있는가 | 설명 |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | 항상 | `aud`는 client\_id. `exp`는 `access_token_ttl`에 따름 |
| `nonce` | 권한 부여 요청에 `nonce`가 있었을 때 | 그대로 되받아 쓰며, 비교는 클라이언트가 직접 |
| `preferred_username` / `name` / `picture` | scope에 `profile`이 포함될 때 | `picture`는 절대 주소 |
| `email` / `email_verified` | scope에 `email`이 포함될 때 |  |
| `gender` | scope에 `gender`가 포함될 때 | 값은 `config/genders.php`가 결정 |
| `birthdate` | scope에 `birthdate`가 포함될 때 | `YYYY-MM-DD`. 입력하지 않으면 이 claim은 나오지 않음 |
| `country` | scope에 `country`가 포함될 때 | `ISO 3166-1 alpha-2` |

**`sub`는 앱 단위**입니다: 같은 사람도 앱이 다르면 `sub`가 다르며, `/api/userinfo`가 반환하는 값과 같습니다. 앱을 넘어 연결하려면 다른 수단이 필요합니다.

토큰을 갱신하면 `id_token`도 다시 발급되지만 `nonce`는 되받아 쓰지 않습니다(규격이 요구하는 것은 권한 부여 코드 단계뿐).

## 서명 키

첫 사용 시 RSA 2048이 생성되어 `data/oidc-key.json`에 저장됩니다(0600, 저장소에도 릴리스 패키지에도 들어가지 않음).

- **이 파일을 지우면 키를 바꾼 것과 같습니다**: JWKS를 캐시했던 연동 쪽은 다시 가져와야 하며, 이미 발급된 id\_token은 전부 검증에 실패합니다.
- 여러 머신에서 키를 공유하려면 `data/`를 공유해야 합니다.
- openssl이 없으면 `jwks.json`은 빈 목록을 반환하고 `/oauth/token`은 `id_token`을 발급하지 않습니다. 나머지는 정상적으로 진행됩니다.

## id\_token 검증

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**payload만 읽고 서명을 검증하지 않는 것은 금물**: `id_token`은 JWT이고 payload는 base64 — 누구나 바꿀 수 있습니다.

## 사용자 정보

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

필드는 scope에 따라 부여됩니다: `openid`는 `sub`, `profile`은 `username` / `display_name` / `avatar`, `email`은 `email` / `email_verified`, `gender`는 `gender`, `birthdate`는 `birthdate`(`YYYY-MM-DD`)를 줍니다. 마지막 두 개를 입력하지 않으면 `null`이 반환되며, 연동하는 쪽은 그에 따라 이전 값을 지울 수 있습니다. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar`는 사이트 내부 상대 경로일 수 있습니다**. 사용하기 전에 사이트 주소를 앞에 붙이세요.
- **`sub`는 앱 단위**입니다. 앱을 넘어 같은 사람을 식별하는 데 쓰지 마세요.

|  | id\_token | userinfo |
| --- | --- | --- |
| 형태 | 한 번 쓰는 서명 토큰 | 매번 Bearer로 호출해야 함 |
| `picture` | 절대 주소 | `avatar`는 사이트 내부 상대 경로 |
| claim 커스터마이즈 | `oidc.claims` 훅 | `userinfo.claims` 훅 |

두 훅은 서로 통하지 않습니다: `oidc.claims`는 id\_token에만 영향을 줍니다.

## 속도 제한

| 엔드포인트 | 제한(요청하는 IP별) |
| --- | --- |
| `/oauth/token` | 분당 30회 |
| `/api/userinfo` | 분당 60회 |
| `/api/token-info` | 분당 30회 |

초과하면 429를 반환하고 응답 헤더에 `Retry-After`가 붙습니다. **서버 간 호출에서는 사용자별로 토큰을 교환하지 마세요**. access\_token을 만료까지 캐시하세요.

## 오류

통일된 형식:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | 흔한 원인 |
| --- | --- |
| `invalid_client` | client\_id / secret이 틀림, 또는 인증 방식이 잘못됨 |
| `invalid_grant` | 코드 만료, 이미 사용됨, 또는 redirect\_uri 불일치 |
| `invalid_request` | 파라미터 누락, 또는 `response_type` 오류 |
| `invalid_scope` | 체크하지 않은 scope를 신청함 |
| `rate_limited` | 속도 제한에 걸림 |

`redirect_uri` 불일치가 가장 흔한 경우입니다. 디버깅할 때 양쪽 주소를 각각 출력해 한 글자씩 비교하고, 끝의 슬래시, http/https, 포트 번호에 주의하세요.

## 테스트

실제 계정 없이도 대부분 검증할 수 있습니다:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

구조가 맞고 `kid`가 공개 키와 일치하면 서명 체인이 통하는 것입니다. 실제 로그인은 여전히 사용자가 권한 부여를 승인해야 합니다(두 단계 검증이 더해질 수도 있습니다).

## 함정

- **리버스 프록시가 `/oauth/*`만 통과시킴**: 발견 문서가 404.
- **Cloudflare가 `/.well-known/*`을 캐시함**: 키를 교체해도 연동하는 쪽은 여전히 옛것을 받습니다. 이 경로에는 짧은 캐시를 주세요.
- **`iss`와 `base_url` 불일치**: 도메인은 바꿨는데 `base_url`을 안 바꿔서, 모든 연동 쪽의 `iss` 검증이 실패합니다.
- **개인 키 파일 권한**: `data/oidc-key.json`은 0600이어야 하고 소유자는 `www`여야 합니다.
- **`redirect_uri`에 슬래시 하나가 많음**: 권한 부여 코드를 토큰으로 교환할 때 즉시 `invalid_grant`가 됩니다.

## 체크리스트

- [ ] 발견 문서가 200을 반환하고 `issuer`가 올바른 주소
- [ ] `jwks.json`에 `kid`가 있음
- [ ] nginx가 `/.well-known/`을 통과시킴
- [ ] `data/oidc-key.json`이 백업에 있음
- [ ] `state`를 검증함
- [ ] 서명을 검증하고 `iss` / `aud` / `exp` / `nonce`를 확인함
- [ ] `sub`를 사용자 기본 키로 사용(이메일 아님)
- [ ] `refresh_token`을 저장하고 "이전 것 무효화"를 처리함
- [ ] 토큰을 만료까지 캐시하고 요청마다 교환하지 않음
