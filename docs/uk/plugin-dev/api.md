<h1>API сайту</h1>

`/nomen-api` — це інтерфейс лише для читання, призначений для отримання даних зовнішніми програмами; параметри наслідують звичай MediaWiki: `action=query` плюс `meta` / `list` / `titles`. Ядро надає модулі інформації про сайт і версії; модулі сторінок реєструє сам плагін Pages — інші плагіни так само можуть підключати свої модулі в `boot`.

## Реєстрація

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

У чотирьох методів реєстрації однакова сигнатура: `(name, callback, access, description, parameters)`. `parameters` зіставляє ім'я параметра з англійським описом і показується як є в `action=help`; описи й повідомлення про помилки пишіть англійською — вивід API не перекладається. Доступ має три значення:

| Значення | Хто може читати |
| --- | --- |
| `public` | Може читати будь-хто, зокрема аноніми |
| `admin` | Сеанс адміністратора або `Authorization: Bearer` з адміністраторським OAuth-токеном |
| Назва можливості, напр. `users.manage` | Обліковий запис, що стоїть за сеансом чи токеном, має цю можливість (спершу зареєструйте її через `Permissions::register()`) |

**Помилка в назві права одразу дає 500** — вона ніколи мовчки не трактується як public. Це зроблено навмисно: помилки в перевірці прав мають бути гучними.

Назву можливості реєструють у `boot()` плагіна; тоді на сторінці «Права» в адмінпанелі з'являється стовпець, і власник сайту вирішує, якій групі його надати:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## Чотири типи модулів

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

Повернений масив одразу стає тілом відповіді.

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

Повернений масив вливається в `query`. Ключ `continue`, якщо він є, піднімається на верхній рівень (як у MediaWiki), і клієнт використовує його для посторінкового перегляду.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

Ядро збирає `query.pages` у порядку `titles` і позначає відсутні у вашій відповіді елементи як `missing`. **Порядок гарантує ядро** — вам лише треба повернути масив.

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

Вливається в той самий рівень, що й `query`; зручно для «невеликої статистики рівня сайту».

## Параметри

`$params` містить об'єднані сирі рядкові параметри (`$_GET` + `$_POST`); розбирайте й обмежуйте `limit`, `offset` тощо самостійно. **Не припускайте, що непередані ключі існують** — задайте всім значення за замовчуванням. Лише callback `prop` отримує розбитий масив `titles` (за `|`). `titles` приходить як масив (розділений символом `|`). **Не припускайте, що пропущений ключ існує**; завжди надавайте значення за замовчуванням.

Обмежуйте `limit` самостійно. Не дозволяйте одному запиту вивантажити всю таблицю — API відкритий, і його сканують.

## Помилки

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Помилки виводяться однаково:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` одразу викликає `exit`, тож після нього `return` не потрібен.

## Операції запису

Ядро відповідає лише за право **читання**. Якщо хочете надати кінцеві точки запису — захистіть їх самі:

- Сеанс + CSRF: `Api::requireAdmin()` перевіряє права; CSRF перевіряйте самі через `Csrf::verify()`
- Bearer-токени: розробіть власний механізм; не перевикористовуйте чужі токени з `oauth_access_tokens`

Добре подумайте, перш ніж розміщувати кінцеві точки запису на `/nomen-api`: його головний перемикач розрахований на дані лише для читання, тож коли власник сайту його вимкне, ваші кінцеві точки запису зникнуть разом з ним. Для операцій запису зазвичай зрозуміліше відкрити окремий звичайний маршрут.

## Головний перемикач

У «Налаштування» в адмінпанелі є `api.nomen_api`; за замовчуванням увімкнений. Коли він вимкнений, увесь `/nomen-api` повертає 404, зокрема й зареєстровані вами модулі.

`action=help` перелічує кожен встановлений модуль з описом, доступом і документацією параметрів — **пишіть опис (четвертий аргумент) і документацію параметрів (п'ятий аргумент) англійською**; описи й повідомлення про помилки не проходять через `t()`.

## Спробуйте

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Якщо локально немає ЧПУ, шлях буде `/index.php?page=nomen-api&action=...` (див. [Режим без ЧПУ](../config.nomen)).

## Контрольний список

- [ ] Кожен модуль має опис, зрозумілий у `action=help`
- [ ] `limit` має верхню межу
- [ ] Передавання `titles` по 200 за раз не кладе систему (запитуйте частинами)
- [ ] Відкриті модулі не розкривають приватних даних користувачів (жодних email, IP чи внутрішніх id)
