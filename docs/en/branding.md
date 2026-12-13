<h1>Branding and appearance</h1>

Site name, logo, copyright, legal links, footer and homepage all come from two places: the defaults in `config/brand.php` and the actual values in the admin "Settings". **Don't hard-code these in layouts and templates** — otherwise changing the site name means editing a pile of files.

## All brand.php keys

| Key | Environment variable | Description |
| --- | --- | --- |
| `name` | `BRAND_NAME` | site name; used for titles, header, footer and the email subject prefix |
| `base_url` | `APP_URL` | absolute address (`https://example.com`, no trailing slash) |
| `support_email` | `SUPPORT_EMAIL` | public support email, shown on pages |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | recipient for admin ticket notifications, separate from the above |
| `session_name` | `SESSION_NAME` | the session cookie name |
| `logo` | `BRAND_LOGO` | site logo, used by the header / favicon / footer; empty falls back to the bundled icon |
| `copyright` | `BRAND_COPYRIGHT` | footer copyright line; empty hides it |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | their own environment variables | policy pages; empty hides them |
| `policies` | — | at most three policies; `role` is `privacy` / `terms` / `other` |
| `additional_terms` | — | extra terms, unlimited, shown as their own group |
| `legal_links` | — | the legal-statement link list on the authentication pages |
| `support_name` | `BRAND_SUPPORT_NAME` | support team name; empty writes "support team" |
| `footer_links` | — | footer link array |
| `powered_by` | — | the footer `Powered by Nomen`; `false` turns it off |

## The copyright line can carry a link

```php
'copyright' => '© 2026 [CaelLab](https://www.caellab.com)',
```

`[text](link)` renders into a `<a>`; the rest is escaped. Only this one syntax is supported — don't stuff HTML in.

## The three kinds of legal links

| Key | Where it appears | Count |
| --- | --- | --- |
| `policies` | the registration checkbox, the footer | at most 3, `role` decides the purpose |
| `additional_terms` | its own group | unlimited |
| `legal_links` | bottom of the sign-in / temporary-key pages | unlimited; empty falls back to the `privacy_url` trio |

When a `policies` entry's `label` is empty, `privacy` / `terms` use dictionary keys (which get translated), and `other` must write its own label.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**What the admin changed wins**; `brand.php` only holds defaults.

## Logo

Two ways:

1. Upload it in the admin "Settings" (135×135, 2 MB limit, lands in `public/assets/develops/`).
1. Give an address directly: `BRAND_LOGO=/assets/brand/icon.svg`.

When the server lacks GD or the directory isn't writable, the upload degrades into "enter a link". **The favicon uses this same file**, so it's best as a square SVG or PNG.

## The three homepage modes

Chosen in the admin "Homepage":

| Mode | Renders | When to use |
| --- | --- | --- |
| Default | `templates/home.php` | most sites |
| A Pages page | `templates/home-page.php` | the homepage is a document |
| Custom template | `templates/home-custom.php` + `config/home-*.php` | fully custom layout |

Example of a custom template (`config/home-example.php`):

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => 'A sentence explaining what this is for',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

In the array the template file returns, `sections` is an array of HTML fragments. **This HTML is not escaped**, so only write strings you control.

## Homepage title / subtitle / buttons

These on the default homepage are read from the admin; when empty they fall back to dictionary defaults:

| Setting | When empty |
| --- | --- |
| Title | the site name |
| Subtitle | "A galaxy of free accounts" (translated per language) |
| Primary button | "Download", pointing to `/w/download` |
| Secondary button | "Demo", pointing to `/login` |

The bottom link row (docs / version info / GitHub) can be hidden individually, and custom links can be added.

## Footer

Everything goes through `Footer::render()`: it looks for `config/footer.php` first, and falls back to the current skin's `partials/footer.php`.

```bash
cp config/footer.example.php config/footer.php
```

The fragment can use `$brand` / `$links` / `$layout`. Plugins add links with `footer.links` and change the final HTML with `footer.html`.

`config/footer.php` is **not in git** (it holds site-specific things) and is not overwritten on upgrades.

## Elsewhere that uses the brand

`Brand`'s values are also used by:

- the email subject prefix (`EmailTemplate::subjectPrefix()`)
- the TOTP issuer (the name shown in authenticator apps)
- the WebAuthn RP name (the name in the biometric prompt)
- the in-site notification title prefix

After a site name change all of these follow along; no need to edit each one.

## Pitfalls

- **`base_url` with a trailing slash**: assembled links become `//login`, and OAuth callbacks stop matching too.
- **Site name changed in the admin but emails still show the old name**: the email prefix reads the same brand config — check `app.name` in `installed.php`.
- **HTML in the copyright line**: only `[text](link)` is supported; things like `<br>` display literally as text.
- **After `powered_by` is switched off**: the footer no longer has the version-page entry, so plain HTML has no link to `/special/version`.

## Checklist

- [ ] Site name, `base_url` and support email are all filled in
- [ ] The logo is square and the favicon renders correctly
- [ ] The legal links all open real pages
- [ ] Each of the three homepage modes has been tried once
- [ ] Footer copyright line and links are right
- [ ] Opened on a phone
