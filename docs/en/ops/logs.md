<h1>Logs and monitoring</h1>

When something breaks, logs are worth the most. Nomen's logs come in three layers: nginx, PHP-FPM, and the application.

## Where they live

| Log | Location (BT panel) | Contents |
| --- | --- | --- |
| nginx access | `/www/wwwlogs/<domain>.log` | Per request: IP, UA, status code, time taken |
| nginx error | `/www/wwwlogs/<domain>.error.log` | Upstream timeouts, PHP crashes |
| PHP-FPM | Same (`error_log` points at it) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Application | Same | Output of `error_log()` |

Without the BT panel: look at `error_log` in `php.ini` and nginx's `access_log` / `error_log` directives.

## Prefix conventions

| Prefix | Source | Worth acting on? |
| --- | --- | --- |
| `[nomen]` | Core errors; 500s carry an 8-character code | Yes |
| `[Plugins]` | Plugin loading / hook registration failures | Yes |
| `[SECURITY]` | Things like an unset pepper | **Must** |
| `[Session]` / `[redis]` / `[cache]` | Backend fallbacks | Occasionally |
| `[GeoIP]` | Missing library / parse failures | Ignore |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## Looking up a user's error

The user gives you an 8-character code (the one shown on the page):

```bash
grep '3f9a1c7e' <域名>.error.log
```

Codes only exist for errors above 500; 4xx doesn't produce one (that's a normal rejection).

No code? Give a time point plus the page address:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## What the access log shows

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**Watch out for nginx's log\_format**: the default format has no timing; add `$request_time` yourself in the vhost.

## What not to expect from logs

- **PHP's error log may be off**: with `display_errors=Off` and `log_errors=Off` nothing gets written. Check with `php -i | grep log_errors`.
- **CLI and FPM logs aren't the same place**: `php bin/nomen` errors go to stderr, not to the nginx logs.
- **`error_log()` writes to PHP's error\_log**, not an application-owned file. To separate them, use `error_log($msg, 3, '/path')`.

## Monitoring

If external probes are enough, don't install a pile of agents. At minimum:

1. **HTTP probe**: hit an address that really renders PHP (`/special/version`), once a minute, alert after 3 consecutive failures.
1. **Disk**: alert above 85%.
1. **Certificates**: alert 14 days before expiry.
1. **Backups**: alert when a file hasn't been updated in over 26 hours.

If you self-host Uptime Kuma, the heartbeat data lives in MySQL (not SQLite). To query the latest status:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

When something goes down, look at the **timeline** first (when, which sites, why) — more reliable than sampling yourself over and over.

## Retention and privacy

- Access logs contain IPs and UAs — personal information; write the retention period into the privacy policy.
- **Don't log tokens, passwords, or email codes**. After debugging, remember to remove the `error_log` line.
- Compressed logs kept for 14 days are enough to find recent problems; watch long-term trends in monitoring, not logs.

## Checklist

- [ ] `log_errors` is on and errors have somewhere to land
- [ ] Log rotation is configured and `logrotate -d` has been dry-run
- [ ] 500 codes can be found in the logs
- [ ] An HTTP probe exists and hits a dynamic page
- [ ] No sensitive values in the logs
