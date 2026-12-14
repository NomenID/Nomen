<h1>הוקס</h1>

הוקס הם נקודות הרחבה שהליבה פותחת מיוזמתה, בשני סוגים: `run` פירושו “משהו קרה, מודיעים לך”, ו-`filter` פירושו “את הערך הזה אתה יכול עוד לשנות”.

**אימות הסיסמה, האימות הדו-שלבי ובדיקת בקשת השחזור — ההחלטה אם “עוברים” או לא — נותרים בידי הליבה**: תוסף לא יכול להעביר משתמש בלי אימות. כשצריך להחליט לפי IP, מכשיר או רמת סיכון אם “לחסום קודם את ההתחברות הזו”, משתמשים ב-`auth.login.pre` / `auth.register.pre`: הם יכולים רק לאפשר, לדחות או לדרוש אימות אנושי נוסף; אין להם גישה לסיסמה, והם לא יכולים לעקוף את הגורם השני.

## שתי סמנטיקות

|  | הקולבק מקבל | הקולבק מחזיר | על מי זה משפיע |
| --- | --- | --- | --- |
| `run` | פרמטרי האירוע | `null` / `true` ממשיכים, `false` מפסיק | משפיע רק על הקולבקים שאחריו |
| `filter` | הערך הנוכחי + פרמטרי קונטקסט | `null` לא משנה, כל ערך אחר מחליף | התוצאה שהליבה מקבלת |

קולבק `run` **יכול להחזיר רק `null`, `true` או `false`**. החזרת ערך אחר — מערך, מחרוזת וכדומה — תזרוק `UnexpectedValueException` וכל הבקשה תחזיר 500: זו המלכודת הכי נפוצה, כתיבה כמו `return $this->log(...)` היא שגויה.

אירועי `run` ניתנים להפסקה כברירת מחדל (הקולבק הראשון שמחזיר `false` עוצר את כל הקולבקים שאחריו). באירוע שהוכרז כ-`abortable: false`, החזרת `false` תזרוק ישירות `RuntimeException`.

## רישום במניפסט

שלוש דרכים לרשום; עדיפות ברירת המחדל היא 10, וככל שהמספר קטן יותר כך הקולבק רץ מוקדם יותר:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

אפשר גם לרשום בקוד (בתוך `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

מה שאפשר לבטא במניפסט — לא צריך לכתוב קוד: רישום שנעשה בקוד קשה יותר לגלות, וכשחוקרים בעיה צריך לחפש בשני מקומות.

## הסרת קולבקים של אחרים והחלפתם

תוספים לא צריכים לשנות אחד את הקוד של השני: מי שנטען אחרון יכול להסיר את מה שהשני תלה:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` מחזיר האם ההסרה אכן הצליחה. שמות ישנים שנרשמו דרך alias (`Hooks::alias()`) נספרים יחד, אז לא צריך להסיר בשני המקומות.

החלפת התנהגות של הליבה נעשית כך: תולים את המימוש שלך על `Hooks::EARLY`, ואז מסירים עם `remove()` את הקולבק של הליבה. המקור של קולבקי הליבה מסומן כ-`core`, ו-`php bin/nomen hooks` מראה מי תלוי על כל אירוע.

קבועי עדיפות: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). אפשר גם לכתוב מספרים ישירות.

## קביעת קונטקסט בתוך קולבק

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: מספר ההפעלות בבקשה הנוכחית, כולל זו שהופסקה.
- `Hooks::doing($event)`: האם אנחנו כרגע בתוך מחסנית הקולבקים של האירוע הזה (שימושי בהפעלה מקוננת).
- `Hooks::current()`: שם האירוע שרץ כרגע; מחוץ לקולבק מחזיר `null`.

## all: הוק שרואה את כל האירועים

בדיבאג, מעקב אירועים או איסוף סטטיסטיקות, אין צורך לתלות קולבק על כל אירוע בנפרד:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

