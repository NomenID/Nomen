<h1>Хуки</h1>

Хуки — це навмисно відкриті ядром точки входу, їх два види: `run` — «щось сталося, сповісти», `filter` — «це значення ти ще можеш змінити».

**Питання «чи можна пропустити» — перевірку пароля, двофакторну перевірку, перевірку відновлення — усе ще вирішує ядро**, плагін не може пропустити користувача без перевірки. Якщо потрібно за IP, пристроєм чи рівнем ризику вирішити, «чи варто цей вхід спершу зупинити», використовуйте `auth.login.pre` / `auth.register.pre`: вони можуть лише пропустити, відхилити або вимагати додаткову капчу; пароля вони не отримують і не можуть обійти другий фактор.

## Дві семантики

|  | Що отримує колбек | Що повертає колбек | На кого впливає |
| --- | --- | --- | --- |
| `run` | Параметри події | `null` / `true` — продовжує, `false` — перериває | Лише на наступні колбеки |
| `filter` | Поточне значення + параметри контексту | `null` — не змінює, інші значення замінюють | На результат, який отримує ядро |

Колбек `run` **може повертати лише `null`, `true` або `false`**. Повернення інших значень — масивів, рядків тощо — спричинить `UnexpectedValueException`, і весь запит завершиться з помилкою 500. Це найпоширеніша пастка: запис на кшталт `return $this->log(...)` — саме такий випадок.

Події `run` за замовчуванням можна переривати (перший колбек, що повертає `false`, зупиняє всі наступні). У події, оголошеній як `abortable: false`, повернення `false` одразу кине `RuntimeException`.

## Реєстрація в маніфесті

Три способи запису; пріоритет за замовчуванням — 10, що менше число, то раніше виконається:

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

Можна також зареєструвати в коді (у `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

Те, що можна виразити в маніфесті, не варто писати кодом: реєстрацію в коді складніше помітити, і під час налагодження доведеться дивитися в два місця.

## Зняти чи замінити чужий колбек

Плагінам не потрібно змінювати чужий код: той, хто завантажився пізніше, може зняти те, що повісив інший:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` повертає, чи справді вдалося зняти. Старі імена, зареєстровані через псевдоніми (`Hooks::alias()`), враховуються разом — не потрібно знімати в обох місцях.

Заміна поведінки ядра — це повісити власну реалізацію на `Hooks::EARLY` і зняти через `remove()` колбек ядра. Джерело колбеків ядра позначене як `core`; `php bin/nomen hooks` показує, хто висить на кожній події.

Константи пріоритету: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). Числа теж можна писати напряму.

## Визначення контексту в колбеку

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

- `Hooks::did($event)`: кількість спрацювань у поточному запиті, включно з перерваним.
- `Hooks::doing($event)`: чи ми зараз у стеку колбеків цієї події (корисно при вкладеному спрацюванні).
- `Hooks::current()`: назва події, що зараз виконується; поза колбеком повертає `null`.

## all: хук, що бачить усі події

Під час налагодження, трекінгу чи статистики не доводиться чіплятися до кожної події окремо:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Він викликається перед спрацюванням кожної події й отримує назву події та масив параметрів. **Повернене значення завжди ігнорується**, і перервати він теж не може — щоб змінити значення, чіпляйтеся до конкретної події. Сам `all` більше не запускає `all` — рекурсії немає.

## Написання filter

Перший параметр — поточне значення, наступні — контекст:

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

Повернення `null` означає «не змінювати». Щоб «інші змінили спочатку, а я підчищу наприкінці», ставте `priority` більше.

**Повернене значення `filter` використовується як є**, тож коли вставляєте рядки в такі хуки, як `meta.tags` чи `layout.head`, користувацький ввід усередині доведеться екранувати самостійно: `htmlspecialchars()`.

## Кілька найчастіше вживаних

