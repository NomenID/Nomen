<h1>API сайта</h1>

`/nomen-api` — это интерфейс только для чтения, через который внешние программы получают данные; параметры следуют соглашению MediaWiki: `action=query` плюс `meta` / `list` / `titles`. Ядро предоставляет модули информации о сайте и версии; модули страниц регистрирует сам плагин Pages — другие плагины так же могут подключать свои модули в `boot`.

## Регистрация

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

У четырёх методов регистрации одинаковая сигнатура: `(name, callback, access, description, parameters)`. `parameters` сопоставляет имя параметра с английским описанием и показывается в `action=help` как есть; описания и сообщения об ошибках пишите по-английски — вывод API не переводится. Доступ имеет три значения:

| Значение | Кто может читать |
| --- | --- |
| `public` | Читать может любой анонимно |
| `admin` | Сессия администратора или `Authorization: Bearer` с токеном OAuth администратора |
| Имя возможности, напр. `users.manage` | Аккаунт, соответствующий сессии или токену, обладает этой возможностью (сначала зарегистрируйте её через `Permissions::register()`) |

**Ошибочное имя разрешения сразу даёт 500** и не будет трактоваться как public. Это намеренно: ошибки проверки разрешений должны быть громкими.

Имена возможностей регистрируются в `boot()` плагина; на странице «Разрешения» в админ-панели появится дополнительная колонка, а какой группе её дать, решает администратор сайта:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## Четыре типа модулей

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

Возвращённый массив напрямую становится телом ответа.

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

Возвращённый массив вливается в `query`. Ключ `continue` поднимается на верхний уровень (как в MediaWiki), и клиент использует его для перелистывания страниц.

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

Ядро собирает `query.pages` в порядке `titles`; то, чего нет в ответе, помечается `missing`. **Порядок гарантирует ядро**, вам остаётся лишь отдать массив.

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

Вливается в тот же уровень, что и `query`; подходит для «небольшой статистики уровня сайта».

## Параметры

`$params` содержит объединённые сырые строковые параметры (`$_GET` + `$_POST`); разбирайте и ограничивайте `limit`, `offset` и остальные сами. **Не рассчитывайте, что непереданные ключи существуют** — задайте всем значения по умолчанию. Только callback `prop` получает разбитый массив `titles` (по `|`).

Для `limit` сами поставьте верхнюю границу. Не позволяйте одному запросу вытягивать всю таблицу — API публичный, его будут сканировать.

## Ошибки

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Вывод единообразный:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` сразу вызывает `exit`, так что `return` больше не нужен.

## Операции записи

Ядро отвечает только за разрешения на **чтение**. Если хотите дать интерфейс записи, проверяйте сами:

- Сессия + CSRF: `Api::requireAdmin()` отвечает за разрешения; CSRF проверяйте сами через `Csrf::verify()`
- Bearer-токены: проектируйте свои, не переиспользуйте чужие токены из `oauth_access_tokens`

Размещать интерфейс записи на `/nomen-api` стоит с осторожностью: его общий рубильник рассчитан на «данные только для чтения», и когда администратор его выключит, ваш интерфейс записи исчезнет вместе с ним. Если нужны операции записи, обычно понятнее открыть отдельный обычный маршрут.

## Общий рубильник

В «Настройках» админ-панели есть `api.nomen_api`, по умолчанию включён. После выключения весь `/nomen-api` возвращает 404, включая зарегистрированные вами модули.

`action=help` перечисляет все установленные модули с описанием, доступом и документацией параметров — **пишите описание (четвёртый аргумент) и документацию параметров (пятый аргумент) по-английски**; описания и сообщения об ошибках не проходят через `t()`.

## Попробуйте

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Если локально нет режима без ЧПУ, путь будет `/index.php?page=nomen-api&action=...` (см. [режим без ЧПУ](../config.nomen)).

## Чек-лист

- [ ] У каждого модуля есть описание, понятное в `action=help`
- [ ] У `limit` есть верхняя граница
- [ ] `titles` не падает при 200 значениях за раз (запросы порциями)
- [ ] В публичных модулях нет приватных данных пользователей (почта, IP, внутренние id — не светить)
