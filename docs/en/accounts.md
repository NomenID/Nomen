<h1>Accounts and sign-in</h1>

Everything an account touches from registration to deletion: all the entry points and data structures involved. What operators need to know is all here.

## Registration flow

```
Form → pending_registrations → activation email sent → link clicked → users row created → automatic sign-in
```

- The form first passes the email policy (`config/email-policy.php`); reserved domains and reserved TLDs are rejected outright.
- The age of consent is decided by `config/consent-age.php`; accounts below the threshold need a guardian.
- An account stays in `pending_registrations` for at most the table's expiry time; expired rows are cleaned up automatically.
- **The activation link contains a one-time token**; the account is only created once it verifies.

The activation page is `/activate`; resending is `POST /activate/send`.

## Sign-in methods

Five core methods; the "Sign-in methods" page in the admin can toggle each on and off. They live in `site_settings` as `login.method_*`:

| Method | Entry | Dependency |
| --- | --- | --- |
| Password | `POST /login` | none |
| Email code | `POST /login/send-code` → `/login/code` | SMTP + a verified email |
| Temporary key | `GET /fast-pass`, `POST /login/temp-key` | the user generates it on their own settings page first |
| Biometrics | `/biometric/auth/options` → `verify` | the browser supports WebAuthn and the user has registered a credential |
| Third party | `/auth/<slug>/redirect` | a provider set up in the admin |

Plugins can also register new sign-in methods (the `login.methods` hook — for example, api-code's send-code sign-in). Plugin methods appear under "More sign-in options" on the sign-in page and, like the core methods, can be set as the default; a plugin that hasn't configured its entry point won't register, so no dead option is left behind.

**Default sign-in method**: the "Sign-in methods" page in the admin can specify one (`login.default` in `site_settings`), and the sign-in page recommends it first. When the value becomes invalid (method disabled, provider stopped, plugin disabled) it falls back automatically to "enabled core methods → plugin methods".

**Keep at least one usable method**: if everything is switched off, saving returns 422. Third-party sign-in counts as "usable" only if at least one enabled provider exists.

Disabled methods: not shown on the page, rejected outright by the endpoints, no workarounds.

## Sessions

| Scenario | Validity |
| --- | --- |
| Signed-out visitor | 2 hours (`session_lifetime`) |
| Normal sign-in | 30 days, sliding; extended on each visit (`login_ttl`) |
| From the sign-in | at most 90 days (`login_max_ttl`) |
| "This is a public device" checked | browser-session cookie, gone when the browser closes |

**There is no "Remember me" option** (since 1.4.1). Long-lived sessions are the default; only public devices are downgraded — so every sign-in method behaves the same.

`last_login_at` is written only by the successful sign-in entry point (`AuthController::touchLogin()`); "Never signed in" in the admin simply means it was never written.

## Settings pages

`/settings` redirects to `/settings/profile`. Four subpages in total, reachable after sign-in:

| Subpage | What it holds |
| --- | --- |
| `/settings/profile` | profile, avatar, account info, family |
| `/settings/security` | email, password, verification-code reset, two-step verification, TOTP, recovery codes, biometrics |
| `/settings/access` | third-party sign-in bindings, active devices, temporary keys, all devices |
| `/settings/prefs` | language, appearance, notifications |

Legacy `/settings#sec-xxx` links map to the matching subpage's anchor; OAuth binding returns to `/settings/access#sec-identities`.

The endpoints are still the same ones, grouped by function:

| Function | Endpoint |
| --- | --- |
| Profile (display name, bio) | `POST /settings/profile` |
| Avatar | `POST /settings/avatar` |
| Password | `POST /settings/password` (a verification code may be sent instead of the old password) |
| Email management | `/settings/emails/{add,primary,remove,resend,verify}` |
| Devices | `POST /settings/devices/revoke`, `revoke-all` |
| Biometrics | `/settings/biometrics`, `/delete` |
| Temporary keys | `/settings/temp-keys`, `/generate`, `/delete` |
| Two-step verification | `/settings/two-factor/policy`, `/2fa/*` |
| Notification toggles | `POST /settings/notifications` |
| Language | `POST /settings/locale` |
| Skin | `POST /settings/skin` |
| Third-party bindings | `POST /settings/identities/unlink` |

## Multiple emails

An account can hold several email addresses, one of them primary:

- The primary email decides the default address for sign-in and notifications.
- `users.email` is the **legacy field**; the real data lives in `user_emails`.
- Changing the primary email requires verifying the new address; the switch happens only after verification.
- Changing an email happens in two steps: `pending_email` holds the new address, and it is written into `user_emails` once verified.

**Judging "has a verified email" must look at both**: `users.email_verified` only covers the primary email — a child account may have none at all.

## Devices

Signed-in devices are recorded in `user_devices`: `device_id`, name, IP, UA, first/last seen times, and whether it is trusted.

- Users can revoke a single device or all of them from the settings page.
- A non-empty `trusted_at` means the device was trusted — when the two-step verification policy is `new_device`, trusted devices are not asked for a second factor.

## Deleting an account

`POST /activate/delete-account`: deletes the account and clears sessions. **Related data is handled per table**:

- Emails, devices, two-step verification, recovery codes, temporary keys: deleted together.
- Activity log, notifications: kept (needed for auditing), but no longer tied to a specific person.
- Third-party bindings: deleted.
- The plugin's own tables: handled by the plugin (the core doesn't know about them).

Sites that want a full wipe also need to clear `user_id` references in plugin tables after deleting.

## Troubleshooting

| Symptom | Cause |
| --- | --- |
| Bounced straight to `/activate` after signing in | no verified email at all |
| Password correct but sign-in fails | the pepper changed (the database and `installed.php` don't match) |
| No verification code received | SMTP not configured, or the email was blocked by the policy |
| The same browser appears several times in the device list | `device_id` lives in a cookie; clearing cookies makes it a new device |
| Admin shows "Never signed in" | the account never went through `touchLogin()` (the paths that sign in right after registration and via the activation link do write it) |

## Checklist

- [ ] At least one sign-in method enabled
- [ ] SMTP works (email codes and activation both rely on it)
- [ ] Accounts without a verified email are blocked at the activation page (not directly usable)
- [ ] Public-device sessions don't linger
- [ ] The deletion flow clears two-step verification and recovery codes
