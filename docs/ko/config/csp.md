# config/csp.php

> 이 페이지는 `code-scripts/docgen.php`로 생성됩니다. 코드를 변경한 후 다시 생성하세요 — 수동 편집은 덮어써집니다.
>
> 출처: `config/csp.php`

콘텐츠 보안 정책: 기본적으로 보고만 합니다 (Content-Security-Policy-Report-Only). 사이트 관리자가 `/csp-report` 로그를 확인한 후 enforce로 전환하세요. enforce는 스킨/플러그인에서 nonce가 없는 인라인 스크립트와 `onclick` 속성을 차단합니다.

총 4개 항목.

## 구성 항목

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | 위반 보고 URL. 비어 있음 = report-uri 없음. |
| `script_src` | — | 빈 배열 | `script-src`에 추가할 외부 출처(예: `['https://verify.example.com']`). 비어 있음 = 이 사이트와 요청 nonce가 있는 인라인 스크립트만. |
| `connect_src` | — | 빈 배열 | `connect-src`에 추가할 외부 출처(예: `['https://api.example.com']`). 비어 있음 = 동일 출처 요청만. |
