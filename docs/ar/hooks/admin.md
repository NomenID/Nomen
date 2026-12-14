# الخطافات: لوحة الإدارة

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد توليدها بعد تغيير الكود — ستُستبدل التعديلات اليدوية.
>
> المصدر: `docs-internal/docmeta/hooks.json` ومواضع استدعاء `Hooks::filter` / `Hooks::emit` في الكود

## خطافات هذه المجموعة

| الخطاف | النوع | الوسائط | متى |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | قبل إرجاع تفاصيل التطبيق |
| `admin.apps.list` | filter | apps | قبل إرجاع قائمة التطبيقات |
| `admin.dashboard.cards` | filter | cards, stats | بطاقات إحصائيات لوحة المعلومات |
| `admin.dashboard.data` | filter | data, admin | قبل إرجاع حزمة بيانات لوحة المعلومات كاملة |
| `admin.dashboard.news` | filter | items, context | بطاقة الأخبار في لوحة المعلومات |
| `admin.dashboard.online` | filter | online | المستخدمون المتصلون في لوحة المعلومات |
| `admin.dashboard.recent_logs` | filter | rows | النشاط الأخير في لوحة المعلومات |
| `admin.dashboard.site` | filter | site | كتلة معلومات الموقع في لوحة المعلومات |
| `admin.dashboard.stats` | filter | stats, context | بعد تجميع أرقام الإحصائيات في لوحة المعلومات (context.today هو اليوم 00:00 UTC حسب المنطقة الزمنية للموقع) |
| `admin.logs.rows` | filter | rows | قبل إرجاع قائمة سجل النشاط |
| `admin.menu.items` | filter | items | بعد تجميع قائمة الشريط الجانبي للوحة الإدارة |
| `admin.mounts.list` | filter | mounts | قبل إرجاع قائمة نقاط التركيب |
| `admin.permissions.grid` | filter | grid | بعد تجميع بيانات المصفوفة لصفحة «الأذونات» في لوحة الإدارة؛ تُستخدم المصفوفة المُرجعة مباشرةً كاستجابة الواجهة |
| `admin.plugin.page.body` | filter | html, slug, page, tab | قبل عرض صفحة لوحة إدارة الإضافة |
| `admin.recovery.detail` | filter | payload, request, user | قبل إرجاع تفاصيل تذكرة الاسترداد |
| `admin.settings.data` | filter | payload | بيانات صفحة إعدادات الموقع |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | بعد حفظ إعدادات الموقع |
| `admin.shell.props` | filter | props, adminId | البيانات الأولية لـ SPA في لوحة الإدارة |
| `admin.site_health.tests` | filter | tests, context | قائمة اختبارات صحة الموقع |
| `admin.user.created` | run | userId, adminId | بعد أن ينشئ المدير حسابًا مباشرةً في لوحة الإدارة |
| `admin.user.detail` | filter | payload, userId, user, admin | قبل إرجاع تفاصيل المستخدم |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | بعد تغيير مجموعات مستخدم في لوحة الإدارة؛ `groups` هي قائمة أسماء المجموعات الجديدة و`oldGroups` ما كانت عليه قبل التغيير |
| `admin.user.role_changed` | run | userId, role, adminId | بعد أن يمنح المدير صلاحية المدير أو يسحبها |
| `admin.user.status_changed` | run | userId, status, adminId | بعد أن يقوم المدير بتمكين الحساب أو تعطيله |
| `admin.users.data` | filter | data, admin | قبل إرجاع حزمة بيانات قائمة المستخدمين كاملة |
| `admin.users.filters` | filter | filters, context | خيارات عوامل تصفية قائمة المستخدمين |
| `admin.users.query` | filter | query, admin | قبل استعلام قائمة المستخدمين (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | قبل إرجاع قائمة المستخدمين |
| `admin.users.sorts` | filter | sorts, context | خيارات فرز قائمة المستخدمين |

## مواضع الاستدعاء

### admin.apps.detail

- النوع: filter
- الوسائط: app, clientId
- متى: قبل إرجاع تفاصيل التطبيق
- مواضع الاستدعاء:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- النوع: filter
- الوسائط: apps
- متى: قبل إرجاع قائمة التطبيقات
- مواضع الاستدعاء:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- النوع: filter
- الوسائط: cards, stats
- متى: بطاقات إحصائيات لوحة المعلومات
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- النوع: filter
- الوسائط: data, admin
- متى: قبل إرجاع حزمة بيانات لوحة المعلومات كاملة
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- النوع: filter
- الوسائط: items, context
- متى: بطاقة الأخبار في لوحة المعلومات
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- النوع: filter
- الوسائط: online
- متى: المستخدمون المتصلون في لوحة المعلومات
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- النوع: filter
- الوسائط: rows
- متى: النشاط الأخير في لوحة المعلومات
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- النوع: filter
- الوسائط: site
- متى: كتلة معلومات الموقع في لوحة المعلومات
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- النوع: filter
- الوسائط: stats, context
- متى: بعد تجميع أرقام الإحصائيات في لوحة المعلومات (context.today هو اليوم 00:00 UTC حسب المنطقة الزمنية للموقع)
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- النوع: filter
- الوسائط: rows
- متى: قبل إرجاع قائمة سجل النشاط
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- النوع: filter
- الوسائط: items
- متى: بعد تجميع قائمة الشريط الجانبي للوحة الإدارة
- مواضع الاستدعاء:
  - `src/Admin.php` (filter)

### admin.mounts.list

- النوع: filter
- الوسائط: mounts
- متى: قبل إرجاع قائمة نقاط التركيب
- مواضع الاستدعاء:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- النوع: filter
- الوسائط: grid
- متى: بعد تجميع بيانات المصفوفة لصفحة «الأذونات» في لوحة الإدارة؛ تُستخدم المصفوفة المُرجعة مباشرةً كاستجابة الواجهة
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- النوع: filter
- الوسائط: html, slug, page, tab
- متى: قبل عرض صفحة لوحة إدارة الإضافة
- مواضع الاستدعاء:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- النوع: filter
- الوسائط: payload, request, user
- متى: قبل إرجاع تفاصيل تذكرة الاسترداد
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- النوع: filter
- الوسائط: payload
- متى: بيانات صفحة إعدادات الموقع
- مواضع الاستدعاء:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- النوع: run
- الوسائط: policy, backend, adminId, apiEnabled
- متى: بعد حفظ إعدادات الموقع
- مواضع الاستدعاء:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- النوع: filter
- الوسائط: props, adminId
- متى: البيانات الأولية لـ SPA في لوحة الإدارة
- مواضع الاستدعاء:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- النوع: filter
- الوسائط: tests, context
- متى: قائمة اختبارات صحة الموقع
- مواضع الاستدعاء:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- النوع: run
- الوسائط: userId, adminId
- متى: بعد أن ينشئ المدير حسابًا مباشرةً في لوحة الإدارة
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- النوع: filter
- الوسائط: payload, userId, user, admin
- متى: قبل إرجاع تفاصيل المستخدم
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- النوع: run
- الوسائط: userId, groups, oldGroups, actorId
- متى: بعد تغيير مجموعات مستخدم في لوحة الإدارة؛ `groups` هي قائمة أسماء المجموعات الجديدة و`oldGroups` ما كانت عليه قبل التغيير
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- النوع: run
- الوسائط: userId, role, adminId
- متى: بعد أن يمنح المدير صلاحية المدير أو يسحبها
- مواضع الاستدعاء:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- النوع: run
- الوسائط: userId, status, adminId
- متى: بعد أن يقوم المدير بتمكين الحساب أو تعطيله
- مواضع الاستدعاء:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- النوع: filter
- الوسائط: data, admin
- متى: قبل إرجاع حزمة بيانات قائمة المستخدمين كاملة
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- النوع: filter
- الوسائط: filters, context
- متى: خيارات عوامل تصفية قائمة المستخدمين
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- النوع: filter
- الوسائط: query, admin
- متى: قبل استعلام قائمة المستخدمين (select / from / where / params / order / limit / offset)
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- النوع: filter
- الوسائط: rows
- متى: قبل إرجاع قائمة المستخدمين
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- النوع: filter
- الوسائط: sorts, context
- متى: خيارات فرز قائمة المستخدمين
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)

