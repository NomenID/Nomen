<h1>Email (SMTP)</h1>

The site runs fine without SMTP configured; it just does not send email: registration activation, password recovery and notification emails are all skipped silently and no page errors appear. **So the first thing to check when "no email arrives after registering" is whether SMTP is configured.**

## Configuration

`config/email.php` (or the `SMTP_*` entries in `.env`, or the `smtp` section the installer writes into `config/installed.php`):

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

Priority: `.env` → `installed.php` → the literals here. An empty `host` means no email is sent.

Common combinations:

| Port | encryption | Description |
| --- | --- | --- |
| 587 | `tls` | Standard submission port; plaintext first, then STARTTLS. **Preferred** |
| 465 | `ssl` | TLS from the start; common with older providers |
| 25 | empty | Delivery between servers; many cloud providers block outbound 25 |

`from_email` must match the domain of `host`, otherwise the other side rejects it. `from_name` is the display name; when empty, the site name is used.

## The three DNS records of the sending domain

SMTP configured only means "it can be sent"; whether it reaches the inbox depends on these three:

| Record | Purpose |
| --- | --- |
| SPF | Declares which servers may send mail on your behalf. `v=spf1 include:... ~all` |
| DKIM | Signs the email to prove it was not altered. The provider gives you a TXT record; just add it |
| DMARC | Tells the other side what to do when SPF/DKIM fail. `v=DMARC1; p=none; rua=mailto:...` |

Start with `p=none`, watch for a while and collect reports, then tighten to `quarantine` / `reject`. **If you skip SPF and just send, Gmail will basically drop it straight into spam.**

## Email policy

`config/email-policy.php` blocks addresses that are obviously made up:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- The reserved domains and reserved TLDs come from RFC 2606 / 6761 / 7686; mail to them can never be delivered.
- `blocked_domains` is for the site admin to add domains they dislike.
- Blocked addresses all get **the same message** (`EmailPolicy::REJECT_MESSAGE`); reasons are not split per domain — giving them separately is the same as telling the caller "you are one domain away from getting through".

## Throttling notification emails

The admin's "new ticket" alert is batched by `admin_notify_window`: when the first ticket of a window arrives one email is sent, the rest only go into the database and are sent together at the next window. Default 86400 seconds (at most one per day).

The user-side per-category notification switches live in `user_notification_settings`; no row means the default (send).

## Testing

The quickest way is to go through "Forgot password":

1. Enter an email address that **can actually receive mail**.
1. Check whether the page reports success (whether or not it was sent, the page always reports success — to prevent probing whether an address exists).
1. Collect it in the inbox; if it does not arrive, check the error log.

The log contains SMTP connection results and error codes. Common ones:

| Error | Cause |
| --- | --- |
| `Connection refused` | Wrong host / port, or outbound is blocked |
| `Authentication failed` | Wrong username or password, or an "authorization code" is required instead of the sign-in password |
| `Sender address rejected` | The domain of `from_email` is not one this SMTP account may use |
| `Certificate verify failed` | Connected with `ssl` to a service that does not support it, or the server clock is wrong |

Quick verification on the command line (without going through Nomen):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<username>" --auth-password "<password>" --tls
```

## What not to do

- **Do not put a user's email in `from_email`**. It is treated as forged and goes straight to spam.
- **Do not resend the same email repeatedly**. Activation mail is throttled (`email_verify_last_sent_at`); bypassing it is asking for rate limits.
- **Do not put any private data other than the token in the email body**. Emails get forwarded and archived.
- **Do not commit the SMTP password to the repository**. `config/email.php` is a file distributed with the package; put the password in `.env` or `installed.php`.

## Checklist

- [ ] `host` is not empty
- [ ] The port and encryption go together (587+tls / 465+ssl)
- [ ] The domain of `from_email` matches the SMTP account
- [ ] SPF / DKIM / DMARC are all configured
- [ ] Received a real email once
- [ ] No authentication failures in the error log
