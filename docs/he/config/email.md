# config/email.php

> עמוד זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי בקוד — שינויים ידניים יימחקו.
>
> מקור: `config/email.php`

תצורת שליחת SMTP. אם כל הבלוק נשאר ריק, לא נשלח שום דואר: הפעלת הרשמה, שחזור סיסמה ומיילים של התראות מדולגים בשקט, והפונקציות עצמן אינן מושפעות.

7 פריטים בסך הכול.

## פריטי תצורה

| מפתח | משתנה סביבה | ערך ברירת מחדל | תיאור |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
