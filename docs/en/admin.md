<h1>Admin area</h1>

`/admin` is the entry point to the admin area. The interface is a Vue single-page app and the data goes through `/api/admin/*`, but **plugin pages are still server-rendered HTML**, embedded into the panel by the shell.

## Sidebar

| Menu | Address | What it does |
| --- | --- | --- |
| Overview | `/admin` | statistics, version, recent activity, plugin status |
| Permissions | `/admin/permissions` | group × ability grid, three states: allow / deny / default |
| Homepage | `/admin/homepage` | homepage mode, title, buttons, footer links |
| Users | `/admin/users` | list, search, enable/disable, change roles, assign groups, view details |
| Apps | `/admin/apps` | OAuth apps: create, edit, reset secret, delete |
| Sign-in methods | `/admin/identities` | toggles for the five sign-in methods, default sign-in method, two-step verification methods, third-party provider management |
| Mounts | `/admin/mounts` | public addresses taken by plugins; paths can be changed |
| Recovery requests | `/admin/recovery` | review of recovery requests |
| Activity log | `/admin/logs` | sign-in and action records, exportable to CSV |
| Settings | `/admin/settings` | two-step verification policy, cache backend and flush, site API toggle |
| Plugin pages | `/admin/<slug>` | pages registered by plugins, grouped under sections like "Content" |

Plugin pages are registered via `adminPages` or `Admin::page()`; the menu text and grouping come from the plugin.

A menu item appears only when the matching ability is held (for example, without `users.manage` there is no "Users" entry), but the real gate is on the endpoints: every `/api/admin/*` carries its own `can:<ability>` middleware. See [permission model](internals/permissions.nomen).

## Permissions page

Grid of groups and abilities. Rows are groups, columns are abilities (the core ones plus any registered by plugins, which appear automatically).

- A cell cycles through three states: default → allow → deny → default. **Deny always overrides allow**, even when several groups apply at once.
- "Default" comes from `config/permissions.php`; rules set by clicking are written into the `group_rules` table — a dotted cell is one overridden by a database rule.
- Implicit groups (`*` / `user`) are only displayed; they cannot be assigned or have rules changed.
- Saving with the `administrator` group set to deny-everything also succeeds — that's the site owner's prerogative, and afterwards it can only be rescued with `php bin/nomen group:assign <account> administrator`.

## Users page

- The list is shown by UNID — **auto-increment ids never appear in the interface**.
- Search covers username / email / UNID.
- "New user" creates the account directly: username, email, display name, password (auto-generated when left blank), and country / region, date of birth and gender are all optional. Accounts created by an admin count as already activated and don't need a verification email.
- When the email is left blank, `username@0user.nomenid.org` is used as a placeholder address (OAuth's email field can't be empty), and that address is automatically treated as "never send mail to".
- At creation you can tick "Treat this email as verified, but never send mail to it". Doing so sets `users.email_send_disabled = 1`, and **no mail anywhere on the site is ever delivered to that address** (`Email::sendDetailed()` intercepts it everywhere), handy for test addresses that don't exist. The flag clears automatically when the user replaces it with and verifies a real email; an admin can also toggle it manually on the detail page.
- Row actions: disable / enable, make administrator / remove administrator. These two actions fire the `admin.user.status_changed` and `admin.user.role_changed` hooks.
- Detail page: profile, email list, devices, two-step status, third-party bindings, **permission groups** (checkbox save fires `admin.user.groups_changed`), recent activity.
- The detail page can **reset the password**: enter a new one or leave blank to auto-generate, and optionally tick "send the new password to their email". If the email is marked never-send, or the account has no usable address, it isn't sent and the interface explains why. The reset revokes all of the account's OAuth tokens and other sessions.
- The detail page's **two-step verification** dropdown can pick "Never enable" (`users.two_factor_disabled = 1`). This overrides the site policy — suited to accounts whose email is a placeholder and can't receive codes; the override is lifted when the user changes the policy in their own settings.
- **Delete account** appears only on the detail page and only for normal accounts created within the last 7 days (can't delete yourself, can't delete other admins). Before deleting, the username, email, country, date of birth and gender are written into the activity log (`admin.user_delete`), then the runtime tables without foreign keys are cleared through the account-deletion flow; the `user.deleted` hook fires as usual.
- The CSV export's column names are "ID / operator ID / target ID", and the values are all UNIDs.

## Apps page

Creating an app requires: name, callback URLs (one per line), scopes, and whether PKCE is enforced.

- `client_secret` is **shown only once**; afterwards it can only be reset.
- Resetting the secret invalidates the old one immediately.
- Deleting an app **does not revoke already-issued tokens** (they expire naturally).

## Activity log

Records sign-ins, password changes, admin actions and two-step changes like these. It can be filtered by action, category and time.

**Don't write sensitive values into it**: passwords, tokens, secrets are all off-limits — the log gets exported and backed up. `ActivityLog` carries a field blacklist, and plugins writing log entries should steer clear of those too.

## Settings page

| Section | What can be changed |
| --- | --- |
| Sign-in two-step verification | `off` / `new_device` / `every_login` |
| Cache | `auto` / `redis` / `file` / `db`, plus "flush cache" (only this site's prefix) |
| Site API | master toggle |
| Homepage | mode, title, subtitle, buttons, links |
| Sign-in methods | toggles for the five methods, default sign-in method, two-step verification methods |

Changes take effect immediately (stored in `site_settings`; the next request reads the database).

## Recovery requests

The review page shows the user's submitted information, supporting documents, the comparison result against the database, and the account's currently available factors. On approval a one-time link is issued.

Details in [account recovery](recovery.nomen).

## Blind spots

- **No auto-increment ids in the admin**: use UNIDs when troubleshooting, don't match against ids in the database.
- **Plugin page styling**: use the `a-*` classes, don't roll your own (it fights the admin theme).
- **No mobile adaptation in the admin**: barely usable on a phone; serious operations happen on desktop.
- **Admin languages**: the interface is fixed Chinese (`tIn('zh-hans', ...)`). That's deliberate, not a missing translation.
- **Admin caching**: `/api/admin/*` is not cached; every request is live data.

## Checklist

- [ ] At least two admin accounts (if one is locked out, there's still another)
- [ ] Recovery requests have a clear review flow (who reviews, how fast)
- [ ] The activity log has a retention policy (don't grow forever)
- [ ] Plugin pages render correctly in the admin
