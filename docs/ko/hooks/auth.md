# 훅: 로그인 및 계정

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: `docs-internal/docmeta/hooks.json` 및 코드의 `Hooks::filter` / `Hooks::emit` 호출 지점

## 이 그룹의 훅

| 훅 | 유형 | 인수 | 시점 |
|---|---|---|---|
| `auth.human_check` | filter | check, context | 로그인 / 가입 페이지를 렌더링하고 제출할 때의 사람 확인. `check`는 `required`(CAPTCHA가 필요한지) / `verified`(이미 통과했는지)이고, `context`에는 page (login / register), stage (render / verify), identifier, ip, user_agent가 있습니다. 플러그인은 PoW 같은 방식을 사용해 코어의 산술 CAPTCHA를 대체할 수 있습니다: `verified=true`면 CAPTCHA가 더 이상 필요하지 않고, `required=false`면 입력 필드조차 표시되지 않습니다 |
| `auth.login.failed` | run | message, userId, context | 로그인 실패의 통합 출구(활동 로그 항목을 기록한 후). `context`에는 method, identifier, ip, is_ajax가 있으며, 위험 검사가 시도를 거부하면 decision도 있습니다 |
| `auth.login.pre` | filter | screen, context | 자격 증명을 확인 / 세션을 수립하기 전의 자격 증명 기반 로그인 진입점(비밀번호, 이메일 코드, 타사 로그인). `screen`은 `decision`(`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`이고, `context`에는 method, identifier, accounts(id / username / email만), ip, user_agent, is_ajax가 있습니다. `challenge`로 설정하면 다음 시도에서 이미지 CAPTCHA를 요구합니다. 플러그인은 비밀번호를 볼 수 없으며 검증 없이 사용자를 통과시킬 수도 없습니다 |
| `auth.notice` | filter | html | 로그인 / 가입 페이지 헤더 아래. 반환 값은 그대로 출력되며 PHP와 Vue 두 렌더링 경로 모두에 적용됩니다 |
| `auth.page` | run | page, context | 로그인 / 가입 / 임시 키 페이지가 렌더링되기 전. `page`는 `login` / `register` / `fast-pass`이며, 플러그인은 이 단계에서 기기 쿠키를 설정하거나 챌린지 상태를 미리 지정할 수 있습니다 |
| `auth.register.pre` | filter | screen, context | 코어 가입 페이지와 타사 계정 생성이 데이터베이스에 기록되기 전. `screen`의 형태는 `auth.login.pre`와 같고, `context`에는 username, email, ip, user_agent, data가 있습니다 |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | 아바타를 변경해 데이터베이스에 기록한 후. 두 파일 이름 모두 `/assets/avatars/` 접두사를 갖지 않습니다 |
| `user.deleted` | run | userId, username, email | 검증되지 않은 계정을 데이터베이스에서 삭제하기 전. 삭제 전에 캡처한 스냅샷을 받습니다 |
| `user.email.changed` | run | userId, oldEmail, newEmail | 기본 이메일 전환이 성공한 후 |
| `user.login.succeeded` | run | userId, username | 세션 수립 후 |
| `user.logout` | run | userId, username | 세션을 지우기 전 |
| `user.password.change.pre` | filter | screen, context | 새 비밀번호 해시를 기록하기 전(설정 페이지에서 변경, 복구 흐름에서 변경, 이메일 코드 재설정, 관리자 재설정). `screen`은 `decision`(`allow` / `block` / `degraded`) / `message` / `payload`이고, `context`에는 user_id, username, source(`settings` / `recovery` / `email_code` / `admin`), new_password(평문의 새 비밀번호), ip, user_agent가 있으며, 관리자 재설정 시에는 admin_id / admin_username도 있습니다. block은 기록을 중단하고 실패 응답을 반환합니다 |
| `user.password.changed` | run | userId, source | 새 비밀번호 해시를 기록한 후. `source`는 `settings`(설정 페이지에서 변경) / `recovery`(복구 흐름) / `email_code`(이메일 코드 재설정)입니다 |
| `user.profile.changed` | run | userId, profile, before | 프로필(표시 이름 / 소개)을 저장한 후. `profile`은 새 값이고 `before`는 이전 값입니다 |
| `user.registered` | run | userId, username, email (null일 수 있음) | 가입 성공과 이메일 기록 동기화 후 |

## 호출 지점

### auth.human_check

- 유형: filter
- 인수: check, context
- 시점: 로그인 / 가입 페이지를 렌더링하고 제출할 때의 사람 확인. `check`는 `required`(CAPTCHA가 필요한지) / `verified`(이미 통과했는지)이고, `context`에는 page (login / register), stage (render / verify), identifier, ip, user_agent가 있습니다. 플러그인은 PoW 같은 방식을 사용해 코어의 산술 CAPTCHA를 대체할 수 있습니다: `verified=true`면 CAPTCHA가 더 이상 필요하지 않고, `required=false`면 입력 필드조차 표시되지 않습니다
- 호출 지점:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- 유형: run
- 인수: message, userId, context
- 시점: 로그인 실패의 통합 출구(활동 로그 항목을 기록한 후). `context`에는 method, identifier, ip, is_ajax가 있으며, 위험 검사가 시도를 거부하면 decision도 있습니다
- 호출 지점:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- 유형: filter
- 인수: screen, context
- 시점: 자격 증명을 확인 / 세션을 수립하기 전의 자격 증명 기반 로그인 진입점(비밀번호, 이메일 코드, 타사 로그인). `screen`은 `decision`(`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`이고, `context`에는 method, identifier, accounts(id / username / email만), ip, user_agent, is_ajax가 있습니다. `challenge`로 설정하면 다음 시도에서 이미지 CAPTCHA를 요구합니다. 플러그인은 비밀번호를 볼 수 없으며 검증 없이 사용자를 통과시킬 수도 없습니다
- 호출 지점:
  - `controllers/AuthController.php` (filter)

### auth.notice

- 유형: filter
- 인수: html
- 시점: 로그인 / 가입 페이지 헤더 아래. 반환 값은 그대로 출력되며 PHP와 Vue 두 렌더링 경로 모두에 적용됩니다
- 호출 지점:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- 유형: run
- 인수: page, context
- 시점: 로그인 / 가입 / 임시 키 페이지가 렌더링되기 전. `page`는 `login` / `register` / `fast-pass`이며, 플러그인은 이 단계에서 기기 쿠키를 설정하거나 챌린지 상태를 미리 지정할 수 있습니다
- 호출 지점:
  - `controllers/AuthController.php` (run, 3곳)

### auth.register.pre

- 유형: filter
- 인수: screen, context
- 시점: 코어 가입 페이지와 타사 계정 생성이 데이터베이스에 기록되기 전. `screen`의 형태는 `auth.login.pre`와 같고, `context`에는 username, email, ip, user_agent, data가 있습니다
- 호출 지점:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- 유형: run
- 인수: userId, oldAvatar, newAvatar
- 시점: 아바타를 변경해 데이터베이스에 기록한 후. 두 파일 이름 모두 `/assets/avatars/` 접두사를 갖지 않습니다
- 호출 지점:
  - `controllers/DashboardController.php` (run)

### user.deleted

- 유형: run
- 인수: userId, username, email
- 시점: 검증되지 않은 계정을 데이터베이스에서 삭제하기 전. 삭제 전에 캡처한 스냅샷을 받습니다
- 호출 지점:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- 유형: run
- 인수: userId, oldEmail, newEmail
- 시점: 기본 이메일 전환이 성공한 후
- 호출 지점:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- 유형: run
- 인수: userId, username
- 시점: 세션 수립 후
- 호출 지점:
  - `controllers/AuthController.php` (run)

### user.logout

- 유형: run
- 인수: userId, username
- 시점: 세션을 지우기 전
- 호출 지점:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- 유형: filter
- 인수: screen, context
- 시점: 새 비밀번호 해시를 기록하기 전(설정 페이지에서 변경, 복구 흐름에서 변경, 이메일 코드 재설정, 관리자 재설정). `screen`은 `decision`(`allow` / `block` / `degraded`) / `message` / `payload`이고, `context`에는 user_id, username, source(`settings` / `recovery` / `email_code` / `admin`), new_password(평문의 새 비밀번호), ip, user_agent가 있으며, 관리자 재설정 시에는 admin_id / admin_username도 있습니다. block은 기록을 중단하고 실패 응답을 반환합니다
- 호출 지점:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2곳)

### user.password.changed

- 유형: run
- 인수: userId, source
- 시점: 새 비밀번호 해시를 기록한 후. `source`는 `settings`(설정 페이지에서 변경) / `recovery`(복구 흐름) / `email_code`(이메일 코드 재설정)입니다
- 호출 지점:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2곳)

### user.profile.changed

- 유형: run
- 인수: userId, profile, before
- 시점: 프로필(표시 이름 / 소개)을 저장한 후. `profile`은 새 값이고 `before`는 이전 값입니다
- 호출 지점:
  - `controllers/DashboardController.php` (run)

### user.registered

- 유형: run
- 인수: userId, username, email (null일 수 있음)
- 시점: 가입 성공과 이메일 기록 동기화 후
- 호출 지점:
  - `controllers/AuthController.php` (run, 2곳)
  - `controllers/IdentityController.php` (run)
