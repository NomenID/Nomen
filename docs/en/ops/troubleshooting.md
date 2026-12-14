<h1>Troubleshooting</h1>

Look things up by symptom. Every entry says what to check first and how to confirm — don't jump straight to a restart.

## The site won't open

First tell apart the **network layer** and the **application layer**.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Result | Verdict |
| --- | --- |
| No TCP at all | It's the machine or the network, not Nomen |
| TCP works, HTTP silent | The application layer is stuck: PHP-FPM saturated, database unreachable |
| HTTP responds but 5xx | Check the error log; see "500" below |

**TCP works but SSH auth hangs**: the machine may be saturated (no CPU left; even sshd can't respond). Stop retrying, look again in a minute or two, and meanwhile prepare to get in via the panel / console.

## 500

1. The page shows an 8-character code (`[3f9a1c7e]`); `grep` for it.
1. The log will have the exception type, file, and line number.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Common causes:

| Seen in the log | Cause |
| --- | --- |
| `SQLSTATE` | Database unreachable / missing / permission issues |
| `Class "..." not found` | Plugin autoload prefix doesn't match its namespace |
| `Undefined variable` / calling a method on `null` | A template variable is missing (easiest with skin overrides) |
| `Allowed memory size exhausted` | Not enough memory; check whether some query pulls too much |

To temporarily turn on detailed errors: `APP_DEBUG=1` in `.env` — **set it back to 0 right after verifying**.

## 404

| Symptom | Cause |
| --- | --- |
| Only the home page opens; everything else is 404 | nginx is missing `try_files` |
| Directory addresses (`/w/`) 404 | `try_files` is missing `$uri/` |
| Plugin pages 404 | Plugin not enabled, or route not registered (check status with `plugins list`) |
| `/special/*` 404 | Slug spelled wrong, or the plugin isn't loaded |
| Page has content but returns 404 | The panel's sensitive-file rules block by extension; look at nginx's blocking rules |
| Alive but probed as 404 | Tested with `curl -I` (HEAD): routes only register GET, HEAD always 404. For verification use `curl -s -o /dev/null -w '%{http_code}'`; only static assets' cache headers may use `-I` |

## Plugin styles / scripts all gone

Symptom: the page opens, but the plugin's CSS and JS don't load (broken icons, dead interactions).

Cause: the vhost has a regex block like `location ~ .*\.(js|css)?$` that looks on disk for `/plugin-assets/xxx.css` ahead of PHP, and 404s when it isn't there.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

`^~` prefix matching wins over regexes. After adding, `nginx -t` then `reload`.

## Stuck redirecting to /activate

The account has no verified email address.

- Self-registered: go get the activation email, or resend it.
- Changed email but never verified: the row in `user_emails` has `verified = 0`.
- Child account: parental consent (`consent_at`) also counts as verified; check `family_members`.

## Stuck redirecting to /recovery/secure

The account is in "recovery mode" (its security fix wasn't completed).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

Once the fix flow finishes (`status = completed`) it's lifted. If it's stuck, check whether the token was consumed without completing the flow.

## Can't sign in

| Symptom | Cause |
| --- | --- |
| Password is right but it says wrong | The pepper changed (database and `installed.php` aren't a matching pair) |
| Password right but bounced back to the sign-in page | Cookies cleared, `session_name` changed, or cross-domain |
| Second factor correct but bounced again | `two_factor_pending_ttl` too short, or the session store isn't writable |
| Admin can't get into the admin area | `users.role` isn't `admin`; `php bin/nomen user:promote <username>` |
| All five methods disabled | `php bin/nomen auth:reset` |

## Email doesn't arrive

1. Is `smtp.host` empty (empty = nothing is sent, and **the page still says success**).
1. Search the error log for `SMTP`.
1. Try it alone from the command line: `swaks ...` (see [SMTP](../integrate/smtp.nomen)).
1. Check the recipient's spam folder: look at SPF / DKIM / DMARC.

## Changed something but the page is still old

Work through in this order:

1. **PHP layer**: opcache on with timestamp validation off → reload PHP-FPM.
1. **Cache**: `data/cache/` or Redis (version page 60 seconds, update checks 30 minutes).
1. **CDN**: `curl -skI -A 'Mozilla/5.0' <url>` to look at `cf-cache-status`. `HIT` means cached; add a throwaway `?v=1` to verify around it.
1. **Browser**: hard refresh (Ctrl+F5).

Changed static assets (CSS/JS) need a new `?v=`, otherwise neither the browser nor the CDN will fetch the new ones.

## Uploads fail

| Symptom | Cause |
| --- | --- |
| Says success but the file didn't change | `public/assets/...` not writable (owner isn't `www`) |
| 413 | nginx's `client_max_body_size` too small |
| Only avatars fail | GD / fileinfo missing; uploads auto-degrade to "enter a link" |
| Proof material uploads fail | The per-file 1MB, max 5 files limits |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## Suddenly slow

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| Metric | Normal | Tight |
| --- | --- | --- |
| `pressure/memory`'s `full avg300` | \< 5 | \> 10 |
| `pressure/io`'s `full avg300` | \< 10 | \> 20 |
| swap's `si` / `so` | 0 | Persistently non-zero |

**Don't judge memory by `free`'s used or summing RSS**: shared pages get counted repeatedly. For real usage, sum `Pss` from `/proc/*/smaps_rollup`.

## Disk full

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Sort before deleting: one-off garbage (old logs, old backups), growing caches (logs, temp files), and real data. **Don't run full checksums over GB-sized files** — that's very slow on slow disks.

Missing log rotation is the most common "disk slowly filling up".

## The basic order of debugging

1. **Read-only**: logs, status codes, `df`/`free`/`uptime`.
1. **Confirm**: can it be reproduced; does everyone have it.
1. **Minimal changes**: try a reload first, then consider a restart.
1. **Rollback plan**: think through how to back out before touching anything.

"I think it's about to crash" is not a reason to act on your own — to stop services, change configuration, or move data, first explain what you're changing, why, and how to roll back.
