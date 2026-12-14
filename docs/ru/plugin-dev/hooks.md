<h1>Хуки</h1>

Хуки — это точки расширения, которые ядро открывает намеренно. Их два вида: `run` — «что-то произошло, сообщаем», `filter` — «это значение вы ещё можете изменить».

**«Можно ли пройти» — проверка пароля, двухэтапная верификация, рассмотрение заявок на восстановление — по-прежнему решает ядро**; плагин не может пропустить проверку за пользователя. Когда нужно решить, «не придержать ли этот вход» по IP, устройству и уровню риска, используйте `auth.login.pre` / `auth.register.pre`: они могут только пропустить, отклонить или запросить дополнительную проверку «человек ли вы»; пароль им недоступен, и второй фактор они не могут обойти.

## Две семантики

|  | Что получает колбэк | Что возвращает колбэк | На кого влияет |
| --- | --- | --- | --- |
| `run` | Параметры события | `null` / `true` — продолжать, `false` — прервать | Только на следующие колбэки |
| `filter` | Текущее значение + параметры контекста | `null` — не менять, другое значение — заменить | На результат, который получает ядро |

Колбэк `run` **может возвращать только `null`, `true` или `false`**. Возврат другого значения — массива, строки и т. п. — выбросит `UnexpectedValueException`, и весь запрос закончится 500. Это самая частая ловушка: писать, например, `return $this->log(...)` — уже ошибка.

События `run` по умолчанию прерываемые: первый колбэк, вернувший `false`, останавливает все остальные. В событиях, объявленных как `abortable: false`, возврат `false` сразу выбрасывает `RuntimeException`.

## Регистрация в манифесте

Есть три способа записи; приоритет по умолчанию — 10, чем меньше число, тем раньше выполняется:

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

Можно также зарегистрировать в коде (в `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

Что можно выразить в манифесте — не пишите кодом: регистрацию в коде труднее обнаружить, при разборе приходится смотреть в двух местах.

## Снятие и замена чужих колбэков

Плагинам не нужно менять чужой код: кто загрузился позже, тот может снять то, что повесил другой:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` возвращает, действительно ли колбэк снят. Старые имена, зарегистрированные через алиасы (`Hooks::alias()`), учитываются вместе — снимать не нужно в двух местах.

Замена поведения ядра — это повесить свою реализацию на `Hooks::EARLY` и затем снять колбэк ядра через `remove()`. Источник колбэков ядра помечается как `core`, а `php bin/nomen hooks` показывает, кто висит на каждом событии.

Константы приоритета: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10) и `Hooks::LATE` (20). Числа тоже можно писать.

## Контекст внутри колбэка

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

- `Hooks::did($event)`: сколько раз событие сработало в текущем запросе, включая прерванный вызов.
- `Hooks::doing($event)`: находимся ли мы в стеке колбэков этого события (полезно при вложенных вызовах).
- `Hooks::current()`: имя текущего выполняемого события; вне колбэка возвращает `null`.

## all: хук, который видит все события

Для отладки, трекинга и статистики не нужно вешаться на каждое событие по отдельности:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Он вызывается перед каждым событием и получает имя события и массив параметров. **Возвращаемое значение всегда игнорируется**, прерывать тоже нельзя — чтобы изменить значение, вешайтесь на конкретное событие. Сам `all` не вызывает `all` повторно, рекурсии нет.

## Написание filter

Первый параметр — текущее значение, остальные — контекст:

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

Возврат `null` означает «не менять». Чтобы «другие изменили сначала, а я подвёл итог последним», поставьте `priority` побольше.

**Возвращаемое значение `filter` используется как есть**, поэтому, вставляя строки в такие хуки, как `meta.tags` и `layout.head`, пользовательский ввод внутри них нужно экранировать самостоятельно: `htmlspecialchars()`.

## Часто используемые

### `auth.notice` / `homepage.sections`: добавить что-то на страницу

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` находится под шапкой страниц входа и регистрации и действует в обеих ветках рендера (PHP и Vue) — самое простое место, чтобы «повесить объявление». `homepage.sections` — это массив: верните массив фрагментов HTML, и они добавятся к телу главной страницы по умолчанию.

### `nav.items`: добавить ссылки в навигацию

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

PHP-раскладка и Vue-оболочка используют один и тот же результат: добавьте один раз — появится в обоих. `href` должен быть адресом внутри сайта или полным абсолютным адресом.

### `user.registered` / `user.login.succeeded`: записать своё

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

Колбэк `run` **без возвращаемого значения** — это возврат `null`; не пишите выражения, кроме `return true;`.

### `meta.tags`: добавить meta-теги

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Теги, начинающиеся с `og:`, выводятся как `property`, остальные — как `name`. Значения экранируются один раз.

### `oauth.authorize.quick`: пропустить страницу подтверждения

Это хук продуктовой политики; первым параметром он получает `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

Возвращённая строка будет отправлена интегратору как параметр `spicallogin`, так что не кладите в неё пользовательские данные. Логику решения нужно чётко описать самому; по умолчанию безопаснее всего возвращать `null`.

