<h1>Indelingen</h1>

De layout is de schil van de pagina: `<html>`, head, header, footer en scripts. De kerntemplate zorgt alleen voor de inhoud; `Response::view()` rendert de inhoud tot een string die in `$content` wordt gestopt, waarna `require` de layout laadt.

De drie layouts hebben elk een andere taak en worden ook anders geschreven:

| Layout | Kenmerken |
| --- | --- |
| `default` | Volledige PHP-output: kopnavigatie, footer, mobiel menu en scripts zitten hier |
| `app` | Enkel de mountpunten en assets; de UI-schil wordt door de frontend-componenten gerenderd |
| `admin-app` | Hetzelfde, voor het beheerpaneel |

## De default-layout

De skeletstructuur van de skeletversie (`layouts/default.php`):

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

### Vier regels die je niet mag missen

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` zorgt voor de meta van generator / versie / skin / taal van de core, plus de head-inhoud van plugins. Zonder deze regels zijn die tags weg.
- `body.start` / `body.end` zijn de plekken waar plugins scripts en overlays toevoegen.
- Het derde argument is de naam van de layout (`default` / `app` / `admin`); plugins gebruiken dat om te bepalen "dit voeg ik alleen in de app-layout toe".

`Csrf::field()` geeft een globaal verborgen CSRF-veld uit; de frontend-scripts halen er hun token uit. **Laat het niet weg.**

### Welke variabelen zijn er

| Variabele | Beschrijving |
| --- | --- |
| `$content` | Pagina-inhoud, moet worden uitgevoerd |
| `$title` | Paginatitel, kan ongespecificeerd zijn |
| `$extraCss` | Array met extra stylesheet-URL's, kan ontbreken |
| `$extraJs` | Extra script-URL's, kunnen ontbreken |

De opbouw van `$title` is dezelfde als in de core:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Navigatie

De navigatie-items komen uit `Nav::items($userId)`; zowel de core als plugins voegen eraan toe, dus hardcode ze niet in de layout:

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

Elk item heeft `key` / `href` / `label` / `icon`. `key` wordt gebruikt voor speciale afhandeling (bijvoorbeeld het aantal ongelezen berichten bij `notifications`).

### Voettekst

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Er wordt eerst gezocht naar `config/footer.php` (door de site-eigenaar aangepast); als dat er niet is, wordt `partials/footer.php` van de huidige skin gebruikt. Daarom **moet een skin een `partials/footer.php` bevatten**, anders is de voettekst leeg wanneer de site-eigenaar niets heeft geconfigureerd.

Variabelen die in het fragment gebruikt kunnen worden: `$brand`, `$links`, `$layout`.

### Taal en RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

Voor RTL-talen moet de gespiegelde stylesheet worden geladen:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

De taalselector verschijnt alleen als het schakelen is toegestaan:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Mobiele drawer

`_mobile_menu` is een kernfragment dat de skin kan overschrijven. Gebruik:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Wil je geen drawer, laat dan het hele fragment weg; de core heeft er nergens anders een afhankelijkheid van.

### Thema schakelen

In `app.js` van de core zit `toggleTheme()`; voeg een knop toe in de layout en je kunt het gebruiken:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Voorkom flitsen bij het eerste scherm: zet `data-theme` al met een inline script voor de CSS (het skelet en de officiële skins hebben dit; kopieer het gewoon).

## De layouts app / admin-app

Deze twee geven alleen het documentskelet en de assets uit; de interface wordt door de frontend gerenderd:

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

- `ViteAssets::entry()` zoekt de juiste gehashte bestandsnaam in de build-output; schrijf `/assets/dist/app-xxxx.js` niet zelf.
- Voor het beheerpaneel vervang je dit door `src/entries/admin.js` en voeg je `admin.css` toe aan de head.
- Op deze twee pagina's mag je **geen** PHP-header en -footer uitvoeren; de Vue-componenten tekenen zichzelf; dubbele navigatie stapelt zich op.
- Voeg `<meta name="robots" content="noindex">` toe; pagina's na het inloggen zouden niet geïndexeerd moeten worden.

## Checklist

- [ ] Alle drie de layouts zijn aanwezig
- [ ] Alle drie de `layout.*`-hooks worden aangeroepen met het juiste derde argument
- [ ] `$content` wordt uitgevoerd
- [ ] `Csrf::field()` staat voor `</body>`
- [ ] `Footer::render()` wordt aangeroepen en `partials/footer.php` bestaat
- [ ] `Plugins::styles()` / `scripts()` worden allebei doorlopen en uitgevoerd (plugin-assets laden hierdoor)
- [ ] De RTL-stylesheet is aangesloten
- [ ] De navigatie op mobiel vormt geen klomp
