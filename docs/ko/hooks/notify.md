# 후크: 이메일 및 알림

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: `docs-internal/docmeta/hooks.json` 및 코드의 `Hooks::filter` / `Hooks::emit` 호출 지점

## 이 그룹의 후크

| 후크 | 유형 | 인수 | 시점 |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | 실제 SMTP 전송 전. 반환된 배열로 대체됩니다 |
| `email.sent` | run | to, subject, ok, error | SMTP 전송이 끝난 후 (성공과 실패 모두에서 발생). SMTP 미설정 / vendor 부재도 `ok=false`로 간주됩니다 |
| `notification.created` | run | userId, category, title, body, notificationId | 사이트 내 알림이 저장된 후, 이메일을 보내기 전 |

## 호출 지점

### email.sending

- 유형: filter
- 인수: payload (to / subject / body), embedded
- 시점: 실제 SMTP 전송 전. 반환된 배열로 대체됩니다
- 호출 지점:
  - `src/Email.php` (filter)

### email.sent

- 유형: run
- 인수: to, subject, ok, error
- 시점: SMTP 전송이 끝난 후 (성공과 실패 모두에서 발생). SMTP 미설정 / vendor 부재도 `ok=false`로 간주됩니다
- 호출 지점:
  - `src/Email.php` (run)

### notification.created

- 유형: run
- 인수: userId, category, title, body, notificationId
- 시점: 사이트 내 알림이 저장된 후, 이메일을 보내기 전
- 호출 지점:
  - `src/NotificationHelper.php` (run)

