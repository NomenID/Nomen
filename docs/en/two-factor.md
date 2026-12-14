<h1>Two-step verification</h1>

Two levels: the site policy (admin) and the user policy (settings page).**Both apply, and the stricter one wins**.

## Site policy

Admin → "Settings" → "Two-step verification at sign-in", stored in `security.login_2fa` in `site_settings`:

| Value | Behavior |
| --- | --- |
| `off` (default) | No second factor step |
| `new_device` | A second factor is required only when the current device is not a trusted device |
| `every_login` | Required on every sign-in |

**Check before turning it on**: the site has SMTP configured, users already have TOTP set up, or have bound third-party accounts. Otherwise users may have no usable second factor at all — in that case the system lets them through (see "Degradation" below), which makes it pointless.

## User policy

The settings page offers "New devices only" or "Verify every sign-in" (`POST /settings/two-factor/policy`).

Choosing "Verify every sign-in" requires the account to have at least one usable second factor; otherwise the**backend refuses to save** — so you cannot lock yourself out.

When the site policy is `off`, the user policy does not take effect.

## Second factors

Admin → "Sign-in methods" → "Two-step verification methods" can disable a category site-wide; everything is on by default. A factor only appears when the account actually has it. Recovery codes are unaffected by the switches and always remain the fallback.

A type already used as the first factor does not appear again (signing in with a password never asks for a password in the second step; signing in with GitHub never offers GitHub again).

| Factor | Condition | Where it lives |
| --- | --- | --- |
| Email code | SMTP available + the account has a verified email | None (temporary codes go through the session) |
| Authenticator app (TOTP) | Enabled by the user in the settings page | `user_totp_secrets` |
| Recovery codes | Generated and still has unused ones | `user_recovery_codes` |
| Password | Only available when the first factor is not a password | `users.password_hash` |
| Third-party account | Provider enabled + account bound + not turned off in the admin | `user_identities` |

### Third-party account as a second factor

After choosing this, the user jumps to the provider's authorization; on return, only identities**already bound to the current account** are accepted; no account is created and nothing is auto-bound. The provider's own security strength decides how strong this step is.

### Degradation: pass when no usable factor exists

This is**deliberate**, not a bug: if the site has `every_login` on but the user has no TOTP, no email, no recovery codes and no bound third-party account, blocking them would lock the person out. So this case simply passes.

The cost: **enabling site-level two-step verification does not mean everyone is protected**. For real protection, use TOTP or force email verification.

## Setting up TOTP

Settings page → "Two-step verification" → "Authenticator app":

1. The server generates a secret and an `otpauth://` link (`/2fa/totp/setup`).
1. The page shows a QR code (drawn in the browser when the `totp-qr` plugin is installed) and the secret for manual entry.
1. The user enters a 6-digit code; after `/2fa/totp/verify` validates it and sets `verified = 1`, TOTP is officially enabled.
1. Disabling (`/2fa/totp/disable`) also requires confirming your identity.

Only one record is kept per account. The secret lives in `user_totp_secrets`;**deleting that row turns off two-step verification**.

## Recovery codes

```bash
# 生成（需要密码确认）
curl -X POST https://你的站点/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- 8 at a time, 12 digits each,**shown only once**.
- Generating a new batch deletes the old one.
- Each code works once; `used_at` is written when used.
- Both generating and deleting require entering the password; in account recovery mode this is skipped (the old password is exactly the problem).

Recovery codes are**only a second factor for sign-in**, not account recovery. When an account is completely unreachable, use [Account recovery](recovery.nomen).

## Pending sessions

When the first factor passes but a second factor is required, a `2fa_pending` session is written, valid for `two_factor_pending_ttl` (default 600 seconds). Timing out or switching browsers means signing in again.

The session also carries an account snapshot: clicking "can't verify" on the two-step verification page carries it into the appeal flow, so the user does not fill in the username and email again.

## The full sign-in chain

```
POST /login
  ├─ 密码正确、站点策略 off        → 建会话，完成
  ├─ 需要第二因素
  │    ├─ 有 TOTP        → /2fa/verify（输码）
  │    ├─ 有邮箱         → /2fa/verify（发码）
  │    ├─ 有第三方账号   → 跳提供方确认后回来完成
  │    ├─ 有恢复码       → /2fa/verify（输恢复码）
  │    └─ 一个都没有     → 放行
  └─ 密码错误            → 记一次失败，超阈值要验证码
```

## Pitfalls

- **The site has `every_login` on but nobody set up TOTP**: it is as if it were off.
- **The admin turned off a category and the account has no other usable factor**: it goes through the degradation pass above.
- **SMTP is down and the email-code path is cut**: users are left with TOTP, recovery codes or a bound third-party account.
- **Recovery codes are shown once**: if the user did not save them, they can only regenerate, and regenerating requires sign-in — a hard lock.
- **`two_factor_pending_ttl` too short**: a slightly slow user times out, showing up as "the code was right but it bounces back to the sign-in page".

## Checklist

- [ ] Before turning on the site policy, confirm SMTP works or a user has TOTP set up
- [ ] At least one administrator account has TOTP set up and its recovery codes saved
- [ ] The `/2fa/verify` page renders the QR code properly
- [ ] Recovery codes are saved right after generation (shown only once)
- [ ] Turning off two-step verification requires confirming your identity
