<h1>Day-to-day operations</h1>

Listed by frequency. Every item can be confirmed with one command — no relying on memory.

## Daily (or when alerts fire)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## Weekly

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

The bar for a backup is "restorable", not "file exists". Drill it at least once a month (see [Backup and restore](../integrate/backup-restore.nomen)).

## Monthly

| Item | How to check |
| --- | --- |
| Certificate validity | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| GeoIP library updates | Re-download the mmdb (GeoLite2 updates weekly; without updates, city lookups drift) |
| Activity log growth | `SELECT COUNT(*) FROM activity_logs;`; archive by time if it gets too big |
| Dependency security | `composer audit` (if composer is present) |
| Slow queries | Check `slow_query_log` for new ones |

## Quarterly

- **Restore drill**: restore a backup into a test environment; it only passes if you can sign in.
- **Permission review**: `SELECT id, unid, username, role FROM users WHERE role='admin';` — revoke what should be revoked.
- **Token cleanup**: expired `oauth_access_tokens` / `oauth_refresh_tokens` can be deleted.
- **Plugin updates**: run `php bin/nomen plugins list` to see if anything was skipped by version requirements.

## Log rotation

Without rotation, logs will eventually fill the disk.

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

Both the PHP-FPM error log and the nginx logs must be covered. **After editing, dry-run `logrotate -d` once** to confirm it matches the files.

## What monitoring should watch

| Metric | Normal | Alert threshold |
| --- | --- | --- |
| HTTP status codes | 2xx/3xx | 5xx in a row |
| Response time | \< 500ms | \> 2s for a minute |
| Memory pressure `full avg300` | \< 5 | \> 10 |
| IO pressure `full avg300` | \< 10 | \> 20 |
| Disk usage | \< 80% | \> 90% |
| Database connections | Stable | Near the limit |

Point your external probe at an address that **really renders PHP** (e.g. `/special/version`) — it reflects the real state better than a static home page.

## Updating the software

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

The full flow and exclusions are in [Installation / upgrade](../install.nomen) and [Compatibility and upgrades](../internals/compatibility.nomen).

## Seasonal things

- Check capacity before the school year / events start — don't scale up on the day.
- Put domain and certificate expiry dates on the calendar.
- Before handing over operations (including to your own memory three months from now), write down which machine, which directory, and where the backups are.
