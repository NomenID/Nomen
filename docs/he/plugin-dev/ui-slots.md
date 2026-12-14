<h1>חריצי ממשק משתמש</h1>

הדפים של התחברות, הרשמה ואימות דו־שלבי בליבה משאירים כמה חריצים ריקים. תוסף רק צריך להכניס לתוכם HTML — אין צורך לערוך את דפי ה־Vue של הליבה, ואין צורך לתחזק פיצול (fork) של החלק הקדמי.

## חריצים זמינים

| שם | מיקום |
| --- | --- |
| `auth.login.before_submit` | מעל הכפתור הראשי בדף ההתחברות (משותף לשלושת הלוחות: סיסמה, קוד אימייל וביומטריה) |
| `auth.register.before_submit` | מעל «השלמת הרשמה» בשלב האחרון של טופס ההרשמה (מוצג רק בשלב האחרון) |
| `auth.2fa.before_submit` | מעל הכפתור הראשי בדף האימות הדו־שלבי |

## החוזה

הליבה מציגה קונטיינר ריק על הדף:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

בעת mounting ו־unmounting נשלחים שני אירועים על `document`:

| אירוע | `detail` | מתי |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | לאחר שהחריץ נכנס ל־DOM |
| `nomen:slot-unmount` | `{ name, element }` | לפני הסרת החריץ |

הסקריפט של התוסף נטען עם `Plugins::script('<slug>', 'js/your-slot.js')`. בתוך הסקריפט:

```js
(function () {
  'use strict';

  var mounted = new WeakMap();

  function mount(element) {
    if (mounted.has(element)) {
      return;
    }
    var box = document.createElement('div');
    box.textContent = '...';
    element.appendChild(box);
    mounted.set(element, function () {
      box.remove();
    });
  }

  function unmount(element) {
    var cleanup = mounted.get(element);
    if (cleanup) {
      cleanup();
      mounted.delete(element);
    }
  }

  function scan() {
    document.querySelectorAll('[data-nomen-slot="auth.login.before_submit"]').forEach(mount);
  }

  document.addEventListener('nomen:slot', function (event) {
    if (event.detail.name === 'auth.login.before_submit') {
      mount(event.detail.element);
    }
  });
  document.addEventListener('nomen:slot-unmount', function (event) {
    if (event.detail.name === 'auth.login.before_submit') {
      unmount(event.detail.element);
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scan);
  } else {
    scan();
  }
})();
```

## הערות

- **בדף ההתחברות יש שלושה אלמנטים עם אותו שם** (שלושת הלוחות: סיסמה, קוד אימייל וביומטריה), אבל בכל רגע מורכב רק הלוח הנוכחי. במעבר בין לוחות נשלח קודם `nomen:slot-unmount` ואחר כך `nomen:slot` עבור הלוח החדש — תמיד נקו ב־unmount.
- **הסקריפט עלול להיטען אחרי הליבה**: אם כך, סרקו קודם את החריצים הקיימים עם `querySelectorAll('[data-nomen-slot="..."]')`.
- **חריצים ריקים כברירת מחדל**: אל תניחו שתוסף בהכרח קיים; הליבה לא מדווחת על שגיאה בגלל חריץ ריק.
- המעטפת החיצונית של החריץ היא `display: contents`, כך שהתוכן של התוסף משתתף ישירות בפריסה של האלמנט האב; אל תסתמכו על כך שמדובר בתיבת בלוק.
- הרכיבו רק את ממשק המשתמש שלכם; אל תחליפו או תמחקו טפסים וכפתורים של הליבה.

חריצים חדשים מתווספים לטבלה הזו; תוספים לא צריכים לנחש שמות `data-*`.
