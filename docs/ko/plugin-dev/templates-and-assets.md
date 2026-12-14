<h1>템플릿과 애셋</h1>

플러그인의 HTML이 나갈 길은 두 가지뿐입니다: `templates/` 안의 PHP 파일, 또는 처리 함수에서 문자열을 직접 조립하는 것. **20줄이 넘는 HTML은 조립하지 마세요**— 템플릿에 넣으면 스킨도 덮어쓸 수 있습니다.

## 템플릿

```
plugins/example/
├── templates/
│   ├── status.php        패널 본문
│   └── list.php          목록 페이지
├── layouts/
│   └── wide.php          플러그인 자체 레이아웃(선택)
└── assets/
    └── example.css
```

렌더링:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // 사이트 기본 레이아웃 적용
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // 플러그인 자체 레이아웃 적용
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // 조각만 가져오기, 레이아웃 없음
```

`@` 뒤는 플러그인의 slug입니다. 템플릿에서 쓸 수 있는 변수는 두 번째 인자 배열의 키(`extract()` 처리됨)이므로:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

파일 맨 앞의 `@var` 주석은 사람을 위한 것으로 필수는 아니지만, PHP 편집기가 자동 완성에 사용하므로 쓸 가치가 있습니다.

**모든 출력은 이스케이프해야 합니다.** 템플릿은 순수 PHP라 자동 이스케이프 계층이 없으며, `<?= $row['title'] ?>`는 XSS입니다.

### 스킨이 덮어쓸 수 있음

탐색 순서(`Skins::template()`):

1. 현재 스킨 `skins/<skin>/templates/@example/list.php`
1. 기본 스킨 `skins/<skin>/templates/@example/list.php`
1. 플러그인 자체 `plugins/example/templates/list.php`

플러그인 자체 레이아웃도 마찬가지로, 스킨은 `skins/<skin>/layouts/@example/wide.php`에 둡니다. 즉 플러그인은 내용을, 스킨은 모양을 담당하며, 관리자가 스킨을 바꾸면 플러그인 페이지도 따라 바뀝니다.

### 공용 조각을 직접 복사하지 말 것

사이트에 이미 있는 조각은 코어가 제공하는 것을 쓰고, 플러그인 안에 복사본을 만들지 마세요:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // 언어 선택기
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // 모바일 드로어
```

`Skins::template()`은 경로를 반환하므로 `require`로 불러오고, 변수는 현재 스코프에서 가져옵니다. 스킨은 이 조각들도 덮어쓸 수 있습니다.

## 정적 애셋

`plugins/example/assets/`에 넣으면, 코어가 이미 등록한 `/plugin-assets/<slug>/<경로>`로 제공됩니다.

매니페스트에 선언하는 것을 우선하세요. 레이아웃이 자동으로 출력하고, 의존성과 어떤 페이지에서만 로드할지도 명시할 수 있습니다:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when`은 경로 와일드카드이고, 비어 있으면 전체 사이트입니다. 필드 세부 사항은 [매니페스트 필드](manifest.md#assets)를 참조하세요.

실행 시 값에 따라 무엇을 로드할지 정해야 한다면, `boot`에서 등록하세요:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

두 방식은 합쳐져 중복이 제거되고, 매니페스트에 선언한 것이 앞에 옵니다.

애셋의 주소를 가져오려면(템플릿에서 `<img>`를 직접 쓸 때):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()`은 `/plugin-assets/example/icon.svg?v=<콘텐츠 해시 앞 8자리>`를 생성합니다—파일을 바꾸면 주소도 바뀌므로 `?v=`를 수동으로 바꿀 필요가 없습니다.

### 제공할 수 있는 것

| 유형 | 확장자 |
| --- | --- |
| 스타일 | css |
| 스크립트 | js |
| 이미지 | svg png jpg jpeg gif webp ico |
| 폰트 | woff woff2 ttf |
| 데이터 | json |

그 외 유형은 전부 404입니다. `.php`, `.sql`, `.env` 같은 것은 절대 제공되지 않으며, 경로도 `assets/` 밖으로 나갈 수 없습니다.

애셋 응답에는 `Cache-Control: public, max-age=604800`(7일)이 붙습니다. **파일을 바꿨는데 버전 번호가 안 바뀌면** CDN과 브라우저가 옛것을 가져올 수 있습니다. `assetUrl()`의 mtime 버전 번호로 해결할 수 있고, 직접 쓴 주소라면 `?v=<8자리 랜덤>`을 직접 붙이세요.

### CSS는 사이트 변수 사용

플러그인 스타일은 사이트의 라이트/다크를 따라가야 하며, 색을 고정하지 마세요:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

`var()`의 두 번째 인자는 폴백 값으로, 스킨이 해당 변수를 정의하지 않았을 때 사용됩니다. 전체 변수 표는 [스킨의 정적 애셋](../skin-dev/assets.nomen)을 참조하세요. 브랜드 색은 포인트로만 쓰고, 면 전체에 깔지 마세요.

## 다른 컴포넌트에 기능 보태기

플러그인이 페이지를 출력하지 않고 코어의 어떤 컴포넌트에 기능을 더하는 경우가 있습니다. 관례는 **전역 객체 + 기능 감지**이며, 코어가 가져올 수 없으면 폴백합니다:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // 코어는 이 두 필드로 <svg>를 그린다
    }
};
```

코어 쪽:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // 플러그인이 제공하는 기능 사용
} else {
    // 폴백: 텍스트를 보여주고 사용자가 직접 입력하게 함
}
```

기존 예는 `totp-qr` 플러그인입니다. 브라우저에서 2단계 인증 QR 코드를 그리고, 시크릿은 사이트 밖으로 나가지 않습니다. 이 플러그인이 없으면 설정 페이지는 시크릿 텍스트만 표시합니다. 이런 플러그인을 작성할 때는 **코어가 당신의 존재를 몰라도 돌아가야 한다**는 점을 기억하세요. 플러그인이 없다고 화면이 새하얘지게 만들지 마세요.

## 체크리스트

- [ ] 템플릿의 모든 `<?=`에 `htmlspecialchars()`가 있다
- [ ] `@<slug>`가 디렉터리 이름과 일치한다
- [ ] 애셋을 모두 `Plugins::style()` / `script()`로 등록했고, 템플릿에 `<link>`를 직접 쓰지 않았다
- [ ] 색은 CSS 변수를 쓰고 라이트/다크 둘 다 시험해 봤다
- [ ] 휴대폰에서 열어 봤다(플러그인 목록 페이지는 가로로 넘치기 쉽다)