הוא נקרא לפני כל הפעלה של אירוע, ומקבל את שם האירוע ואת מערך הפרמטרים. **ערך ההחזרה מתעלמים ממנו תמיד**, והוא גם לא יכול להפסיק — אם רוצים לשנות ערך, תולים קולבק על האירוע הספציפי. `all` עצמו לא מפעיל שוב את `all`: אין רקורסיה.

## כתיבת filter

הפרמטר הראשון הוא הערך הנוכחי, והפרמטרים שאחריו הם הקונטקסט:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

החזרת `null` פירושה לא לשנות. אם רוצים ש“אחרים ישנו קודם ואני מסכם אחרון”, כותבים `priority` גדול יותר.

**ערך ההחזרה של `filter` משמש כמות שהוא**, אז כשמכניסים מחרוזות להוקס כמו `meta.tags` או `layout.head`, קלט של משתמשים בתוכן חייב לעבור בריחה בעצמכם: `htmlspecialchars()`.

## כמה הוקס נפוצים

### `auth.notice` / `homepage.sections`: הכנסת תוכן לדפים

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` מופעל מתחת לראש הדף בדפי ההתחברות וההרשמה, בשני מסלולי העיבוד — PHP ו-Vue; זה המקום הכי נוח “לתלות הודעה”. `homepage.sections` הוא מערך: מחזירים מערך של קטעי HTML, והם יצורפו לגוף דף הבית כברירת מחדל.

### `nav.items`: הוספת קישורים לניווט

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

פריסת ה-PHP ומעטפת ה-Vue חולקות את התוצאה הזו: מוסיפים פעם אחת וזה מופיע בשני הצדדים. `href` חייב להיות כתובת פנימית של האתר או כתובת אבסולוטית מלאה.

### `user.registered` / `user.login.succeeded`: תיעוד משלכם

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

קולבק `run` **ללא ערך החזרה** נחשב כמחזיר `null`; אל תכתבו ביטוי אחר מלבד `return true;`.

### `meta.tags`: הוספת תגי meta

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

מפתחות שמתחילים ב-`og:` נפלטים עם `property`, והשאר עם `name`. הערכים עוברים בריחה פעם אחת.

### `oauth.authorize.quick`: דילוג על דף האישור

זה הוק של מדיניות מוצר; הפרמטר הראשון שהוא מקבל הוא `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

המחרוזת המוחזרת תישלח לצד המשתלב כפרמטר `spicallogin`, אז אל תכניסו לתוכה מידע על משתמשים. את לוגיקת ההחלטה חייבים לכתוב בעצמכם בצורה ברורה; החזרת `null` כברירת מחדל היא הבטוחה ביותר.

אפליקציות שכבר אושרו מופנות ישירות (המשתמש לחץ קודם על אישור); אפליקציות שעדיין לא אושרו מציגות קודם דף ביניים (אנימציית סימון) ואז מגישות אוטומטית. דף הביניים לא נושא `spicallogin`, כדי שהצד המשתלב לא יציג שוב חלון אישור.

### `oauth.authorize.quick.settings`: כניסת ההגדרות של דף הביניים

על דף הביניים יש משפט: “אפשר לכבות את ההתחברות המהירה בכל עת בהגדרות”; ההוק הזה קובע לאן מצביע הקישור:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

הוא מופעל רק אם `oauth.authorize.quick` אישר התחברות מהירה וצריך לעבד דף ביניים. הליבה לא קובעת מראש את כתובת דף ההגדרות של שום תוסף.

### `oauth.scopes`: התוסף מוסיף scope משלו

מחזירים טבלה מלאה של “scope =\> תיאור בדף ההרשאה”. הליבה כוללת מובנה `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`; התוסף רק מוסיף ערכים משלו. דף ההרשאה, רישום האפליקציות ומסמך הגילוי של OIDC קוראים את כולם יחד:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