Уже авторизованные приложения перенаправляются сразу (пользователь раньше нажал «согласен»); ещё не авторизованные сначала показывают промежуточную страницу (анимация галочки) и затем отправляют автоматически. Промежуточная страница не несёт `spicallogin`, чтобы интегратор не показывал подсказку ещё раз.

### `oauth.authorize.quick.settings`: вход в настройки с промежуточной страницы

На промежуточной странице есть фраза «быстрый вход можно в любой момент отключить в настройках»; этот хук решает, куда ведёт ссылка:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Он срабатывает только когда `oauth.authorize.quick` разрешил быстрый вход и нужно отрисовать промежуточную страницу. Ядро не зашивает адреса страниц настроек плагинов.

### `oauth.scopes`: плагин добавляет свой scope

Возвращается полная таблица «scope =\> описание на странице авторизации». В ядре уже есть `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`; плагину остаётся добавить свои записи — страница авторизации, регистрация приложений и discovery-документ OIDC читают их вместе:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

Scope отвечает только за «можно ли получить»; сами данные нужно добавить самому в `userinfo.claims` (`/api/userinfo`) или `oidc.claims` (id\_token). На стороне приложения этот scope ещё нужно отметить при регистрации, иначе он будет отброшен в запросе авторизации.

## Антифрод входа / регистрации: `auth.login.pre` / `auth.register.pre`

Это хуки «придержать»: они возвращают массив:

| Ключ | Описание |
| --- | --- |
| `decision` | `allow` (пропустить), `block` (отклонить), `challenge` (запросить проверку «человек ли вы»), `degraded` (зависимый сервис недоступен) |
| `message` | Готовый текст для показа пользователю; если пусто, ядро использует встроенный текст по умолчанию |
| `payload` | Попадает только в AJAX-ответ об ошибке, чтобы фронтенд разобрался сам (например, запустил proof-of-work) |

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

`auth.login.pre` охватывает пароль, код по email и вход через третьих лиц; `auth.register.pre` охватывает страницу регистрации ядра и первое создание аккаунта через третьих лиц. В `context` приходят `identifier`, `accounts` (только `id` / `username` / `email`), `ip` и `user_agent`, **пароля там нет**. Возврат `challenge` заставит следующую попытку этого клиента показать картинку-капчу.

Если сам антифрод-сервис недоступен, нужно явно выбрать стратегию: вернуть `allow` (пропустить) или `degraded` (отказать и сообщить о недоступности сервиса). Не давайте исключениям вылетать за пределы хука — иначе вход для всех закончится 500.

Чтобы считать неудачные попытки и сообщать о результатах антифрода, используйте `auth.login.failed` (`message, userId, context`). Об успешном входе — `user.login.succeeded`, об успешной регистрации — `user.registered`.

`auth.page` (`page, context`) срабатывает перед рендером страниц входа, регистрации и временного ключа — удобно для установки куки устройства и предустановки состояния челленджа. Он выполняется только при реальном рендере этих страниц, а не на каждом запросе.

## Перехват смены пароля / восстановления: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Эти три хука используют ту же форму решения, что и антифрод входа, но **без `challenge`** — в потоках пароля и восстановления нет входа для проверки «человек ли вы». `decision` может быть только `allow` (пропустить), `block` (прервать операцию) или `degraded` (зависимый сервис недоступен); `message` — готовый текст, а `payload` попадает только в AJAX-ответ об ошибке.

`user.password.change.pre` срабатывает до записи нового хеша пароля и покрывает четыре входа, которые различаются по `context.source`: `settings` (смена пароля на странице настроек), `recovery` (смена пароля в процессе восстановления), `email_code` (сброс по коду из письма), `admin` (сброс администратором, дополнительно передаётся `admin_id` / `admin_username`). `context.new_password` — это **новый пароль открытым текстом**, удобно для сверки со слабыми паролями / базами утечек; сам плагин должен следить, чтобы не писать его в логи. Проверки длины, подтверждения пароля и старого пароля ядро выполняет раньше; плагин перехватывает случай «проверка пройдена, но политика не позволяет».

`recovery.submit.pre` срабатывает до записи заявки на восстановление и отправки уведомлений; в `context` есть `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip` и `user_agent`. При перехвате пользователь вернётся на страницу заявки с сохранённым заполненным содержимым, тикет не создаётся.

`recovery.review.pre` срабатывает до того, как администратор одобрит / отклонит / отправит заново ссылку восстановления; `context.action` — это `approve` / `reject` / `resend`, дополнительно передаются `request` (строка тикета), `user` (строка аккаунта), `admin_id`, `admin_username` и `note`. Подходит для политик сайта вроде «опасные тикеты обязаны проверять двое».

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

## Проверка «человек ли вы»: `auth.human_check`

Если сайт хочет заменить арифметическую капчу ядра на PoW, сторонние челленджи и тому подобное, используйте этот filter:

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

