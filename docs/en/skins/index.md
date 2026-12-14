<h1>Official skins</h1>

All are independent repositories under Apache-2.0. `nomen-2026` ships with the package; `nomen-ssr` switched to manual installation on 2026-11-25:

| Skin | Role | Installation |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Default skin: starfield background, card-style auth pages | Bundled |
| [nomen-ssr](nomen-ssr.nomen) | Lightweight: no starfield, pure PHP output, narrow-column reading | Manual |

Installing `nomen-ssr`: clone it into `skins/nomen-ssr/`, then add `nomen-ssr` to `enabled` in `config/skins.php`.

## Enabling and switching

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: the skin seen by signed-out visitors; the `DEFAULT_SKIN` environment variable takes precedence.
- `enabled`: the ones users can choose in the settings page. Omitting the whole key means no restriction.
- When `default` points to a skin that does not exist, it automatically falls back to the first usable one in the list.

A user's choice outranks the site default: account settings → the `nomen_skin` cookie → site default. So changing the default skin **does not affect existing users**.

## Shared structure

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

Both reuse the core's `public/css/style.css`; the skins ship no CSS files of their own — colors change through CSS variables, not by overriding stylesheets.

## Writing your own

See [Writing a skin](../skin-dev/index.nomen) and the skeleton repository [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