### `auth.notice` / `homepage.sections`: вставити щось на сторінку

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` працює під шапкою сторінок входу та реєстрації, в обох шляхах рендерингу — PHP і Vue. Це найпростіше місце, щоб «повісити оголошення». `homepage.sections` — це масив: повертаєте масив фрагментів HTML, які додадуться до тіла головної сторінки за замовчуванням.

### `nav.items`: додати посилання в навігацію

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

PHP-макет і оболонка Vue використовують цей самий результат — додали один раз, є в обох. `href` має бути внутрішньою адресою сайту або повною абсолютною адресою.

### `user.registered` / `user.login.succeeded`: вести власний запис

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

Якщо колбек `run` **нічого не повертає** — це те саме, що `null`; не пишіть жодних виразів, крім `return true;`.

### `meta.tags`: додати meta-теги

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Ті, що починаються з `og:`, виводяться як `property`, решта — як `name`. Значення екранується один раз.

### `oauth.authorize.quick`: пропустити сторінку підтвердження

Це хук продуктової політики; перший параметр, який він отримує, — `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

Повернений рядок буде передано інтегратору як параметр `spicallogin`, тож не кладіть туди дані користувача. Логіку рішення треба чітко прописати самому; найбезпечніше за замовчуванням повертати `null`.

Застосунок, якому вже надано дозвіл, переспрямовується одразу (користувач раніше натиснув «згоден»); для ще не авторизованих спершу показується проміжна сторінка (анімація галочки), а потім автоматично надсилається форма. Проміжна сторінка не передає `spicallogin`, щоб інтегратор не показував підказку вдруге.

### `oauth.authorize.quick.settings`: вхід до налаштувань з проміжної сторінки

На проміжній сторінці є напис «швидкий вхід можна вимкнути будь-коли в налаштуваннях»; цей хук вирішує, куди веде посилання:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Спрацьовує лише коли `oauth.authorize.quick` схвалив швидкий вхід і проміжна сторінка має рендеритися. Ядро не зашиває адресу сторінки налаштувань жодного плагіна.

### `oauth.scopes`: плагін додає власний scope

Повертає повну таблицю «scope =\> опис на сторінці авторизації». Ядро має вбудовані `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`; плагіну досить додати власні записи. Їх побачать сторінка авторизації, реєстрація застосунку та OIDC discovery-документ:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

Scope відповідає лише за «чи можна отримати»; самі дані додавайте у `userinfo.claims` (`/api/userinfo`) або `oidc.claims` (id\_token). На боці застосунку scope ще треба відмітити під час реєстрації, інакше його буде відкинуто в запиті авторизації.

## Ризик-контроль входу / реєстрації: `auth.login.pre` / `auth.register.pre`

Це хуки «притримати»; вони повертають масив:

| Ключ | Пояснення |
| --- | --- |
| `decision` | `allow` (пропустити), `block` (відхилити), `challenge` (вимагати капчу), `degraded` (залежний сервіс недоступний) |
| `message` | Готовий текст, який показується користувачу; якщо порожньо, ядро використає вбудований запасний текст |
| `payload` | Додається лише до AJAX-відповіді з помилкою, щоб фронтенд обробив сам (наприклад, запустив proof-of-work) |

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

`auth.login.pre` покриває вхід за паролем, кодом з електронної пошти та через треті сторони; `auth.register.pre` покриває основну сторінку реєстрації та перше створення облікового запису через треті сторони. У `context` передаються `identifier`, `accounts` (лише `id` / `username` / `email`), `ip`, `user_agent`, **пароля немає**. Повернення `challenge` змусить цей клієнт наступного разу пройти картинкову капчу.

Коли сам ризик-сервіс недоступний, треба явно обрати стратегію: повернути `allow` (пропустити) або `degraded` (відхилити з повідомленням про недоступність). Не давайте виключенням вилізти назовні хука — це покладе вхід для всіх з помилкою 500.

Щоб рахувати невдалі спроби чи звітувати про ризик-результати, використовуйте `auth.login.failed` (`message, userId, context`). Успішний вхід — `user.login.succeeded`, успішна реєстрація — `user.registered`.

