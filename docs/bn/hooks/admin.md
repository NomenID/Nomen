# হুক: অ্যাডমিন

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি; কোড পরিবর্তনের পরে এটি পুনরায় তৈরি করুন — হাতে করা সম্পাদনা মুছে যাবে।
>
> উৎস: `docs-internal/docmeta/hooks.json` এবং কোডের `Hooks::filter` / `Hooks::emit` কল সাইটগুলো

## এই গ্রুপের হুকগুলো

| হুক | ধরন | আর্গুমেন্ট | কখন |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | অ্যাপের বিবরণ ফেরত পাঠানোর আগে |
| `admin.apps.list` | filter | apps | অ্যাপের তালিকা ফেরত পাঠানোর আগে |
| `admin.dashboard.cards` | filter | cards, stats | ড্যাশবোর্ডের পরিসংখ্যান কার্ড |
| `admin.dashboard.data` | filter | data, admin | ড্যাশবোর্ডের সম্পূর্ণ পেলোড ফেরত পাঠানোর আগে |
| `admin.dashboard.news` | filter | items, context | ড্যাশবোর্ডের খবরের কার্ড |
| `admin.dashboard.online` | filter | online | ড্যাশবোর্ডের অনলাইন ব্যবহারকারীরা |
| `admin.dashboard.recent_logs` | filter | rows | ড্যাশবোর্ডের সাম্প্রতিক কার্যকলাপ |
| `admin.dashboard.site` | filter | site | ড্যাশবোর্ডের সাইট তথ্য ব্লক |
| `admin.dashboard.stats` | filter | stats, context | ড্যাশবোর্ডের পরিসংখ্যান একত্রিত হওয়ার পরে (context.today হলো সাইটের টাইমজোনে আজ 00:00 UTC) |
| `admin.logs.rows` | filter | rows | কার্যকলাপ লগের তালিকা ফেরত পাঠানোর আগে |
| `admin.menu.items` | filter | items | অ্যাডমিন সাইডবার মেনু একত্রিত হওয়ার পরে |
| `admin.mounts.list` | filter | mounts | মাউন্ট পয়েন্টের তালিকা ফেরত পাঠানোর আগে |
| `admin.permissions.grid` | filter | grid | অ্যাডমিনের «অনুমতি» পৃষ্ঠার ম্যাট্রিক্স ডেটা একত্রিত হওয়ার পরে; ফেরত দেওয়া অ্যারে সরাসরি API রেসপন্স হিসেবে ব্যবহৃত হয় |
| `admin.plugin.page.body` | filter | html, slug, page, tab | প্লাগইন অ্যাডমিন পৃষ্ঠা রেন্ডার হওয়ার আগে |
| `admin.recovery.detail` | filter | payload, request, user | পুনরুদ্ধার টিকিটের বিবরণ ফেরত পাঠানোর আগে |
| `admin.settings.data` | filter | payload | সাইট সেটিংস পৃষ্ঠার ডেটা |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | সাইট সেটিংস সংরক্ষণের পরে |
| `admin.shell.props` | filter | props, adminId | অ্যাডমিন SPA-এর প্রাথমিক ডেটা |
| `admin.site_health.tests` | filter | tests, context | সাইট স্বাস্থ্য পরীক্ষার তালিকা |
| `admin.user.created` | run | userId, adminId | অ্যাডমিন অ্যাডমিন এলাকায় সরাসরি একটি অ্যাকাউন্ট তৈরি করার পরে |
| `admin.user.detail` | filter | payload, userId, user, admin | ব্যবহারকারীর বিবরণ ফেরত পাঠানোর আগে |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | অ্যাডমিন এলাকায় কোনো ব্যবহারকারীর গ্রুপ পরিবর্তনের পরে; `groups` হলো গ্রুপের নামের নতুন তালিকা, `oldGroups` হলো আগের অবস্থা |
| `admin.user.role_changed` | run | userId, role, adminId | অ্যাডমিন প্রশাসক ভূমিকা প্রদান বা প্রত্যাহার করার পরে |
| `admin.user.status_changed` | run | userId, status, adminId | অ্যাডমিন একটি অ্যাকাউন্ট সক্রিয় বা নিষ্ক্রিয় করার পরে |
| `admin.users.data` | filter | data, admin | ব্যবহারকারীর তালিকার সম্পূর্ণ পেলোড ফেরত পাঠানোর আগে |
| `admin.users.filters` | filter | filters, context | ব্যবহারকারীর তালিকার ফিল্টার অপশন |
| `admin.users.query` | filter | query, admin | ব্যবহারকারীর তালিকা ক্যোয়ারির আগে (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | ব্যবহারকারীর তালিকা ফেরত পাঠানোর আগে |
| `admin.users.sorts` | filter | sorts, context | ব্যবহারকারীর তালিকার সর্ট অপশন |

## কল সাইট

### admin.apps.detail

- ধরন: filter
- আর্গুমেন্ট: app, clientId
- কখন: অ্যাপের বিবরণ ফেরত পাঠানোর আগে
- কল সাইট:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- ধরন: filter
- আর্গুমেন্ট: apps
- কখন: অ্যাপের তালিকা ফেরত পাঠানোর আগে
- কল সাইট:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- ধরন: filter
- আর্গুমেন্ট: cards, stats
- কখন: ড্যাশবোর্ডের পরিসংখ্যান কার্ড
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- ধরন: filter
- আর্গুমেন্ট: data, admin
- কখন: ড্যাশবোর্ডের সম্পূর্ণ পেলোড ফেরত পাঠানোর আগে
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- ধরন: filter
- আর্গুমেন্ট: items, context
- কখন: ড্যাশবোর্ডের খবরের কার্ড
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- ধরন: filter
- আর্গুমেন্ট: online
- কখন: ড্যাশবোর্ডের অনলাইন ব্যবহারকারীরা
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- ধরন: filter
- আর্গুমেন্ট: rows
- কখন: ড্যাশবোর্ডের সাম্প্রতিক কার্যকলাপ
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- ধরন: filter
- আর্গুমেন্ট: site
- কখন: ড্যাশবোর্ডের সাইট তথ্য ব্লক
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- ধরন: filter
- আর্গুমেন্ট: stats, context
- কখন: ড্যাশবোর্ডের পরিসংখ্যান একত্রিত হওয়ার পরে (context.today হলো সাইটের টাইমজোনে আজ 00:00 UTC)
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- ধরন: filter
- আর্গুমেন্ট: rows
- কখন: কার্যকলাপ লগের তালিকা ফেরত পাঠানোর আগে
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- ধরন: filter
- আর্গুমেন্ট: items
- কখন: অ্যাডমিন সাইডবার মেনু একত্রিত হওয়ার পরে
- কল সাইট:
  - `src/Admin.php` (filter)

### admin.mounts.list

- ধরন: filter
- আর্গুমেন্ট: mounts
- কখন: মাউন্ট পয়েন্টের তালিকা ফেরত পাঠানোর আগে
- কল সাইট:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- ধরন: filter
- আর্গুমেন্ট: grid
- কখন: অ্যাডমিনের «অনুমতি» পৃষ্ঠার ম্যাট্রিক্স ডেটা একত্রিত হওয়ার পরে; ফেরত দেওয়া অ্যারে সরাসরি API রেসপন্স হিসেবে ব্যবহৃত হয়
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- ধরন: filter
- আর্গুমেন্ট: html, slug, page, tab
- কখন: প্লাগইন অ্যাডমিন পৃষ্ঠা রেন্ডার হওয়ার আগে
- কল সাইট:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- ধরন: filter
- আর্গুমেন্ট: payload, request, user
- কখন: পুনরুদ্ধার টিকিটের বিবরণ ফেরত পাঠানোর আগে
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- ধরন: filter
- আর্গুমেন্ট: payload
- কখন: সাইট সেটিংস পৃষ্ঠার ডেটা
- কল সাইট:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- ধরন: run
- আর্গুমেন্ট: policy, backend, adminId, apiEnabled
- কখন: সাইট সেটিংস সংরক্ষণের পরে
- কল সাইট:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- ধরন: filter
- আর্গুমেন্ট: props, adminId
- কখন: অ্যাডমিন SPA-এর প্রাথমিক ডেটা
- কল সাইট:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- ধরন: filter
- আর্গুমেন্ট: tests, context
- কখন: সাইট স্বাস্থ্য পরীক্ষার তালিকা
- কল সাইট:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- ধরন: run
- আর্গুমেন্ট: userId, adminId
- কখন: অ্যাডমিন অ্যাডমিন এলাকায় সরাসরি একটি অ্যাকাউন্ট তৈরি করার পরে
- কল সাইট:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- ধরন: filter
- আর্গুমেন্ট: payload, userId, user, admin
- কখন: ব্যবহারকারীর বিবরণ ফেরত পাঠানোর আগে
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- ধরন: run
- আর্গুমেন্ট: userId, groups, oldGroups, actorId
- কখন: অ্যাডমিন এলাকায় কোনো ব্যবহারকারীর গ্রুপ পরিবর্তনের পরে; `groups` হলো গ্রুপের নামের নতুন তালিকা, `oldGroups` হলো আগের অবস্থা
- কল সাইট:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- ধরন: run
- আর্গুমেন্ট: userId, role, adminId
- কখন: অ্যাডমিন প্রশাসক ভূমিকা প্রদান বা প্রত্যাহার করার পরে
- কল সাইট:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- ধরন: run
- আর্গুমেন্ট: userId, status, adminId
- কখন: অ্যাডমিন একটি অ্যাকাউন্ট সক্রিয় বা নিষ্ক্রিয় করার পরে
- কল সাইট:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- ধরন: filter
- আর্গুমেন্ট: data, admin
- কখন: ব্যবহারকারীর তালিকার সম্পূর্ণ পেলোড ফেরত পাঠানোর আগে
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- ধরন: filter
- আর্গুমেন্ট: filters, context
- কখন: ব্যবহারকারীর তালিকার ফিল্টার অপশন
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- ধরন: filter
- আর্গুমেন্ট: query, admin
- কখন: ব্যবহারকারীর তালিকা ক্যোয়ারির আগে (select / from / where / params / order / limit / offset)
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- ধরন: filter
- আর্গুমেন্ট: rows
- কখন: ব্যবহারকারীর তালিকা ফেরত পাঠানোর আগে
- কল সাইট:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- ধরন: filter
- আর্গুমেন্ট: sorts, context
- কখন: ব্যবহারকারীর তালিকার সর্ট অপশন
- কল সাইট:
  - `controllers/AdminController.php` (filter)

