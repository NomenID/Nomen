<h1>Open Platform: developer portal</h1>

Gives third-party apps a self-service entry: register as a developer, create OAuth apps, view your own apps, and edit callback URLs and scopes. Without this plugin, admins can still create apps in the "Apps" page of the backend — the core's `OAuthClients` doesn't depend on the plugin.

## Installing

It ships with the package and is enabled by default. If you don't want it, remove it from `enabled`; `/open` disappears immediately and existing apps can still authorize.

## Configuration

`config/plugins/open-platform.json`:

```json
{
    "base_path": "/open"
}
```

The Mount points page in the backend can change it.

## Routes it opens

| Route | Who | What it does |
| --- | --- | --- |
| `GET /open` | Public | The portal homepage, explaining what you can do |
| `GET /open/dashboard` | Signed in | My apps list |
| `GET /open/settings` | Signed in | Developer profile |
| `POST /open/register` | Signed in | Register as a developer |
| `POST /open/profile` | Signed in | Edit the developer profile |
| `GET/POST /open/apps/create` | Signed in | Create an app |
| `GET /open/apps/{clientId}` | Signed in | App details |
| `POST /open/apps/{clientId}/update` | Signed in | Edit the callback URL, scope and name |
| `POST /open/apps/{clientId}/reset-secret` | Signed in | Reset the secret (the old one stops working immediately) |
| `POST /open/apps/{clientId}/delete` | Signed in | Delete the app |

The backend also has a "Developers" page (`/admin/developers`) where admins can see all developers and enable or disable any account.

## Data

| Table | What it stores |
| --- | --- |
| `developers` | Developer profiles: owning account, name, icon, API token hash, status |
| `oauth_clients` | The apps themselves (a core table); `developer_id` points back to the developer |

Developers can only see apps whose `developer_id` is their own. **That ownership check lives in the plugin**; the core doesn't care.

## Division of labor with the core

| Task | Who does it |
| --- | --- |
| Create / edit / delete apps | The plugin (the backend can too) |
| Consent page, code issuance, token exchange | Core `OAuthController` |
| The user's authorization records | Core `user_authorizations` |
| The "Developer" column in the app list | The plugin fills it in via the `admin.apps.list` hook |

So after disabling the plugin the apps remain and can still authorize; developers just lose the management UI.

## Pitfalls

- **The secret is shown only once**. After a reset the old secret stops working immediately and integrators get disconnected — warn users before resetting.
- **The callback URL must match byte for byte**. After editing it in the portal, tell integrators to update in sync, or you get `invalid_grant`.
- **Developers are not admins**. Developers can create apps but can't enter the backend; admins can change any app's configuration.
- **Deleting an app doesn't revoke issued tokens**. Even after the app is deleted, access tokens users already received keep working until they expire.

## Checklist

- [ ] `base_path` doesn't conflict with other routes
- [ ] The portal homepage opens
- [ ] A normal account completes "register as a developer → create an app → get the secret"
- [ ] A new app's consent page confirms properly
