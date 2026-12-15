# Hook: תוכן ו-API של האתר

> דף זה נוצר על ידי `code-scripts/docgen.php`; צרו אותו מחדש לאחר שינוי בקוד — עריכות ידניות יוחלפו.
>
> מקור: `docs-internal/docmeta/hooks.json` ונקודות הקריאה של `Hooks::filter` / `Hooks::emit` בקוד

## הוקס בקבוצה זו

| Hook | סוג | ארגומנטים | מתי |
|---|---|---|---|
| `activity.levels` | filter | levels | לפני כתיבה/הצגה של יומן הפעילות; הפלאגין מוסיף צבעים משלו באמצעות «שם פעולה => white|blue|amber|red» |
| `api.request` | filter | params | אחרי מיזוג הפרמטרים של `/nomen-api` (`$_GET` + `$_POST`) וסינון הסוגים, לפני בדיקת format / action; אפשר לשנות פרמטרים או לנתב לפי action |
| `api.response` | filter | data | לפני קידוד התגובה הרגילה של `/nomen-api` ל-JSON; תגובות שגיאה (`api.error`) לא עוברות כאן |
| `api.siteinfo` | filter | info, siprops, params | לאחר הרכבת ה-siteinfo של `/nomen-api` |
| `app.shell.props` | filter | props, userId, page | לאחר שמעטפת ה-SPA של אזור היישומים מרכיבה את כל ה-props (viewer / brand / footerHtml / csrf / locales / page); משותף ל-`/api/app/*` ולטעינה הראשונה, ו-`page` הוא מערך page / data של העמוד הנוכחי. החזרת ערך שאינו null מחליפה את כל ה-props |
| `asset.base_url` | filter | base, kind, config | כאשר `Assets::url()` קובע את הבסיס לסוג משאב; `base` הוא הקידומת שחושבה מ-`config/assets.php` ו-`asset.kinds` (מחרוזת ריקה = נתיב יחסי לאתר), `config` הוא מערך ההגדרות שנטען. החזירו non-null כדי לעקוף את הבסיס |
| `asset.deleted` | run | kind, file, context | לאחר מחיקה ממשית של קובץ מקומי ישן; כרגע מופעל בעת החלפת אווטר, `context` מכיל user_id |
| `asset.kinds` | filter | kinds | בעת קריאת טבלת סוגי המשאבים שהועלו; `kinds` ממפה סוג => קידומת ברירת מחדל של האתר (כברירת מחדל avatars / develops / recovery); תוספים יכולים להוסיף סוגים או לשנות את הקידומת שלהם |
| `asset.stored` | run | kind, file, context | לאחר כתיבת קובץ שהועלה; `file` יחסי ל-`/assets/<kind>/` (קבצים מצורפים של שחזור משתמשים ב-`מזהה בקשה/שם קובץ`), `context` נושא מידע מקור (לאווטרים יש user_id / previous; לקבצים מצורפים יש request_id / name) |
| `asset.url` | filter | url, kind, path, context | כאשר נוצרת כתובת URL של משאב שהועלה (אווטרים, סמלי אפליקציות / כניסה, קבצים מצורפים של שחזור חשבון); `url` היא כתובת ה-URL הסופית שכבר הורכבה, `kind` הוא `avatars` / `develops` / `recovery`, `path` יחסי ל-`/assets/<kind>/`, `context` מכיל `base` (קידומת חיצונית, מחרוזת ריקה = יחסי לאתר). החזירו non-null כדי להחליף את כתובת ה-URL הסופית |
| `bot.action` | filter | actions | לאחר הרכבת רשימת הפעולות BotKey של האתר; הפלאגין יכול לרשום, להחליף או להסיר פעולות |
| `bot.action.approval` | filter | needs, action, key, input | לפני קבלת ההחלטה אם פעולה צריכה לעבור אישור; החזרת true כופה אישור, false מבצע ישירות (גם פעולות destructive מבוצעות ישירות) |
| `bot.approval.decide` | run | approval, approved | לאחר שהמשתמש אישר או דחה אישור BotKey |
| `bot.approval.ttl` | filter | seconds, key, scope, action | בעת יצירת אירוע אישור; מתאים את תקופת התוקף, הליבה מגבילה ל-60–3600 שניות |
| `bot.clients` | filter | clients | בעת קריאת המיפוי «לקוח OAuth → פלטפורמות ניתנות להנפקה»; הפלאגין יכול להוסיף לקוחות משלו בלי לשנות את הגדרות האתר |
| `bot.event` | run | event | לאחר כתיבת אירוע BotKey; `event` הוא המערך הגולמי (ללא המפתח הסודי המקורי) |
| `bot.key.create` | filter | plan, user, clientId | לפני יצירת BotKey; `plan` כולל name / platforms / expires_at / full_access; הפלאגין יכול להחמיר או לדחות באמצעות זריקת חריגה; לאחר השינוי הליבה עדיין מאמתת מחדש |
| `bot.key.created` | run | key, user | לאחר כתיבת ה-BotKey למסד הנתונים; `key` הוא שורת מסד הנתונים (ללא המפתח הסודי), הפלאגין יכול לשלוח התראה או לסנכרן בשלב זה |
| `bot.key.deleted` | run | key, userId | לאחר מחיקת BotKey שבוטלה/שפג תוקפה; יומן הפעילות ורשומות האישור נשמרים |
| `bot.key.revoked` | run | key | לאחר ביטול BotKey |
| `bot.key.updated` | run | key, before, userId | לאחר שינוי השם/הפלטפורמה/ההרשאות של BotKey; `before` הוא ה-publicRow שלפני השינוי |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | בעת בדיקה אם מפתח יכול לפעול על משאב; סוגי משאבים שאינם sites (פרויקטים/מאגרים/ערוצים) משתמשים בהרחבה זו |
| `bot.resources` | filter | items, audience, user, meta | בעת הרכבת רשימת המשאבים של פלטפורמה בעמוד ההנפקה; החזרת מערך (אפילו ריק) מעבירה את השליטה לפלאגין; החזרת null מפעילה את ה-provider מהגדרות האתר |
| `bot.scopes` | filter | audiences | לאחר הרכבת קטלוג ה-audience/scope של BotKey; הפלאגין יכול להוסיף scope של אתרי המערכת האקולוגית או לשנות label/risk |
| `bot.verify` | filter | result, key, client | לאחר הרכבת תגובת האימות של BotKey באתר המשאבים, לפני החזרתה; הפלאגין יכול לשנות את ההכרעה (טווחי IP, רמת סיכון) |
| `brand.data` | filter | data | לאחר ש-`Brand::all()` טוען לראשונה את `config/brand.php`; `data` הוא מערך הגדרות המותג המלא; החזרת מערך מחליפה אותו; מסונן פעם אחת ונשמר במטמון |
| `error.page` | filter | html, code, message, id | לאחר שעמוד השגיאה העצמאי מייצר HTML ולפני הפלט (`ErrorPage::show()` / חריגות שלא נתפסו / שגיאות קטלניות); `id` קיים רק ב-5xx במצב לא-דיבאג. החזרת מחרוזת מחליפה את כל ה-HTML של העמוד |
| `gate.check` | filter | allowed, ability, userId, context | לאחר שחושבה הכרעת הקבוצה על ידי `Gate::userCan()`; הפלאגין יכול לשנות את ההכרעה (לפי טווח IP, לפי מתג של האתר); החזרת ערך בוליאני עוקפת את התוצאה |
| `gate.groups` | filter | groups, userId | לאחר ש-`Gate::userGroups()` קורא את הקבוצות ממסד הנתונים ולפני הכרעת ההרשאה; `groups` היא רשימת שמות קבוצות (לאנונימי יש רק `*`), ותוספים יכולים להוסיף או להסיר קבוצות לפי מקור חיצוני (מיפוי SSO ארגוני, זהות לפי טווח IP וכו'), החזרת מערך מחליפה; שמות קבוצה לא חוקיים מתעלמים מהם |
| `http.headers` | filter | headers, kind | לפני פלט התגובה; `kind` הוא `view`/`json`/`redirect`. יש להחזיר מערך `名称 => 值`; אם הערך הוא מערך, נשלחות מספר כותרות באותו שם. רק להוסיף כותרות, לא לשנות קוד סטטוס |
| `login.methods` | filter | methods | בעת הרכבת דרכי ההתחברות בעמוד ההתחברות; הפלאגין מחזיר ערכים לרישום דרכי התחברות משלו (id/label טקסט מוכן/url כניסה/logo אופציונלי/by שם התצוגה של הפלאגין); עמוד ההתחברות מציג אותן כאופציות נפרדות, וניתן להגדיר אחת כדרך ברירת מחדל |
| `nomencode.cache.key` | filter | key, text, context | לפני ניתוח NomenCode; יש להחזיר מפתח מטמון מותאם אישית; כברירת מחדל הוא נוצר לפי טבלת ההנחיות וגיבוב הטקסט |
| `nomencode.cache.ttl` | filter | ttl, context | לפני ניתוח NomenCode; יש להחזיר את מספר שניות המטמון, 0 אומר שאין מטמון הפעם. `context` הוא ההקשר שהועבר על ידי הקורא |
| `nomencode.directives` | filter | directives | בעת הרכבת טבלת ההנחיות של NomenCode; יש להחזיר `name => ['bare' => bool, 'strip' => bool]` או רשימת שמות; רק הנחיות שנרשמו מנותחות |
| `nomencode.functions` | filter | functions | בעת הרכבת טבלת הפונקציות של NomenCode; יש להחזיר `name => callable`; הפלאגין יכול להוסיף פונקציות מקוריות `{name:arg|arg}` |
| `nomencode.link` | filter | url, target, context | בעת ניתוח קישור פנימי מקורי `{link:目标}`; יש להחזיר מחרוזת URL; החזרת null משמעותה שלא פוענח (מוצג כקישור אדום) |
| `nomencode.link.cache.key` | filter | key, target, context | מפתח מטמון לניתוח קישורים פנימיים; כשההקשר משפיע על תוצאת הניתוח יש להוסיף אותו למפתח |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | מטמון ניתוח קישורים פנימיים; יש להחזיר שניות, 0 אומר אין מטמון הפעם |
| `nomencode.parse` | filter | parsed, context | לאחר השלמת ניתוח NomenCode או פגיעה במטמון; יש להחזיר את המבנה `text`/`directives`, וניתן לשכתב את התוצאה |
| `nomencode.render` | filter | html, context | לאחר עיבוד NomenCode ל-HTML, לפני ההחזרה; אפשר לשנות את כל התוצאה |
| `nomencode.render.cache.key` | filter | key, text, context | מפתח מטמון לעיבוד NomenCode; כשההקשר משפיע על הפלט יש להוסיף אותו למפתח |
| `nomencode.render.cache.ttl` | filter | ttl, context | מטמון עיבוד NomenCode; יש להחזיר שניות, 0 אומר אין מטמון הפעם |
| `nomencode.tags` | filter | tags | בעת הרכבת טבלת התגים של NomenCode; יש להחזיר `name => callable`; הפלאגין יכול להוסיף תגים מקוריים `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | בעת הרחבת `{{名称|参数}}` מקבלים את גוף התבנית; הפרמטרים הם שם התבנית וההקשר; יש להחזיר מחרוזת כמקור הגוף, והחזרת null משמעותה שאין תבנית כזו (הטקסט המקורי נשמר) |
| `nomencode.template.signature` | filter | signature | לאחר שינוי בגוף התבנית, מבטל מטמוני ניתוח/עיבוד ישנים; יש להחזיר מחרוזת שמייצגת את גרסת התבנית הנוכחית |
| `pages.admin.editor.extras` | filter | html, page | מתחת לעורך ה-Markdown בלוח הניהול של פלאגין Pages; ערך ההחזרה מוצג כפי שהוא, כדי להוסיף קטעי טופס נוספים לעורך |
| `pages.content.before_save` | filter | data, existing, isNew | לפני כתיבה למסד הנתונים על ידי פלאגין Pages; אפשר לשנות שדות |
| `pages.content.deleted` | run | pageId, page, userId | לפני מחיקה על ידי פלאגין Pages |
| `pages.content.saved` | run | pageId, data, isNew, userId | לאחר שמירה על ידי פלאגין Pages |
| `permissions.changed` | run | event, context | לאחר שמירת שינויים בכללי הרשאות / החלת תפקידים / קבוצות מותאמות אישית / שיוך משתמשים; `event` הוא `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, ו-`context` נושא את השדות המתאימים group, ability, allowed, label, user_id, actor_id וכו'; תוספים יכולים על סמך זה לנקות מטמון או לסנכרן מערכות חיצוניות |
| `plugin.disabled` | run | slug, manifest | לאחר השלמת השבתת הפלאגין, אחרי שנכתבה מחדש רשימת ה-enabled; הנתונים וההגדרות עדיין קיימים |
| `plugin.enabled` | run | slug, manifest, firstTime | לאחר השלמת הפעלת הפלאגין, אחרי שנכתבה מחדש רשימת ה-enabled; `firstTime` מציין אם זו התקנה ראשונה |
| `plugin.installed` | run | slug, manifest | לאחר הפעלה ראשונה של הפלאגין והרצת קריאת ה-install (`plugins enable`; לא בכל בקשה) |
| `plugin.settings.saved` | run | slug, changed, before | לאחר כתיבה מוצלחת של הגדרות הפלאגין; `changed` מכיל רק את המפתחות שבאמת השתנו, `before` הוא הערך המלא שלפני השמירה |
| `plugin.uninstalled` | run | slug, purge | לאחר הסרת התקנת הפלאגין; `purge` כ-true מציין שקובץ התצורה של האתר נמחק |
| `plugin.upgraded` | run | slug, from, to, manifest | לאחר שינוי מספר הגרסה של הפלאגין והרצת ההגירות וקריאת ה-upgrade (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | לפני ביצוע הפעולה בעת סקירת בקשת שחזור על ידי מנהל (אישור/דחייה/שליחה חוזרת של הקישור); `context` מכיל action (`approve`/`reject`/`resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | לפני כתיבת הערעור על שחזור למסד הנתונים ושליחת ההודעה; `context` מכיל user_id, username, account_email, contact_email, description, birth_match/gender_match, attachments, ip, user_agent. block מחזיר לעמוד הערעור ושומר את התוכן שמולא |
| `response.html` | filter | html, layout | לאחר עיבוד פריסת העמוד, אחרי `Url::filterHtml`, לפני הפלט; מתאים לטיפולים ברמת עמוד שלם כמו הזרקת סקריפטי אנליטיקה או שינוי קישורים בכל האתר |
| `response.json` | filter | data, status, context | לפני ש-`Response::json()` מקודד את הפלט; כל ממשקי ה-JSON שעוברים דרך Response (כולל /api/app/*, ממשקי ניהול, תגובות העלאה וקאפצ'ה) עוברים כאן. `context` הוא method / path / ajax; החזרת ערך שאינו null מחליפה את נתוני התגובה, וקוד הסטטוס אינו משתנה כאן |
| `response.minify` | filter | enabled, layout | לפני פלט ה-HTML של העמוד; החזרת false מדלגת על דחיסת הרווחים וההזחות בין התגים; התוכן בתוך `pre`/`textarea`/`script`/`style` אינו מושפע |
| `response.redirect` | filter | url, status, context | לפני ש-`Response::redirect()` שולח את כותרת Location; `url` כבר עבר דרך `Url::to()`, ו-`context` הוא method / path / ajax. החזרת מחרוזת לא ריקה מחליפה את כתובת ההפניה הסופית |
| `robots.txt` | filter | body | לפני פלט `/robots.txt`; יש להחזיר את התוכן המלא |
| `schedule.budget` | filter | budget | בתחילת `schedule run`; יש להחזיר את מספר השניות שפעימה זו רשאית לתפוס, מינימום 5 שניות |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | לאחר ש-`Schedule::soon()` כתב את המשימה לטבלת התור; `rowId` הוא מזהה שורת התור |
| `schedule.handlers` | filter | handlers | לפני ביצוע משימת תור חד-פעמית; יש להחזיר `id => callable(payload)`; רק משימות שנרשמו יכולות להיכנס לתור לדקה הבאה באמצעות `Schedule::soon()` |
| `schedule.run.after` | run | lines | בסיום `schedule run`; `lines` הם שורות היומן שיודפסו הפעם |
| `schedule.run.before` | run | budget | בתחילת `schedule run`, לפני ביצוע כל משימה; `budget` הוא תקציב הזמן של הרצה זו |
| `schedule.task.after` | run | id, source, status, error, seconds | לאחר ביצוע משימה רגילה או משימת תור; `status` הוא `ok`/`skipped`/`error` |
| `schedule.task.before` | run | id, source, payload | לפני ביצוע משימה רגילה או משימת תור; `source` הוא `task`/`queue`; החזרת false מדלגת על משימה זו |
| `schedule.tasks` | filter | tasks | בעת הרכבת רשימת המשימות המתוזמנות (`schedule run`, עמוד ההגדרות בלוח הניהול); יש להחזיר ערכים לרישום המשימות של הפלאגין; המזהה משתמש ב-`slug.name`, המרווח נכתב כ-`every` (שניות) או `daily_at` (HH:MM), ו-`run` הוא הקריאה (callback) |
| `site.settings.get` | filter | value, key, default | כש-`Settings::get()` קורא הגדרת אתר אחת; `value` הוא ערך מסד הנתונים או ברירת המחדל, `key` הוא שם ההגדרה, ו-`default` הוא ברירת המחדל שהועברה; החזרת ערך שאינו null מחליפה את התוצאה |
| `sitemap.xml` | filter | xml | לפני פלט `/sitemap.xml`; יש להחזיר את ה-XML המלא |
| `sudo.commands` | filter | commands, actorId | בעת הרכבת טבלת הפקודות של מסוף ה-sudo (מסוף הניהול, `php bin/nomen sudo`); יש להחזיר «שם פקודה => ערך» כדי להוסיף פקודות משלו; ה-`run` של הערך הוא `(Commander $shell, array $args, array $flags)`, ו-`actorId` הוא החשבון הנוכחי |
| `update.completed` | run | from, to, info | הבקשה הרגילה הראשונה של האתר לאחר עדכון אוטומטי מוצלח (הפלאגינים הופעלו עם הקוד החדש); לא מופעל בתוך תהליך העדכון; כל עדכון מופעל רק פעם אחת |
| `update.preflight` | filter | reason, offer, current | לפני שהעדכון האוטומטי מוריד ובודק את החבילה ומחליף את הקבצים; החזרת מחרוזת לא ריקה עוצרת את העדכון (בשלב זה הפלאגינים עדיין על הקוד הישן, הקבצים ומסד הנתונים שלמים, והעצירה בטוחה) |
| `upload.allowed_mimes` | filter | mimes, kind, context | לפני שבדיקת ההעלאה מאמתת את ה-MIME האמיתי (אווטאר kind=avatars, אייקוני יישום / התחברות kind=develops, קבצים מצורפים לשחזור kind=recovery); יש להחזיר מערך של סוגי MIME מותרים; מערך ריק או ערך שאינו מערך מטופל כברירת מחדל |
| `upload.max_bytes` | filter | bytes, kind, context | לפני בדיקת מגבלת גודל קובץ ההעלאה; `bytes` הוא המגבלה המוגדרת / ברירת המחדל (2MB לאווטאר ולאייקונים; קבצים מצורפים לשחזור קוראים את `config/recovery.php`), החזרת מספר שלם חיובי מחליפה אותה; 0 או ערך לא-מספרי מטופל כברירת מחדל |
| `view.data` | filter | data, template, layout | לפני ש-`Response::view()` מרנדר את התבנית; `data` הוא מערך משתני התבנית וניתן להוסיף, להסיר או לשנות; אם הערך המוחזר אינו מערך, הרינדור נעשה עם הנתונים המקוריים |

## נקודות קריאה

### activity.levels

- סוג: filter
- ארגומנטים: levels
- מתי: לפני כתיבה/הצגה של יומן הפעילות; הפלאגין מוסיף צבעים משלו באמצעות «שם פעולה => white|blue|amber|red»
- נקודות קריאה:
  - `src/ActivityLog.php` (filter)

### api.request

- סוג: filter
- ארגומנטים: params
- מתי: אחרי מיזוג הפרמטרים של `/nomen-api` (`$_GET` + `$_POST`) וסינון הסוגים, לפני בדיקת format / action; אפשר לשנות פרמטרים או לנתב לפי action
- נקודות קריאה:
  - `src/Api.php` (filter)

### api.response

- סוג: filter
- ארגומנטים: data
- מתי: לפני קידוד התגובה הרגילה של `/nomen-api` ל-JSON; תגובות שגיאה (`api.error`) לא עוברות כאן
- נקודות קריאה:
  - `src/Api.php` (filter)

### api.siteinfo

- סוג: filter
- ארגומנטים: info, siprops, params
- מתי: לאחר הרכבת ה-siteinfo של `/nomen-api`
- נקודות קריאה:
  - `src/Api/Core.php` (filter)

### app.shell.props

- סוג: filter
- ארגומנטים: props, userId, page
- מתי: לאחר שמעטפת ה-SPA של אזור היישומים מרכיבה את כל ה-props (viewer / brand / footerHtml / csrf / locales / page); משותף ל-`/api/app/*` ולטעינה הראשונה, ו-`page` הוא מערך page / data של העמוד הנוכחי. החזרת ערך שאינו null מחליפה את כל ה-props
- נקודות קריאה:
  - `src/AppData.php` (filter)

### asset.base_url

- סוג: filter
- ארגומנטים: base, kind, config
- מתי: כאשר `Assets::url()` קובע את הבסיס לסוג משאב; `base` הוא הקידומת שחושבה מ-`config/assets.php` ו-`asset.kinds` (מחרוזת ריקה = נתיב יחסי לאתר), `config` הוא מערך ההגדרות שנטען. החזירו non-null כדי לעקוף את הבסיס
- נקודות קריאה:
  - `src/Assets.php` (filter)

### asset.deleted

- סוג: run
- ארגומנטים: kind, file, context
- מתי: לאחר מחיקה ממשית של קובץ מקומי ישן; כרגע מופעל בעת החלפת אווטר, `context` מכיל user_id
- נקודות קריאה:
  - `src/Assets.php` (run)

### asset.kinds

- סוג: filter
- ארגומנטים: kinds
- מתי: בעת קריאת טבלת סוגי המשאבים שהועלו; `kinds` ממפה סוג => קידומת ברירת מחדל של האתר (כברירת מחדל avatars / develops / recovery); תוספים יכולים להוסיף סוגים או לשנות את הקידומת שלהם
- נקודות קריאה:
  - `src/Assets.php` (filter)

### asset.stored

- סוג: run
- ארגומנטים: kind, file, context
- מתי: לאחר כתיבת קובץ שהועלה; `file` יחסי ל-`/assets/<kind>/` (קבצים מצורפים של שחזור משתמשים ב-`מזהה בקשה/שם קובץ`), `context` נושא מידע מקור (לאווטרים יש user_id / previous; לקבצים מצורפים יש request_id / name)
- נקודות קריאה:
  - `src/Assets.php` (run)

### asset.url

- סוג: filter
- ארגומנטים: url, kind, path, context
- מתי: כאשר נוצרת כתובת URL של משאב שהועלה (אווטרים, סמלי אפליקציות / כניסה, קבצים מצורפים של שחזור חשבון); `url` היא כתובת ה-URL הסופית שכבר הורכבה, `kind` הוא `avatars` / `develops` / `recovery`, `path` יחסי ל-`/assets/<kind>/`, `context` מכיל `base` (קידומת חיצונית, מחרוזת ריקה = יחסי לאתר). החזירו non-null כדי להחליף את כתובת ה-URL הסופית
- נקודות קריאה:
  - `src/Assets.php` (filter)

### bot.action

- סוג: filter
- ארגומנטים: actions
- מתי: לאחר הרכבת רשימת הפעולות BotKey של האתר; הפלאגין יכול לרשום, להחליף או להסיר פעולות
- נקודות קריאה:
  - `src/BotActions.php` (filter)

### bot.action.approval

- סוג: filter
- ארגומנטים: needs, action, key, input
- מתי: לפני קבלת ההחלטה אם פעולה צריכה לעבור אישור; החזרת true כופה אישור, false מבצע ישירות (גם פעולות destructive מבוצעות ישירות)
- נקודות קריאה:
  - `src/BotActions.php` (filter, 2 נקודות)

### bot.approval.decide

- סוג: run
- ארגומנטים: approval, approved
- מתי: לאחר שהמשתמש אישר או דחה אישור BotKey
- נקודות קריאה:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- סוג: filter
- ארגומנטים: seconds, key, scope, action
- מתי: בעת יצירת אירוע אישור; מתאים את תקופת התוקף, הליבה מגבילה ל-60–3600 שניות
- נקודות קריאה:
  - `src/BotApprovals.php` (filter)

### bot.clients

- סוג: filter
- ארגומנטים: clients
- מתי: בעת קריאת המיפוי «לקוח OAuth → פלטפורמות ניתנות להנפקה»; הפלאגין יכול להוסיף לקוחות משלו בלי לשנות את הגדרות האתר
- נקודות קריאה:
  - `src/BotScopes.php` (filter)

### bot.event

- סוג: run
- ארגומנטים: event
- מתי: לאחר כתיבת אירוע BotKey; `event` הוא המערך הגולמי (ללא המפתח הסודי המקורי)
- נקודות קריאה:
  - `src/BotEvents.php` (run)

### bot.key.create

- סוג: filter
- ארגומנטים: plan, user, clientId
- מתי: לפני יצירת BotKey; `plan` כולל name / platforms / expires_at / full_access; הפלאגין יכול להחמיר או לדחות באמצעות זריקת חריגה; לאחר השינוי הליבה עדיין מאמתת מחדש
- נקודות קריאה:
  - `src/BotKeys.php` (filter)

### bot.key.created

- סוג: run
- ארגומנטים: key, user
- מתי: לאחר כתיבת ה-BotKey למסד הנתונים; `key` הוא שורת מסד הנתונים (ללא המפתח הסודי), הפלאגין יכול לשלוח התראה או לסנכרן בשלב זה
- נקודות קריאה:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- סוג: run
- ארגומנטים: key, userId
- מתי: לאחר מחיקת BotKey שבוטלה/שפג תוקפה; יומן הפעילות ורשומות האישור נשמרים
- נקודות קריאה:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- סוג: run
- ארגומנטים: key
- מתי: לאחר ביטול BotKey
- נקודות קריאה:
  - `src/BotKeys.php` (run)

### bot.key.updated

- סוג: run
- ארגומנטים: key, before, userId
- מתי: לאחר שינוי השם/הפלטפורמה/ההרשאות של BotKey; `before` הוא ה-publicRow שלפני השינוי
- נקודות קריאה:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- סוג: filter
- ארגומנטים: allowed, key, resource, audience
- מתי: בעת בדיקה אם מפתח יכול לפעול על משאב; סוגי משאבים שאינם sites (פרויקטים/מאגרים/ערוצים) משתמשים בהרחבה זו
- נקודות קריאה:
  - `src/BotScopes.php` (filter)

### bot.resources

- סוג: filter
- ארגומנטים: items, audience, user, meta
- מתי: בעת הרכבת רשימת המשאבים של פלטפורמה בעמוד ההנפקה; החזרת מערך (אפילו ריק) מעבירה את השליטה לפלאגין; החזרת null מפעילה את ה-provider מהגדרות האתר
- נקודות קריאה:
  - `src/BotScopes.php` (filter)

### bot.scopes

- סוג: filter
- ארגומנטים: audiences
- מתי: לאחר הרכבת קטלוג ה-audience/scope של BotKey; הפלאגין יכול להוסיף scope של אתרי המערכת האקולוגית או לשנות label/risk
- נקודות קריאה:
  - `src/BotScopes.php` (filter)

### bot.verify

- סוג: filter
- ארגומנטים: result, key, client
- מתי: לאחר הרכבת תגובת האימות של BotKey באתר המשאבים, לפני החזרתה; הפלאגין יכול לשנות את ההכרעה (טווחי IP, רמת סיכון)
- נקודות קריאה:
  - `controllers/BotApiController.php` (filter)

### brand.data

- סוג: filter
- ארגומנטים: data
- מתי: לאחר ש-`Brand::all()` טוען לראשונה את `config/brand.php`; `data` הוא מערך הגדרות המותג המלא; החזרת מערך מחליפה אותו; מסונן פעם אחת ונשמר במטמון
- נקודות קריאה:
  - `src/Brand.php` (filter)

### error.page

- סוג: filter
- ארגומנטים: html, code, message, id
- מתי: לאחר שעמוד השגיאה העצמאי מייצר HTML ולפני הפלט (`ErrorPage::show()` / חריגות שלא נתפסו / שגיאות קטלניות); `id` קיים רק ב-5xx במצב לא-דיבאג. החזרת מחרוזת מחליפה את כל ה-HTML של העמוד
- נקודות קריאה:
  - `src/ErrorPage.php` (filter)

### gate.check

- סוג: filter
- ארגומנטים: allowed, ability, userId, context
- מתי: לאחר שחושבה הכרעת הקבוצה על ידי `Gate::userCan()`; הפלאגין יכול לשנות את ההכרעה (לפי טווח IP, לפי מתג של האתר); החזרת ערך בוליאני עוקפת את התוצאה
- נקודות קריאה:
  - `src/Gate.php` (filter)

### gate.groups

- סוג: filter
- ארגומנטים: groups, userId
- מתי: לאחר ש-`Gate::userGroups()` קורא את הקבוצות ממסד הנתונים ולפני הכרעת ההרשאה; `groups` היא רשימת שמות קבוצות (לאנונימי יש רק `*`), ותוספים יכולים להוסיף או להסיר קבוצות לפי מקור חיצוני (מיפוי SSO ארגוני, זהות לפי טווח IP וכו'), החזרת מערך מחליפה; שמות קבוצה לא חוקיים מתעלמים מהם
- נקודות קריאה:
  - `src/Gate.php` (filter)

### http.headers

- סוג: filter
- ארגומנטים: headers, kind
- מתי: לפני פלט התגובה; `kind` הוא `view`/`json`/`redirect`. יש להחזיר מערך `名称 => 值`; אם הערך הוא מערך, נשלחות מספר כותרות באותו שם. רק להוסיף כותרות, לא לשנות קוד סטטוס
- נקודות קריאה:
  - `src/Response.php` (filter)

### login.methods

- סוג: filter
- ארגומנטים: methods
- מתי: בעת הרכבת דרכי ההתחברות בעמוד ההתחברות; הפלאגין מחזיר ערכים לרישום דרכי התחברות משלו (id/label טקסט מוכן/url כניסה/logo אופציונלי/by שם התצוגה של הפלאגין); עמוד ההתחברות מציג אותן כאופציות נפרדות, וניתן להגדיר אחת כדרך ברירת מחדל
- נקודות קריאה:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- סוג: filter
- ארגומנטים: key, text, context
- מתי: לפני ניתוח NomenCode; יש להחזיר מפתח מטמון מותאם אישית; כברירת מחדל הוא נוצר לפי טבלת ההנחיות וגיבוב הטקסט
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- סוג: filter
- ארגומנטים: ttl, context
- מתי: לפני ניתוח NomenCode; יש להחזיר את מספר שניות המטמון, 0 אומר שאין מטמון הפעם. `context` הוא ההקשר שהועבר על ידי הקורא
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- סוג: filter
- ארגומנטים: directives
- מתי: בעת הרכבת טבלת ההנחיות של NomenCode; יש להחזיר `name => ['bare' => bool, 'strip' => bool]` או רשימת שמות; רק הנחיות שנרשמו מנותחות
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- סוג: filter
- ארגומנטים: functions
- מתי: בעת הרכבת טבלת הפונקציות של NomenCode; יש להחזיר `name => callable`; הפלאגין יכול להוסיף פונקציות מקוריות `{name:arg|arg}`
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.link

- סוג: filter
- ארגומנטים: url, target, context
- מתי: בעת ניתוח קישור פנימי מקורי `{link:目标}`; יש להחזיר מחרוזת URL; החזרת null משמעותה שלא פוענח (מוצג כקישור אדום)
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- סוג: filter
- ארגומנטים: key, target, context
- מתי: מפתח מטמון לניתוח קישורים פנימיים; כשההקשר משפיע על תוצאת הניתוח יש להוסיף אותו למפתח
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- סוג: filter
- ארגומנטים: ttl, target, context
- מתי: מטמון ניתוח קישורים פנימיים; יש להחזיר שניות, 0 אומר אין מטמון הפעם
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- סוג: filter
- ארגומנטים: parsed, context
- מתי: לאחר השלמת ניתוח NomenCode או פגיעה במטמון; יש להחזיר את המבנה `text`/`directives`, וניתן לשכתב את התוצאה
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.render

- סוג: filter
- ארגומנטים: html, context
- מתי: לאחר עיבוד NomenCode ל-HTML, לפני ההחזרה; אפשר לשנות את כל התוצאה
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- סוג: filter
- ארגומנטים: key, text, context
- מתי: מפתח מטמון לעיבוד NomenCode; כשההקשר משפיע על הפלט יש להוסיף אותו למפתח
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- סוג: filter
- ארגומנטים: ttl, context
- מתי: מטמון עיבוד NomenCode; יש להחזיר שניות, 0 אומר אין מטמון הפעם
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- סוג: filter
- ארגומנטים: tags
- מתי: בעת הרכבת טבלת התגים של NomenCode; יש להחזיר `name => callable`; הפלאגין יכול להוסיף תגים מקוריים `{name}...{/name}`
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### nomencode.template

- סוג: filter
- ארגומנטים: template, name, context
- מתי: בעת הרחבת `{{名称|参数}}` מקבלים את גוף התבנית; הפרמטרים הם שם התבנית וההקשר; יש להחזיר מחרוזת כמקור הגוף, והחזרת null משמעותה שאין תבנית כזו (הטקסט המקורי נשמר)
- נקודות קריאה:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- סוג: filter
- ארגומנטים: signature
- מתי: לאחר שינוי בגוף התבנית, מבטל מטמוני ניתוח/עיבוד ישנים; יש להחזיר מחרוזת שמייצגת את גרסת התבנית הנוכחית
- נקודות קריאה:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- סוג: filter
- ארגומנטים: html, page
- מתי: מתחת לעורך ה-Markdown בלוח הניהול של פלאגין Pages; ערך ההחזרה מוצג כפי שהוא, כדי להוסיף קטעי טופס נוספים לעורך
- הערה: זהו הוק פרטי של פלאגין Pages, הליבה לא מפעילה אותו; אם Pages לא מופעל, ההוק לא קיים.
- נקודות קריאה: מופעל בצד של פלאגין Pages; קוד המקור נמצא במאגר שלו

### pages.content.before_save

- סוג: filter
- ארגומנטים: data, existing, isNew
- מתי: לפני כתיבה למסד הנתונים על ידי פלאגין Pages; אפשר לשנות שדות
- נקודות קריאה: מופעל בצד של פלאגין Pages; קוד המקור נמצא במאגר שלו

### pages.content.deleted

- סוג: run
- ארגומנטים: pageId, page, userId
- מתי: לפני מחיקה על ידי פלאגין Pages
- נקודות קריאה: מופעל בצד של פלאגין Pages; קוד המקור נמצא במאגר שלו

### pages.content.saved

- סוג: run
- ארגומנטים: pageId, data, isNew, userId
- מתי: לאחר שמירה על ידי פלאגין Pages
- נקודות קריאה: מופעל בצד של פלאגין Pages; קוד המקור נמצא במאגר שלו

### permissions.changed

- סוג: run
- ארגומנטים: event, context
- מתי: לאחר שמירת שינויים בכללי הרשאות / החלת תפקידים / קבוצות מותאמות אישית / שיוך משתמשים; `event` הוא `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, ו-`context` נושא את השדות המתאימים group, ability, allowed, label, user_id, actor_id וכו'; תוספים יכולים על סמך זה לנקות מטמון או לסנכרן מערכות חיצוניות
- נקודות קריאה:
  - `src/Permissions.php` (run, 8 נקודות)

### plugin.disabled

- סוג: run
- ארגומנטים: slug, manifest
- מתי: לאחר השלמת השבתת הפלאגין, אחרי שנכתבה מחדש רשימת ה-enabled; הנתונים וההגדרות עדיין קיימים
- נקודות קריאה:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- סוג: run
- ארגומנטים: slug, manifest, firstTime
- מתי: לאחר השלמת הפעלת הפלאגין, אחרי שנכתבה מחדש רשימת ה-enabled; `firstTime` מציין אם זו התקנה ראשונה
- נקודות קריאה:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- סוג: run
- ארגומנטים: slug, manifest
- מתי: לאחר הפעלה ראשונה של הפלאגין והרצת קריאת ה-install (`plugins enable`; לא בכל בקשה)
- נקודות קריאה:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- סוג: run
- ארגומנטים: slug, changed, before
- מתי: לאחר כתיבה מוצלחת של הגדרות הפלאגין; `changed` מכיל רק את המפתחות שבאמת השתנו, `before` הוא הערך המלא שלפני השמירה
- נקודות קריאה:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- סוג: run
- ארגומנטים: slug, purge
- מתי: לאחר הסרת התקנת הפלאגין; `purge` כ-true מציין שקובץ התצורה של האתר נמחק
- נקודות קריאה:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- סוג: run
- ארגומנטים: slug, from, to, manifest
- מתי: לאחר שינוי מספר הגרסה של הפלאגין והרצת ההגירות וקריאת ה-upgrade (`plugins upgrade`)
- נקודות קריאה:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- סוג: filter
- ארגומנטים: screen, context
- מתי: לפני ביצוע הפעולה בעת סקירת בקשת שחזור על ידי מנהל (אישור/דחייה/שליחה חוזרת של הקישור); `context` מכיל action (`approve`/`reject`/`resend`), request, user, admin_id, admin_username, note, ip, user_agent
- נקודות קריאה:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- סוג: filter
- ארגומנטים: screen, context
- מתי: לפני כתיבת הערעור על שחזור למסד הנתונים ושליחת ההודעה; `context` מכיל user_id, username, account_email, contact_email, description, birth_match/gender_match, attachments, ip, user_agent. block מחזיר לעמוד הערעור ושומר את התוכן שמולא
- נקודות קריאה:
  - `controllers/RecoveryController.php` (filter)

### response.html

- סוג: filter
- ארגומנטים: html, layout
- מתי: לאחר עיבוד פריסת העמוד, אחרי `Url::filterHtml`, לפני הפלט; מתאים לטיפולים ברמת עמוד שלם כמו הזרקת סקריפטי אנליטיקה או שינוי קישורים בכל האתר
- נקודות קריאה:
  - `src/Response.php` (filter)

### response.json

- סוג: filter
- ארגומנטים: data, status, context
- מתי: לפני ש-`Response::json()` מקודד את הפלט; כל ממשקי ה-JSON שעוברים דרך Response (כולל /api/app/*, ממשקי ניהול, תגובות העלאה וקאפצ'ה) עוברים כאן. `context` הוא method / path / ajax; החזרת ערך שאינו null מחליפה את נתוני התגובה, וקוד הסטטוס אינו משתנה כאן
- נקודות קריאה:
  - `src/Response.php` (filter)

### response.minify

- סוג: filter
- ארגומנטים: enabled, layout
- מתי: לפני פלט ה-HTML של העמוד; החזרת false מדלגת על דחיסת הרווחים וההזחות בין התגים; התוכן בתוך `pre`/`textarea`/`script`/`style` אינו מושפע
- נקודות קריאה:
  - `src/Response.php` (filter)

### response.redirect

- סוג: filter
- ארגומנטים: url, status, context
- מתי: לפני ש-`Response::redirect()` שולח את כותרת Location; `url` כבר עבר דרך `Url::to()`, ו-`context` הוא method / path / ajax. החזרת מחרוזת לא ריקה מחליפה את כתובת ההפניה הסופית
- נקודות קריאה:
  - `src/Response.php` (filter)

### robots.txt

- סוג: filter
- ארגומנטים: body
- מתי: לפני פלט `/robots.txt`; יש להחזיר את התוכן המלא
- נקודות קריאה:
  - `public/index.php` (filter)

### schedule.budget

- סוג: filter
- ארגומנטים: budget
- מתי: בתחילת `schedule run`; יש להחזיר את מספר השניות שפעימה זו רשאית לתפוס, מינימום 5 שניות
- נקודות קריאה:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- סוג: run
- ארגומנטים: id, payload, dueAt, rowId
- מתי: לאחר ש-`Schedule::soon()` כתב את המשימה לטבלת התור; `rowId` הוא מזהה שורת התור
- נקודות קריאה:
  - `src/Schedule.php` (run)

### schedule.handlers

- סוג: filter
- ארגומנטים: handlers
- מתי: לפני ביצוע משימת תור חד-פעמית; יש להחזיר `id => callable(payload)`; רק משימות שנרשמו יכולות להיכנס לתור לדקה הבאה באמצעות `Schedule::soon()`
- נקודות קריאה:
  - `src/Schedule.php` (filter)

### schedule.run.after

- סוג: run
- ארגומנטים: lines
- מתי: בסיום `schedule run`; `lines` הם שורות היומן שיודפסו הפעם
- נקודות קריאה:
  - `src/Schedule.php` (run)

### schedule.run.before

- סוג: run
- ארגומנטים: budget
- מתי: בתחילת `schedule run`, לפני ביצוע כל משימה; `budget` הוא תקציב הזמן של הרצה זו
- נקודות קריאה:
  - `src/Schedule.php` (run)

### schedule.task.after

- סוג: run
- ארגומנטים: id, source, status, error, seconds
- מתי: לאחר ביצוע משימה רגילה או משימת תור; `status` הוא `ok`/`skipped`/`error`
- נקודות קריאה:
  - `src/Schedule.php` (run, 2 נקודות)

### schedule.task.before

- סוג: run
- ארגומנטים: id, source, payload
- מתי: לפני ביצוע משימה רגילה או משימת תור; `source` הוא `task`/`queue`; החזרת false מדלגת על משימה זו
- נקודות קריאה:
  - `src/Schedule.php` (run, 2 נקודות)

### schedule.tasks

- סוג: filter
- ארגומנטים: tasks
- מתי: בעת הרכבת רשימת המשימות המתוזמנות (`schedule run`, עמוד ההגדרות בלוח הניהול); יש להחזיר ערכים לרישום המשימות של הפלאגין; המזהה משתמש ב-`slug.name`, המרווח נכתב כ-`every` (שניות) או `daily_at` (HH:MM), ו-`run` הוא הקריאה (callback)
- נקודות קריאה:
  - `src/Schedule.php` (filter)

### site.settings.get

- סוג: filter
- ארגומנטים: value, key, default
- מתי: כש-`Settings::get()` קורא הגדרת אתר אחת; `value` הוא ערך מסד הנתונים או ברירת המחדל, `key` הוא שם ההגדרה, ו-`default` הוא ברירת המחדל שהועברה; החזרת ערך שאינו null מחליפה את התוצאה
- נקודות קריאה:
  - `src/Settings.php` (filter)

### sitemap.xml

- סוג: filter
- ארגומנטים: xml
- מתי: לפני פלט `/sitemap.xml`; יש להחזיר את ה-XML המלא
- נקודות קריאה:
  - `public/index.php` (filter)

### sudo.commands

- סוג: filter
- ארגומנטים: commands, actorId
- מתי: בעת הרכבת טבלת הפקודות של מסוף ה-sudo (מסוף הניהול, `php bin/nomen sudo`); יש להחזיר «שם פקודה => ערך» כדי להוסיף פקודות משלו; ה-`run` של הערך הוא `(Commander $shell, array $args, array $flags)`, ו-`actorId` הוא החשבון הנוכחי
- נקודות קריאה:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- סוג: run
- ארגומנטים: from, to, info
- מתי: הבקשה הרגילה הראשונה של האתר לאחר עדכון אוטומטי מוצלח (הפלאגינים הופעלו עם הקוד החדש); לא מופעל בתוך תהליך העדכון; כל עדכון מופעל רק פעם אחת
- נקודות קריאה:
  - `src/AutoUpdate.php` (run)

### update.preflight

- סוג: filter
- ארגומנטים: reason, offer, current
- מתי: לפני שהעדכון האוטומטי מוריד ובודק את החבילה ומחליף את הקבצים; החזרת מחרוזת לא ריקה עוצרת את העדכון (בשלב זה הפלאגינים עדיין על הקוד הישן, הקבצים ומסד הנתונים שלמים, והעצירה בטוחה)
- נקודות קריאה:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- סוג: filter
- ארגומנטים: mimes, kind, context
- מתי: לפני שבדיקת ההעלאה מאמתת את ה-MIME האמיתי (אווטאר kind=avatars, אייקוני יישום / התחברות kind=develops, קבצים מצורפים לשחזור kind=recovery); יש להחזיר מערך של סוגי MIME מותרים; מערך ריק או ערך שאינו מערך מטופל כברירת מחדל
- נקודות קריאה:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- סוג: filter
- ארגומנטים: bytes, kind, context
- מתי: לפני בדיקת מגבלת גודל קובץ ההעלאה; `bytes` הוא המגבלה המוגדרת / ברירת המחדל (2MB לאווטאר ולאייקונים; קבצים מצורפים לשחזור קוראים את `config/recovery.php`), החזרת מספר שלם חיובי מחליפה אותה; 0 או ערך לא-מספרי מטופל כברירת מחדל
- נקודות קריאה:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- סוג: filter
- ארגומנטים: data, template, layout
- מתי: לפני ש-`Response::view()` מרנדר את התבנית; `data` הוא מערך משתני התבנית וניתן להוסיף, להסיר או לשנות; אם הערך המוחזר אינו מערך, הרינדור נעשה עם הנתונים המקוריים
- נקודות קריאה:
  - `src/Response.php` (filter)