- `required`: нужна ли капча в этот раз; при `false` страница не показывает поле ввода.
- `verified`: плагин уже провёл проверку «человек ли вы»; при `true` ядро больше не проверяет капчу.
- `context.page` — это `login` / `register`, а `context.stage` — `render` (отрисовка страницы) / `verify` (при отправке).
- По умолчанию — исходное поведение ядра: при входе решает частота по IP, при регистрации требует всегда. Возврат не массива или исключение трактуются как значение по умолчанию.

## SEO и заголовки ответа

### `meta.robots`: управление noindex

Возвращается массив директив. Раскладка админ-панели по умолчанию уже `noindex, nofollow`; на остальных страницах можно решать по пути:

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

Директивы собираются в `<meta name="robots" content="noindex, nofollow">`; пустой массив означает, что тег не выводится. `meta.tags` тоже может менять `robots`, но `meta.robots` явнее — при решении по пути предпочитайте его.

### `http.headers`: заголовки ответа вроде CSP, HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` — это `view` / `json` / `redirect`. Массив значений отправляется как несколько заголовков с одним именем; переносы строк в имени и значении заголовка вычищаются.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): перед выводом всего HTML страницы; подходит для инъекции скриптов аналитики и единообразной правки ссылок.
- `robots.txt` (`body`): вернуть полный текст; можно добавить `Disallow`.
- `sitemap.xml` (`xml`): вернуть полный XML.

## Жизненный цикл запроса

Эти хуки не привязаны к конкретной функциональности — это швы **самого запроса**:

| Хук | Тип | Параметры | Применение |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | До сопоставления маршрутов; возврат `false` означает, что вы уже выдали ответ, сопоставление не продолжается |
| `route.not_found` | run | `method, path` | Когда ни один маршрут не совпал, до единой страницы 404; возврат `false` означает, что вы обработали запрос |
| `api.request` | filter | `params` | После слияния параметров `/nomen-api` и до валидации; параметры можно менять |
| `api.response` | filter | `data` | До кодирования обычного ответа `/nomen-api` |

`request.before` подходит для страницы техобслуживания, блокировки по IP и редиректа всего сайта; `route.not_found` — для своих постоянных ссылок и редиректа старых адресов. Если любой из них вернул `false`, **ответ нужно отправить самому** (`Response::redirect()` / `Response::view()` / `echo` — что угодно), иначе посетитель увидит пустой ответ 200.

## Уведомления об изменении аккаунта

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`) и `user.deleted` (`userId, username, email`) срабатывают после успешного выполнения соответствующего действия. `source` — это `settings` / `recovery` / `email_code`; используйте его, когда нужно различать источник смены пароля. Хук аватара отдаёт имя файла без префикса `/assets/avatars/`. Эти хуки выполняются после записи в базу; хук удаления аккаунта — до удаления.

## Свои хуки плагина

Плагин тоже может открывать свои хуки, чтобы к ним подключались другие плагины. Сначала объявите их в `plugin.json`:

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

Значение-строка — это просто описание; объект может нести `type` (`run` / `filter`), `args` и `since`.

Правила:

- Имя хука должно начинаться со слага плагина и точки (`bookmarks.`); для имён не по правилам ядро пишет запись в лог и пропускает их.
- Объявление — это только регистрация; реально хуки по-прежнему запускаются через `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- Можно также зарегистрировать кодом в `boot`, эффект тот же:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Другие плагины подписываются как на обычный хук — хоть в манифесте `hooks`, хоть в `boot`.
- `php bin/nomen hooks` выводит каталог хуков ядра (типы, параметры), слушателей **в рантайме**, какие хуки объявили плагины и какие из них устарели; `php bin/nomen hooks bookmarks.saved` показывает тип, параметры и слушателей одного хука. Каталог ядра предоставляет `src/HookCatalog.php`; docgen генерирует его из `hooks.json`, а CI проверяет, не устарел ли он.

### Переименование и устаревание: `Hooks::alias()`

Когда нужно переименовать хук, не удаляйте старое имя сразу — старые плагины молча перестанут работать. Добавьте алиас:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Действует в обе стороны: при вызове нового имени старые слушатели работают, при вызове старого — работают и новые. Первое использование старого имени пишет предупреждение об устаревании в `error_log`. **Параметры должны оставаться совместимыми** — алиас меняет только имя, не порядок и смысл параметров.

## Все хуки

Полный список, сгруппированный по доменам (типы, параметры, момент, файл запуска), — в [справочнике хуков](../hooks/index.nomen). Он генерируется; если хук удалили из кода, а документацию не обновили, CI выдаст ошибку.

## Отладка

Сначала убедитесь, что плагин загружен:

```bash
php bin/nomen plugins list
```

Затем посмотрите, зарегистрировался ли хук. Быстрее всего временно написать в первой строке своего колбэка:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` пишет в журнал ошибок сервера и не появляется на странице. После отладки не забудьте удалить.

Если хук не работает на страницах, отрисованных Vue, сначала разберитесь, какой путь рендера задействован: `auth.notice` проходит по обоим, группа `admin.*` влияет только на данные, возвращаемые `/api/admin/*`, — кэш страницы или состояние фронтенда может создать впечатление, что хук не сработал.
