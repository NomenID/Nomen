<h1>Admin pages</h1>

The admin shell is a Vue single-page application, but plugin pages are still **server-rendered HTML**: the front end fetches `{title, description, tabs, body}` from `/api/admin/plugin/<slug>` and drops the `body` into the panel. So a plugin doesn't need to know Vue — it only needs to output HTML.

## Registering

Declare it in the manifest:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

Or register it in code in `boot` (equivalent):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Field | Description |
| --- | --- |
| `title` | Page name, written as an English source sentence, passed through `t()` when rendered |
| `description` | The description line under the page name, also passed through `t()` |
| `handler` | Returns an HTML string |
| `menu` | String = menu label; `false` = not in the menu, reachable only directly at `/admin/<slug>` |
| `ability` | Optional. The ability required to view the page and call its data endpoint (e.g. `bookmarks.manage`); when omitted only `admin.access` is required. Enforced by the menu, `/api/admin/plugin/<slug>` and the controller |
| `group` | Sidebar group name; omit to keep it flat alongside core pages |
| `order` | Smaller appears earlier; core pages use 10–30 |

Slugs may only contain `a-z`, `0-9` and hyphens; an invalid slug is logged and the page is not registered. Register POST endpoints for form submissions with the same ability middleware; guarding the page endpoint alone is not enough.

## Tabs

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

When `tabs` is present, `handler` is ignored. Switching tabs in the front end refetches the JSON with a different `?tab=<id>`, so each tab's handler must be able to render independently.

## Forms

Add `data-admin-ajax` to the form; the shell takes over submission: it POSTs to the form's `action` and refreshes the panel on success.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Want a confirmation dialog first: `data-admin-confirm="Delete this bookmark?"` (the text is escaped, write the copy directly).
- To return to an admin page after handling: include `<input type="hidden" name="_return" value="admin">` in the form and handle it in your controller.
- **CSRF is mandatory**: `Csrf::field()` outputs the hidden field; call `Csrf::verify()` in the handler.
- Links to `/admin/...` are handled by the SPA; add `target="_blank"` to external links.

## Styling

The admin area ships a set of CSS classes — use them as-is, don't roll your own:

| Class | Purpose |
| --- | --- |
| `a-card` | White card container |
| `a-table` | Tables |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Buttons |
| `a-input` / `a-select` / `a-textarea` | Form controls |
| `a-field` | Wrapper for a label + control |
| `a-tabs` | Tab bar |
| `a-empty` | Empty state |

Need extra CSS / JS:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Both are only output in the admin layout. Paths are relative to the site root, not the plugin directory.

## Extending core admin pages

Every admin list exposes a `filter` that lets plugins add to the data (the semantics of core fields can't be removed):

| Hook | What you get | What you can add |
| --- | --- | --- |
| `admin.menu.items` | Sidebar menu items | Custom menu items (the kind that don't go through the `pages` registry) |
| `admin.dashboard.stats` | Dashboard statistics | Subtract special accounts per the site's definition |
| `admin.dashboard.cards` | Dashboard stat cards | Your own counter cards |
| `admin.dashboard.online` | Online users | Filter the online list |
| `admin.dashboard.recent_logs` | Recent activity | Filter the recent logs |
| `admin.dashboard.site` | The site info block on the dashboard | Additions like runtime status, version |
| `admin.dashboard.news` | The news card on the dashboard | Your own announcements / updates |
| `admin.dashboard.data` | The whole dashboard payload | Last-resort fallback: change fields or pagination |
| `admin.site_health.tests` | Site health test list | Your own health checks |
| `admin.users.query` | User list query | Append `where` / `from` / `order` |
| `admin.users.filters` | User list filter options | Append filter options |
| `admin.users.sorts` | User list sort items | Append sort options |
| `admin.users.rows` | User list rows | Add a column of data per user |
| `admin.users.data` | The whole user list payload | Last-resort fallback: change fields or pagination |
| `admin.user.detail` | User detail payload | Add a block to the detail page |
| `admin.apps.list` / `admin.apps.detail` | App list / detail | Same as above |
| `admin.logs.rows` | Activity log rows | Same as above |
| `admin.settings.data` | Settings page data | Add a section to the settings page |
| `admin.settings.saved` | Saved settings values | Persist or clear caches with them |
| `admin.plugin.page.body` | Plugin admin page HTML | Add things to other plugins' pages (rarely) |

### The user list query

`admin.users.query` receives `select`, `from`, `where`, `params`, `order`, `limit`, `offset` plus `search` / `filter` / `sort` / `page` and returns the same shape. `where` is an array of SQL fragments and `params` holds named placeholders; `from` and `order` are spliced into the SQL verbatim — the plugin is responsible for their safety. Filter by related tables with `EXISTS`; don't JOIN a one-to-many, or the pagination total doubles up. Append filter options in `admin.users.filters` and add the matching `where` in the query based on `filter`.

### Site health test format

Each item appended to `admin.site_health.tests`:

```php
[
    'id'          => 'myplugin.queue',      // 小写字母开头，最长 64
    'label'       => t('Queue worker'),     // 直接给最终文案
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',              // 可选
    'links'       => [                      // 可选，最多 6 条 http(s) 链接
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` are translated by the plugin itself; the core only groups and displays them.

Dashboard news items (`admin.dashboard.news`) use `{id, title, date, url, priority, summary}`; `priority` is one of `security` / `critical` / `normal` / `feature` and only affects the badge color.

When adding fields to `admin.users.rows`, note: **don't put sensitive values in** — admin lists are exported to CSV.

## A complete example

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

The `save` endpoint isn't a `/admin/...` page but an ordinary POST route registered in `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

An admin form can POST to any address; `data-admin-ajax` only requires a JSON response.