`auth.page` (`page, context`) спрацьовує перед рендерингом сторінок входу / реєстрації / тимчасового ключа — зручно, щоб класти cookie пристрою чи наперед задавати стан виклику. Він виконується лише коли ці сторінки справді рендеряться, а не на кожному запиті.

## Перехоплення в процесах пароля / відновлення: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Ці три хуки використовують ту саму форму рішення, що й ризик-контроль входу, але **без `challenge`** — у процесах пароля та відновлення немає входу для капчі. `decision` може бути лише `allow` (пропустити), `block` (зупинити цю операцію) або `degraded` (залежний сервіс недоступний), `message` — готовий текст, `payload` додається лише до AJAX-відповіді з помилкою.

`user.password.change.pre` спрацьовує перед записом нового гешу пароля й покриває чотири входи — розрізняються за `context.source`: `settings` (зміна пароля на сторінці налаштувань), `recovery` (зміна пароля в процесі відновлення), `email_code` (скидання через код з електронної пошти), `admin` (скидання адміністратором; додатково дає `admin_id` / `admin_username`). `context.new_password` — це **новий пароль у відкритому вигляді**; зручно для перевірки на слабкі паролі чи звірки з базою витоку; плагін має сам стежити, щоб не записати його в журнал. Перевірки довжини, підтвердження пароля та старого пароля ядро виконує раніше; плагін перехоплює випадки «перевірку пройдено, але політика не дозволяє».

`recovery.submit.pre` спрацьовує перед записом заявки на відновлення та надсиланням сповіщення; у `context` є `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip`, `user_agent`. Якщо перехопити — користувач повернеться на сторінку заявки зі збереженим заповненням, і заявку не буде створено.

`recovery.review.pre` спрацьовує перед тим, як адміністратор схвалить / відхилить / надішле посилання відновлення знову; `context.action` — це `approve` / `reject` / `resend`; додатково дає `request` (рядок заявки), `user` (рядок облікового запису), `admin_id`, `admin_username`, `note`. Зручно для таких політик сайту, як «заявки високого ризику мають перевіряти дві людини».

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

## Капча: `auth.human_check`

Якщо сайт хоче замінити вбудовану арифметичну капчу ядра на PoW, сторонній виклик тощо — використовуйте цей filter:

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

- `required`: чи потрібна цього разу капча; за `false` сторінка не показує поле вводу.
- `verified`: плагін уже провів перевірку «людина чи ні»; за `true` ядро більше не перевіряє капчу.
- `context.page` — це `login` / `register`; `context.stage` — `render` (рендеринг сторінки) / `verify` (під час надсилання).
- Значення за замовчуванням — початкова поведінка ядра: для входу рішення за частотою з IP, для реєстрації — завжди вимагати. Не-масив або виключення вважаються значенням за замовчуванням.

## SEO та заголовки відповіді

### `meta.robots`: керування noindex

Повертає масив директив. Макет адмінки за замовчуванням уже `noindex, nofollow`; для інших сторінок рішення можна приймати за шляхом:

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

Директиви збираються в `<meta name="robots" content="noindex, nofollow">`; порожній масив означає «не виводити цей тег». `meta.tags` теж може змінити `robots`, але `meta.robots` виразніший — надавайте перевагу йому, коли рішення залежить від шляху.

### `http.headers`: заголовки відповіді на кшталт CSP, HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` — це `view` / `json` / `redirect`. Масив значень надсилається кількома заголовками з тим самим ім'ям; переводи рядків у назвах і значеннях заголовків вилучаються.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): перед виводом повної сторінки HTML — зручно впроваджувати аналітичні скрипти чи однаково змінювати посилання.
- `robots.txt` (`body`): повертає повний текст; можна додати `Disallow`.
- `sitemap.xml` (`xml`): повертає повний XML.

## Життєвий цикл запиту

