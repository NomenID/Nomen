<h1>Integrating external identity providers</h1>

Besides the built-in GitHub / Google / Microsoft / CaelLabID, you can integrate any standard OAuth2 provider. Configuration is changed in the admin "Sign-in methods" and is not written into code.

## Creating one in the admin area

Admin → "Sign-in methods" → New provider. Fields:

| Field | Description |
| --- | --- |
| slug | Used in URLs, `/auth/<slug>/redirect` |
| Name | Text on the button; write the original English phrase (it goes through `t()`) |
| Type | Currently only `oauth2` |
| Authorization URL | Where the browser is redirected to |
| Token URL | Where tokens are exchanged |
| User info URL | Where the profile is fetched |
| Emails URL | Optional; used when fetching multiple emails |
| scopes | Space-separated, e.g. `read:user user:email` |
| Field mapping | Which key of their JSON is the unique ID / email / display name / avatar |
| Token auth method | `post` (default) or `basic` |

**The callback URL has a fixed in-site format**; it is displayed live on the management page with a copy button:

```
https://your-site/auth/<slug>/callback
```

Enter it in the other app's admin. It must match **byte for byte**, including http/https and the trailing slash.

## Presets

The URLs and field mappings of the four providers are preset in `config/identity-providers.php` and are filled in when you create one in the admin area. Editing this file only affects the initial values **at creation time**; what was already created in the admin area follows the database.

| Preset | Field-mapping notes |
| --- | --- |
| GitHub | `subject_field: id`; the email has to be looked up separately via `emails_url` |
| Google | Provides `email_verified` |
| Microsoft | Uses `sub` as the ID, not `id` |
| CaelLabID | `avatar` is an in-site relative path; a prefix has to be added |

## What field mapping actually means

The JSON they return looks like this (for example):

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

The mapping would be:

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` is the **unique ID** and must be stable. Using the email as the ID is wrong — emails change.
- Leaving `email_verified_field` empty means **trusting the email they return**. If they have a verification flag (e.g. `email_verified: true`), fill it in — otherwise an unverified email can also be auto-merged into an existing account, which is an impersonation hole.
- When a field is a **dotted path**, it is read nested (like `user.email`); see the hints on the management page.

## Only verified emails are merged

When the provider's email is **verified** and matches the verified email of an account on the site, it merges into that account; otherwise a new one is created.

This rule decides whether an email can be used as a cross-site identity:

- Verified → same person, merge.
- Not verified → someone else may have registered it, create a separate account, do not merge.

## Unbinding and conflicts

Users can unbind a third-party identity in "Settings". After unbinding the account stays, it just can no longer sign in through that entry point.

An account can be bound to several providers. If two identities point to the same email but one of them was never verified, each gets its own account — this is expected behavior.

## Pitfalls with custom providers

- **PKCE**: if the provider requires PKCE (`S256`), tick it when creating in the admin area; Nomen generates and verifies the verifier itself.
- **Token auth method**: GitHub uses `post`; some services only accept `Authorization: Basic`. If it is wrong, you get `invalid_client`.
- **Scope separator**: almost all use spaces. A few services want commas; those need a custom implementation.
- **The user info URL needs a token**: Nomen automatically sends `Authorization: Bearer <token>`.
- **The response is not JSON**: some services return a form format or need a specific `Accept` header; those need a separate adapter.

## Troubleshooting

When the sign-in flow gets stuck, first check which domain the browser is stuck on:

| Where it stops | Meaning |
| --- | --- |
| Their domain | Their side of things: the account is not signed in, the app is not authorized, or the callback URL was not registered |
| Your site's `/auth/<slug>/callback` with a 500 | The field mapping or token exchange is wrong; check the error log |
| Back at your site's `/login`, sign-in not successful | The `state` in the callback does not match, or the account-creation logic rejected it (the email was blocked by a policy) |

The log contains the status code and error body they returned; it **never contains tokens**.

## Checklist

- [ ] The callback URL was entered byte for byte in their admin
- [ ] `subject_field` uses a stable field
- [ ] `email_verified_field` was filled in (if they provide it)
- [ ] The scopes request the email (otherwise you will not get it)
- [ ] The provider is enabled in the admin area
- [ ] Signed in once with a new account through them; confirmed both account creation and sign-in work
