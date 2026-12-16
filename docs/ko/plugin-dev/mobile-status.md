<h1>모바일 상태 및 휴대폰 확인</h1>

모바일 클라이언트가 폴링하는 상태(예: 확인을 기다리는 로그인 요청)는 하나의 엔드포인트 `GET /api/mobile/status`에서 가져옵니다. 플러그인은 `mobile.status` 훅으로 자체 섹션을 추가합니다. 코어는 껍데기만 정의하며 어떤 플러그인에도 의존하지 않습니다.

## 엔드포인트

| 엔드포인트 | 용도 |
| --- | --- |
| `GET /api/mobile/status` | 모바일 상태를 집계하고 플러그인이 섹션을 반환 |
| `POST /api/mobile/device-token` | 앱 서버가 OAuth 액세스 토큰을 장기 디바이스 토큰으로 교환 |

`/api/mobile/status`는 두 가지 인증을 지원합니다:

- `Authorization: Bearer <access token>`: `mobile.status` 스코프가 있는 OAuth 액세스 토큰 또는 디바이스 토큰.
- 동일 출처 브라우저 세션: 확인 페이지에서 사용하며 Bearer 토큰이 없을 때만 확인합니다.

쿼리의 `access_token`은 허용되지 않습니다. 토큰이 없으면 401을 반환하고, `mobile.status`가 없는 토큰은 403과 `missing_scope: ["mobile.status"]`를 반환해 클라이언트가 다시 인가할 수 있게 합니다. 응답에는 `Cache-Control: no-store`가 붙고 토큰/세션별로 속도 제한이 적용됩니다. 한도를 넘으면 429와 `poll_after`를 반환합니다.

## 응답

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after`의 단위는 초입니다. 최상위 값은 유휴 시 권장값(기본 15)이고, 처리할 일이 있는 섹션은 더 작은 값을 요구할 수 있습니다(예: 대기 중인 요청이 있으면 1–2). 클라이언트는 나타난 값 중 가장 작은 값을 사용합니다. 보고할 내용이 없으면 플러그인은 섹션을 출력하지 않습니다. `mobile.status`에 연결된 플러그인이 없어도 응답에는 `ok`와 빈 `sections`가 포함됩니다. 어느 콜백이 예외를 던지면 그 섹션만 빠집니다. 전체 응답이 64 KB를 넘으면 뒤에서부터 섹션을 버리고 `truncated: true`를 붙입니다.

## 스코프

코어 스코프 표에는 `mobile.status`(중간 위험)가 있습니다. 플러그인은 `oauth.scopes`로 자체 스코프를 등록합니다. 민감한 데이터를 읽는 섹션은 기본 `mobile.status`만이 아니라 `context.scopes`를 자기 스코프로 확인해야 합니다 — 그렇지 않으면 플러그인을 나중에 설치했을 때 기존 토큰이 새 데이터를 자동으로 보게 됩니다.

## mobile.status 훅

일반 `Hooks::filter`에서는 콜백 하나가 예외를 던지면 체인 전체가 중단됩니다. 상태 집계는 콜백마다 격리하는 방식으로, 구현상 `Hooks::filterIsolated('mobile.status', [], $context)`와 같습니다:

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context`에는 `user_id`, `scopes`(토큰에 부여된 스코프; 세션 인증이면 모든 스코프), `via`(`token` / `session`), `client_id`, `user_agent`, `ip`가 들어 있습니다. 규칙:

- 읽기 전용, 부작용 없음, JSON 직렬화 가능; 섹션의 키는 플러그인 슬러그입니다.
- 상태 엔드포인트에 쓰기 작업을 넣지 마세요(확인/취소는 계속 플러그인 자체 POST를 사용).
- 상태 응답 결과는 요청 간 캐시하지 않습니다.

## 디바이스 토큰

모바일 앱은 로그인 후 보통 ID를 직접 호출할 수 있는 OAuth 액세스 토큰을 받지 못합니다. 앱 서버는 자체 액세스 토큰으로 지정된 스코프가 있는 장기 디바이스 토큰을 교환할 수 있습니다:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

`token`(`Authorization: Bearer`에 같은 방식으로 사용), `token_type`, `expires_in`, `scope`를 반환합니다. `scope`를 생략하면 부모 토큰의 전체 스코프를 따르고, 요청한 스코프는 부모 토큰에 이미 있어야 하며 없으면 403 + `missing_scope`를 반환합니다. 유효 기간은 `config/app.php`의 `device_token_ttl`로 제어하며(기본 30일), 일반 액세스 토큰과 같은 테이블에 저장되고 같은 방식으로 폐기할 수 있습니다.

## 폴링 규칙

- 포그라운드에서만 폴링하세요. 페이지가 숨겨지거나 앱이 백그라운드로 가면 멈추고, 돌아오면 바로 한 번 확인합니다.
- 유휴 시에는 최상위 `poll_after`(기본 15초)를 사용하고, 대기 중인 요청이 있으면 섹션 값(보통 1–2초)을 사용합니다.
- 429면 `poll_after` / `Retry-After`에 따라 백오프하고, 실패할 때도 백오프합니다.
- 푸시는 없습니다. 페이지나 앱을 열어 두지 않은 휴대폰은 아무것도 받지 못하므로, 컴퓨터 로그인 페이지에는 QR 로그인 같은 대체 수단을 남겨 두세요.

## 참고 구현

함께 제공되는 `device-login` 플러그인이 완전한 예시입니다. 컴퓨터 쪽 `/device-login/start`에서 계정을 입력하고 두 자리 숫자 코드를 표시합니다. 휴대폰 쪽 `/device-login/confirm` 또는 앱이 `mobile.status` + `device-login` 스코프가 있는 토큰으로 폴링하고 `POST /device-login/approve` / `deny`로 확인하거나 취소합니다.
