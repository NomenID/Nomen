<h1>스킨</h1>

스킨은 사이트의 모습을 결정하며 라우팅이나 데이터에는 손대지 않습니다. 스킨은 `skins/<slug>/` 디렉터리와 `skin.json` 하나로 구성됩니다.

## 활성화와 선택

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: 로그인하지 않은 방문자가 보는 것. `DEFAULT_SKIN` 환경 변수가 우선합니다.
- `enabled`: 사용자가 설정 페이지에서 고를 수 있는 것. 키 전체를 쓰지 않으면 제한이 없습니다.
- `default`가 존재하지 않는 스킨을 가리키면 목록의 첫 번째 사용 가능한 스킨으로 자동 넘어갑니다.
- 사용자의 선택이 우선: 계정 설정 → `nomen_skin` 쿠키 → 사이트 기본값.

## 세 가지 레이아웃이 모두 있어야 함

| 레이아웃 | 사용처 |
| --- | --- |
| `default` | 직접 렌더링되는 모든 페이지 |
| `app` | 로그인 후의 앱 영역(Vue 셸) |
| `admin-app` | 관리 영역(Vue 셸) |

**코어에는 레이아웃 폴백이 없습니다**: 레이아웃이 하나 빠지면 기본 스킨의 같은 이름 레이아웃으로만 넘어가며, 이 스킨이 바로 기본 스킨이라면 그 페이지는 곧바로 500을 냅니다.

## 공식 스킨

| 스킨 | 위치 | 설치 |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | 기본: 별이 빛나는 배경, 카드형 인증 페이지 | 패키지 동봉 |
| [nomen-ssr](skins/nomen-ssr.nomen) | 경량: 별지도 없음, 텍스트 우선, 좁은 컬럼 | 수동 설치 |

2026-11-25부터 `nomen-ssr`는 릴리스 패키지에 더 이상 동봉되지 않습니다. 필요하면 `skins/nomen-ssr/`에 수동으로 clone하세요.

둘 다 코어의 `public/css/style.css`를 사용합니다. 스킨 자체에는 스타일시트가 없으며, 색상은 CSS 변수로 바꿉니다.

## 직접 작성하기

스켈레톤에서 시작하세요: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| 주제 | 문서 |
| --- | --- |
| 디렉터리, 설치, 첫 변경 | [스킨 작성](skin-dev/index.nomen) |
| 레이아웃의 역할과 필수 호출 | [레이아웃](skin-dev/layouts.nomen) |
| 템플릿 덮어쓰기의 검색 순서 | [템플릿 덮어쓰기](skin-dev/templates.nomen) |
| CSS 변수, 밝음/어두움, RTL, `?v=` | [정적 리소스](skin-dev/assets.nomen) |
| 릴리스 및 활성화 규칙 | [스킨 출시](skin-dev/release.nomen) |
