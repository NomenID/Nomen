<h1>타사 로그인</h1>

사용자는 GitHub, Google, Microsoft, CaelLabID 또는 OAuth2 / OIDC와 호환되는 모든 제공자로 로그인할 수 있습니다.

제공자는 데이터베이스 `identity_providers`에 저장되며, `config/identity-providers.php`는 「새로 만들 때의 프리셋」일 뿐입니다.

## 새로 만들기

관리자 패널 → 「로그인 방식」 → 추가:

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

필드의 의미는 [외부 신원 제공자 연동](integrate/oauth-provider.nomen)을 참고하세요.

**콜백 주소는 고정입니다**: `https://你的站点/auth/<slug>/callback` — 관리자 패널의 양식에 실시간으로 표시되며 복사 버튼이 함께 제공됩니다. 상대방 패널에 입력할 때 반드시 바이트 단위로 정확히 일치해야 합니다.

## 프로토콜 세부 사항

- 인가 코드 플로우, CSRF 방지를 위한 `state`, **PKCE S256** (제공자가 지원하면 활성화).
- 요청자 IP별 요청 제한: `/auth/<slug>/redirect` 분당 120회.
- `type`는 `oauth2` 또는 `oidc`; `oidc`는 디스커버리 문서에서 엔드포인트를 가져옵니다(제공자가 제공하는 경우).
- `token_auth`는 `post` 또는 `basic`이며, 토큰 교환 시 자격 증명을 어디에 둘지 결정합니다.

## 계정 연결 규칙

| 상황 | 동작 |
| --- | --- |
| 제공자가 **검증된** 이메일을 반환하고 사이트에 같은 이메일의 계정이 이미 있음 | 해당 계정에 자동 연결 |
| 이메일 미검증 / 이메일 미제공 | 새 계정 생성 (사용자 이름 충돌 시 자동으로 접미사 추가) |
| 같은 외부 계정으로 반복 로그인 | 기존 연결 사용 |

**`email_verified_field`를 비워 두면 제공자가 반환한 이메일을 신뢰한다는 뜻입니다**. 이는 보안상의 절충입니다: 비워 두면 검증되지 않은 이메일도 기존 계정에 병합될 수 있어 신분 도용의 여지가 생깁니다. 제공자가 검증 표시를 준다면 반드시 입력하세요.

## 프리셋

| 식별자 | 유형 | 기본 scope | 비고 |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | 사용자 정보의 이메일이 비어 있을 수 있어 `/user/emails`를 추가로 조회 |
| `google` | oidc | `openid profile email` | `email_verified` 확인 |
| `microsoft` | oidc | `openid profile email` | `id`가 아닌 `sub`를 ID로 사용 |
| `caellabid` | oidc | `openid profile` | `avatar`는 사이트 내 상대 경로; 이메일 scope는 기본적으로 켜져 있지 않음 |

## 로그인 방식 총괄 스위치와의 관계

- 관리자 패널의 「로그인 방식」 페이지에 있는 「타사 로그인」이 **총괄 스위치**입니다. 끄면 모든 `/auth/*`가 404를 반환합니다.
- 개별 제공자의 「활성화」는 버튼이 표시되는지와 인가를 시작할 수 있는지만 제어합니다.
- 총괄 스위치가 꺼져 있으면 가용성 검사는 타사 로그인을 사용 가능한 방식으로 계산하지 않습니다.

## 문제 해결

| 증상 | 원인 |
| --- | --- |
| 400 `invalid_client` | client\_id / secret 오류 또는 `token_auth` 입력 오류 |
| 콜백 페이지 500 | 필드 매핑 오류, 토큰 교환 실패 — 로그 확인 |
| 로그인 후 기존 계정에 병합되지 않음 | 제공자의 이메일이 검증되지 않음 |
| 버튼이 표시되지 않음 | 제공자가 활성화되지 않았거나 총괄 스위치가 꺼짐 |
| 계속 로그인 페이지로 돌아감 | `state` 불일치 (쿠키 삭제됨? 크로스 도메인?) |

## 체크리스트

- [ ] 콜백 주소를 상대방 패널에 바이트 단위로 입력
- [ ] `subject_field`가 안정적인 필드인지 확인
- [ ] `email_verified_field` 입력 (제공자가 제공하는 경우)
- [ ] scope에 이메일 신청
- [ ] 새 계정으로 한 번 전체 로그인 완료
