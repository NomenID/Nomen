<h1>Layout</h1>

Il layout è l'involucro della pagina: `<html>`, head, intestazione, piè di pagina e script. Il template del core gestisce solo il corpo; `Response::view()` renderizza il corpo in una stringa, la inserisce in `$content`, poi fa `require` del layout.

I tre layout hanno responsabilità diverse e anche stili di scrittura diversi:

| Layout | Caratteristiche |
| --- | --- |
| `default` | Output PHP completo: navigazione dell'intestazione, piè di pagina, drawer mobile e script — tutto qui |
| `app` | Solo punto di montaggio e risorse; la shell dell'interfaccia è renderizzata dai componenti frontend |
| `admin-app` | Come sopra, per l'area di amministrazione |

## Layout default

La struttura scheletro della versione skeleton (`layouts/default.php`):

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

### Le quattro righe da non dimenticare

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` si occupa di emettere i meta del core — generator / versione / skin / lingua — oltre ai contenuti head dei plugin. Se manca, questi tag spariranno.
- `body.start` / `body.end` sono i punti in cui i plugin aggiungono script e overlay.
- Il terzo parametro è il nome del layout (`default` / `app` / `admin`); i plugin lo usano per distinguere: "questa riga la aggiungo solo nel layout app".

`Csrf::field()` emette un campo nascosto CSRF globale; gli script frontend ne ricavano il token. **Non saltatelo.**

### Quali variabili ci sono

| Variabile | Descrizione |
| --- | --- |
| `$content` | Corpo della pagina, da emettere obbligatoriamente |
| `$title` | Titolo della pagina, potrebbe non essere impostato |
| `$extraCss` | Array di URL di stili aggiuntivi, potrebbe essere vuoto |
| `$extraJs` | URL di script aggiuntivi, potrebbero non esserci |

La composizione di `$title` è identica a quella del core:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Navigazione

Le voci di navigazione sono fornite da `Nav::items($userId)`; ci aggiungono sia il core sia i plugin — non scriverle a mano nel layout:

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

Ogni voce ha `key` / `href` / `label` / `icon`. `key` serve per trattamenti speciali (per esempio `notifications` per aggiungere il conteggio dei non letti).

### Piè di pagina

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Cerca prima `config/footer.php` (quello modificato dall'amministratore del sito); se non c'è, usa `partials/footer.php` della skin corrente. Quindi **la skin deve includere un `partials/footer.php`**: altrimenti, se l'amministratore non l'ha configurato, il piè di pagina è vuoto.

Le variabili disponibili nel frammento: `$brand`, `$links`, `$layout`.

### Lingua e RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

Le lingue RTL devono caricare gli stili speculari:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Il selettore di lingua appare solo quando il cambio è consentito:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Drawer mobile

`_mobile_menu` è un frammento del core; la skin può sovrascriverlo. Uso:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Se non vuoi il drawer, semplicemente non lo emetti; nel core non c'è nessun altro punto che dipende da esso.

### Cambio tema

In `app.js` del core c'è `toggleTheme()`; basta aggiungere un pulsante nel layout:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Niente flash al primo caricamento: imposta `data-theme` con uno script inline prima del CSS (skeleton e skin ufficiale hanno entrambi questo pezzo, basta copiarlo).

## Layout app / admin-app

Questi due emettono solo lo scheletro del documento e le risorse; l'interfaccia è renderizzata dal frontend:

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

- `ViteAssets::entry()` si occupa di trovare il nome file con hash corretto tra gli artefatti di build — non scrivere a mano `/assets/dist/app-xxxx.js`.
- Per la versione admin sostituisci con `src/entries/admin.js` e aggiungi `admin.css` nell'head.
- In queste due pagine **non** emettere intestazione e piè di pagina PHP: le disegnano da sole i componenti Vue; la navigazione duplicata si sovrapporrebbe in due strati.
- Aggiungi `<meta name="robots" content="noindex">`: le pagine dopo il login non dovrebbero essere indicizzate.

## Checklist

- [ ] I tre layout ci sono tutti
- [ ] I tre hook `layout.*` sono chiamati e il terzo parametro è corretto
- [ ] `$content` viene emesso
- [ ] `Csrf::field()` prima di `</body>`
- [ ] `Footer::render()` è chiamato e `partials/footer.php` esiste
- [ ] `Plugins::styles()` / `scripts()` sono entrambi iterati ed emessi (è così che si caricano le risorse dei plugin)
- [ ] Gli stili RTL sono collegati
- [ ] Sul mobile la navigazione non si accartoccia
