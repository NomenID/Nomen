<h1>Bot keys</h1>

Restricted keys for scripts, CI jobs, or AI tools. Keys are only issued on this site; when a resource site receives a key, it verifies it back here. This site doesn't execute the actual operations on the resource site's behalf.

This is an optional feature, off by default. To enable it: add `'botkeys' => true` to `features` in `config/installed.php`, or set `FEATURE_BOTKEYS=1`. New installs can tick it in the "Extensions" step of the installer.

## Keys

- Format: `clbk_` plus a 43-character random string; shown only once at creation, and only the SHA-256 hash is stored in the database.
- Each key belongs to one user and can cover several platforms at once (this site / ecosystem sites); each platform carries its own set of scopes and an optional resource allowlist.
- The validity is fixed at issuance and can only be viewed afterwards: by days (default 30, options 1 / 7 / 30 / 90), by a specific end date, or without expiry (that option disappears when the site config `ttl.allow_never` is off). The default cap is 90 days; `ttl.max_days` can be raised up to 365.
- Expired keys are revoked automatically: the scheduler marks keys past their expiry as `expired` every hour; the verify endpoint already rejects expired keys, so this step only keeps the list status accurate.
- After issuance you can change the name, platforms, permissions, resource allowlist, and the "Full access" switch; already revoked or expired keys can only have their name changed.
- Full access is a per-key switch: once on, write operations within the key's scope execute directly without per-operation approval (destructive actions too). Both at issuance and at edit you must read through a 5-second risk warning; the countdown only lives in the frontend.
- Revocation takes effect immediately. After revocation or expiry you can "Delete" it on the page — that removes the key's row; activity-log and approval records stay.
- Entry point: **Settings → Bot keys** (`/settings/bot`). `/bot` redirects to the new address; the approval page still lives at `/bot/approvals/{uid}`.

The web pages for issuing and managing keys require `features.botkeys` to be on; for an OAuth app to issue keys to users, `bot.keys` must be registered in the app's client scopes and mapped to the matching audience in `clients` in `config/botkeys.php` (plugins can also register through the `bot.clients` hook — see "Extension points" below). Keys issued by an app can only stay on that app's own platform, and users can't move them to another platform on the page either.

`bot.keys` is listed as **high risk** on the authorization page: unchecked by default, and checking it requires one more confirmation before submitting. The risk tiers are in [OpenID Connect](oidc.nomen), under "Scopes and risk". On sites with the quick-login plugin, first-party apps skip the whole confirmation page, so users never see this notice.

## How users use it

Open **Settings → Bot keys**, enter a name, tick the platforms, pick permissions per platform by "resource → level" (none / read / write, write includes read), tick the site allowlist if needed, then choose the validity. To have this key's write operations skip approval, turn on "Allow full access" and confirm after reading the 5-second warning. The key is shown only once.

Below each platform's permission table there's a fixed row, "Content created by this BotKey", always checked and un-uncheckable. It only widens the resources this key can reach, without granting extra permissions: with read-only selected, even your own creations are read-only; with write permission, your own creations aren't restricted by the site allowlist.

The list shows each key's status (active / expired / revoked), platforms, a permission summary, creation time, expiry time, and last use time. Active keys can be edited or revoked; expired and revoked ones can be deleted.

By default, a bot's write calls are not executed directly: it receives `202` and an approval address, the user reviews the summary at `/bot/approvals/{uid}` and approves, then the server executes the stored input and the bot polls for the result. With full access on the key, this step is skipped.

Approvals require the person to confirm who they are: with 2FA enabled, they must have verified within the last 10 minutes; without it, they must have signed in again within the last 10 minutes.

## This site's example scopes

The core only ships one set of "this-site operations" — no third-party site business:

| Scope | Resource group | Level | What it can do |
| --- | --- | --- | --- |
| `site.authorizations.read` | Authorized apps | Read | List the apps the current user has authorized |
| `site.authorizations.revoke` | Authorized apps | Write | Revoke an app's authorization and tokens |
| `site.apps.read` | Developer apps | Read | List the open-platform apps you own |
| `site.apps.write` | Developer apps | Write | Create / modify / delete open-platform apps you own |

Every write goes through approval: the bot calls `POST /bot-api/v1/actions`, gets `202` and an approval address; after the user approves, the server executes the stored input and the bot polls `GET /bot-api/v1/operations/{uid}`.

Open-platform apps created through a key record the key's uid in `oauth_clients.created_by_bot_key`; in the `apps.list` response, `owned_by_key` marks which apps this key created itself.

## Extension points

The core leaves hooks for all four concerns — platforms, permissions, resources, approvals — so plugins never touch core code:

| Hook | Type | Purpose |
| --- | --- | --- |
| `bot.scopes` | filter | Add audiences / scopes for ecosystem platforms, or change label / risk / group |
| `bot.clients` | filter | Add "OAuth client → issueable platform" mappings without touching site config |
| `bot.resources` | filter | Take over a platform's resource list; only a `null` return falls through to the provider in the config |
| `bot.resource.allowed` | filter | Validate resource types other than `sites` (projects / repositories / channels) |
| `bot.key.create` | filter | Inspect / modify the `plan` before creation (name, platforms, validity, `full_access`), or throw to refuse |
| `bot.action` | filter | Register, replace, or remove this site's actions |
| `bot.action.approval` | filter | Decide whether an action needs approval this time |
| `bot.approval.ttl` | filter | Adjust the approval validity (60–3600 seconds) |
| `bot.verify` | filter | Change the verdict before the verify response goes back to the resource site |

