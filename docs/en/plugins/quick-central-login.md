<h1>Quick Central Login: first-party skip-consent</h1>

Authorization requests from first-party apps (`developer_id = 1`) get the code issued directly without a consent page; the callback URL carries a `spicallogin` marker, which integrators use to show "quick sign-in successful".

**Not distributed with the release package**; clone it yourself if you need it. This plugin is essentially the implementation of CaelLabID's central sign-in; installing it on other sites is pointless.

## Installing

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Requires core **≥ 1.10.2** (`oauth.authorize.quick` exists since 1.3.2; the `oauth.authorize.quick.settings` the plugin has used since 1.1.0 exists since 1.10.2).

## What it does

1. Hooks `oauth.authorize.quick`: decides whether the request is from a first-party app and the user hasn't turned off quick sign-in.
1. If so, returns a marker string and the core skips the per-scope consent list:
  - The app **has already authorized**: the code is issued directly and the callback carries `spicallogin=<标记>`;
  - **Hasn't authorized yet**: an intermediate page is shown (checkmark animation + auto-submit), the user is brought right back, and the callback **doesn't carry** `spicallogin`.
1. Hooks `oauth.authorize.quick.settings`: tells the intermediate page that the "turn off quick sign-in" entry is `/special/quick-login`.
1. Gives the user a toggle page at `/special/quick-login`.

User preferences live in the plugin's own table `quick_login_prefs`; **no record means enabled** (on by default).

## What users see

- On, app already authorized: signing in from a first-party app returns you directly, with no page flash.
- On, first use: you first see the checkmark intermediate page, which returns you to the app automatically after 1.2 seconds.
- Off: the consent page shows normally.
- Users can change it at `/special/quick-login`; the intermediate page has an entry too.

## What integrators need to do

When the callback carries `spicallogin`, show a "quick sign-in successful" message — because on this path **the authorization page may never have rendered at all**; the user comes back without noticing, and without a hint they'd think nothing happened.

```php
$quick = isset($_GET['spicallogin']);
```

**Only check whether the parameter is present; never compare its value**: the value is a product marker (`caellab-launch-plan-sister-project-quick-login`) that changes, and differs between instances.

## Pitfalls

- **`developer_id = 1` is the hard-coded first-party check**. If your site's own app isn't id 1, fix its `developer_id` in the backend first, otherwise it always goes through the consent flow.
- **The core removed its built-in quick sign-in** (as of 1.3.2). Old core versions had this capability built in; don't enable both it and the plugin at once.
- **Showing the consent page is the secure default**. Don't install this plugin on every site just to make the flow "smoother" — it assumes "this app belongs to this very site".
- **After a user turns it off**, `quick_login_prefs` holds a `0` row; deleting that row turns it back on.

## Checklist

- [ ] Core ≥ 1.3.2
- [ ] The first-party app's `developer_id` is 1
- [ ] `/special/quick-login` opens and the toggle saves
- [ ] Signing in from a first-party app: no consent page, callback carries `spicallogin`
- [ ] After turning it off, the consent page shows again