scope אחראי רק על “האם אפשר לקבל גישה”; את הנתונים צריך להוסיף בעצמכם ב-`userinfo.claims` (`/api/userinfo`) או ב-`oidc.claims` (id\_token). בצד האפליקציה צריך גם לסמן את ה-scope הזה בעת הרישום, אחרת הוא ייזרק מתוך בקשת ההרשאה.

## בקרת סיכונים להתחברות / הרשמה: `auth.login.pre` / `auth.register.pre`

אלה הוקס של “לעצור קודם”, והם מחזירים מערך:

| מפתח | תיאור |
| --- | --- |
| `decision` | `allow` (לאפשר), `block` (לדחות), `challenge` (לדרוש אימות אנושי), `degraded` (השירות שתלוי בו אינו זמין) |
| `message` | טקסט מוכן שמוצג למשתמש; אם ריק, הליבה משתמשת בטקסט הגיבוי המובנה שלה |
| `payload` | מצורף רק לתגובת השגיאה של AJAX, כדי שהפרונטאנד יטפל בו בעצמו (למשל הפעלת הוכחת עבודה) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` מכסה סיסמה, קוד אימות במייל והתחברות דרך צד שלישי; `auth.register.pre` מכסה את דף ההרשמה של הליבה ויצירת חשבון ראשונה דרך צד שלישי. `context` נותן `identifier`, `accounts` (רק `id` / `username` / `email`), `ip` ו-`user_agent`, **בלי סיסמה**. החזרת `challenge` תגרום לניסיון הבא של הלקוח הזה לדרוש קפצ'ה עם תמונה.

כששירות בקרת הסיכונים עצמו אינו זמין, צריך לבחור במפורש אסטרטגיה: להחזיר `allow` (לאפשר) או `degraded` (לדחות ולהודיע שהשירות אינו זמין). אל תתנו לחריגה לברוח החוצה מההוק — היא תהפוך את ההתחברות של כולם ל-500.

כדי לתעד מספר כשלונות ולדווח על תוצאות בקרת הסיכונים, משתמשים ב-`auth.login.failed` (`message, userId, context`). על התחברות מוצלחת משתמשים ב-`user.login.succeeded`, ועל הרשמה מוצלחת ב-`user.registered`.

`auth.page` (`page, context`) מופעל לפני עיבוד דפי ההתחברות, ההרשמה והמפתח הזמני; הוא מתאים להנחת עוגיית מכשיר או להכנה מוקדמת של מצב האתגר. הוא רץ רק כשהדפים האלה מעובדים בפועל, לא על כל בקשה.

## יירוט תהליך הסיסמה / השחזור: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

שלושת ההוקס האלה משתמשים באותה צורת החלטה כמו בקרת הסיכונים של ההתחברות, אבל **בלי `challenge`** — בתהליך הסיסמה והשחזור אין כניסה לאימות אנושי. `decision` יכול להיות רק `allow` (לאפשר), `block` (לעצור את הפעולה הזו) או `degraded` (השירות התלוי אינו זמין); `message` הוא טקסט מוכן, ו-`payload` מצורף רק לתגובת השגיאה של AJAX.

`user.password.change.pre` מופעל לפני כתיבת ה-hash החדש של הסיסמה, ומכסה ארבע כניסות, שניתן להבדיל ביניהן לפי `context.source`: `settings` (שינוי סיסמה מדף ההגדרות), `recovery` (שינוי סיסמה בתהליך השחזור), `email_code` (איפוס באמצעות קוד אימות במייל), `admin` (איפוס על ידי מנהל, שגם נותן `admin_id` / `admin_username`). `context.new_password` הוא **הסיסמה החדשה בטקסט נקי**, ומתאים להשוואה מול סיסמאות חלשות או מאגרי הדלפות; התוסף צריך להיזהר שלא לכתוב אותה ללוגים. בדיקות הליבה — אורך, אישור סיסמה וסיסמה ישנה — מסתיימות כולן לפני כן; התוסף חוסם רק את המקרה של “הבדיקות עברו אבל המדיניות לא מאפשרת”.

`recovery.submit.pre` מופעל לפני כתיבת בקשת השחזור למסד הנתונים ושליחת ההתראות; `context` כולל `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip` ו-`user_agent`. אם הוא חוסם, חוזרים לדף הבקשה כשהתוכן שמולא נשמר, ולא נוצר כרטיס.

`recovery.review.pre` מופעל לפני שהמנהל מאשר, דוחה או שולח שוב את קישור השחזור; `context.action` הוא `approve` / `reject` / `resend`, והוא נותן גם `request` (שורת הכרטיס), `user` (שורת החשבון), `admin_id`, `admin_username` ו-`note`. הוא מתאים למדיניות אתר כמו “כרטיסים בסיכון גבוה חייבים בדיקה כפולה”.

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## אימות אנושי: `auth.human_check`

אם האתר רוצה להחליף את הקפצ'ה החשבונית של הליבה בהוכחת עבודה (PoW), אתגר של צד שלישי או פתרון דומה, משתמשים ב-filter הזה:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: האם צריך קפצ'ה הפעם; כשהוא `false`, הדף לא מציג שדה קלט.
- `verified`: התוסף כבר השלים את האימות האנושי; כשהוא `true`, הליבה לא בודקת יותר את הקפצ'ה.
- `context.page` הוא `login` / `register`, ו-`context.stage` הוא `render` (עיבוד הדף) / `verify` (בעת הגשה).
- ערך ברירת המחדל הוא ההתנהגות המקורית של הליבה: בהתחברות מחליטים לפי תדירות לפי IP, ובהרשמה תמיד נדרש. ערך שאינו מערך או חריגה מטופלים כערך ברירת המחדל.

## SEO וכותרות תגובה

### `meta.robots`: שליטה על noindex

מחזירים מערך של הוראות. פריסת האדמין כבר `noindex, nofollow` כברירת מחדל; עבור דפים אחרים אפשר להחליט לפי הנתיב:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

ההוראות מורכבות ל-`<meta name="robots" content="noindex, nofollow">`; מערך ריק פירושו שהתג הזה לא נפלט. `meta.tags` יכול גם לשנות את `robots`, אבל `meta.robots` מפורש יותר: עדיף להשתמש בו כשמחליטים לפי נתיב.

### `http.headers`: כותרות תגובה כמו CSP או HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` הוא `view` / `json` / `redirect`. מערך של ערכים נשלח כמספר כותרות בעלות אותו שם; שורות חדשות בשמות הכותרות ובערכים נמחקות.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): לפני פליטת ה-HTML המלא של הדף; מתאים להזרקת סקריפט אנליטיקס או לשינוי אחיד של קישורים.
- `robots.txt` (`body`): מחזיר את הגוף המלא; אפשר להוסיף `Disallow`.
- `sitemap.xml` (`xml`): מחזיר את ה-XML המלא.

