# 템플릿: 계정 복구 페이지

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: 코드의 `Response::view()` 호출 지점 및 `docs-internal/docmeta/templates.json`

### recovery

계정 복구 신청의 진입점입니다. 계정 정보, 연락처, 증빙 자료를 입력하고 제출하면 티켓이 생성됩니다.

- 파일: `templates/recovery.php`
- 변수: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

가족 그룹 관련 복구 페이지입니다. 보호자 경로로 진행할 때 사용되며 일반 신청과 분리되어 있습니다.

- 파일: `templates/recovery-family.php`
- 변수: `username`, `maskedGuardian`, `error`

### recovery-secure

복구 자격 증명 설정 및 표시 페이지입니다. 복구 코드와 새로운 2단계 인증 바인딩이 여기에서 완료됩니다. `TotpSection`의 QR 코드는 totp-qr 플러그인이 로컬에서 그립니다.

- 파일: `templates/recovery-secure.php`
- 변수: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

신청이 성공적으로 제출된 후의 안내 페이지입니다. 티켓 존재 여부를 알리지 않아 계정 탐지에 악용되는 것을 방지합니다.

- 파일: `templates/recovery-sent.php`
- 변수: `title`, `contact`

