# הוקס: דואר אלקטרוני והודעות

> עמוד זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי הקוד — עריכות ידניות יוחלפו.
>
> מקור: `docs-internal/docmeta/hooks.json` ונקודות הקריאה `Hooks::filter` / `Hooks::emit` בקוד

## הוקס בקבוצה זו

| הוק | סוג | ארגומנטים | מתי |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` לאחר `email.sending` ולפני בדיקת דגל הדיכוי והמשלוח; `to` היא כתובת הנמען הנוכחית; החזרת מחרוזת לא ריקה מאפשרת להפנות את המשלוח (למשל בסביבת בדיקה לשלוח הכול לתיבה אחת) |
| `email.sending` | filter | payload (to / subject / body), embedded | לפני משלוח SMTP בפועל; המערך המוחזר מחליף אותו |
| `email.sent` | run | to, subject, ok, error | לאחר סיום משלוח SMTP (מופעל בהצלחה או בכישלון); SMTP לא מוגדר / vendor חסר נחשב גם כן ל-`ok=false` |
| `email.template.data` | filter | opts, locale | לפני ש-`EmailTemplate::render()` מתרגם את הטקסט ומרכיב HTML; `opts` הוא title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, ו-`locale` היא שפת הנמען. החזרת מערך מחליפה את נתוני התבנית |
| `notification.created` | run | userId, category, title, body, notificationId | לאחר שמירת ההודעה הפנימית באתר, לפני שליחת הדואר האלקטרוני |
| `notification.recipient` | filter | to, userId, context | לאחר שהתראת מערכת עומדת לשלוח אימייל ושכתובת הנמען נקבעה (כולל העברת חשבונות קטינים לאימייל של האפוטרופוס); `context` מכיל category / title / email. החזרת מחרוזת לא ריקה מחליפה את כתובת הנמען |

## נקודות קריאה

### email.recipients

- סוג: filter
- ארגומנטים: to, subject
- מתי: `Email::sendDetailed()` לאחר `email.sending` ולפני בדיקת דגל הדיכוי והמשלוח; `to` היא כתובת הנמען הנוכחית; החזרת מחרוזת לא ריקה מאפשרת להפנות את המשלוח (למשל בסביבת בדיקה לשלוח הכול לתיבה אחת)
- נקודות קריאה:
  - `src/Email.php` (filter)

### email.sending

- סוג: filter
- ארגומנטים: payload (to / subject / body), embedded
- מתי: לפני משלוח SMTP בפועל; המערך המוחזר מחליף אותו
- נקודות קריאה:
  - `src/Email.php` (filter)

### email.sent

- סוג: run
- ארגומנטים: to, subject, ok, error
- מתי: לאחר סיום משלוח SMTP (מופעל בהצלחה או בכישלון); SMTP לא מוגדר / vendor חסר נחשב גם כן ל-`ok=false`
- נקודות קריאה:
  - `src/Email.php` (run)

### email.template.data

- סוג: filter
- ארגומנטים: opts, locale
- מתי: לפני ש-`EmailTemplate::render()` מתרגם את הטקסט ומרכיב HTML; `opts` הוא title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, ו-`locale` היא שפת הנמען. החזרת מערך מחליפה את נתוני התבנית
- נקודות קריאה:
  - `src/EmailTemplate.php` (filter)

### notification.created

- סוג: run
- ארגומנטים: userId, category, title, body, notificationId
- מתי: לאחר שמירת ההודעה הפנימית באתר, לפני שליחת הדואר האלקטרוני
- נקודות קריאה:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- סוג: filter
- ארגומנטים: to, userId, context
- מתי: לאחר שהתראת מערכת עומדת לשלוח אימייל ושכתובת הנמען נקבעה (כולל העברת חשבונות קטינים לאימייל של האפוטרופוס); `context` מכיל category / title / email. החזרת מחרוזת לא ריקה מחליפה את כתובת הנמען
- נקודות קריאה:
  - `src/NotificationHelper.php` (filter)