Ці хуки не стосуються конкретних функцій — вони дають стики **самого запиту**:

| Хук | Тип | Параметри | Використання |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | До зіставлення маршруту; повернення `false` означає, що відповідь ви вже вивели, — маршрут не зіставляється |
| `route.not_found` | run | `method, path` | Коли жоден маршрут не збігся, до загальної 404; повернення `false` означає, що ви обробили запит |
| `api.request` | filter | `params` | Після злиття параметрів `/nomen-api`, до перевірки; параметри можна змінювати |
| `api.response` | filter | `data` | До кодування нормальної відповіді `/nomen-api` |

`request.before` підходить для сторінки обслуговування, блокування за IP, переспрямування всього сайту; `route.not_found` — для власних постійних посилань, переспрямування старих адрес. Коли вони повертають `false`, **ви самі зобов'язані надіслати відповідь** (`Response::redirect()` / `Response::view()` / `echo` — що завгодно), інакше відвідувач побачить порожню відповідь 200.

## Сповіщення про зміни облікового запису

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`), `user.deleted` (`userId, username, email`) спрацьовують після успішного виконання відповідної дії. `source` — це `settings` / `recovery` / `email_code`; використовуйте його, коли треба розрізнити джерело зміни пароля. Хук аватара передає ім'я файлу без префікса `/assets/avatars/`. Ці хуки виконуються після запису в базу даних; видалення облікового запису — до нього.

## Власні хуки плагіна

Плагін теж може відкрити власні хуки, щоб інші плагіни могли їх перехоплювати. Спочатку оголосіть їх у `plugin.json`:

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

Значення-рядок — це просто опис; значення-об'єкт може містити `type` (`run` / `filter`), `args`, `since`.

Правила:

- Назва хука має починатися зі slug плагіна та крапки (`bookmarks.`); для невідповідних назв ядро запише рядок у журнал і пропустить їх.
- Оголошення — лише реєстрація; справжнє спрацювання — це виклик `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- Можна також зареєструвати кодом у `boot` — ефект той самий:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Інші плагіни підписуються як на звичайні хуки — можна в маніфесті `hooks` або в `boot`.
- `php bin/nomen hooks` показує каталог хунків ядра (типи, параметри), слухачів у **рантаймі**, які хуки оголосив плагін і які з них застарілі; `php bin/nomen hooks bookmarks.saved` показує тип, параметри та слухачів окремого хука. Каталог ядра надає `src/HookCatalog.php`; docgen генерує його з `hooks.json`, а CI перевіряє, чи він не застарів.

### Перейменування та застарілість: `Hooks::alias()`

Коли треба змінити назву хука, не видаляйте стару просто так — старі плагіни тихо перестануть працювати. Додайте псевдонім:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Діє в обидва боки: за новою назвою спрацьовують старі слухачі, за старою — нові; перше використання старої назви запише в `error_log` повідомлення про застарілість. **Параметри мають лишатися сумісними** — псевдонім міняє лише назву, не порядок і не сенс параметрів.

## Усі хуки

Повний перелік, згрупований за доменами (тип, параметри, момент спрацювання, файл-тригер), — у [довіднику хунків](../hooks/index.nomen). Він згенерований; якщо з коду видалили хук, а документація не оновилася, CI видасть помилку.

## Налагодження

Спершу переконайтеся, що плагін завантажено:

```bash
php bin/nomen plugins list
```

Потім подивіться, чи хук зареєстровано. Найшвидший спосіб — тимчасово написати в першому рядку свого колбека:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` пише в журнал помилок сервера й не з'являється на сторінці. Після налагодження не забудьте видалити.

Якщо хук не спрацьовує на сторінці, яку рендерить Vue, спершу з'ясуйте, який шлях рендерингу: `auth.notice` працює в обох, `admin.*` впливає лише на дані, які повертає `/api/admin/*`; кеш на сторінці чи стан фронтенду можуть створити враження, що хук не подіяв.
