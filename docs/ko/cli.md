<h1>명령줄</h1>

`php bin/nomen`은 유일한 진입점입니다. 모든 명령은 사이트 루트 디렉터리에서 실행되며 `config/installed.php`를 읽을 수 있어야 합니다.

```bash
php bin/nomen help
```

## 전체 명령

| 명령 | 설명 |
| --- | --- |
| `install` | 명령줄 설치(대화형) |
| `upgrade` | 코어 마이그레이션 실행, UNID 보충, 버전 기록 업데이트 |
| `migrate` | 코어 마이그레이션만 실행(버전 번호는 업데이트하지 않음) |
| `deploy <包.zip> [--dry-run]` | 수동 배포: 로컬 패키지 설치(자동 업데이트와 동일한 규칙) |
| `deploy:exclude` | rsync 제외 매개변수 출력(규칙은 `src/PackageRules.php`에서 가져옴) |
| `update check\\|run\\|status\\|reset` | 자동 업데이트: 확인, 설치, 상태 보기, 실패 기록 지우기 |
| `doctor` | 점검: 데이터베이스, 디렉터리 권한, pepper, 확장 기능, 스킨/플러그인 디렉터리 |
| `plugins list` | 플러그인의 세 가지 상태와 등록된 명령 나열 |
| `plugins migrate [slug]` | 플러그인 마이그레이션 실행 |
| `plugins <命令>` | 플러그인이 등록한 명령 실행(예: `pages:import`) |
| `schedule run` | 이번 분에 실행 예정인 예약 작업 실행(crontab이 매분 호출) |
| `schedule list` | 작업, 이전/다음 시간, 추가할 crontab 나열 |
| `user:passwd <用户>` | 비밀번호 변경 |
| `user:promote <用户>` | 관리자로 설정 |
| `user:demote <用户>` | 관리자 해제 |
| `group:assign <用户> <组>` | 사용자를 권한 그룹에 추가(여러 그룹 가능, 권한은 합집합) |
| `group:remove <用户> <组>` | 그룹에서 제거 |
| `group:list` | 그룹, 구성원 수, 펼쳐진 권한 나열 |
| `perms:list` | 등록된 전체 권한 나열(플러그인이 등록한 것 포함) |
| `auth:reset` | 다섯 가지 로그인 방식을 모두 다시 활성화(모두 꺼서 막다른 길에 빠졌을 때의 보험) |
| `backup [目录]` | 데이터베이스 백업 |
| `restore <文件> [--yes]` | 데이터베이스 복원 |

## 자주 쓰는 시나리오

### 설치 후 먼저 점검

```bash
php bin/nomen doctor
```

보고 내용: 데이터베이스 연결 가능 여부, 디렉터리 권한, pepper가 기본값인지, 비밀번호 해시 알고리즘(자동 강등 포함), 선택 확장 기능, 스킨 및 플러그인 디렉터리의 읽기 가능 여부입니다. **머신을 바꾼 뒤, 업그레이드 후, 이상한 일이 생기기 전에 먼저 한 번 실행하세요.**

### 관리자가 자신을 잠가 버린 경우

```bash
# 密码忘了但有 SSH
php bin/nomen user:passwd yunyun

# 权限没了
php bin/nomen user:promote yunyun

# 五种登录方式全被关掉了
php bin/nomen auth:reset
```

`user:passwd`는 새 비밀번호 입력을 요구하며, 화면에 표시되지 않습니다(에코 없음).

### 업그레이드

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade`는 멱등적입니다: 이미 실행한 마이그레이션은 다시 실행되지 않고, UNID는 비어 있는 항목만 채웁니다.

### 수동 배포(로컬 패키지 설치)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # 先看：覆盖哪些、跳过哪些、删哪些
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # 确认后执行，自动跑迁移
```

자동 업데이트와 동일한 `UpdatePackage`를 사용합니다: 같은 "건드리면 안 되는 파일" 규칙(`src/PackageRules.php`), 같은 예행연습, 같은 파일 백업. `--dry-run`이 출력하는 "건너뜀" 목록은 사이트 자체의 것(`config/`, `vendor/`, 업로드 디렉터리……)입니다.

옵션: `--yes` — 확인 생략(스크립트용), `--sha256=<值>` — 출처 검증, `--no-backup` / `--no-migrate` — 해당 단계 건너뛰기(권장하지 않음).

어쩔 수 없이 rsync를 써야 한다면 제외 매개변수를 손으로 베끼지 마세요:

```bash
php bin/nomen deploy:exclude
```

바로 쓸 수 있는 rsync 매개변수 한 줄을 출력합니다. 규칙은 패키지 설치 로직과 같은 원천입니다. 핵심은 딱 하나: `config/` 전체를 제외하고 `config/app.php`만 허용합니다.

### 플러그인 명령

```bash
php bin/nomen plugins list                       # 先看有哪些
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### 예약 작업

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

서버에서는 crontab이 매분 `schedule run`을 호출합니다. 설정한 뒤에는 `schedule list`로 하트비트 시간을 확인하고, 실행되지 않으면 출력된 줄대로 점검하세요. 자세한 내용은 [예약 작업](ops/schedule.nomen)을 참조하세요.

### 백업

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

데이터베이스만 처리합니다. 파일(`config/installed.php`, `.env`, `data/`, 업로드 디렉터리)은 따로 백업해야 합니다. [백업 및 복원](integrate/backup-restore.nomen)을 참조하세요.

## 종료 코드

| 코드 | 의미 |
| --- | --- |
| 0 | 성공 |
| 1 | 실패(stderr 확인) |

스크립트에서 `&&`로 연결하기 전에 이전 명령이 정말 0을 반환하는지 확인하세요 — `doctor`도 문제를 발견하면 1을 반환합니다.

## CI / 컨테이너에서

```bash
php bin/nomen upgrade --yes     # 非交互
php bin/nomen doctor || exit 1
```

`install`은 대화형입니다. 컨테이너에서는 환경 변수 + 설치 프로그램이 작성한 `installed.php`를 쓰는 편이 더 간편합니다.

## 함정

- **잘못된 디렉터리에서 실행**: `bin/nomen`은 `dirname(__DIR__)`를 기준으로 설정을 찾습니다. 다른 곳에서 `php /path/bin/nomen`을 실행해도 동작하지만, 옆에 `config/`가 있어야 합니다.
- **`upgrade` 전에 백업하지 않음**: 테이블 구조를 바꾸므로 문제가 생기면 백업에 의지할 수밖에 없습니다.
- **`restore`는 확인 없이 덮어씀**: 기본적으로 물어봅니다. `--yes`을 쓰면 건너뜁니다. 스크립트에서 `--yes`을 쓸 때 각별히 주의하세요.
- **CLI와 FPM이 쓰는 PHP가 같지 않음**: 확장 기능이나 버전이 다를 수 있습니다. `which php`와 패널의 FPM 버전을 맞춰보세요.

## 체크리스트

- [ ] 설치 후 `doctor` 실행
- [ ] 업그레이드 전에 백업함
- [ ] 스크립트에서 종료 코드 확인
- [ ] `user:passwd` 후 로그인 가능
