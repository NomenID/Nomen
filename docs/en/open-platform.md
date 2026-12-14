<h1>Open Platform</h1>

A self-service entry for third-party apps: developers register, create OAuth apps, and change callback URLs and scopes. **Apps can also be created in the admin without it**; the core's `OAuthClients` does not depend on the plugin.

## Where it lives

`config/plugins/open-platform.json`:

```json
{"base_path": "/open"}
```

The admin "Mount points" page can change it. The default address is `/open`.

## What developers can do

| Path | What it does |
| --- | --- |
| `/open` | Portal home page |
| `/open/dashboard` | My apps |
| `/open/apps/create` | Create an app |
| `/open/apps/{clientId}` | Details, changing configuration, resetting the secret, deleting |
| `/open/settings` | Developer profile |

Administrators see all apps on the admin "Apps" page and can enable or disable developer accounts on the "Developers" page.

## After disabling

The apps stay and can still authorize; only the developer loses the management interface. The core's authorization and token flows are entirely unaffected.

## Details

Tables, route list and pitfalls: see [Official plugin / Open Platform](plugins/open-platform.nomen). How integrators use these apps to get identity: see [OpenID Connect](oidc.nomen).
