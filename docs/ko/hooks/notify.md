# 후크: 이메일 및 알림

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: `docs-internal/docmeta/hooks.json` 및 코드의 `Hooks::filter` / `Hooks::emit` 호출 지점

## 이 그룹의 후크

| 후크 | 유형 | 인수 | 시점 |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()`가 `email.sending` 뒤, 억제 표시 확인과 발송 전; `to`는 현재 수신 주소이며, 비어 있지 않은 문자열을 반환하면 수신지를 바꿀 수 있습니다(예: 테스트 환경에서 모두 한 이메일로 보내기) |
| `email.sending` | filter | payload (to / subject / body), embedded | 실제 SMTP 전송 전. 반환된 배열로 대체됩니다 |
| `email.sent` | run | to, subject, ok, error | SMTP 전송이 끝난 후 (성공과 실패 모두에서 발생). SMTP 미설정 / vendor 부재도 `ok=false`로 간주됩니다 |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()`가 문구를 번역하고 HTML을 조립하기 전; `opts`는 title / subtitle / preheader / badge / blocks / button / footnote / prefs_url이고, `locale`은 수신 언어입니다. 배열을 반환하면 템플릿 데이터가 대체됩니다 |
| `notification.created` | run | userId, category, title, body, notificationId | 사이트 내 알림이 저장된 후, 이메일을 보내기 전 |
| `notification.recipient` | filter | to, userId, context | 시스템 알림이 이메일을 보내려 하고 수신 주소가 해석된 뒤(미성년 계정을 보호자 이메일로 돌리는 경우 포함); `context`에는 category / title / email이 있습니다. 비어 있지 않은 문자열을 반환하면 수신 주소가 대체됩니다 |

## 호출 지점

### email.recipients

- 유형: filter
- 인수: to, subject
- 시점: `Email::sendDetailed()`가 `email.sending` 뒤, 억제 표시 확인과 발송 전; `to`는 현재 수신 주소이며, 비어 있지 않은 문자열을 반환하면 수신지를 바꿀 수 있습니다(예: 테스트 환경에서 모두 한 이메일로 보내기)
- 호출 지점:
  - `src/Email.php` (filter)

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

### email.template.data

- 유형: filter
- 인수: opts, locale
- 시점: `EmailTemplate::render()`가 문구를 번역하고 HTML을 조립하기 전; `opts`는 title / subtitle / preheader / badge / blocks / button / footnote / prefs_url이고, `locale`은 수신 언어입니다. 배열을 반환하면 템플릿 데이터가 대체됩니다
- 호출 지점:
  - `src/EmailTemplate.php` (filter)

### notification.created

- 유형: run
- 인수: userId, category, title, body, notificationId
- 시점: 사이트 내 알림이 저장된 후, 이메일을 보내기 전
- 호출 지점:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- 유형: filter
- 인수: to, userId, context
- 시점: 시스템 알림이 이메일을 보내려 하고 수신 주소가 해석된 뒤(미성년 계정을 보호자 이메일로 돌리는 경우 포함); `context`에는 category / title / email이 있습니다. 비어 있지 않은 문자열을 반환하면 수신 주소가 대체됩니다
- 호출 지점:
  - `src/NotificationHelper.php` (filter)
