# config/time.php

> עמוד זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי הקוד — עריכות ידניות יוחלפו.
>
> מקור: `config/time.php`

זמן ואזור זמן: אזור האתר (שם IANA או היסט קבוע), האם משתמשים רשאים לבחור אזור זמן משלהם, אזור המקור המשמש להמרת נתונים ישנים ל-UTC, וקריאה חוזרת `resolver` לכללים מיוחדים. מסד הנתונים תמיד שומר UTC.

4 פריטים בסך הכול.

## פריטי הגדרה

| מפתח | משתנה סביבה | ברירת מחדל | תיאור |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | במהלך שדרוג, נתונים ישנים מומרים פעם אחת ל-UTC באמצעות אזור זה. הגדר אותו לפני שדרוג אתר קיים לאזור שבו השתמשו הנתונים הישנים בפועל; התקנות חדשות אינן דורשות תשומת לב. ריק = להשתמש תחילה ב-`timezone`; אם הוא עדיין ברירת המחדל של UTC, נעשה שימוש באזור ברירת המחדל לפני הפעלת PHP כגיבוי. כאשר אזור שרת MySQL ו-PHP שונים, יש לכתוב זאת במפורש. לפני ההמרה נוצר גיבוי אוטומטי של מסד הנתונים ונרשם סימן ב-`app_meta`; הוא רץ רק פעם אחת. |
| `resolver` | — | null | כללי אזור זמן מותאמים אישית: לוקח את רגע ה-UTC הנוכחי ומחזיר `DateTimeZone` או שם אזור / מחרוזת היסט. מתאים ללוגיקה המבוססת על תאריכים היסטוריים או DST חריג; כשהוא מחזיר null / ערך לא חוקי, הוא נופל חזרה ל-`timezone`. |

