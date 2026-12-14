<h1>Макети</h1>

Макет — це оболонка сторінки: `<html>`, head, шапка, підвал, скрипти. Базовий шаблон відповідає лише за вміст: `Response::view()` рендерить вміст у рядок, який кладеться в `$content`, а потім `require` підключає макет.

У трьох макетів різні завдання, і пишуться вони по-різному:

| Макет | Особливості |
| --- | --- |
| `default` | Повний вивід PHP: навігація в шапці, підвал, мобільна шторка та скрипти — усе тут |
| `app` | Лише точки монтування та ресурси; оболонку інтерфейсу рендерять фронтенд-компоненти |
| `admin-app` | Те саме, для адмінки |

## Макет default

Скелетна структура скелетної версії (`layouts/default.php`):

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

### Чотири рядки, які не можна пропускати

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` відповідає за вивід meta генератора / версії / скіна / мови з ядра, а також head-вмісту плагінів. Пропустиш — цих тегів не буде.
- `body.start` / `body.end` — місця, куди плагіни додають скрипти та оверлеї.
- Третій аргумент — це назва макета (`default` / `app` / `admin`); за ним плагін розрізняє, що додавати щось лише в макет app.

`Csrf::field()` виводить глобальне приховане CSRF-поле; фронтенд-скрипти беруть із нього токен. **Не пропускайте.**

### Які є змінні

| Змінна | Опис |
| --- | --- |
| `$content` | Вміст сторінки, обов'язково виводити |
| `$title` | Заголовок сторінки, може бути не заданий |
| `$extraCss` | Масив адрес додаткових стилів, може бути відсутній |
| `$extraJs` | Адреси додаткових скриптів, можуть бути відсутні |

Збірка `$title` така сама, як у ядрі:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Навігація

Пункти навігації дає `Nav::items($userId)`; їх додають і ядро, і плагіни, тож не зашивайте їх у макет жорстко:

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

У кожного пункту є `key` / `href` / `label` / `icon`. `key` потрібен для особливої обробки (наприклад, лічильник непрочитаного в `notifications`).

### Підвал

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Спочатку шукається `config/footer.php` (його править власник сайту); якщо його немає — береться `partials/footer.php` поточного скіна. Тому **у скіні має бути `partials/footer.php`**, інакше підвал буде порожнім, коли власник нічого не налаштував.

Доступні змінні у фрагменті: `$brand`, `$links`, `$layout`.

### Мова та RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

Для RTL-мов потрібно підключати дзеркальні стилі:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Перемикач мови з'являється лише тоді, коли перемикання дозволене:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Мобільна шторка

`_mobile_menu` — фрагмент ядра, скін може його перевизначити. Використання:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Не потрібна шторка — просто не виводьте цей фрагмент; ядро ніде більше від нього не залежить.

### Перемикання теми

У `app.js` ядра є `toggleTheme()`; додайте кнопку в макет — і готово:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Не допускайте миготіння на першому екрані: задайте `data-theme` інлайн-скриптом до CSS (у скелеті та офіційних скінах цей код є, просто скопіюйте).

## Макети app / admin-app

Ці два виводять лише каркас документа та ресурси; інтерфейс рендерить фронтенд:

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

- `ViteAssets::entry()` знаходить правильну назву файлу з хешем у результатах збірки; не пишіть `/assets/dist/app-xxxx.js` вручну.
- Для адмінки замініть його на `src/entries/admin.js` і додайте `admin.css` у head.
- На цих двох сторінках **не** виводьте PHP-шапку та підвал: Vue-компоненти малюють їх самі; дубльована навігація складеться у два шари.
- Додайте `<meta name="robots" content="noindex">` — сторінки після входу не мають індексуватися.

## Чек-лист

- [ ] Усі три макети на місці
- [ ] Усі три хуки `layout.*` викликані, третій аргумент вказано правильно
- [ ] `$content` виводиться
- [ ] `Csrf::field()` стоїть перед `</body>`
- [ ] `Footer::render()` викликаний, `partials/footer.php` існує
- [ ] `Plugins::styles()` / `scripts()` перебираються та виводяться (так завантажуються ресурси плагінів)
- [ ] RTL-стилі підключені
- [ ] На телефоні навігація не стискається в грудку
