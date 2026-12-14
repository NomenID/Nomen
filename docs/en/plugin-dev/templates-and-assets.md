<h1>Templates and assets</h1>

A plugin's HTML has only two ways out: a PHP file in `templates/`, or string concatenation straight in the handler. **Don't concatenate HTML longer than about twenty lines** — put it in a template, and skins can still override it.

## Templates

```
plugins/example/
├── templates/
│   ├── status.php        面板正文
│   └── list.php          列表页
├── layouts/
│   └── wide.php          插件自带的布局（可选）
└── assets/
    └── example.css
```

Rendering:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // 套站点默认布局
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // 套插件自己的布局
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // 只要片段，不要布局
```

After `@` comes the plugin slug. The variables available in a template are the keys of the second argument's array (it's `extract()`ed), so:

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

The `@var` comment at the top of the file is for humans and not required, but PHP editors use it for autocompletion — worth writing.

**Every output must be escaped.** Templates are plain PHP with no auto-escaping layer; `<?= $row['title'] ?>` is XSS.

### Skins can override

Lookup order (`Skins::template()`):

1. The current skin's `skins/<skin>/templates/@example/list.php`
1. The default skin's `skins/<skin>/templates/@example/list.php`
1. The plugin's own `plugins/example/templates/list.php`

The plugin's own layouts work the same way; a skin puts them at `skins/<skin>/layouts/@example/wide.php`. So plugins own the content and skins own the look; when the site owner switches skins, plugin pages follow.

### Don't copy shared partials

Use the core's provided partials instead of copying them into your plugin:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // 语言选择器
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // 移动端抽屉
```

`Skins::template()` returns a path; `require` it in and the variables come from the current scope. Skins can override these partials too.

## Static assets

Put them in `plugins/example/assets/`; they're served through the core's registered `/plugin-assets/<slug>/<path>`.

Prefer declaring in the manifest: the layout outputs them automatically and you can spell out dependencies and which pages load them:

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

`when` is a path wildcard; empty means the whole site. Field details in [Manifest fields](manifest.md#assets).

To decide what loads by runtime values, register in `boot` instead:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

Both approaches merge and dedupe; manifest-declared ones come first.

To get an asset's URL (when writing `<img>` by hand in a template):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` generates `/plugin-assets/example/icon.svg?v=<first 8 chars of the content hash>` — change the file and the URL changes, no manual `?v=` swaps.

### What can be served

| Type | Extensions |
| --- | --- |
| Styles | css |
| Scripts | js |
| Images | svg png jpg jpeg gif webp ico |
| Fonts | woff woff2 ttf |
| Data | json |

Everything else is a 404. `.php`, `.sql`, `.env` and such can never be served, and paths can't escape `assets/`.

Asset responses carry `Cache-Control: public, max-age=604800` (7 days). **When you change a file but the version doesn't change**, CDNs and browsers may still hold the old one; `assetUrl()`'s mtime-based version solves this — for hand-written URLs add your own `?v=<8 random chars>`.

### CSS with the site's variables

Plugin styles should follow the site's light/dark colors — don't hardcode them:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

The second argument of `var()` is the fallback used when the skin doesn't define that variable. The full variable table is in [Skin assets](../skin-dev/assets.nomen). Brand colors are accents only — don't paint whole blocks with them.

## Augmenting other components

One case has a plugin not outputting a page but augmenting some core component. The convention is **a global object + capability probing**, and the core degrades when it's absent:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // 核心拿这两个字段画 <svg>
    }
};
```

On the core side:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // 用插件给的能力
} else {
    // 降级：显示文字让用户手动输
}
```

The existing example is the `totp-qr` plugin: it draws the two-factor QR code in the browser and the secret never leaves the site; without it, the settings page just shows the secret text. When writing such plugins, remember **the core must run without knowing you exist** — don't white-screen when the plugin is missing.

## Checklist

- [ ] Every `<?=` in templates has `htmlspecialchars()`
- [ ] `@<slug>` matches the directory name
- [ ] Assets all registered via `Plugins::style()` / `script()`, no hand-written `<link>` in templates
- [ ] Colors go through CSS variables; both light and dark tried
- [ ] Opened on a phone (plugin list pages overflow horizontally the easiest)
