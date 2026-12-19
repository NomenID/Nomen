<h1>OpenID Connect</h1>

Nomen provides both OAuth 2.0 and OpenID Connect. Integrators get "who this user is" and nothing about the rest of the site:

- Only need identity and are fine calling `/api/userinfo` yourself: use the OAuth 2.0 authorization code flow.
- Standard OIDC clients: read the discovery document and take identity straight from `id_token`, without another API call.

**No switch needed**: it is always available when PHP has the openssl extension; without openssl only plain OAuth is provided and no `id_token` is issued.

## Create an app first

Create one in the admin "Apps" area, or let developers create their own on the open platform (with `open-platform` installed). Two things to fill in:

| Field | Description |
| --- | --- |
| Callback URL | Where the authorization code goes. **Must match byte-for-byte**; not even one extra slash |
| scope | Tick the scopes that may be requested |

After creation you get `client_id` and `client_secret`. **The secret is shown only once**; if you lose it, it can only be reset. Apps that need PKCE can tick "Force PKCE" on the app (`oauth_clients.pkce_required`).

CaelLabID is one such instance, with its open platform at [https://id.caellab.com/open](https://id.caellab.com/open); other Nomen instances replace the domain in the examples with their own.

## Scopes and risk

The authorization page is laid out by risk tier: low-risk scopes are ticked by default, medium- and high-risk ones are not and the user ticks them; when medium or high risk is ticked, a confirmation pops up again before submitting.

| scope | Risk | What it grants |
| --- | --- | --- |
| `openid` | Low | Always granted, only `sub` |
| `profile` | Low | Username, display name, avatar |
| `email` | Medium | The verified email |
| `gender` | Medium | Gender |
| `birthdate` | Medium | Date of birth, `YYYY-MM-DD` |
| `country` | Medium | Country / Region (`ISO 3166-1 alpha-2`) |
| `bot.keys` | High | Issues Bot keys on the user's behalf; the keys can write on behalf of the user |

Tiers are configured in `scope_risks` in `config/app.php` and only accept `low` / `medium` / `high`; scopes added by plugins count as `high` when they declare no risk. If the scope list in the discovery document does not follow after a change, something was missed here.

On sites with `quick-central-login` installed, first-party apps skip the confirmation entirely — that is by design ("this app belongs to this site"); the only user-facing hint left is `spicallogin` in the callback.

## Endpoints

| Path | Purpose |
| --- | --- |
| `/.well-known/openid-configuration` | Discovery document: endpoints, scopes, signing algorithms; standard clients usually only read this one |
| `/oidc/jwks.json` | Signing public keys for id\_token (RS256), with `kid` |
| `/oauth/authorize` | The authorization page (shared by OAuth and OIDC) |
| `/oauth/token` | Exchanging authorization codes for tokens, refreshing tokens |
| `/api/userinfo` | Reading user info (Bearer) |
| `/api/token-info` | Verifying whether a token is valid |
| `/oauth/revoke` | Revoking a token |

The discovery document's `issuer` comes from `base_url`; integrators validate `iss` against it.

**nginx must let `/.well-known/` through**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

When it is missing, the symptom is "the discovery document 404s while everything else works" — easily mistaken for OIDC not being implemented.

## Authorization code flow

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

After the user confirms, it redirects back:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state` must be validated**, otherwise it is CSRF.
- **`spicallogin` is only a "quick sign-in" marker**; do not compare its value (it differs between sites), treat it as a hint when you see it.
- `code` is valid for **10 minutes** and is invalidated immediately after one use.

Exchanging for a token:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

You can also put `client_id` / `client_secret` in the form; both are supported. Response:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## Tokens

| Type | Validity |
| --- | --- |
| Authorization code | 10 minutes |
| access\_token | 1 hour |
| refresh\_token | 180 days; **one refresh instantly invalidates the old one** |

Tokens are stored only as hashes; after they are issued, even the site itself cannot retrieve the plaintext. Revocation uses `POST /oauth/revoke` (`token` + optional `token_type_hint=access_token|refresh_token`) and always returns 200. Client authentication: `client_id` + `client_secret` (confidential clients) or `client_id` only (public clients), or Basic.

On refresh, the new refresh\_token's validity is counted as 180 days again.

## id\_token

`id_token` is an RS256-signed JWT whose `kid` matches the JWKS.

| claim | When present | Description |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | Always | `aud` is the client\_id; `exp` follows `access_token_ttl` |
| `nonce` | When the authorization request carried a `nonce` | Written back as-is; the client compares it itself |
| `preferred_username` / `name` / `picture` | When the scope includes `profile` | `picture` is an absolute URL |
| `email` / `email_verified` | When the scope includes `email` |  |
| `gender` | When the scope includes `gender` | Values are decided by `config/genders.php` |
| `birthdate` | When the scope includes `birthdate` | `YYYY-MM-DD`; the claim is omitted when not filled in |
| `country` | When the scope includes `country` | `ISO 3166-1 alpha-2` |

**`sub` is application-scoped**: the same person gets different `sub` values in different apps, and it matches the value returned by `/api/userinfo`. Linking across apps requires other means.

Refreshing a token also reissues `id_token`, but `nonce` is not written back (the spec only requires it at the authorization code step).

## Signing keys

Generated on first use as RSA 2048 and stored in `data/oidc-key.json` (0600, not in the repo, not in the release package).

- **Deleting this file is equivalent to rotating the key**: integrators that cached the JWKS must fetch it again, and every id\_token already issued fails validation.
- Sharing the key across machines requires sharing `data/`.
- Without openssl, `jwks.json` returns an empty list and `/oauth/token` issues no `id_token`; everything else proceeds normally.

## Validating id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**Do not just read the payload without verifying the signature**: `id_token` is a JWT whose payload is base64 — anyone can modify it.

## User info

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

Fields are granted by scope: `openid` grants `sub`; `profile` grants `username` / `display_name` / `avatar`; `email` grants `email` / `email_verified`; `gender` grants `gender`; `birthdate` grants `birthdate` (`YYYY-MM-DD`). When the last two are not filled in, `null` is returned so integrators can clear old values accordingly. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` may be a site-relative path**; prefix the site address before using it.
- **`sub` is application-scoped**; do not use it to identify the same person across apps.

|  | id\_token | userinfo |
| --- | --- | --- |
| Form | One-off signed token | Requires a Bearer call every time |
| `picture` | Absolute URL | `avatar` is a site-relative path |
| claim customization | `oidc.claims` hook | `userinfo.claims` hook |

The two hooks do not interact: `oidc.claims` only affects id\_token.

## Rate limits

| Endpoint | Limit (per requesting IP) |
| --- | --- |
| `/oauth/token` | 30 per minute |
| `/api/userinfo` | 60 per minute |
| `/api/token-info` | 30 per minute |

Over the limit returns 429 with a `Retry-After` response header. **For server-to-server calls, do not exchange a token per user**; cache the access\_token until it expires.

## Errors

Uniform format:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Common causes |
| --- | --- |
| `invalid_client` | client\_id / secret wrong, or the wrong authentication method |
| `invalid_grant` | Code expired, already used, or redirect\_uri mismatch |
| `invalid_request` | Missing parameters or wrong `response_type` |
| `invalid_scope` | Requested a scope that was not ticked |
| `rate_limited` | Rate limit triggered |

`redirect_uri` mismatches are the most common kind. When debugging, print both addresses and compare them character by character, watching trailing slashes, http/https and port numbers.

## Testing

You can verify most of it without a real account:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

If the structure is right and `kid` matches the public key, the signing chain works. Actually running a sign-in still requires the user to approve the authorization (possibly plus two-step verification).

## Pitfalls

- **The reverse proxy only lets `/oauth/*` through**: the discovery document 404s.
- **Cloudflare cached `/.well-known/*`**: after key rotation, integrators still get the old one. Give this path a short cache.
- **`iss` and `base_url` disagree**: the domain changed but `base_url` did not, so every integrator's `iss` validation fails.
- **Private key file permissions**: `data/oidc-key.json` must be 0600 and owned by `www`.
- **An extra slash in `redirect_uri`**: exchanging the authorization code for a token immediately fails with `invalid_grant`.

## Checklist

- [ ] The discovery document returns 200 and `issuer` is the correct address
- [ ] `jwks.json` has a `kid`
- [ ] nginx lets `/.well-known/` through
- [ ] `data/oidc-key.json` is in the backups
- [ ] `state` is validated
- [ ] The signature is verified and `iss` / `aud` / `exp` / `nonce` are validated
- [ ] `sub` is used as the user primary key, not the email
- [ ] `refresh_token` is stored and "old invalidated" is handled
- [ ] Tokens are cached until expiry, not exchanged on every request
