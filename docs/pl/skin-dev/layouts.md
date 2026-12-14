<h1>Układy</h1>

Layout to powłoka strony: `<html>`, head, nagłówek, stopka, skrypty. Szablon rdzenia zajmuje się tylko treścią; `Response::view()` renderuje treść do łańcucha znaków wstawianego do `$content`, a następnie `require` wczytuje layout.

Trzy layouty mają różne zadania i są też pisane inaczej:

| Layout | Cechy |
| --- | --- |
| `default` | Pełny wynik PHP: nawigacja w nagłówku, stopka, szuflada mobilna, skrypty — wszystko tutaj |
| `app` | Tylko punkty montowania i zasoby; powłokę interfejsu renderują komponenty frontendowe |
| `admin-app` | To samo, dla panelu administracyjnego |

## Layout default

Struktura szkieletu wersji szkieletowej (`layouts/default.php`):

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

### Cztery linie, których nie można pominąć

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` odpowiada za meta generatora / wersji / skóry / języka z rdzenia oraz za zawartość head pluginów. Jeśli ich zabraknie, tych tagów nie będzie.
- `body.start` / `body.end` to miejsca, gdzie pluginy dodają skrypty i warstwy.
- Trzeci argument to nazwa layoutu (`default` / `app` / `admin`); pluginy po nim rozpoznają, czy coś dodawać tylko w layoucie app.

`Csrf::field()` wypisuje globalne ukryte pole CSRF, z którego skrypty frontendowe biorą token. **Nie pomijaj go.**

### Jakie są zmienne

| Zmienna | Opis |
| --- | --- |
| `$content` | Treść strony, musi zostać wypisana |
| `$title` | Tytuł strony, może nie być ustawiony |
| `$extraCss` | Tablica adresów dodatkowych stylów, może nie istnieć |
| `$extraJs` | Dodatkowe adresy skryptów, mogą nie istnieć |

Budowa `$title` jest taka sama jak w rdzeniu:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Nawigacja

Pozycje nawigacji pochodzą z `Nav::items($userId)`; dodają je zarówno rdzeń, jak i pluginy, więc nie wpisuj ich na sztywno w layoucie:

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

Każda pozycja ma `key` / `href` / `label` / `icon`. `key` służy do specjalnego traktowania (np. liczba nieprzeczytanych przy `notifications`).

### Stopka

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Najpierw szuka `config/footer.php` (zmienianego przez właściciela strony); jeśli go nie ma, używa `partials/footer.php` z aktualnej skóry. Dlatego **skóra musi zawierać `partials/footer.php`**, inaczej stopka będzie pusta, gdy właściciel nic nie skonfiguruje.

Zmienne dostępne we fragmencie: `$brand`, `$links`, `$layout`.

### Język i RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

Dla języków RTL należy wczytać lustrzany arkusz stylów:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Selektor języka pojawia się tylko wtedy, gdy przełączanie jest dozwolone:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Szuflada mobilna

`_mobile_menu` to fragment rdzenia, który skóra może nadpisać. Użycie:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Jeśli nie chcesz szuflady, po prostu nie wypisuj tego fragmentu; rdzeń nigdzie indziej na nim nie polega.

### Przełączanie motywu

W `app.js` rdzenia jest `toggleTheme()`; dodaj przycisk w layoucie i działa:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Unikaj migotania przy pierwszym ekranie: przed CSS ustaw `data-theme` skryptem inline (szkielet i oficjalne skóry mają ten fragment, wystarczy skopiować).

## Layouty app / admin-app

Te dwa wypisują tylko szkielet dokumentu i zasoby; interfejs renderuje frontend:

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

- `ViteAssets::entry()` znajduje właściwą, zahaszowaną nazwę pliku w wynikach builda; nie pisz `/assets/dist/app-xxxx.js` ręcznie.
- W panelu administracyjnym zamień je na `src/entries/admin.js` i dodaj `admin.css` do head.
- Na tych dwóch stronach **nie** wypisuj nagłówka i stopki PHP; komponenty Vue rysują je same; powielona nawigacja nałoży się na dwie warstwy.
- Dodaj `<meta name="robots" content="noindex">`; strony po zalogowaniu nie powinny być indeksowane.

## Lista kontrolna

- [ ] Wszystkie trzy layouty są na miejscu
- [ ] Wszystkie trzy hooki `layout.*` są wywołane, trzeci argument jest poprawny
- [ ] `$content` jest wypisywany
- [ ] `Csrf::field()` jest przed `</body>`
- [ ] `Footer::render()` jest wywołany i `partials/footer.php` istnieje
- [ ] `Plugins::styles()` / `scripts()` są iterowane i wypisywane (od tego zależy ładowanie zasobów pluginów)
- [ ] Style RTL są podpięte
- [ ] Nawigacja na telefonie nie zwija się w kupę
