<h1>הפעלה, השבתה, הסרת התקנה ושדרוג</h1>

הצבת תיקיית תוסף ב־`plugins/` פירושה רק «הותקן». מתי רצה לוגיקת ההתקנה ומתי מנוקה התצורה — את זה קובעות ארבע הפקודות הבאות:

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` משנה את מערך `enabled` ב־`config/plugins.php`; לפני השינוי נשמר עותק `config/plugins.php.bak`. ההערות ושאר התצורה בקובץ נשארות כפי שהן. גם עריכה ידנית של הקובץ יכולה להפעיל תוסף, אבל היא מדלגת על מיגרציות וקריאות־חוזר של מחזור החיים.

## enable 做了什么

1. בודק את `requires`: גרסת Nomen, הרחבות PHP והתלויות שב־`requires.plugins` חייבות להיות מופעלות כבר.
1. מריץ `plugins/<slug>/database/migrations/*.sql`.
1. בהפעלה הראשונה קורא ל־`lifecycle.install` של המניפסט, ואחר כך ל־`lifecycle.enable`.
1. כותב את ה־slug לתוך `config/plugins.php`.
1. רושם את גרסת ההתקנה והשעה ב־`config/plugins/state.json`.

כישלון של כל צעד עוצר את התהליך, ו־`enabled` לא נכתב. אם מיגרציה נכשלת, שגיאת ה־SQL מודפסת כפי שהיא; תקן קודם את ה־SQL ואז נסה שוב.

## disable 做了什么

קורא ל־`lifecycle.disable`, ואז מסיר את ה־slug מ־`enabled`. **הנתונים וההגדרות נשמרים**; `enable` נוסף לא יריץ שוב את `install` (מספר הגרסה עדיין נמצא ב־`state.json`).

## uninstall 做了什么

חייבים להריץ קודם `disable`, אחרת הפעולה נדחית. קורא ל־`lifecycle.uninstall($purge)`. הפקודה **לא מוחקת את תיקיית התוסף**; את תיקיית הקוד מוחק אתה בעצמך (או שהיא מנוקה במסגרת תהליך הפריסה/האריזה):

- כברירת מחדל נמחק רק קוד התוסף; `config/plugins/<slug>.json` ו־`<slug>.settings.json` נשמרים שניהם.
- רק עם `--purge` נמחקים שני קבצי התצורה האלה של האתר, והרשומה מוסרת גם מ־`state.json`.
- **טבלאות נתונים לעולם לא נמחקות אוטומטית.** הרצה בטעות לא צריכה לקחת איתה שנים של נתונים; כדי לנקות טבלאות כתוב SQL בעצמך.

## upgrade 做了什么

משווה אחד־אחד את הגרסה הרשומה ב־`state.json` עם `version` שב־`plugin.json`:

1. מעבד רק אם הגרסה גבוהה יותר; שדרוג־למטה וגרסאות זהות מדולגות.
1. מריץ את המיגרציות שנוספו.
1. קורא ל־`lifecycle.upgrade($from, $to)`.
1. מעדכן את `state.json` ומפעיל את `plugin.upgraded`.

בלי slug משדרגים את כל התוספים המופעלים. העדכון האוטומטי של הליבה מריץ בדרך אגב את מיגרציות התוספים, אבל לא קורא לקריאה־חוזרת `lifecycle.upgrade`; אם תוסף צריך להעביר נתונים בין גרסאות משלו, הרץ אחרי העדכון פעם אחת את `php bin/nomen plugins upgrade`.

## 状态文件

`config/plugins/state.json`:

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

הוא הולך עם האתר, לא נמצא בתוך תיקיית התוסף; הוא לא אובד גם אם התוסף מוחלף או מותקן מחדש. מחיקת הקובץ הזה שקולה ל«לשכוח מה הותקן»; `enable` הבא יריץ שוב את `install`.

## 生命周期钩子

פעולות כמו הפעלה/השבתה הן גם אירועים כלפי חוץ; תוספים אחרים יכולים להגיב עליהן:

| הקרס | מועד | פרמטרים |
| --- | --- | --- |
| `plugin.installed` | בהפעלה הראשונה, אחרי הקריאה־חוזרת `install` | `slug, manifest` |
| `plugin.enabled` | כשההפעלה הושלמה ו־`enabled` נכתב | `slug, manifest, firstTime` |
| `plugin.disabled` | כשההשבתה הושלמה | `slug, manifest` |
| `plugin.uninstalled` | אחרי הסרת ההתקנה | `slug, purge` |
| `plugin.upgraded` | כששדרוג הגרסה הושלם | `slug, from, to, manifest` |

שים לב כשאתה כותב קריאות־חוזר: הקרסים האלה מופעלים רק משורת הפקודה (או בפעולות רקע שיחוברו בעתיד); אל תניח שיש משתמש מחובר.

## 回滚

- הפעלה שברה משהו: הרץ `php bin/nomen plugins disable <slug>`, או החזר את `plugins.php.bak` על הקובץ.
- מיגרציה שברה משהו: קובץ המיגרציה כבר נרשם בטבלת `plugin_migrations`; שינוי SQL לא יריץ אותו שוב. קודם החזר ידנית את מבנה הטבלה, אחר כך מחק את השורה המתאימה מ־`plugin_migrations` והרץ שוב `enable`.
- שדרוג שבר משהו: החזר את תיקיית התוסף של הגרסה הישנה, החזר את `installed_version` ב־`state.json` למספר הגרסה הישן, והרץ שוב פעם אחת `plugins upgrade` (אם לגרסה הישנה אין מיגרציה מתאימה, היא פשוט מדולגת).
