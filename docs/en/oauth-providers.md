<h1>Third-party sign-in</h1>

Users can sign in with GitHub, Google, Microsoft, CaelLabID or any provider that is compatible with OAuth2 / OIDC. Providers live in the `identity_providers` database table; `config/identity-providers.php` only holds the presets used when creating new ones.

## Creating one

Admin → "Sign-in methods" → add:

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

See [Integrating an external identity provider](integrate/oauth-provider.nomen) for what the fields mean.

**The callback address is fixed**: `https://你的站点/auth/<slug>/callback`, shown live in the admin form with a copy button. It must match byte-for-byte when entered into the provider's admin panel.

## Protocol details

- Authorization code flow, `state` against CSRF, **PKCE S256** (enabled when the provider supports it).
- Per-request-IP rate limit: `/auth/<slug>/redirect` 120 times per minute.
- `type` is `oauth2` or `oidc`; `oidc` uses the discovery document to fetch endpoints (when the provider has one).
- `token_auth` is `post` or `basic`, deciding where the credentials go when exchanging the token.

## Account linking rules

| Case | Behavior |
| --- | --- |
| The provider returns a**verified** email and a site account already uses that email | Links to that account automatically |
| Email not verified / no email given | Creates a new account (a username conflict automatically gets a suffix) |
| The same external account signs in again | Uses the existing link |

**Leaving `email_verified_field` empty means you trust the email the provider returns**. This is a security trade-off: when empty, an unverified email can also be merged into an existing account, which can be impersonated. If the provider provides a verification flag, fill it in.

## Presets

| ID | Type | Default scope | Notes |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | The email in the user info may be empty; `/user/emails` is queried as a fallback |
| `google` | oidc | `openid profile email` | Checks `email_verified` |
| `microsoft` | oidc | `openid profile email` | Uses `sub` as the ID, not `id` |
| `caellabid` | oidc | `openid profile` | `avatar` is a site-relative path; the email scope is not enabled by default |

## Relationship to the sign-in methods master switch

- The "Third-party sign-in" toggle on the admin "Sign-in methods" page is the**master switch**; turning it off makes all `/auth/*` return 404.
- "Enable" on an individual provider only controls whether the button is shown and whether authorization can be started.
- When the master switch is off, availability checks do not count third-party sign-in as an available method.

## Troubleshooting

| Symptom | Cause |
| --- | --- |
| 400 `invalid_client` | client\_id / secret wrong, or `token_auth` filled in incorrectly |
| Callback page 500 | Wrong field mapping or token exchange failure; check the logs |
| Not merged into the existing account after sign-in | The provider email is not verified |
| Button not shown | The provider is not enabled, or the master switch is off |
| Keeps bouncing back to the sign-in page | `state` mismatch (cookies cleared? cross-domain?) |

## Checklist

- [ ] Enter the callback address byte-for-byte into the provider's admin panel
- [ ] `subject_field` is a stable field
- [ ] `email_verified_field` is filled in (when the provider offers it)
- [ ] The email scope is requested
- [ ] Complete one full sign-in with a fresh account
