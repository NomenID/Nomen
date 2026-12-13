<h1>Site Health</h1>

The admin's Site Health (`/admin/site-health`) collects PHP, extensions, database, migrations, directory permissions, scheduled tasks, mail, the site address, caches, automatic updates, Nomen support, Opcache, disk, password hashes, and plugin dependencies into one list. The PHP version item also checks for PHP2Shell (CVE-2026-109618 / CVE-2026-109619) and, when affected, shows an upgrade-or-shut-down reminder with reference links. "Password hashes" actually computes and verifies a hash, and meanwhile counts how many accounts are still on the old algorithm; it also flags when the host has no Argon2, or not enough memory and auto-degrades to bcrypt. Every result falls into three tiers:

| Status | Meaning |
| --- | --- |
| `critical` | Already affecting usage; handle this first |
| `recommended` | Doesn't block the doors, but worth changing |
| `good` | Normal |

The page has a "Check again" button at any time; the dashboard also has a summary card. Each check is collapsed by default; expanded, it shows the full explanation, reference links, and "Ignore this item".

## Ignoring checks

Ignored checks don't count toward the overall status and don't appear in the grouped list; they only stay in "Ignored checks" at the bottom of the page, ready to be restored. The ignore rules live in `health.ignored` in `site_settings` (a JSON array). After a plugin is disabled, its checks no longer run but stay in the ignore list, so they can be restored easily.

Ignoring only stops the notice; it doesn't change anything. For checks like the PHP version or database migrations, the underlying problem remains after ignoring.

## Plugins adding checks

Append with the `admin.site_health.tests` filter, in this shape:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` may only start with a lowercase letter and consist of `a-z0-9._-`, up to 64 chars; a `status` that isn't one of the three tiers is treated as `good`. `label` / `description` are final copy given directly — the plugin translates them itself. `links` show up in the expanded entry.

## Dashboard cards

On the dashboard, "Site Health", "Redis", "Plugins", "News", and "Activity" can be moved up and down; the order is saved per administrator in `users.dashboard_order`. The number stats at the top stay fixed. Plugins can add entries to the news card:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
