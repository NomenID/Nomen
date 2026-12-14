<h1>Skins</h1>

A skin decides how the site looks; it does not touch routing or data. A skin is a `skins/<slug>/` directory plus a `skin.json`.

## Enabling and choosing

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: what signed-out visitors see; the `DEFAULT_SKIN` environment variable takes precedence.
- `enabled`: what users can choose in the settings page. Omitting the whole key means no restriction.
- When `default` points to a skin that does not exist, it falls back to the first usable skin in the list.
- The user's choice wins: account settings → the `nomen_skin` cookie → the site default.

## All three layouts must exist

| Layout | Used for |
| --- | --- |
| `default` | All directly rendered pages |
| `app` | The application area after sign-in (Vue shell) |
| `admin-app` | The admin area (Vue shell) |

**The core has no layout fallback**: a missing layout only falls back to the same-named layout of the default skin; if this skin is itself the default skin, that page 500s outright.

## Official skins

| Skin | Positioning | Installation |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | Default: starfield background, card-style auth pages | Bundled |
| [nomen-ssr](skins/nomen-ssr.nomen) | Lightweight: no starfield, text-first, narrow column | Manual install |

Since 2026-11-25, `nomen-ssr` is no longer distributed with the release package; if needed, clone it manually into `skins/nomen-ssr/`.

Both use the core's `public/css/style.css`; the skins ship no stylesheet of their own — colors are changed through CSS variables.

## Writing your own

Start from the skeleton: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Topic | Documentation |
| --- | --- |
| Directory, installation, first changes | [Writing a skin](skin-dev/index.nomen) |
| Layout responsibilities and required calls | [Layouts](skin-dev/layouts.nomen) |
| Lookup order for overriding templates | [Template overrides](skin-dev/templates.nomen) |
| CSS variables, light/dark, RTL, `?v=` | [Static assets](skin-dev/assets.nomen) |
| Releasing and enabling rules | [Releasing a skin](skin-dev/release.nomen) |
