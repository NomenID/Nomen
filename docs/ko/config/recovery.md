# config/recovery.php

> 이 페이지는 `code-scripts/docgen.php`로 생성됩니다. 코드를 변경한 후 다시 생성하세요 — 수동 편집은 덮어써집니다.
>
> 출처: `config/recovery.php`

총 3개 항목.

## 구성 항목

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `require_reset` | — | true | 복구 후 비밀번호 변경 또는 새로 추가되어 검증된 이메일을 요구합니다. false면 비활성화됩니다. |
| `extra_methods` | — | off | 추가 로그인 방법 요구 사항; 위 참조. |
| `min_methods` | — | 3 | require 아래 로그인 방법의 최소 수 (비밀번호 / 이메일 / 복구 코드 / 인증기). |
