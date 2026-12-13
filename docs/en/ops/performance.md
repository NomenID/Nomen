<h1>Performance and capacity</h1>

A request's cost mainly goes to four things: PHP startup and framework loading, database queries, templates and hooks, and external services (Redis / search / SMTP). Optimize in this order, returns from high to low.

## Measure first

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Database slow-query log (MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP parses every file on each request. opcache keeps the compiled result in memory — **this is the best value for the effort**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` means file changes take effect within at most 2 seconds, **so deploys don't need a reload**. Turning it off (`=0`) is slightly faster, but every code change then needs a PHP-FPM reload — forget it and you get "changed but nothing happened".

```bash
php -i | grep opcache
```

## Redis

Both sessions and caches can go into Redis. If Redis dies, things fall back to files, but concurrent writes to the file cache wait on each other's locks — the difference is obvious under high concurrency.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

A hit rate persistently below 80% means the cache-key design is wrong (TTLs too short, keys too fragmented); adding more cache won't help.

When sharing a Redis instance, set `maxmemory-policy` to `volatile-lru`. `noeviction` simply refuses writes when memory is full: a cache write failing is just a miss, **but a session write failing means signed-out users**. Give each site its own `REDIS_DB` — don't squeeze everyone into one database.

## Database

| Problem | Symptom | Fix |
| --- | --- | --- |
| Missing indexes | List pages get slower as you paginate deeper | Build indexes on the `WHERE` / `ORDER BY` columns |
| `LIKE '%term%'` | Slow searches (the search plugin's default engine) | Switch to Meilisearch once pages reach tens of thousands |
| Big-table `COUNT(*)` | Slow pagination totals | Cache the total, or switch to "load more" |
| N+1 queries | Hundreds of queries on list pages | Fetch them in one `IN (...)` |

Check whether an index is actually used:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

If `type` is `ALL`, it's a full table scan.

## Disk: random reads and sequential I/O are different things

Two disks on the same machine can both be fast at sequential writes, **but random reads can differ tens of times**:

| Scenario | Where it belongs |
| --- | --- |
| Logs, backups, archives | A slow disk is fine (sequential writes) |
| Databases, search indexes | Must be on a fast disk (random-read heavy) |

Measured: moving Meilisearch's index to a slow disk took the same query from **60ms to 9645ms**; moving it back to the fast disk immediately returned to 46ms.

To measure a disk's real speed (**`iflag=direct` is a must** — without it you're reading the page cache and both disks look blazing fast):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

Don't trust `/sys/block/*/queue/rotational`: on VMs this value is often inverted.

## Memory

**Don't judge memory by `free`'s `used` or by summing `ps`'s RSS**: shared libraries and opcache get counted repeatedly, inflating it two or three times.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` above 10 is genuinely tight. High swap usage with `so` at 0 in `vmstat` just means cold pages left over from a historical peak — **don't clear it with `swapoff -a`**; if available memory can't hold those pages, you get an outright OOM.

## Concurrency

`pm.max_children` in PHP-FPM decides the concurrency ceiling. Rule of thumb:

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

Per-process actual usage is measured by Pss (not RSS). Too large → memory exhaustion; too small → requests queue up (502 / 504).

## Frontend artifacts

`public/assets/dist/` holds the built JS/CSS. It ships with the release package — no building on site.

- Changing `frontend/` sources requires `npm run build`.
- Static assets carry `?v=`; bump it when they change.
- Don't exclude `dist/` from backups as "rebuildable, so don't worry" — the server has no node; it can't be rebuilt.

## Capacity reference

| Scale | Recommendation |
| --- | --- |
| A few hundred users, a few thousand pages | One 2C4G box with SQLite or MySQL; file cache is enough |
| Tens of thousands of users, a hundred thousand pages | 4C8G + MySQL + Redis; Meilisearch for search (on a fast disk) |
| Beyond that | Split the database and search onto separate machines; put a CDN in front |

**Measure first, then scale up**. Adding memory and swapping to fast disks often beats changing architecture, and "going microservices" has no payoff at this scale.
