<h1>Email and notifications</h1>

Email has two purposes: **account-related** (activation, recovery, two-step verification codes) and **email copies of in-site notifications**. When SMTP isn't configured both are silently skipped — nothing breaks, users just don't receive them.

How to set up SMTP and SPF/DKIM is covered in [email (SMTP)](integrate/smtp.nomen). This page is about the site's internal email and notification machinery.

## Email templates

| Email | Trigger | Template |
| --- | --- | --- |
| Activation | after registration | built-in; button points to `/activate` |
| Email change confirmation | user adds/changes an email | built-in |
| Password reset | user requests it | built-in |
| Two-step verification code | sign-in needs a second factor and email is chosen | built-in (short text) |
| Recovery request approved | an admin approves | built-in; button points to a one-time link |
| New admin ticket notification | a new request arrives | built-in, summarized per window |
| Notification email | after an in-site notification is stored | by notification content |

All emails go through `EmailTemplate`: a uniform header (site name, logo), button styling and footer (brand + support email). **Site name, logo and address all come from the brand config** — don't hard-code them in templates.

The subject prefix is `EmailTemplate::subjectPrefix()`, with content like `[site name] subject`.

## What users can control

| Setting | Where it lives |
| --- | --- |
| Notification category toggles | `user_notification_settings` |
| Email address | `user_emails` (the primary email decides the receiving address) |

No record means the default applies (send). Users change it at `/settings/notifications`.

## Notification categories

Three categories of in-site notification (`NotificationHelper::CATEGORY_LABELS`):

| Type | Description |
| --- | --- |
| Important system notifications | security-related; **not affected by user toggles** |
| General system notifications | site announcements |
| System interactions | someone mentioned you, something of yours was handled, that kind of thing |

Important notifications can't be switched off — switching them off would let people miss messages like "your password was changed".

## Send throttling

| Scenario | Throttle |
| --- | --- |
| Activation email resend | `email_verify_last_sent_at`; only once per address in a short window |
| New admin ticket notification | `admin_notify_window` (default 86400 seconds = at most one per day) |

The ticket-notification rule: when the **first** ticket of a window arrives, one digest is sent immediately; later tickets in the window are only stored, not sent, and get sent together when the next window opens.

## Blocked addresses

`config/email-policy.php` blocks reserved domains and reserved TLDs (things like `example.com`, `.test`, `.invalid`). Everything blocked returns the **same message**; no per-domain reasons.

Add domains you don't want to receive:

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Troubleshooting undelivered mail

1. Is `smtp.host` empty in `.env` / `installed.php`?
1. Search `SMTP` or `mail` in the error log and look at the connection result and error codes.
1. Try once from the command line with `swaks` (the command is in [SMTP](integrate/smtp.nomen)).
1. Landed in the recipient's spam? Check SPF / DKIM / DMARC.

**The page always shows "sent"**, whether it actually went out or not — that's to stop people probing whether an email exists via "did the send succeed". So you can only judge from the logs.

## Changing email templates

The core templates live in `src/EmailTemplate.php` (structure) and in the controllers' email bodies. Change wording through `t()` keys, don't edit strings directly: email follows language too.

```php
$subject = t('Your password was changed');
```

## Pitfalls

- **`from_email` doesn't match the SMTP account**: rejected by the recipient.
- **Relative links in emails**: users click them and get `http://localhost/...`. Always assemble absolute links from `base_url`.
- **Large attachments**: don't stuff supporting documents into emails; send links only.
- **Sensitive info in notification emails**: emails get forwarded; notification bodies should only say "what happened", not the details.

## Checklist

- [ ] SMTP configured; received one mail on a real address
- [ ] The subject prefix shows the site name, not a default
- [ ] Links in emails are absolute and open
- [ ] Important notifications aren't switched off by user toggles
- [ ] Blocked domains added as needed
- [ ] No SMTP auth failures in the error log
