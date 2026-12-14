<h1>Security policy</h1>

This page covers "which factory defaults are security-related and should not be touched". Deployment-level concerns (nginx, permissions, backups) live in [Reverse proxy](integrate/reverse-proxy.nomen) and [Backup and restore](integrate/backup-restore.nomen).

## Password hashing

The algorithm and parameters are in `config/passwords.php`, defaulting to `auto`: if the host has Argon2id and `memory_limit` can fit it (PHP needs 64 MiB by default), Argon2id is used; otherwise it falls back to bcrypt automatically.

- Low-memory hosts need not switch straight to bcrypt: lowering Argon2id to OWASP's minimum parameters, `'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1`, is cheaper. Note this only affects new hashes; existing Argon2id hashes still allocate memory according to their own `memory_cost` when verified.
- PHP built entirely without Argon2 falls back to bcrypt, with a `[SECURITY] 密码哈希配置已降级` line in the log; site health marks it as `recommended`.
- The bcrypt path applies the pepper through an HMAC-SHA-384 pre-hash, avoiding bcrypt's 72-byte truncation.
- Changing the algorithm / parameters**does not lock old users out**: verification follows the algorithm of the hash stored in the database.
- Old hashes are automatically rewritten on successful sign-in (`upgrade => 'on_login'`); legacy hashes without a pepper follow the same path. Setting it to `off` just waits for users to change their passwords themselves.
- **Do not call `password_hash` directly in controllers**; go through `Nomen\Src\Password` uniformly, otherwise some hashes get missed when the algorithm changes.

## Pepper

The pepper is appended after the plaintext (Argon2id) or used as the HMAC key (bcrypt); it is never stored in the database.

- It lives in `APP_PEPPER` in `.env` (or `pepper` in `installed.php`).
- **Never change it once users exist**: changing it fails every password check and cannot be rolled back.
- When unset, startup writes `[SECURITY] APP_PEPPER 未配置` to the log.

## CSRF

Every POST form carries a token, output by `Csrf::field()` and checked by `Csrf::verify()`.

- A plugin's own POST handlers must call `Csrf::verify()` themselves; the routing layer does not.
- The site API's write modules must validate too (the core only enforces read permissions).
- When admin forms use `data-admin-ajax`, the outer layer takes over the token, but**the form still needs `Csrf::field()`**.

## Sign-in protection

| Setting | Default | Purpose |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Captcha required once a single IP's sign-in attempts per minute exceed this value |
| `login_ip_hard_limit` | 20 | Hard limit per IP per minute; above it, requests are rejected outright |
| `login_failed_method_ttl` | 900 | How long the "that method just failed" reminder is kept |
| `two_factor_pending_ttl` | 600 | Validity of the pending two-step verification session |

Rate limiting is per**IP**. With a CDN in front, the real IP must be passed through, otherwise an entire office shares one rate-limit bucket.

## API rate limits

| Endpoint | Limit |
| --- | --- |
| `POST /oauth/token` | 30 per minute per IP |
| `GET /api/userinfo` | 60 per minute per IP |
| `GET /api/token-info` | 30 per minute per IP |
| `GET /api/version` | 60 per minute per IP |
| `GET /auth/<slug>/redirect` | 120 per minute per IP |

Over the limit returns 429 with `Retry-After`.

## Sessions

| Item | Value |
| --- | --- |
| Signed-out visitors | `session_lifetime` (2 hours) |
| Sliding validity after sign-in | `login_ttl` (30 days, renewed on each visit) |
| Hard cap after sign-in | `login_max_ttl` (90 days, counted from the moment of sign-in) |
| Public devices | Browser session cookie, invalid when the browser closes |

PHP's `gc_maxlifetime` is raised to 90 days (PHP can only set it globally), so server-side data for anonymous sessions is also kept for 90 days.

## Tokens

- Access / refresh tokens are**stored only as hashes**; the plaintext is returned only at the single moment of issuance.
- Authorization codes 10 minutes, access 1 hour, refresh 180 days.
- One refresh instantly invalidates the old token (rotation).
- `sub` is generated per application; accounts cannot be cross-linked between applications.

## Response headers

Set globally in `public/index.php`:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS is added uniformly by nginx and not repeated in code. **Do not tighten CSP to forbid inline scripts** — the layout has inline scripts that prevent flashing, and blocking them causes a white screen.

## Uploads

- Avatars: 135×135, 2MB cap, landing in `public/assets/avatars/`.
- Supporting documents land in `public/assets/recovery/`, 1MB each, up to 5.
- Plugin static assets only serve whitelisted types (css/js/images/fonts/json) and paths cannot escape `assets/`.
- **Upload directories must not execute PHP**: `.php` under `public/assets/*` should be refused execution by nginx.

## Debug switch

`APP_DEBUG` in `.env`: when on, 500 pages include the exception type, file line and stack trace.

**Keep it off in production. Always.** Check before delivery:

```bash
grep -i '^APP_DEBUG' .env
```

## Plugins and skins

Plugins run with full-privilege PHP, and skin templates are `require`d directly. **Installing a third-party extension is handing it the site's code-level privileges**, only install ones you trust. The core's invariants (password, two-step verification, recovery review)**are not exposed as hooks that can change the outcome**.

## Password policy

There is no enforced complexity rule (length, character classes) — such rules give little real benefit and breed `Password1!`. What actually matters:

- Argon2id (bcrypt when the host does not support it) + a pepper;
- Sign-in rate limiting + captcha;
- Optional two-step verification;
- The account recovery flow requires manual review.

To add your own rules, add validation in `handleRegister`; hashing goes through `Nomen\Src\Password` uniformly, do not call `password_hash` directly in controllers.

## Self-check list

- [ ] `APP_PEPPER` is random, backed up and never changed
- [ ] `APP_DEBUG` is off in production
- [ ] The CDN passes through the real IP (so rate limiting means something)
- [ ] Upload directories do not execute PHP
- [ ] Only trusted plugins / skins are installed
- [ ] Two-step verification is enabled as needed and SMTP works
- [ ] Backup files are not in the web root