A few conventions:

- **Resource lists**: `bot.resources` starts as `null`. A plugin returning an array takes over (an empty array means the platform has no selectable resources and the provider won't be asked); only a `null` return falls through to `provider` in `config/botkeys.php`. A plugin's new platform just needs `resources.label` in `bot.scopes` for the issuance page to render that block.
- **Non-sites resources**: `bot.resource.allowed` receives the core-computed boolean and can allow or deny. The resource site still only passes one `resource` string when calling `/bot-api/verify`; how it's interpreted is agreed between the plugin and the resource site.
- **Pre-creation checks**: the `plan` returned by `bot.key.create` is re-validated by the core — a plugin can't use it to add nonexistent scopes, attach other platforms to a client, or stretch the validity past the site's cap.
- **Approval policy**: the 6th argument of `BotActions::register()` can be `'always'` / `'never'` / a callback. The default follows risk (reads execute directly; writes and destructive actions need approval). `bot.action.approval` is the last gate — a `false` return lets even destructive actions execute directly, so think before hooking it.
- **Full access**: with `full_access` on the key, the default approval is skipped entirely (destructive included); a plugin can still return `true` from `bot.action.approval` to send an action back through approval. This switch doesn't widen the key's scopes — it just stops asking a human each time.
- **Event retention**: the scheduler prunes `bot_events` hourly according to `events.retention_days` (90 days by default; `0` means never prune).

## Configuration for resource sites

A site-private file, `config/botkeys.php` (not overwritten by upgrades):

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- The keys of `scopes` are the scopes the resource site understands; the resource site keeps a matching catalog, and both sides defer to this site's `/bot-api/scopes?audience=...` response.
- `group` / `level` are optional: when set, they merge into one row of the permission table, with `level` being `read` or `write`; when unset, each scope gets its own row, the old layout. `own` is added automatically by the core — no need to declare it here.
- `resources` is only written for audiences that need "per-site selection". `provider` is the resource site's read-only list endpoint; requests carry `X-Bot-Key` (whose value comes from the environment variable `provider_key_env` points to).
- `clients` decides which OAuth app may issue keys for which audience; unregistered clients never get `bot.keys`.

## Verify endpoint

The resource site authenticates with its own OAuth `client_id` / `client_secret` over Basic auth:

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

Response:

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` and `key.resources` only contain the caller's platform; `key.uid` is how the resource site records "which key built this", and `can_manage_own` is simply whether `own` is in the list. An invalid / expired / revoked key returns `200` + `{"active": false}`; wrong client credentials return `401`. Both `sub` and `id` are app-scoped subjects generated per calling client, consistent with `/api/userinfo`.

## Resource site integration checklist

1. In the Nomen / ID admin, add `bot.keys` to the resource site's OAuth client.
1. Define the scope catalog under `audiences` in `config/botkeys.php`, and map the client to an audience in `clients`.
1. The resource site stores `client_id` / `client_secret` only in its server-side configuration.
1. Call `/bot-api/verify` first on every request, with both scope and resource.
1. Map `user.sub` to the resource site's local account; if there's no local account, ask the user to sign in once.
1. Store `key.uid` as the creator when creating resources; when deciding whether it can be modified / deleted, check "was it built by this key" alongside `scope_ok`.
1. Queue write operations, return `202` + the approval address; re-validate the key and the payload hash before executing.
1. The approval page shows the operation summary, source IP, and key prefix; require a recent sign-in before approving.
1. Log events, but never log the raw key.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| `active:false` | The key is expired or revoked, or this platform isn't on the key |
| `scope_ok:false` | The requested scope isn't in the key's permissions for that platform |
| `resource_ok:false` | The resource isn't in the allowlist ticked at issuance, nor created by this key |
| 401 | The resource site's `client_id` / `client_secret` are wrong |
| 503 | The resource site can't reach the verify endpoint, or its own config isn't filled in |
| User mismatch | The user never signed in on the resource site, or the `sub` mapping is missing |
| Wrong status in the list | The scheduler isn't running: crontab should call `php bin/nomen schedule run` every minute |

## Plugin hooks

- `bot.scopes`: add or modify audiences / scopes.
- `bot.clients`: add OAuth client → platform mappings.
- `bot.resources`: take over the issuance page's resource list; a `null` return falls through to the provider.
- `bot.resource.allowed`: validate resource types other than `sites`.
- `bot.key.create`: validate / tighten before creation; may throw to refuse.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: after issuance, edit, revocation, or deletion.
- `bot.verify`: may change the verdict before the verify response is returned.
- `bot.action`: register or replace this site's actions.
- `bot.action.approval`: decide whether this action needs approval.
- `bot.approval.ttl`: adjust the approval validity.
- `bot.approval.decide`: after the user approves or rejects.
- `bot.event`: after an event is written.

## Security boundaries

- The raw key appears exactly once; it's never logged in logs or activity records.
- A BotKey is not an OAuth token; `/api/userinfo`, password changes, 2FA, and admin endpoints don't accept it.
- Platforms, permissions, and the resource allowlist can be tightened after issuance; the validity can't be extended — issue a new key.
- All write operations require approval, and an approval is bound to the SHA-256 hash of the input; swapping the content after approval does nothing.
- Give each AI tool its own key, issued with the smallest scope and shortest validity, and revoke it when done.
