# הוקס: דואר אלקטרוני והודעות

> עמוד זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי הקוד — עריכות ידניות יוחלפו.
>
> מקור: `docs-internal/docmeta/hooks.json` ונקודות הקריאה `Hooks::filter` / `Hooks::emit` בקוד

## הוקס בקבוצה זו

| הוק | סוג | ארגומנטים | מתי |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | לפני משלוח SMTP בפועל; המערך המוחזר מחליף אותו |
| `email.sent` | run | to, subject, ok, error | לאחר סיום משלוח SMTP (מופעל בהצלחה או בכישלון); SMTP לא מוגדר / vendor חסר נחשב גם כן ל-`ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | לאחר שמירת ההודעה הפנימית באתר, לפני שליחת הדואר האלקטרוני |

## נקודות קריאה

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

### notification.created

- סוג: run
- ארגומנטים: userId, category, title, body, notificationId
- מתי: לאחר שמירת ההודעה הפנימית באתר, לפני שליחת הדואר האלקטרוני
- נקודות קריאה:
  - `src/NotificationHelper.php` (run)

