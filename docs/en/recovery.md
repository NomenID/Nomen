<h1>Account recovery</h1>

The last resort after the password, email and two-step verification are all lost. **It is a manual review process, not an automatic reset** — that is deliberate: an automatic reset would leave the door open for social engineering.

## Flow

```
用户填申诉  →  工单 pending  →  管理员审核
                                 ├─ 驳回 → rejected（用户看到统一回复，不透露原因）
                                 └─ 通过 → approved，发一次性恢复链接（7 天）
                                            ↓
                                     用户点链接 → 强制安全修复
                                            ↓
                                     completed（新密码 + 新二验）
```

## User side

Entry: `/recovery`.

1. Fill in account information (username, possible email, the birthdate/gender entered at registration, etc.).
1. Leave contact information.
1. Upload supporting documents (optional, up to 5 images, 1MB each).
1. Submit.

After submitting, it goes to `/recovery/sent` and**the same message is shown whether or not the ticket actually exists** — to prevent probing for accounts.

Related endpoints:

| Path | Purpose |
| --- | --- |
| `POST /recovery` | Submit an appeal |
| `POST /recovery/upload` | Upload supporting documents (staged) |
| `GET /recovery/ticket` | Check your own ticket status |
| `GET /recovery/secure` | The security repair page entered with the one-time link |
| `POST /recovery/secure/finish` | Submit the new password / new two-step verification and end recovery mode |

## Admin side

The admin "Recovery" page lists tickets and shows:

- The details the user filled in, plus**the comparison with the database** (whether birthdate/gender match: `birth_date_match` / `gender_match`).
- The uploaded supporting documents.
- What usable factors this account still has (password, verified email, TOTP) — the basis for judging credibility.

Review actions go through something like `POST /admin/recovery/{unid}/{approve,reject}`; tickets are addressed by UNID and the auto-increment id is never exposed.

After approval the system sends an email with a one-time link; the link carries the token's hash and**it is invalidated after a single use**.

## Recovery mode

After the user opens the link, the account enters "recovery mode":

- Every**GET page** except the ones needed for the repair is 302-redirected to `/recovery/secure`.
- POST / AJAX requests are not blocked (the repair actions themselves are POSTs).
- Allowlist: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout` and `/captcha`.

Detect this state in a plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在强制修复，插件自己的接口要不要拒？
}
```

After the repair completes it becomes `completed` and recovery mode is lifted.

## Data

`account_recovery_requests`:

| Field | Description |
| --- | --- |
| `unid` | External identifier used in admin URLs |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | The comparison between what the user filled in and the database |
| `recovery_token_hash` | The token hash of the one-time link |
| `recovery_token_expires_at` | 7 days |
| `recovery_token_used_at` | When it was used |
| `admin_note` / `reviewed_by` / `reviewed_at` | Review record |

Supporting document files land in `public/assets/recovery/`,**accessible only to administrators**; do not put them in a public directory.

## Rate limits

| Item | Default |
| --- | --- |
| Appeals per IP | 5 per hour |
| Uploads per IP | 40 per hour |
| Staged image cleanup | Deleted when not submitted within 2 hours |
| One-time link | 7 days |

All are in `recovery_*` in `config/app.php`.

## Pitfalls

- **The supporting documents directory must be writable but not executable**: `public/assets/recovery/` does not accept `.php`.
- **Do not put ticket details in the email**: emails get forwarded. Send only the link.
- **Email clients prefetch the one-time link**: some corporate mail clients prefetch links and burn the token. A mitigation is to land the link on a confirmation page first, consuming the token only when the button is clicked.
- **Two people should review**: single-reviewer social engineering risk is high; small sites may accept it, but know this trade-off.
- **Old sessions are not cleared after recovery**: the user may still be signed in on other browsers; clear other sessions when the recovery flow ends.

## Checklist

- [ ] The appeal page submits and supporting documents upload
- [ ] The ticket is visible in the admin and the comparison results are correct
- [ ] The email arrives after approval and the link works exactly once
- [ ] Ordinary pages are actually blocked in recovery mode
- [ ] Recovery mode is lifted after the repair completes
- [ ] The supporting documents directory is not public
