<h1>정적 리소스</h1>

스킨의 CSS / JS는 스킨 자체의 `assets/` 디렉터리에 두고, 코어의 `/skin-assets/<slug>/` 라우트로 서빙합니다. 콘텐츠 해시와 7일 캐시가 붙습니다. `public/assets/skins/`에 파일을 복사하지 마세요.

코어 CSS는 `public/css/`에 있으며 모든 스킨이 공유합니다. **스킨은 코어 파일을 수정하지 마세요**. 업그레이드하면 덮어씁니다.

## 파일로 배치

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

레이아웃에서는 `Skins::assetUrl()`로 주소를 생성합니다:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=`는 파일 내용의 md5 앞 8자리로, 파일을 바꾸면 자동으로 달라지므로 손으로 쓸 필요가 없습니다. 리소스는 스킨이 설치된 경우(`skins/<slug>/skin.json`이 존재)에만 서빙됩니다. 경로 탐색과 화이트리스트에 없는 확장자는 거부됩니다. 이 기능은 Nomen 1.14.3+가 필요합니다.

수십 줄 정도의 미세 조정은 레이아웃에 직접 인라인으로 넣어도 되지만, 캐시되지 않고 한 번 바꾸면 페이지 전체가 커집니다. 제대로 된 스킨은 위의 `assets/`을 사용하세요.

## CSS 변수

스킨의 색상을 바꾸려면 이 변수들을 덮어쓰세요. 선택자 안의 색상은 건드리지 마세요. 코어의 `public/css/style.css`에 한 세트가 정의되어 있습니다(다크가 기본이고, `[data-theme="light"]` 아래가 라이트입니다). 스킨은 `:root`와 `[data-theme="light"]` 두 곳만 덮어쓰면 됩니다:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

라이트 테마는 `[data-theme="light"] { --color-bg: #ffffff; ... }`로 작성합니다. **두 세트 모두 제공해야 합니다**. 그렇지 않으면 사용자가 테마를 전환했을 때 색상의 절반이 따라오지 않습니다.

컴포넌트에서의 사용법:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

폴백 값 `var(--color-bg-secondary, #161b22)`을 붙이면 더 안정적입니다. 스킨 쪽에서 정의를 빠뜨려도 투명해지지 않습니다.

## 다크 / 라이트

- 색을 한 세트만 쓰면 = 지원되는 테마도 하나뿐입니다. 두 세트를 모두 쓰거나, 전부 변수로 처리하세요.
- 테마의 최종 값은 레이아웃이 `<html data-theme>`에 기록합니다. 사용자 기본 설정이 없으면 시스템을 따르고, 사용자가 밝음 / 어두움을 고정할 수도 있습니다. 컴포넌트 CSS는 `[data-theme="light"]`만 인식하므로, 직접 `prefers-color-scheme`을 감지하지 마세요. 사이트의 로컬 설정과 충돌합니다.
- 첫 화면 플래시 방지: 레이아웃에서 CSS 앞에 인라인 스크립트로 `data-theme`을 설정합니다(스켈레톤에 이 코드가 있습니다).

## RTL

아랍어, 히브리어, 페르시아어는 미러링이 필요합니다. 코어에 `public/css/rtl.css`가 있고, RTL 언어일 때 로드합니다:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

스킨 자체 CSS에서는 `margin-left` / `padding-right` 같은 방향성 속성을 쓰지 말고 `margin-inline-start`、 `padding-inline-end`、`text-align: start`를 사용하세요. 방향성 속성을 쓰면 `rtl.css`에서 다시 미러링해야 하고, 빠뜨리기 쉽습니다.

`<html dir="...">`는 레이아웃이 출력합니다(`I18n::dir()`). `ltr`로 하드코딩하지 마세요.

## 글꼴

`--font`에는 이미 중국어 폴백(`Noto Sans SC`)이 들어 있습니다. 스킨에서 글꼴을 바꾸려면:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

자체 글꼴 파일은 `assets/fonts/`에 두고, CSS에서는 상대 경로 `url("fonts/foo.woff2")`를 사용합니다. CSS는 `/skin-assets/<slug>/skin.css`에서 서빙되므로 상대 경로는 스킨 자신의 `assets/` 안으로 해석됩니다. `.woff2`를 우선하고 `.woff`를 폴백으로. **외부 글꼴 CDN은 사용하지 마세요**. 일부 지역에서는 아예 로드되지 않아 페이지가 깜빡입니다.

## 이미지

- 스킨에서 쓰는 아이콘은 SVG를 우선하고 `assets/`에 둡니다.
- CSS에서는 상대 경로 `url("images/foo.svg")`를 쓰거나, PHP에서는 `Skins::assetUrl($self, 'images/foo.svg')`로 절대 주소를 생성합니다.
- 장식용 이미지에는 `alt=""`를 붙이고, 정보가 있는 이미지에는 `alt`를 명확히 작성합니다.

## 체크리스트

- [ ] 리소스는 `Skins::assetUrl()`로 생성하고, `/assets/skins/` 경로를 손으로 쓰지 않음
- [ ] 라이트 테마에서도 확인함(다크만 테스트한 것이 아님)
- [ ] RTL 언어에서도 확인함
- [ ] 휴대폰에서 열어보고 가로 스크롤바가 없음
- [ ] `public/css/` 안의 어떤 파일도 수정하지 않음
