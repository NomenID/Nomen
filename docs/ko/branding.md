<h1>브랜드와 외관</h1>

사이트 이름, 아이콘, 저작권, 법적 링크, 바닥글, 홈페이지는 모두 두 곳에서 가져옵니다: `config/brand.php`의 기본값과 관리자 「설정」의 실제 값입니다. **레이아웃과 템플릿에 이것들을 하드코딩하지 마세요**. 그러지 않으면 사이트 이름을 바꿀 때 파일을 한꺼번에 많이 고쳐야 합니다.

## brand.php의 모든 키

| 키 | 환경 변수 | 설명 |
| --- | --- | --- |
| `name` | `BRAND_NAME` | 사이트 이름. 제목, 머리글, 바닥글, 이메일 제목 접두사에 사용됩니다 |
| `base_url` | `APP_URL` | 절대 주소(`https://example.com`, 끝에 슬래시 없음) |
| `support_email` | `SUPPORT_EMAIL` | 공개 지원 이메일, 페이지에 표시됩니다 |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | 관리자 티켓 알림 수신자, 위와는 별도 |
| `session_name` | `SESSION_NAME` | 세션 쿠키 이름 |
| `logo` | `BRAND_LOGO` | 사이트 로고. 머리글 / 파비콘 / 바닥글에 사용. 비워 두면 패키지 내장 아이콘 사용 |
| `copyright` | `BRAND_COPYRIGHT` | 바닥글 저작권 줄. 비워 두면 표시하지 않음 |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | 각각의 환경 변수 | 정책 페이지. 비워 두면 표시하지 않음 |
| `policies` | — | 최대 3개의 정책. `role`은 `privacy` / `terms` / `other` 값을 가짐 |
| `additional_terms` | — | 추가 약관, 개수 제한 없음, 별도 그룹으로 표시 |
| `legal_links` | — | 인증 페이지의 법적 고지 링크 목록 |
| `support_name` | `BRAND_SUPPORT_NAME` | 지원 팀 이름. 비워 두면 「지원 팀」으로 표시 |
| `footer_links` | — | 바닥글 링크 배열 |
| `powered_by` | — | 바닥글의 `Powered by Nomen`. `false`면 꺼짐 |

## 저작권 줄에 링크를 넣을 수 있음

```php
'copyright' => '© 2026 [虚舟实验室](https://www.caellab.com)',
```

`[텍스트](링크)`는 `<a>`로 렌더링되고 나머지는 이스케이프됩니다. 지원되는 건 이 한 가지뿐이니 HTML을 넣지 마세요.

## 세 가지 법적 링크의 차이

| 키 | 표시되는 곳 | 개수 |
| --- | --- | --- |
| `policies` | 가입 페이지 체크박스, 바닥글 | 최대 3개, `role`이 용도를 결정 |
| `additional_terms` | 별도 그룹 | 제한 없음 |
| `legal_links` | 로그인 페이지 / 임시 키 페이지 하단 | 제한 없음. 비워 두면 `privacy_url`의 3개로 폴백 |

`policies` 항목의 `label`이 비어 있으면 `privacy` / `terms`는 사전 키를 사용하고(번역됨), `other`는 label을 직접 작성해야 합니다.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**관리자에서 바꾼 내용이 우선합니다**. `brand.php`는 기본값일 뿐입니다.

## 로고

두 가지 방법:

1. 관리자 「설정」에서 업로드(135×135, 2MB 상한, `public/assets/develops/`에 저장).
1. 주소를 직접 지정: `BRAND_LOGO=/assets/brand/icon.svg`.

서버에 GD가 없거나 디렉터리를 쓸 수 없으면 업로드가 자동으로 「링크 입력」으로 바뀝니다. **파비콘도 이 파일을 사용합니다**. 그래서 정사각형 SVG나 PNG가 가장 좋습니다.

## 홈페이지의 세 가지 모드