## מחזור החיים של בקשה

ההוקס האלה לא עוסקים בפונקציה ספציפית; הם נותנים נקודות חיבור על **הבקשה עצמה**:

| הוק | סוג | פרמטרים | שימוש |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | לפני התאמת הניתוב; החזרת `false` אומרת שכבר פלטת תגובה, ואין עוד התאמה |
| `route.not_found` | run | `method, path` | אין התאמת ניתוב, לפני ה-404 האחיד; החזרת `false` אומרת שטיפלת בזה |
| `api.request` | filter | `params` | אחרי מיזוג הפרמטרים של `/nomen-api`, לפני הבדיקה שלהם; אפשר לשנות פרמטרים |
| `api.response` | filter | `data` | לפני קידוד התגובה הרגילה של `/nomen-api` |

`request.before` מתאים לדף תחזוקה, חסימת IP או הפנייה של כל האתר; `route.not_found` מתאים לקישורים קבועים מותאמים אישית ולהפניות של כתובות ישנות. כששניהם מחזירים `false`, **חייבים לפלוט את התגובה בעצמכם** (`Response::redirect()` / `Response::view()` / `echo` — כולם מתאימים), אחרת המבקר יראה 200 ריק.

## התראות על שינויי חשבון

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`) ו-`user.deleted` (`userId, username, email`) מופעלים אחרי שהפעולה המתאימה הצליחה. `source` הוא `settings` / `recovery` / `email_code`; משתמשים בו כשצריך להבדיל את מקור שינוי הסיסמה. הוק האווטאר נותן את שם הקובץ, בלי הקידומת `/assets/avatars/`. ההוקס האלה רצים אחרי הכתיבה למסד הנתונים; הוק מחיקת החשבון רץ לפני המחיקה.

## הוקס משלך בתוסף

תוסף יכול גם לפתוח הוקס משלו, שתוספים אחרים יוכלו להתחבר אליהם. קודם מצהירים עליהם ב-`plugin.json`:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

ערך שנכתב כמחרוזת הוא תיאור קצר; כשאובייקט אפשר להוסיף `type` (`run` / `filter`), `args` ו-`since`.

כללים:

- שם ההוק חייב להתחיל ב-slug של התוסף ואחריו נקודה (`bookmarks.`); הליבה רושמת לוג ומדלגת על שמות שאינם תקינים.
- ההצהרה היא רק רישום; כדי להפעיל בפועל עדיין קוראים ל-`Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- אפשר גם לרשום בקוד בתוך `boot`, ההשפעה זהה:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- תוספים אחרים נרשמים אליו כמו לכל הוק רגיל, בין אם במקטע `hooks` של המניפסט ובין אם בתוך `boot`.
- `php bin/nomen hooks` מציג את הקטלוג של הוקס הליבה (סוגים, פרמטרים), את המאזינים **בזמן ריצה**, אילו הוקס תוספים הכריזו ואילו מהם מיושנים; `php bin/nomen hooks bookmarks.saved` מציג את הסוג, הפרמטרים והמאזינים של הוק בודד. הקטלוג של הליבה מסופק על ידי `src/HookCatalog.php`; docgen מייצר אותו מ-`hooks.json`, וה-CI בודק שהוא לא מיושן.

