# config/report.php

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하면 됩니다 — 수동 변경은 덮어써집니다.
>
> 소스: `config/report.php`

아웃바운드 보고. 설치 완료 후 한 번, 각 업그레이드 후 한 번씩 사이트 호스트 이름, Nomen 버전, 이벤트 유형(`install` / `upgrade`)이 보고됩니다. localhost, 사설, 예약 주소는 보내지 않습니다. `enabled`는 생략하면 켜지고 `false`로 쓰면 꺼집니다. 빈 `endpoint`도 끕니다.

총 1개 항목.

## 구성 항목

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | 보고서를 받는 주소. 비어 있거나 잘못된 주소 = 보내지 않음. 기본값은 공식 사이트의 `/official-api/install`입니다. |
