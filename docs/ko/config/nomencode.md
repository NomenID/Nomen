# config/nomencode.php

> 이 페이지는 `code-scripts/docgen.php`로 생성됩니다. 코드를 변경한 후 다시 생성하면 됩니다. 수동 편집은 덮어써집니다.
>
> 출처: `config/nomencode.php`

NomenCode 파서의 설정: PHP를 사용할지 상주 데몬 / 로컬에 설치된 C 실행 파일을 사용할지, 파일 템플릿을 확장할지 여부, HTML 화이트리스트 스위치, 그리고 `@redirect`에 상태 코드가 지정되지 않았을 때 사용할 기본값.

총 9개 항목.

## 설정 항목

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `engine` | — | php | 파서: `php`는 코어에 내장된 구현을 사용합니다(기본값). `c`는 상주 데몬 또는 `binary`가 가리키는 NomenCode 실행 파일을 사용합니다. `auto`는 둘 중 하나가 있으면 C를 사용합니다. |
| `socket` | — | '' | `nomencode daemon --socket`의 Unix 소켓 경로(예: `/run/nomencode/render.sock`). 설정하면 상주 프로세스가 우선 사용되며, 렌더링 한 번에 로컬 왕복이 한 번만 소요됩니다. 연결할 수 없으면 자동으로 `binary`와 PHP로 대체됩니다. |
| `endpoint` | — | '' | 데몬의 `host:port`. Windows 또는 다른 머신에서 사용합니다. `socket`이 우선합니다. |
| `binary` | — | '' | C 파서의 절대 경로. 데몬이 없을 때 하위 프로세스를 시작하는 데 사용합니다. 비워 두면 C를 사용하지 않는다는 뜻입니다. BaoTa 호스트에서는 이 디렉터리를 `open_basedir`에 추가해야 합니다. |
| `templates` | — | true | `nomencode.template` 훅을 통해 `{{Name\|arg}}`를 확장할지 여부. 코어는 자체적으로 파일을 읽지 않습니다. 템플릿은 Pages가 제공합니다. |
| `template_depth` | — | 16 | 템플릿 최대 중첩 깊이. 초과하면 원본 텍스트를 유지하고 로그를 기록합니다. |
| `html` | — | true | 원시 HTML과 `::html` 블록을 허용할지 여부. 끄면 두 형식 모두 코드로 표시되며 내용은 모두 이스케이프됩니다. |
| `timeout` | — | 1 | 단일 C 렌더링(데몬 또는 하위 프로세스)의 최대 대기 시간(초). 초과하면 해당 렌더링은 PHP로 대체됩니다. |
| `redirect_status` | — | 301 | `@redirect`에 `code=` / `status=` / `permanent` / `temporary`가 지정되지 않았을 때 사용하는 상태 코드. 301 또는 302만 가능합니다. Pages는 기본적으로 301을 사용합니다. 명령줄 C 버전과 맞추려면 302를 지정하세요. |
