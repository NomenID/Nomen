<h1>Scheduled tasks</h1>

A single crontab line on the server calls the core every minute; what actually runs is decided by the interval each task declares for itself.

## Setup

Add one line to crontab, replacing the path with the site root:

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

BT panel: Scheduled tasks → Shell script → every minute, command `php /www/wwwroot/.../bin/nomen schedule run`. The PHP version picked in the panel must match the site; when the `php` command isn't on PATH, use the full path (`/www/server/php/83/bin/php`).

After configuring, wait a minute — the admin's "Settings → Scheduled tasks" shows the heartbeat time; if it hasn't run, it shows when the last heartbeat was.

## What happens without it

The site keeps working normally. Without cron, tasks don't run on schedule: Pages' sitemap falls back to being computed on request, and plugin-registered tasks need the site owner to click "Run now" in the admin. Features don't disappear without cron — they just go stale.

## Where tasks come from

- Core: `core.tick`, once a minute, does nothing itself — its `last_run_at` is the health signal for cron.
- Core: `update.check` is called hourly, but whether it actually checks is decided by `config/autoupdate.php` (`interval` / `check_at`) in [Automatic updates](auto-update.nomen); with the admin switch off it only checks, never installs.
- Plugins: register a `schedule.tasks` hook; see [Hooks reference](../hooks/index.nomen).

Task ids contain dots (`pages.sitemap`); for the same id the first registered wins, and core tasks can't be displaced by plugins.

## Viewing status / running manually

```bash
php bin/nomen schedule list
```

It lists each task's interval, last / next run time, failure count, and the crontab line to add. The admin's "Settings → Scheduled tasks" shows the same data; "Run now" only queues the task for the next heartbeat — it doesn't run inside the web request.

## Behavior

- Before running, it takes a lock row in `scheduled_tasks`, held for at most 10 minutes; if two processes start in the same minute, only one executes.
- One `schedule run` runs for at most 45 seconds; remaining tasks wait for the next minute (`NOMEN_SCHEDULE_BUDGET` is adjustable).
- A failed task only records `last_error` and the failure count — it isn't auto-disabled and doesn't make the site error.
- Missed tasks aren't caught up: after a day of downtime, a task runs once and then re-times itself by its own interval.
- `daily_at` is computed in the PHP timezone (`date_default_timezone_get()`), not UTC.

## The table

`scheduled_tasks`, created by `php bin/nomen upgrade`. The time columns are Unix timestamps. To pause a task temporarily, set its `next_run_at` far into the future (say a year) — the heartbeat only fills in missing rows, it doesn't change this value; deleting the whole row makes the next heartbeat re-create it, treated as "due now".

## Relation to the mail queue

Notification email retries still go through the `scripts/mail-drain.php` resident process (see the "Mail" section of [the installation docs](../install.nomen)), not this scheduler.
