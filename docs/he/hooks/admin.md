# הוקס: ניהול

> עמוד זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי הקוד — עריכות ידניות יוחלפו.
>
> מקור: `docs-internal/docmeta/hooks.json` ונקודות הקריאה `Hooks::filter` / `Hooks::emit` בקוד

## הוקס בקבוצה זו

| הוק | סוג | ארגומנטים | מתי |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | לפני החזרת פרטי האפליקציה |
| `admin.apps.list` | filter | apps | לפני החזרת רשימת האפליקציות |
| `admin.dashboard.cards` | filter | cards, stats | כרטיסי סטטיסטיקה של לוח המחוונים |
| `admin.dashboard.data` | filter | data, admin | לפני החזרת חבילת הנתונים המלאה של לוח המחוונים |
| `admin.dashboard.news` | filter | items, context | כרטיס חדשות של לוח המחוונים |
| `admin.dashboard.online` | filter | online | משתמשים מחוברים בלוח המחוונים |
| `admin.dashboard.recent_logs` | filter | rows | פעילות אחרונה בלוח המחוונים |
| `admin.dashboard.site` | filter | site | בלוק מידע על האתר בלוח המחוונים |
| `admin.dashboard.stats` | filter | stats, context | לאחר איסוף נתוני הסטטיסטיקה של לוח המחוונים (context.today הוא היום 00:00 UTC באזור הזמן של האתר) |
| `admin.logs.rows` | filter | rows | לפני החזרת רשימת יומן הפעילות |
| `admin.menu.items` | filter | items | לאחר איסוף תפריט סרגל הצד של הניהול |
| `admin.mounts.list` | filter | mounts | לפני החזרת רשימת נקודות ההרכבה |
| `admin.permissions.grid` | filter | grid | לאחר איסוף נתוני המטריצה של עמוד «הרשאות» בניהול; המערך המוחזר משמש ישירות כתגובת ה-API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | לפני עיבוד עמוד הניהול של התוסף |
| `admin.recovery.detail` | filter | payload, request, user | לפני החזרת פרטי כרטיס השחזור |
| `admin.settings.data` | filter | payload | נתוני עמוד הגדרות האתר |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | לאחר שמירת הגדרות האתר |
| `admin.shell.props` | filter | props, adminId | נתונים ראשוניים של SPA הניהול |
| `admin.site_health.tests` | filter | tests, context | רשימת בדיקות תקינות האתר |
| `admin.user.created` | run | userId, adminId | לאחר שמנהל יוצר חשבון ישירות באזור הניהול |
| `admin.user.detail` | filter | payload, userId, user, admin | לפני החזרת פרטי המשתמש |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | לאחר שינוי קבוצות של משתמש באזור הניהול; `groups` היא רשימת שמות הקבוצות החדשה, ו-`oldGroups` מה שהיה לפני כן |
| `admin.user.role_changed` | run | userId, role, adminId | לאחר שמנהל מעניק או מבטל את תפקיד המנהל |
| `admin.user.status_changed` | run | userId, status, adminId | לאחר שמנהל מפעיל או משבית חשבון |
| `admin.users.data` | filter | data, admin | לפני החזרת חבילת הנתונים המלאה של רשימת המשתמשים |
| `admin.users.filters` | filter | filters, context | אפשרויות סינון של רשימת המשתמשים |
| `admin.users.query` | filter | query, admin | לפני שאילתת רשימת המשתמשים (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | לפני החזרת רשימת המשתמשים |
| `admin.users.sorts` | filter | sorts, context | אפשרויות מיון של רשימת המשתמשים |

## נקודות קריאה

### admin.apps.detail

- סוג: filter
- ארגומנטים: app, clientId
- מתי: לפני החזרת פרטי האפליקציה
- נקודות קריאה:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- סוג: filter
- ארגומנטים: apps
- מתי: לפני החזרת רשימת האפליקציות
- נקודות קריאה:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- סוג: filter
- ארגומנטים: cards, stats
- מתי: כרטיסי סטטיסטיקה של לוח המחוונים
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- סוג: filter
- ארגומנטים: data, admin
- מתי: לפני החזרת חבילת הנתונים המלאה של לוח המחוונים
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- סוג: filter
- ארגומנטים: items, context
- מתי: כרטיס חדשות של לוח המחוונים
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- סוג: filter
- ארגומנטים: online
- מתי: משתמשים מחוברים בלוח המחוונים
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- סוג: filter
- ארגומנטים: rows
- מתי: פעילות אחרונה בלוח המחוונים
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- סוג: filter
- ארגומנטים: site
- מתי: בלוק מידע על האתר בלוח המחוונים
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- סוג: filter
- ארגומנטים: stats, context
- מתי: לאחר איסוף נתוני הסטטיסטיקה של לוח המחוונים (context.today הוא היום 00:00 UTC באזור הזמן של האתר)
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- סוג: filter
- ארגומנטים: rows
- מתי: לפני החזרת רשימת יומן הפעילות
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- סוג: filter
- ארגומנטים: items
- מתי: לאחר איסוף תפריט סרגל הצד של הניהול
- נקודות קריאה:
  - `src/Admin.php` (filter)

### admin.mounts.list

- סוג: filter
- ארגומנטים: mounts
- מתי: לפני החזרת רשימת נקודות ההרכבה
- נקודות קריאה:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- סוג: filter
- ארגומנטים: grid
- מתי: לאחר איסוף נתוני המטריצה של עמוד «הרשאות» בניהול; המערך המוחזר משמש ישירות כתגובת ה-API
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- סוג: filter
- ארגומנטים: html, slug, page, tab
- מתי: לפני עיבוד עמוד הניהול של התוסף
- נקודות קריאה:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- סוג: filter
- ארגומנטים: payload, request, user
- מתי: לפני החזרת פרטי כרטיס השחזור
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- סוג: filter
- ארגומנטים: payload
- מתי: נתוני עמוד הגדרות האתר
- נקודות קריאה:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- סוג: run
- ארגומנטים: policy, backend, adminId, apiEnabled
- מתי: לאחר שמירת הגדרות האתר
- נקודות קריאה:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- סוג: filter
- ארגומנטים: props, adminId
- מתי: נתונים ראשוניים של SPA הניהול
- נקודות קריאה:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- סוג: filter
- ארגומנטים: tests, context
- מתי: רשימת בדיקות תקינות האתר
- נקודות קריאה:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- סוג: run
- ארגומנטים: userId, adminId
- מתי: לאחר שמנהל יוצר חשבון ישירות באזור הניהול
- נקודות קריאה:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- סוג: filter
- ארגומנטים: payload, userId, user, admin
- מתי: לפני החזרת פרטי המשתמש
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- סוג: run
- ארגומנטים: userId, groups, oldGroups, actorId
- מתי: לאחר שינוי קבוצות של משתמש באזור הניהול; `groups` היא רשימת שמות הקבוצות החדשה, ו-`oldGroups` מה שהיה לפני כן
- נקודות קריאה:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- סוג: run
- ארגומנטים: userId, role, adminId
- מתי: לאחר שמנהל מעניק או מבטל את תפקיד המנהל
- נקודות קריאה:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- סוג: run
- ארגומנטים: userId, status, adminId
- מתי: לאחר שמנהל מפעיל או משבית חשבון
- נקודות קריאה:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- סוג: filter
- ארגומנטים: data, admin
- מתי: לפני החזרת חבילת הנתונים המלאה של רשימת המשתמשים
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- סוג: filter
- ארגומנטים: filters, context
- מתי: אפשרויות סינון של רשימת המשתמשים
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- סוג: filter
- ארגומנטים: query, admin
- מתי: לפני שאילתת רשימת המשתמשים (select / from / where / params / order / limit / offset)
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- סוג: filter
- ארגומנטים: rows
- מתי: לפני החזרת רשימת המשתמשים
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- סוג: filter
- ארגומנטים: sorts, context
- מתי: אפשרויות מיון של רשימת המשתמשים
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