### שינוי שם וסימון כמיושן: `Hooks::alias()`

כשצריך לשנות את שם ההוק, אל תמחקו ישירות את השם הישן — תוספים ותיקים ייכשלו בשקט. מוסיפים alias:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

שני הכיוונים פעילים: כשמפעילים את השם החדש, המאזינים הישנים רצים כרגיל; כשמפעילים את השם הישן, גם המאזינים החדשים רצים. השימוש הראשון בשם הישן כותב הודעת מיושן ל-`error_log`. **הפרמטרים חייבים להישאר תואמים** — alias מחליף רק את השם, לא את הסדר או המשמעות של הפרמטרים.

## כל ההוקס

הרשימה המלאה, מקובצת לפי תחומים (סוגים, פרמטרים, מועדים, קבצים מפעילים), נמצאת ב-[מסמך העיון של ההוקס](../hooks/index.nomen). המסמך נוצר אוטומטית; אם מוחקים הוק בקוד והתיעוד לא מתעדכן, ה-CI יריץ שגיאה.

## דיבאג

קודם מוודאים שהתוסף נטען:

```bash
php bin/nomen plugins list
```

אחר כך בודקים אם ההוק נרשם. הדרך המהירה ביותר היא לכתוב זמנית בשורה הראשונה של הקולבק שלך:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` כותב ללוג השגיאות של השרת, ולא יופיע בדף. אל תשכחו למחוק אותו אחרי הדיבאג.

אם הוק לא נכנס לתוקף בדף שעובד על ידי Vue, קודם מבררים איזה מסלול עיבוד מעורב: `auth.notice` עובר בשני המסלולים; קבוצת `admin.*` משפיעה רק על הנתונים ש-`/api/admin/*` מחזיר; המטמון של הדף או מצב הפרונטאנד עלולים לגרום לזה להיראות כאילו הוא לא נכנס לתוקף.
