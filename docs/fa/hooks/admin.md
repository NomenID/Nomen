# هوکها: مدیریت

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد دوباره آن را تولید کنید — ویرایشهای دستی بازنویسی خواهند شد.
>
> منبع: `docs-internal/docmeta/hooks.json` و محلهای فراخوانی `Hooks::filter` / `Hooks::emit` در کد

## هوکهای این گروه

| هوک | نوع | آرگومانها | زمان |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | پیش از بازگرداندن جزئیات اپ |
| `admin.apps.list` | filter | apps | پیش از بازگرداندن فهرست اپها |
| `admin.dashboard.cards` | filter | cards, stats | کارتهای آمار داشبورد |
| `admin.dashboard.data` | filter | data, admin | پیش از بازگرداندن بسته کامل دادههای داشبورد |
| `admin.dashboard.news` | filter | items, context | کارت اخبار داشبورد |
| `admin.dashboard.online` | filter | online | کاربران آنلاین داشبورد |
| `admin.dashboard.recent_logs` | filter | rows | فعالیت اخیر داشبورد |
| `admin.dashboard.site` | filter | site | بلوک اطلاعات سایت در داشبورد |
| `admin.dashboard.stats` | filter | stats, context | پس از مونتاژ آمار داشبورد (context.today همان امروز ساعت 00:00 UTC در منطقه زمانی سایت است) |
| `admin.logs.rows` | filter | rows | پیش از بازگرداندن فهرست گزارش فعالیت |
| `admin.menu.items` | filter | items | پس از مونتاژ منوی نوار کناری مدیریت |
| `admin.mounts.list` | filter | mounts | پیش از بازگرداندن فهرست نقاط اتصال |
| `admin.permissions.grid` | filter | grid | پس از مونتاژ دادههای ماتریسی صفحه «دسترسیها» در مدیریت؛ آرایه بازگرداندهشده مستقیماً بهعنوان پاسخ API استفاده میشود |
| `admin.plugin.page.body` | filter | html, slug, page, tab | پیش از رندر صفحه مدیریت افزونه |
| `admin.recovery.detail` | filter | payload, request, user | پیش از بازگرداندن جزئیات تیکت بازیابی |
| `admin.settings.data` | filter | payload | دادههای صفحه تنظیمات سایت |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | پس از ذخیره تنظیمات سایت |
| `admin.shell.props` | filter | props, adminId | دادههای اولیه SPA مدیریت |
| `admin.site_health.tests` | filter | tests, context | فهرست آزمونهای سلامت سایت |
| `admin.user.created` | run | userId, adminId | پس از آنکه مدیر مستقیماً در ناحیه مدیریت یک حساب ایجاد کرد |
| `admin.user.detail` | filter | payload, userId, user, admin | پیش از بازگرداندن جزئیات کاربر |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | پس از تغییر گروههای یک کاربر در ناحیه مدیریت؛ `groups` فهرست جدید نام گروههاست و `oldGroups` وضعیت پیش از تغییر |
| `admin.user.role_changed` | run | userId, role, adminId | پس از آنکه مدیر نقش مدیر را اعطا یا لغو کرد |
| `admin.user.status_changed` | run | userId, status, adminId | پس از آنکه مدیر حسابی را فعال یا غیرفعال کرد |
| `admin.users.data` | filter | data, admin | پیش از بازگرداندن بسته کامل دادههای فهرست کاربران |
| `admin.users.filters` | filter | filters, context | گزینههای فیلتر فهرست کاربران |
| `admin.users.query` | filter | query, admin | پیش از پرسوجوی فهرست کاربران (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | پیش از بازگرداندن فهرست کاربران |
| `admin.users.sorts` | filter | sorts, context | گزینههای مرتبسازی فهرست کاربران |

## محلهای فراخوانی

### admin.apps.detail

- نوع: filter
- آرگومانها: app, clientId
- زمان: پیش از بازگرداندن جزئیات اپ
- محلهای فراخوانی:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- نوع: filter
- آرگومانها: apps
- زمان: پیش از بازگرداندن فهرست اپها
- محلهای فراخوانی:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- نوع: filter
- آرگومانها: cards, stats
- زمان: کارتهای آمار داشبورد
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- نوع: filter
- آرگومانها: data, admin
- زمان: پیش از بازگرداندن بسته کامل دادههای داشبورد
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- نوع: filter
- آرگومانها: items, context
- زمان: کارت اخبار داشبورد
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- نوع: filter
- آرگومانها: online
- زمان: کاربران آنلاین داشبورد
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- نوع: filter
- آرگومانها: rows
- زمان: فعالیت اخیر داشبورد
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- نوع: filter
- آرگومانها: site
- زمان: بلوک اطلاعات سایت در داشبورد
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- نوع: filter
- آرگومانها: stats, context
- زمان: پس از مونتاژ آمار داشبورد (context.today همان امروز ساعت 00:00 UTC در منطقه زمانی سایت است)
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- نوع: filter
- آرگومانها: rows
- زمان: پیش از بازگرداندن فهرست گزارش فعالیت
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- نوع: filter
- آرگومانها: items
- زمان: پس از مونتاژ منوی نوار کناری مدیریت
- محلهای فراخوانی:
  - `src/Admin.php` (filter)

### admin.mounts.list

- نوع: filter
- آرگومانها: mounts
- زمان: پیش از بازگرداندن فهرست نقاط اتصال
- محلهای فراخوانی:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- نوع: filter
- آرگومانها: grid
- زمان: پس از مونتاژ دادههای ماتریسی صفحه «دسترسیها» در مدیریت؛ آرایه بازگرداندهشده مستقیماً بهعنوان پاسخ API استفاده میشود
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- نوع: filter
- آرگومانها: html, slug, page, tab
- زمان: پیش از رندر صفحه مدیریت افزونه
- محلهای فراخوانی:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- نوع: filter
- آرگومانها: payload, request, user
- زمان: پیش از بازگرداندن جزئیات تیکت بازیابی
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- نوع: filter
- آرگومانها: payload
- زمان: دادههای صفحه تنظیمات سایت
- محلهای فراخوانی:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- نوع: run
- آرگومانها: policy, backend, adminId, apiEnabled
- زمان: پس از ذخیره تنظیمات سایت
- محلهای فراخوانی:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- نوع: filter
- آرگومانها: props, adminId
- زمان: دادههای اولیه SPA مدیریت
- محلهای فراخوانی:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- نوع: filter
- آرگومانها: tests, context
- زمان: فهرست آزمونهای سلامت سایت
- محلهای فراخوانی:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- نوع: run
- آرگومانها: userId, adminId
- زمان: پس از آنکه مدیر مستقیماً در ناحیه مدیریت یک حساب ایجاد کرد
- محلهای فراخوانی:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- نوع: filter
- آرگومانها: payload, userId, user, admin
- زمان: پیش از بازگرداندن جزئیات کاربر
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- نوع: run
- آرگومانها: userId, groups, oldGroups, actorId
- زمان: پس از تغییر گروههای یک کاربر در ناحیه مدیریت؛ `groups` فهرست جدید نام گروههاست و `oldGroups` وضعیت پیش از تغییر
- محلهای فراخوانی:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- نوع: run
- آرگومانها: userId, role, adminId
- زمان: پس از آنکه مدیر نقش مدیر را اعطا یا لغو کرد
- محلهای فراخوانی:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- نوع: run
- آرگومانها: userId, status, adminId
- زمان: پس از آنکه مدیر حسابی را فعال یا غیرفعال کرد
- محلهای فراخوانی:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- نوع: filter
- آرگومانها: data, admin
- زمان: پیش از بازگرداندن بسته کامل دادههای فهرست کاربران
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- نوع: filter
- آرگومانها: filters, context
- زمان: گزینههای فیلتر فهرست کاربران
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- نوع: filter
- آرگومانها: query, admin
- زمان: پیش از پرسوجوی فهرست کاربران (select / from / where / params / order / limit / offset)
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- نوع: filter
- آرگومانها: rows
- زمان: پیش از بازگرداندن فهرست کاربران
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- نوع: filter
- آرگومانها: sorts, context
- زمان: گزینههای مرتبسازی فهرست کاربران
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

