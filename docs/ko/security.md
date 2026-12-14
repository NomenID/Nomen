<h1>보안 정책</h1>

이 페이지는 "출고 시 기본 설정 중 보안과 관련된 것, 만져서는 안 되는 것"을 다룹니다. 배포 수준의 사항(nginx, 권한, 백업)은 [리버스 프록시](integrate/reverse-proxy.nomen) 및 [백업 및 복원](integrate/backup-restore.nomen)에 있습니다.

## 비밀번호 해싱

알고리즘과 매개변수는 `config/passwords.php`에 있으며, 기본값은 `auto`입니다. 호스트에 Argon2id가 있고 `memory_limit`이 맞다면 (PHP는 기본적으로 64 MiB가 필요합니다) Argon2id를 사용하고, 그렇지 않으면 자동으로 bcrypt로 폴백합니다.

- 메모리가 적은 호스트는 바로 bcrypt로 전환할 필요가 없습니다. Argon2id를 OWASP 최소 매개변수로 낮추는 것이 `'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1` 더 저렴합니다. 이는 새 해시에만 영향을 줍니다. 기존 Argon2id 해시는 검증 시 자신의 `memory_cost`에 따라 메모리를 할당합니다.
- Argon2 없이 완전히 빌드된 PHP는 bcrypt로 폴백하며, 로그에 `[SECURITY] 密码哈希配置已降级` 줄이 기록됩니다; 사이트 상태는 이를 `recommended`로 표시합니다.
- bcrypt 경로에서는 pepper를 HMAC-SHA-384 사전 해시에 통과시키므로 bcrypt의 72바이트 잘림을 피할 수 있습니다.
- 알고리즘 / 매개변수를 변경해도**기존 사용자가 잠기지 않습니다**. 검증은 데이터베이스에 저장된 해시의 알고리즘을 따릅니다.
- 오래된 해시는 로그인 성공 시 자동으로 다시 쓰여집니다(`upgrade => 'on_login'`). pepper가 없는 이전 해시도 같은 경로를 따릅니다. `off`로 설정하면 사용자가 직접 비밀번호를 변경할 때까지 기다릴 뿐입니다.
- **컨트롤러에서 `password_hash`를 직접 호출하지 마세요**. 항상 `Nomen\Src\Password`를 거쳐야 합니다. 그렇지 않으면 알고리즘 변경 시 일부 해시가 누락됩니다.

## Pepper

pepper는 평문 뒤에 추가되거나(Argon2id) HMAC 키로 사용됩니다(bcrypt). 데이터베이스에 저장되지 않습니다.

- `.env`의 `APP_PEPPER`(또는 `installed.php`의 `pepper`)에 있습니다.
- **사용자가 생긴 후에는 절대 변경하지 마세요**. 변경하면 모든 비밀번호 검사가 실패하고 되돌릴 수 없습니다.
- 설정되지 않은 경우 시작 시 로그에 `[SECURITY] APP_PEPPER 未配置`를 기록합니다.

## CSRF

모든 POST 양식은 토큰을 가지며, `Csrf::field()`가 출력하고 `Csrf::verify()`가 검사합니다.

- 플러그인 자체의 POST 핸들러는 직접 `Csrf::verify()`를 호출해야 합니다. 라우팅 계층은 호출하지 않습니다.
- 사이트 API의 쓰기 모듈도 검증해야 합니다(코어는 읽기 권한만 강제합니다).
- 관리자 양식이 `data-admin-ajax`를 사용하면 바깥 계층이 토큰을 넘겨받지만,**양식에는 여전히 `Csrf::field()`가 필요합니다**.

## 로그인 보호

| 설정 | 기본값 | 목적 |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | 단일 IP의 분당 로그인 시도가 이 값을 초과하면 캡차 필요 |
| `login_ip_hard_limit` | 20 | IP당 분당 하드 제한. 초과하면 요청이 완전히 거부됨 |
| `login_failed_method_ttl` | 900 | "그 방법이 방금 실패했다"는 알림을 유지하는 시간 |
| `two_factor_pending_ttl` | 600 | 대기 중인 2단계 인증 세션의 유효 기간 |

속도 제한은**IP** 기준입니다. 앞에 CDN이 있으면 실제 IP를 통과시켜야 합니다. 그렇지 않으면 사무실 전체가 하나의 속도 제한 버킷을 공유하게 됩니다.

## API 속도 제한

