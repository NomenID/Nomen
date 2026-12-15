<h1>이메일(SMTP)</h1>

SMTP가 설정되지 않아도 사이트는 정상 동작합니다. 다만 메일을 보내지 않을 뿐입니다. 등록 활성화, 비밀번호 복구, 알림 메일이 모두 조용히 건너뛰어지고 페이지에 오류가 표시되지 않습니다. **그래서 "등록 후 메일이 안 온다"면 가장 먼저 확인할 것은 SMTP가 설정되어 있는지입니다.**

## 설정

`config/email.php`(또는 `.env`의 `SMTP_*`, 또는 설치 프로그램이 `config/installed.php`에 쓰는 `smtp` 섹션):

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

우선순위: `.env` → `installed.php` → 여기의 리터럴 값. `host`가 비어 있으면 메일이 전송되지 않습니다.

흔한 조합:

| 포트 | encryption | 설명 |
| --- | --- | --- |
| 587 | `tls` | 표준 제출 포트. 먼저 평문, 그다음 STARTTLS. **권장** |
| 465 | `ssl` | 처음부터 TLS. 오래된 제공업체에서 흔함 |
| 25 | 비어 있음 | 서버 간 전달용. 많은 클라우드 제공업체가 아웃바운드 25를 차단함 |

`from_email`은 `host`의 도메인과 일치해야 합니다. 일치하지 않으면 상대방이 거부합니다. `from_name`은 표시 이름이며, 비어 있으면 사이트 이름이 사용됩니다.

## 발신 도메인의 DNS 레코드 3가지

SMTP가 설정되어도 "보낼 수 있다"는 뜻일 뿐입니다. 받은 편지함에 도착할지는 다음 세 가지에 달려 있습니다:

| 레코드 | 용도 |
| --- | --- |
| SPF | 어떤 서버가 사용자를 대신해 메일을 보낼 수 있는지 선언합니다. `v=spf1 include:... ~all` |
| DKIM | 메일에 서명하여 변조되지 않았음을 증명합니다. 제공업체가 TXT 레코드를 주니 추가하기만 하면 됩니다 |
| DMARC | SPF/DKIM이 실패하면 어떻게 할지 상대방에게 알려줍니다. `v=DMARC1; p=none; rua=mailto:...` |

`p=none`으로 시작해서 한동안 지켜보고 리포트를 모은 다음 `quarantine` / `reject`로 조입니다. **SPF를 건너뛰고 그냥 보내면 Gmail이 사실상 스팸으로 직행시킵니다.**

## 이메일 정책

`config/email-policy.php`는 명백히 지어낸 주소를 차단합니다:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- 예약 도메인과 예약 TLD는 RFC 2606 / 6761 / 7686에서 나온 것입니다. 이들로 보낸 메일은 절대 배달되지 않습니다.
- `blocked_domains`는 사이트 관리자가 싫어하는 도메인을 추가하는 용도입니다.
- 차단된 주소에는 모두 **같은 메시지**(`EmailPolicy::REJECT_MESSAGE`)가 반환됩니다. 이유를 도메인별로 나누지 않는 것은, 나누어 알려주면 상대방에게 "도메인 하나만 바꾸면 통과한다"고 말하는 것과 같기 때문입니다.

## 알림 메일의 스로틀링

관리자용 "새 티켓" 알림은 `admin_notify_window`로 묶입니다. 창의 첫 번째 티켓이 도착하면 메일 한 통이 전송되고, 나머지는 데이터베이스에만 들어가 다음 창에서 함께 전송됩니다. 기본값 86400초(하루 최대 1통).

사용자 쪽의 카테고리별 알림 스위치는 `user_notification_settings`에 있습니다. 행이 없으면 기본값(전송)입니다.

## 테스트

가장 빠른 방법은 "비밀번호 찾기"를 한 번 돌려보는 것입니다:

1. **실제로 메일을 받을 수 있는** 이메일 주소를 입력합니다.
1. 페이지가 성공으로 표시하는지 확인합니다(보냈든 안 보냈든 페이지는 항상 성공으로 표시합니다. 주소 존재 여부를 탐지하는 것을 막기 위해서입니다).
1. 받은 편지함에서 확인합니다. 안 오면 오류 로그를 확인합니다.

로그에는 SMTP 연결 결과와 오류 코드가 들어 있습니다. 흔한 것:

| 오류 | 원인 |
| --- | --- |
| `Connection refused` | host / port가 잘못됨, 또는 아웃바운드가 차단됨 |
| `Authentication failed` | 사용자 이름 또는 비밀번호가 잘못됨, 또는 로그인 비밀번호 대신 "인증 코드"가 필요함 |
| `Sender address rejected` | `from_email`의 도메인이 이 SMTP 계정에서 허용되지 않음 |
| `Certificate verify failed` | 지원하지 않는 서비스에 `ssl`로 연결했거나 서버 시계가 잘못됨 |

명령줄에서 빠르게 확인(Nomen을 거치지 않음):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## 하지 말아야 할 일

- **사용자의 이메일을 `from_email`에 넣지 마세요**. 위조로 간주되어 스팸으로 직행합니다.
- **같은 메일을 반복해서 재전송하지 마세요**. 활성화 메일에는 스로틀링이 있습니다(`email_verify_last_sent_at`). 이를 우회하면 레이트 제한을 자초하게 됩니다.
- **메일 본문에 토큰 외의 개인 데이터를 넣지 마세요**. 메일은 전달되고 보관됩니다.
- **SMTP 비밀번호를 저장소에 커밋하지 마세요**. `config/email.php`는 패키지에 포함되어 배포되는 파일입니다. 비밀번호는 `.env` 또는 `installed.php`에 넣으세요.

## 체크리스트

- [ ] `host`가 비어 있지 않음
- [ ] 포트와 encryption이 서로 맞음(587+tls / 465+ssl)
- [ ] `from_email`의 도메인이 SMTP 계정과 일치함
- [ ] SPF / DKIM / DMARC가 모두 설정됨
- [ ] 실제 메일을 한 번 받아봄
- [ ] 오류 로그에 인증 실패가 없음
