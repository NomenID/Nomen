# 템플릿: 로그인 및 가입 페이지

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 수정한 후 다시 생성하면 되며, 수동 편집은 덮어써집니다.
>
> 출처: 코드의 `Response::view()` 호출 지점과 `docs-internal/docmeta/templates.json`

### login

로그인 페이지. 비밀번호, 이메일 인증 코드, 임시 키, 생체 인증, 제3자 로그인 — 다섯 가지 방식을 한 페이지에서 전환합니다. 어떤 것을 표시할지는 관리자의 «로그인 방식» 스위치가 결정합니다.

- 파일: `templates/login.php`
- 변수: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- 참고: `LoginApp` 아일랜드를 마운트하여 페이지 전체를 맡습니다. JavaScript가 없으면 영어 안내만 표시되고, 순수 HTML 로그인 양식은 제공되지 않습니다.

### register

가입 페이지. 비밀번호 가입이 꺼져 있으면 제3자 로그인 버튼만 남습니다. 이 판단은 `RegisterApp`의 `passwordRegistration` 속성에 있습니다.

- 파일: `templates/register.php`
- 변수: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

가입 완료 후의 «이메일로 가서 활성화 링크를 클릭하세요» 안내 페이지.

- 파일: `templates/register-verify.php`
- 변수: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

활성화 링크의 랜딩 페이지. 성공, 실패, 이미 활성화됨 — 세 결과 모두 이 페이지를 사용하며 변수로 구분합니다.

- 파일: `templates/activate.php`
- 변수: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

2단계 인증 입력 페이지. 로그인 판정을 통과하면 여기서 멈추며, 올바른 TOTP 또는 복구 코드를 입력해야 실제로 세션이 생성됩니다.

- 파일: `templates/2fa-verify.php`
- 변수: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

OAuth 승인 확인 페이지. 앱 이름, 요청된 scope, 현재 로그인된 계정을 나열합니다. `prompt=none`이거나 이미 승인된 경우 이 페이지는 렌더링되지 않습니다.

- 파일: `templates/authorize.php`
- 변수: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- 참고: JavaScript가 없으면 영어 안내만 표시되고 승인 양식은 렌더링되지 않습니다.

### fast-pass

임시 키(빠른 통행) 페이지. 비밀번호 입력이 불편한 상황을 위한 일회용 자격 증명을 생성합니다.

- 파일: `templates/fast-pass.php`
- 변수: `error`, `success`, `redirect_to`
- 참고: `FastPassApp` 아일랜드를 마운트합니다. JavaScript가 없으면 영어 안내만 표시되고, 순수 HTML 양식은 제공되지 않습니다.
