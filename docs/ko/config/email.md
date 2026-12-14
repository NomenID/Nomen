# config/email.php

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하면 됩니다 — 수동 변경은 덮어써집니다.
>
> 소스: `config/email.php`

SMTP 발신 구성. 전체 블록을 비워 두면 메일이 발송되지 않습니다. 가입 활성화, 비밀번호 찾기, 알림 메일이 조용히 건너뛰어지며 기능 자체에는 영향이 없습니다.

총 7개 항목.

## 구성 항목

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
