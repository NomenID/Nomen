<h1>Layout</h1>

Das Layout ist die Hülle der Seite: `<html>`, head, Kopfbereich, Fußbereich, Skripte. Das Kern-Template ist nur für den Inhalt zuständig; `Response::view()` rendert den Inhalt zu einem String, legt ihn in `$content` ab und lädt dann das Layout per `require`.

Die drei Layouts haben unterschiedliche Aufgaben und sind auch unterschiedlich aufgebaut:

| Layout | Merkmale |
| --- | --- |
| `default` | Vollständige PHP-Ausgabe: Kopfbereich-Navigation, Fußbereich, Mobile-Drawer und Skripte sind alle hier |
| `app` | Nur Mount-Punkt und Assets; die UI-Hülle rendern die Frontend-Komponenten |
| `admin-app` | Wie oben, für den Admin-Bereich |

## Das Standard-Layout

Das Grundgerüst der Skelett-Version (`layouts/default.php`):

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

    <header>... Navigation ...</header>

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

### Die vier Zeilen, die nicht fehlen dürfen

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` gibt die generator- / Versions- / Skin- / Sprach-Meta-Tags des Kerns sowie die head-Inhalte der Plugins aus. Lässt man diese weg, fehlen die Tags.
- `body.start` / `body.end` sind die Stellen, an denen Plugins Skripte und Overlays einfügen.
- Der dritte Parameter ist der Layout-Name (`default` / `app` / `admin`); daran unterscheiden die Plugins: „Das füge ich nur im app-Layout hinzu.“

`Csrf::field()` gibt ein globales verstecktes CSRF-Feld aus; die Frontend-Skripte beziehen daraus das Token. **Nicht weglassen.**

### Welche Variablen es gibt

| Variable | Bedeutung |
| --- | --- |
| `$content` | Seiteninhalt, muss ausgegeben werden |
| `$title` | Seitentitel, eventuell nicht gesetzt |
| `$extraCss` | Array mit zusätzlichen Style-URLs, eventuell nicht vorhanden |
| `$extraJs` | Zusätzliche Skript-URLs, eventuell nicht vorhanden |

`$title` wird wie im Kern zusammengesetzt:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Navigation

Die Navigationspunkte liefert `Nav::items($userId)`; Kern und Plugins fügen beide etwas hinzu, also nichts fest im Layout verdrahten:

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

Jeder Punkt hat `key` / `href` / `label` / `icon`. `key` dient der Sonderbehandlung (z. B. bekommt `notifications` eine Ungelesen-Anzahl).

### Fußbereich

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Er sucht zuerst `config/footer.php` (vom Seitenbetreiber selbst geändert); gibt es das nicht, wird das `partials/footer.php` des aktuellen Skins verwendet. **Der Skin sollte also ein `partials/footer.php` mitbringen**, sonst bleibt der Fußbereich leer, solange der Seitenbetreiber nichts konfiguriert hat.

Im Partial verfügbare Variablen: `$brand`, `$links`, `$layout`.

### Sprache und RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

RTL-Sprachen müssen die gespiegelten Styles laden:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Der Sprachumschalter erscheint nur, wenn das Umschalten erlaubt ist:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Mobile-Drawer

`_mobile_menu` ist ein Kern-Partial, das der Skin überschreiben kann. Verwendung:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] oder ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Wenn man keinen Drawer möchte, gibt man ihn einfach gar nicht aus; sonst hängt nichts im Kern davon ab.

### Theme-Umschaltung

Im `app.js` des Kerns gibt es `toggleTheme()`; ein Button im Layout genügt, um es zu nutzen:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Beim ersten Aufbau nicht flackern lassen: `data-theme` vor dem CSS per Inline-Skript setzen (Skelett und offizieller Skin haben diesen Abschnitt beide; einfach übernehmen).

## Die Layouts app / admin-app

Diese beiden geben nur das Dokumentgerüst und die Assets aus; die Oberfläche rendert das Frontend:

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

- `ViteAssets::entry()` findet die richtigen Hash-Dateinamen aus den Build-Artefakten; `/assets/dist/app-xxxx.js` nicht von Hand schreiben.
- Die Admin-Variante tauscht auf `src/entries/admin.js` und fügt `admin.css` in den head ein.
- Diese beiden Seiten **sollen** keinen PHP-Kopfbereich und -Fußbereich ausgeben; die Vue-Komponenten zeichnen selbst; doppelte Navigation stapelt sich in zwei Ebenen.
- `<meta name="robots" content="noindex">` einfügen; Seiten nach dem Login sollten nicht indexiert werden.

## Checkliste

- [ ] Alle drei Layouts sind vorhanden
- [ ] Alle drei `layout.*`-Hooks sind aufgerufen, der dritte Parameter stimmt
- [ ] `$content` wird ausgegeben
- [ ] `Csrf::field()` steht vor `</body>`
- [ ] `Footer::render()` ist aufgerufen, `partials/footer.php` existiert
- [ ] `Plugins::styles()` / `scripts()` werden beide durchlaufen und ausgegeben (darüber laden sich die Plugin-Assets)
- [ ] RTL-Styles sind angebunden
- [ ] Die Navigation wird auf dem Handy nicht zusammengedrückt