| 엔드포인트 | 제한 |
| --- | --- |
| `POST /oauth/token` | IP당 분당 30회 |
| `GET /api/userinfo` | IP당 분당 60회 |
| `GET /api/token-info` | IP당 분당 30회 |
| `GET /api/version` | IP당 분당 60회 |
| `GET /auth/<slug>/redirect` | IP당 분당 120회 |

제한을 초과하면 `Retry-After`와 함께 429를 반환합니다.

## 세션

| 항목 | 값 |
| --- | --- |
| 로그인하지 않은 방문자 | `session_lifetime`(2시간) |
| 로그인 후 슬라이딩 유효 기간 | `login_ttl`(30일, 방문할 때마다 갱신) |
| 로그인 후 하드 상한 | `login_max_ttl`(90일, 로그인 시점부터 계산) |
| 공용 기기 | 브라우저 세션 쿠키. 브라우저를 닫으면 무효 |

PHP의 `gc_maxlifetime`은 90일로 올렸습니다(PHP는 전역으로만 설정할 수 있습니다). 따라서 익명 세션의 서버 측 데이터도 90일간 보관됩니다.

## 토큰

- Access / refresh 토큰은**해시로만 저장**되며, 평문은 발급의 단 한 순간에만 반환됩니다.
- 인가 코드 10분, access 1시간, refresh 180일.
- refresh 한 번으로 이전 토큰이 즉시 무효화됩니다(로테이션).
- `sub`는 애플리케이션별로 생성되며, 애플리케이션 간에 계정을 교차 사용할 수 없습니다.

## 응답 헤더

`public/index.php`에서 전역으로 설정됩니다:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS는 nginx가 일괄적으로 추가하며 코드에서 반복하지 않습니다. **인라인 스크립트를 금지할 정도로 CSP를 조이지 마세요** — 레이아웃에는 깜빡임을 방지하는 인라인 스크립트가 있고, 이를 차단하면 흰 화면이 나타납니다.

## 업로드

- 아바타: 135×135, 2MB 상한, `public/assets/avatars/`에 저장됩니다.
- 증빙 자료는 `public/assets/recovery/`에 저장되며, 각 1MB, 최대 5개.
- 플러그인 정적 자산은 화이트리스트 유형(css/js/이미지/폰트/json)만 제공하며 경로는 `assets/`를 벗어날 수 없습니다.
- **업로드 디렉터리는 PHP를 실행하면 안 됩니다**: `public/assets/*` 아래의 `.php`는 nginx가 실행을 거부해야 합니다.

## 디버그 스위치

`.env`의 `APP_DEBUG`: 켜져 있으면 500 페이지에 예외 유형, 파일 줄, 스택 트레이스가 포함됩니다.

**프로덕션에서는 꺼 두세요. 항상.** 인도 전에 확인:

```bash
grep -i '^APP_DEBUG' .env
```

## 플러그인과 스킨

플러그인은 전체 권한의 PHP로 실행되며, 스킨 템플릿도 직접 `require`됩니다. **서드파티 확장 기능을 설치하는 것은 사이트의 코드 수준 권한을 넘겨주는 것입니다**. 신뢰하는 것만 설치하세요. 코어의 불변 요소(비밀번호, 2단계 인증, 복구 검토)는**결과를 바꿀 수 있는 훅으로 노출되지 않습니다**.

## 비밀번호 정책

강제된 복잡도 규칙(길이, 문자 클래스)은 없습니다 — 그런 규칙은 실제 이점이 적고 `Password1!` 같은 것을 낳습니다. 정말 중요한 것은:

- Argon2id(호스트가 지원하지 않으면 bcrypt) + pepper;
- 로그인 속도 제한 + 캡차;
- 선택적 2단계 인증;
- 계정 복구 흐름은 수동 검토가 필요합니다.

자체 규칙을 추가하려면 `handleRegister`에 검증을 추가하세요. 해싱은 항상 `Nomen\Src\Password`를 거치며, 컨트롤러에서 `password_hash`를 직접 호출하지 마세요.

## 자체 점검 목록

- [ ] `APP_PEPPER`가 무작위이고, 백업되어 있으며, 변경된 적이 없음
- [ ] `APP_DEBUG`가 프로덕션에서 꺼져 있음
- [ ] CDN이 실제 IP를 통과시킴(속도 제한에 의미를 주기 위해)
- [ ] 업로드 디렉터리가 PHP를 실행하지 않음
- [ ] 신뢰하는 플러그인 / 스킨만 설치되어 있음
- [ ] 2단계 인증이 필요에 따라 활성화되어 있고 SMTP가 작동함
- [ ] 백업 파일이 web root에 없음
