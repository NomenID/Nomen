# config/brand.php

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 뒤 다시 생성하기만 하면 되며, 직접 수정한 내용은 덮어써집니다.
>
> 소스: `config/brand.php`

브랜드 관련 폴백 값: 사이트 이름, 주소, 지원 이메일, 아이콘, 푸터 저작권, 법적 링크. 설치 마법사와 관리자 "설정"은 `installed.php`와 데이터베이스에 기록합니다. 여기 있는 리터럴은 초기값일 뿐이며, 관리 화면에서 바꾼 값이 여기로 다시 기록되지는 않습니다.

총 18개 항목.

## 구성 항목

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | 사이트 아이콘: 헤더, 파비콘, 푸터에서 사용됩니다. 비어 있음 = 내장 Nomen 아이콘. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | 소셜 미리보기 이미지(og:image). 많은 플랫폼이 SVG를 거부하므로 사이트 아이콘과 별개입니다. 기본값은 내장 1200x630 커버이며, 자신의 이미지를 설정하거나 og:image를 생략하려면 비워 두세요. |
| `loading_logo` | — | false | 첫 페인트 로딩 표시로 사이트 아이콘을 사용합니다. 기본값 false: 항상 내장 Nomen 표시를 사용하므로 사이트 아이콘을 교체한 뒤에도 로딩 애니메이션을 알아볼 수 있습니다. |
| `copyright` | `BRAND_COPYRIGHT` | '' | 사이트 소유자가 채우는 푸터 저작권 줄. 비어 있음 = 숨김. 링크는 [text](https://example.com) 형식을 사용합니다. |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | 공개 정책 페이지와 개발자 가이드라인. 빈 값은 해당 링크를 숨깁니다. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | 빈 배열 | 사이트 정책, 최대 3개. role은 privacy / terms / other이며 항목이 가입 체크박스와 정책 링크에서 어떻게 쓰일지 결정합니다. privacy / terms에서는 label을 비워 둘 수 있고(사전 키 사용) other에서는 필수입니다. url이 비어 있으면 항목이 숨겨집니다. 관리자 설정 페이지를 한 번 사용하면 데이터베이스가 우선하며, 이것들은 기본값입니다. |
| `additional_terms` | — | 빈 배열 | 추가 약관: 개수 제한 없이 항목을 추가할 수 있으며, 세 개의 정책 슬롯을 사용하지 않고 별도 그룹으로 표시됩니다. 각 항목: ['label' => ..., 'url' => ...] |
| `legal_links` | — | 빈 배열 | 인증 페이지(로그인 / 임시 키)의 법적 링크, 각각 ['label' => ..., 'url' => ...]. 라벨은 입력한 그대로 표시되며 'Privacy Policy' 같은 사전 키는 번역됩니다. 비어 있음 = 이 순서로 privacy_url / terms_url / developer_guidelines_url에 폴백합니다. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | 로그인 및 복구 페이지에서 사용되는 지원 팀 이름. 비어 있음 = "Support team". |
| `footer_links` | — | 빈 배열 | 푸터 링크, 필요에 따라 추가하세요: ['label' => 'Privacy', 'url' => '/privacy'] Pages 플러그인이 활성화되면 Brand::footerLinks()도 문서 항목을 추가합니다. |
| `powered_by` | — | true | 푸터 귀속 표시. 선택 사항입니다. 비활성화해도 어떤 라이선스에도 영향이 없습니다(NOTICE는 참고용). 활성화되면 /special/version으로 링크하고, JS가 없으면 href가 바로 버전 페이지를 가리킵니다. |
