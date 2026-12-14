<h1>레이아웃</h1>

레이아웃은 페이지의 껍데기입니다: `<html>`, head, 헤더, 푸터, 스크립트. 코어 템플릿은 본문만 담당하며, `Response::view()`가 본문을 문자열로 렌더링해 `$content`에 넣은 뒤 `require`로 레이아웃을 불러옵니다.

세 레이아웃은 담당 역할이 다르고, 작성 방식도 다릅니다:

| 레이아웃 | 특징 |
| --- | --- |
| `default` | 완전한 PHP 출력: 헤더 내비게이션, 푸터, 모바일 드로어, 스크립트가 모두 여기 있습니다 |
| `app` | 마운트 지점과 리소스만 있습니다. 인터페이스 껍데기는 프런트엔드 컴포넌트가 렌더링합니다 |
| `admin-app` | 위와 동일, 관리 영역용입니다 |

## default 레이아웃

스켈레톤 버전(`layouts/default.php`)의 뼈대 구조:

```php
<?php $brand = \Nomen\Src\Brand::all(); ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="...">
    <title>...</title>
    <link rel="stylesheet" href="/css/style.css?v=k2f9xw6t">
    <?php foreach (\Nomen\Src\Plugins::styles() as $href): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($href) ?>">
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
</head>
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>

    <header>... 导航 ...</header>

    <main><?= $content ?></main>

    <?php \Nomen\Src\Footer::render('default'); ?>

    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <script src="/js/app.js?v=kbjnj594"></script>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
    <?= \Nomen\Src\Csrf::field() ?>
</body>
</html>
```

### 빠뜨리면 안 되는 네 줄

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head`는 코어의 generator / version / skin / language 메타와 플러그인의 head 콘텐츠를 출력합니다. 빠뜨리면 이 태그들이 사라집니다.
- `body.start` / `body.end`는 플러그인이 스크립트와 오버레이를 추가하는 위치입니다.
- 세 번째 인자는 레이아웃 이름(`default` / `app` / `admin`)입니다. 플러그인은 이것으로 "이 줄은 app 레이아웃에만 추가한다"를 구분합니다.

`Csrf::field()`는 전역 CSRF 숨김 필드를 출력합니다. 프런트엔드 스크립트는 여기서 token을 가져옵니다. **빼지 마세요.**

### 어떤 변수가 있나

| 변수 | 설명 |
| --- | --- |
| `$content` | 페이지 본문, 반드시 출력해야 합니다 |
| `$title` | 페이지 제목, 설정되지 않았을 수 있습니다 |
| `$extraCss` | 추가 스타일 주소 배열, 없을 수 있습니다 |
| `$extraJs` | 추가 스크립트 주소, 없을 수 있습니다 |

`$title`을 조립하는 방식은 코어와 동일합니다:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### 내비게이션

내비게이션 항목은 `Nav::items($userId)`가 제공합니다. 코어와 플러그인 모두 여기에 추가하므로 레이아웃에 하드코딩하지 마세요:

```php
<?php
$navUserId = \Nomen\Src\Session::get('user_id');
$navUserId = $navUserId ? (int)$navUserId : null;
$navItems = \Nomen\Src\Nav::items($navUserId);
?>
<?php foreach ($navItems as $item): ?>
    <a href="<?= htmlspecialchars($item['href']) ?>"><?= htmlspecialchars($item['label']) ?></a>
<?php endforeach; ?>
```

각 항목에는 `key` / `href` / `label` / `icon`가 있습니다. `key`는 특수 처리를 위해 씁니다(예: `notifications`에 읽지 않은 개수 추가).

### 푸터

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

먼저 `config/footer.php`(사이트 관리자가 직접 수정한 것)를 찾고, 없으면 현재 스킨의 `partials/footer.php`를 사용합니다. 따라서 **스킨에는 `partials/footer.php`가 있어야 합니다**. 그렇지 않으면 관리자가 설정하지 않았을 때 푸터가 비어 있게 됩니다.

조각 안에서 쓸 수 있는 변수: `$brand`, `$links`, `$layout`.

### 언어와 RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

RTL 언어는 미러 스타일을 불러와야 합니다:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

언어 선택기는 전환이 허용될 때만 나타납니다:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### 모바일 드로어

`_mobile_menu`는 코어의 조각이며 스킨이 덮어쓸 수 있습니다. 사용법:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

드로어가 필요 없으면 아예 출력하지 마세요. 코어의 다른 곳은 이에 의존하지 않습니다.

### 테마 전환

코어의 `app.js`에 `toggleTheme()`이 있으므로 레이아웃에 버튼 하나만 추가하면 됩니다:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

첫 화면에서 깜빡이지 않게: CSS 앞에 인라인 스크립트로 `data-theme`을 설정하세요(스켈레톤과 공식 스킨 모두 이 부분이 있으니 그대로 복사하면 됩니다).

## app / admin-app 레이아웃

이 둘은 문서 뼈대와 리소스만 출력하고, 인터페이스는 프런트엔드가 렌더링합니다:

```php
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'app') ?>
    <?= $content ?>
    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <?= \Nomen\Src\ViteAssets::entry('src/entries/app.js') ?>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'app') ?>
</body>
```

- `ViteAssets::entry()`가 빌드 산출물에서 올바른 해시 파일 이름을 찾아줍니다. `/assets/dist/app-xxxx.js`를 직접 쓰지 마세요.
- 관리자 쪽은 `src/entries/admin.js`로 바꾸고 `admin.css`를 head에 추가합니다.
- 이 두 페이지에서는 **PHP 헤더/푸터를 출력하지 마세요**. Vue 컴포넌트가 직접 그립니다. 내비게이션을 중복하면 두 겹으로 쌓입니다.
- `<meta name="robots" content="noindex">`를 추가하세요. 로그인 후 페이지는 인덱스에 포함되면 안 됩니다.

## 체크리스트

- [ ] 세 레이아웃이 모두 있다
- [ ] 세 `layout.*` 훅이 모두 호출되고, 세 번째 인자가 올바르게 쓰였다
- [ ] `$content`가 출력된다
- [ ] `Csrf::field()`가 `</body>` 앞에 있다
- [ ] `Footer::render()`가 호출되고 `partials/footer.php`가 존재한다
- [ ] `Plugins::styles()` / `scripts()`가 모두 루프로 출력된다(플러그인 리소스는 이것으로 로드된다)
- [ ] RTL 스타일이 연결되어 있다
- [ ] 모바일에서 내비게이션이 한 덩어리로 뭉치지 않는다
