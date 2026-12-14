<h1>Макеты</h1>

Макет — это оболочка страницы: `<html>`, head, шапка, подвал, скрипты. Базовый шаблон отвечает только за содержимое: `Response::view()` рендерит содержимое в строку, которая кладётся в `$content`, а затем `require` подключает макет.

У трёх макетов разные задачи, и пишутся они по-разному:

| Макет | Особенности |
| --- | --- |
| `default` | Полный вывод PHP: навигация в шапке, подвал, мобильная шторка и скрипты — всё здесь |
| `app` | Только точки монтирования и ресурсы; оболочку интерфейса рендерят фронтенд-компоненты |
| `admin-app` | То же самое, для админки |

## Макет default

Структура скелета скелетной версии (`layouts/default.php`):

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

### Четыре строки, которые нельзя пропускать

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` отвечает за вывод meta генератора / версии / скина / языка из ядра, а также head-содержимого плагинов. Пропустишь — этих тегов не будет.
- `body.start` / `body.end` — места, куда плагины добавляют скрипты и оверлеи.
- Третий аргумент — имя макета (`default` / `app` / `admin`); по нему плагин понимает, что добавлять что-то только в макет app.

`Csrf::field()` выводит глобальное скрытое CSRF-поле; фронтенд-скрипты берут из него токен. **Не пропускайте.**

### Какие есть переменные

| Переменная | Описание |
| --- | --- |
| `$content` | Содержимое страницы, обязательно выводить |
| `$title` | Заголовок страницы, может быть не задан |
| `$extraCss` | Массив адресов дополнительных стилей, может отсутствовать |
| `$extraJs` | Адреса дополнительных скриптов, могут отсутствовать |

Сборка `$title` такая же, как в ядре:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Навигация

Пункты навигации даёт `Nav::items($userId)`; их добавляют и ядро, и плагины, так что не зашивайте их в макет жёстко:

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

У каждого пункта есть `key` / `href` / `label` / `icon`. `key` нужен для особой обработки (например, счётчик непрочитанного у `notifications`).

### Подвал

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Сначала ищется `config/footer.php` (его правит владелец сайта); если его нет — берётся `partials/footer.php` текущего скина. Поэтому **в скине должен быть `partials/footer.php`**, иначе подвал будет пустым, когда владелец ничего не настроил.

Доступные переменные во фрагменте: `$brand`, `$links`, `$layout`.

### Язык и RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

Для RTL-языков нужно подключать зеркальные стили:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Переключатель языка появляется только когда смена разрешена:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Мобильная шторка

`_mobile_menu` — фрагмент ядра, скин может его переопределить. Использование:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Не нужна шторка — просто не выводите этот фрагмент; ядро нигде больше от него не зависит.

### Переключение темы

В `app.js` ядра есть `toggleTheme()`; добавьте кнопку в макет — и готово:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Не допускайте мигания при первой загрузке: задайте `data-theme` инлайн-скриптом до CSS (в скелете и официальных скинах этот код есть, просто скопируйте).

## Макеты app / admin-app

Эти два выводят только каркас документа и ресурсы; интерфейс рендерит фронтенд:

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

- `ViteAssets::entry()` находит правильное имя файла с хешем в результатах сборки; не пишите `/assets/dist/app-xxxx.js` вручную.
- Для админки замените его на `src/entries/admin.js` и добавьте `admin.css` в head.
- На этих двух страницах **не** выводите PHP-шапку и подвал: Vue-компоненты рисуют их сами; дублированная навигация сложится в два слоя.
- Добавьте `<meta name="robots" content="noindex">` — страницы после входа не должны индексироваться.

## Чек-лист

- [ ] Все три макета на месте
- [ ] Все три хука `layout.*` вызваны, третий аргумент указан верно
- [ ] `$content` выводится
- [ ] `Csrf::field()` стоит перед `</body>`
- [ ] `Footer::render()` вызван, `partials/footer.php` существует
- [ ] `Plugins::styles()` / `scripts()` перебираются и выводятся (так загружаются ресурсы плагинов)
- [ ] RTL-стили подключены
- [ ] На телефоне навигация не сжимается в комок