관리자 「홈페이지」에서 선택:

| 모드 | 렌더링 | 언제 사용 |
| --- | --- | --- |
| 기본 | `templates/home.php` | 대부분의 사이트 |
| 지정된 Pages 페이지 | `templates/home-page.php` | 홈페이지가 문서 하나인 경우 |
| 사용자 지정 템플릿 | `templates/home-custom.php` + `config/home-*.php` | 레이아웃을 완전히 커스터마이즈해야 할 때 |

사용자 지정 템플릿 예시(`config/home-example.php`):

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => '一段话说明这是干什么的',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

템플릿 파일이 반환하는 배열에서 `sections`는 HTML 조각 배열입니다. **이 HTML은 이스케이프되지 않으므로** 자신이 관리하는 문자열만 작성해야 합니다.

## 홈페이지 제목 / 부제목 / 버튼

기본 홈페이지의 이 항목들은 관리자에서 읽어오며, 비어 있으면 사전의 기본값으로 폴백합니다:

| 설정 항목 | 비어 있을 때 |
| --- | --- |
| 제목 | 사이트 이름 |
| 부제목 | 「자유로운 계정의 은하」(언어별 번역) |
| 기본 버튼 | 「다운로드」, `/w/download`를 가리킴 |
| 보조 버튼 | 「데모」, `/login`을 가리킴 |

하단의 링크 줄(문서 / 버전 정보 / GitHub)은 각각 숨길 수 있고, 사용자 지정 링크도 추가할 수 있습니다.

## 바닥글

모두 `Footer::render()`를 거칩니다: 먼저 `config/footer.php`를 찾고, 없으면 현재 스킨의 `partials/footer.php`를 사용합니다.

```bash
cp config/footer.example.php config/footer.php
```

조각에서 `$brand` / `$links` / `$layout`을 사용할 수 있습니다. 플러그인은 `footer.links`로 링크를 추가하고 `footer.html`로 최종 HTML을 바꿉니다.

`config/footer.php`는 **git에 들어가지 않습니다**(사이트 고유의 내용이 들어 있음). 업그레이드 때도 덮어쓰지 않습니다.

## 브랜드를 사용하는 다른 곳

`Brand`의 값은 다음 곳에서도 사용됩니다:

- 이메일 제목 접두사(`EmailTemplate::subjectPrefix()`)
- TOTP의 issuer(인증 앱에 표시되는 이름)
- WebAuthn의 RP name(생체 인증 창에 표시되는 이름)
- 사이트 내 알림 제목 접두사

사이트 이름을 바꾸면 이것들도 모두 따라 바뀌므로 하나씩 고칠 필요가 없습니다.

## 함정

- **`base_url` 끝에 슬래시를 붙인 경우**: 조합된 링크가 `//login`처럼 되고 OAuth 콜백도 맞지 않게 됩니다.
- **관리자에서 사이트 이름을 바꿨는데 메일은 여전히 옛 이름**: 메일 접두사는 같은 브랜드 설정을 읽으니 `installed.php`의 `app.name`을 확인하세요.
- **저작권 줄에 HTML을 쓴 경우**: `[텍스트](링크)`만 지원됩니다. `<br>` 같은 것은 그대로 텍스트로 표시됩니다.
- **`powered_by`를 끈 후**: 바닥글에 버전 페이지 입구가 사라져서 순수 HTML에는 `/special/version`로 가는 링크가 없어집니다.

## 확인 목록

- [ ] 사이트 이름, `base_url`, 지원 이메일이 모두 입력되어 있음
- [ ] 로고가 정사각형이고 파비콘이 정상 표시됨
- [ ] 법적 링크를 열면 모두 실제 페이지가 열림
- [ ] 홈페이지 세 가지 모드를 각각 한 번씩 전환해 봤음
- [ ] 바닥글 저작권 줄과 링크가 맞음
- [ ] 휴대폰에서 열어 봤음
