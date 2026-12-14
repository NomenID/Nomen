# עיון בתבניות

התבניות הראשיות נמצאות ב-`templates/`; סקינים יכולים לדרוס קבצים בעלי אותו שם (`skins/<slug>/templates/`). עמודת המשתנים סופרת רק את נקודות הקריאה של `Response::view('<תבנית>', [...])` ב-**קוד הראשי**: כשפלאגין קורא לאותה תבנית הוא מעביר את המשתנים שלו, ואלה לא נספרים. אם חסר מפתח ברשימה, הדף מציג אותו כ-undefined.

| קבוצה | תבנית |
|---|---|
| כניסה והרשמה | [login](auth.md) |
| כניסה והרשמה | [register](auth.md) |
| כניסה והרשמה | [register-verify](auth.md) |
| כניסה והרשמה | [activate](auth.md) |
| כניסה והרשמה | [2fa-verify](auth.md) |
| כניסה והרשמה | [authorize](auth.md) |
| כניסה והרשמה | [fast-pass](auth.md) |
| שחזור חשבון | [recovery](recovery.md) |
| שחזור חשבון | [recovery-family](recovery.md) |
| שחזור חשבון | [recovery-secure](recovery.md) |
| שחזור חשבון | [recovery-sent](recovery.md) |
| שלדי דף | [app-shell](shell.md) |
| שלדי דף | [admin-shell](shell.md) |
| שלדי דף | [special](shell.md) |
| דף הבית | [home](home.md) |
| דף הבית | [home-page](home.md) |
| דף הבית | [home-custom](home.md) |
| קטעים משותפים | [_email_list](partial.md) |
| קטעים משותפים | [_lang_picker](partial.md) |
| קטעים משותפים | [_mobile_menu](partial.md) |
| קטעים משותפים | [_site_sky](partial.md) |
