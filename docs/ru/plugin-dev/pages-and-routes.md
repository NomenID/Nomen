<h1>Страницы и маршруты</h1>

Плагин может предоставлять адреса наружу тремя способами, каждый со своим назначением:

| Способ | Адрес | Подходит для |
| --- | --- | --- |
| Специальная страница | `/special/<slug>` | страницы статуса, пояснительные страницы, проверочные страницы для администраторов |
| Точка подключения + маршруты | задаёте сами, по умолчанию `/example` | основной вход плагина; администратор сайта может изменить путь |
| Только маршруты | фиксированный путь | внутренние endpoint'ы, отдача ресурсов, адреса обратного вызова |

## Специальная страница

Достаточно зарегистрировать её в манифесте; писать маршруты не нужно:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

В slug допустимы слэши: `"pages/allpages"` означает `/special/pages/allpages`. Собственный префикс плагина не обязателен.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- Обработчик возвращает **строку HTML**; ядро помещает её в оболочку `templates/special.php` (за заголовок и хлебные крошки отвечает оболочка).
- `access` — это `public`, `auth`, `admin` или `can:bookmarks.manage` (для нескольких — `can:a|b`). `auth` без входа делает 302 на страницу входа с адресом возврата; `admin` также отсекает не-администраторов; `can:` требует входа и наличия соответствующей возможности.
- `styles` — список адресов дополнительных таблиц стилей, которые появляются в head страницы; файлы таблиц стилей отдаёте сами, через маршруты или точки подключения.
- `title` пишется исходной английской фразой и при рендеринге проходит через `t()`.

Прелесть специальной страницы в том, что заботиться ни о чём не нужно: адрес фиксирован, навигация ничего не занимает, а оболочка совпадает со скином сайта. **Используйте специальную страницу, когда можно, вместо того чтобы строить собственные маршруты.**

## Точки подключения + маршруты

Точка подключения объявляет, какой публичный адрес занимает плагин; администратор сайта видит и редактирует её на странице «Точки подключения» в панели:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` указывает на ключ в `config/plugins/<slug>.json`. Когда администратор меняет путь, он записывается в этот файл, и плагин перечитывает его:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` возвращает `null`, когда плагин не установлен; для использования на собственном сайте просто вернитесь к значению по умолчанию.

Маршруты регистрируются в `boot`; путь берётся из `basePath()`:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### Параметры пути

`{name}` соответствует одному сегменту (без `/`); `{path:.*}` — нескольким. Аргументы передаются в обработчик по **имени**:

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

Имя должно точно совпадать с тем, что внутри `{}`. Если написать `$name`, а в маршруте `{slug}`, будет ошибка аргумента.

Две формы:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Промежуточное ПО

Третий параметр — массив middleware:

| Имя | Эффект |
| --- | --- |
| `auth` | Неавторизованные посетители получают 302 на `/login` со ссылкой возврата |
| `admin` | Поверх `auth` также требует администратора, иначе 403 |
| `can:<возможность>` | Требует, чтобы у текущего пользователя была эта возможность, иначе 403; для нескольких пишите `can:a\|b`, достаточно любой |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

POST-обработчики должны сами проверять CSRF (`Csrf::verify()`); слой маршрутов этого не делает.

## Два глобальных заслона

Два заслона — неподтверждённый e-mail и «режим восстановления» — срабатывают до маршрутов:

- Аккаунты с неподтверждённым e-mail получают 302 на `/activate`. Страницы плагинов не в белом списке, **поэтому не рассчитывайте показывать страницы неподтверждённым пользователям**.
- Когда активен режим восстановления, обычные страницы блокируются, но POST-endpoint'ы плагина остаются доступными. Где блокировка действительно нужна, решайте сами:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Порядок маршрутов

Маршруты плагинов регистрируются **до** маршрутов ядра, поэтому совпадающий точный путь перекрывается ядром. Отсюда:

- Перекрыть адрес плагин не может (это намеренно);
- Очень широкий wildcard-маршрут (например, `/{path:.*}`) перехватит все адреса ядра — так делать не стоит.

## Статические ресурсы

Два вида:

1. Каталог `assets/` + `/plugin-assets/<slug>/<path>`; ядро уже зарегистрировало его, остаётся только объявить стили:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Зарегистрируйте собственный маршрут для отдачи файлов (когда нужны проверки прав или файлы лежат не в `assets/`). `/plugin-assets/` ядра отдаёт только типы из белого списка (css, js, изображения, шрифты, json); пути не могут выйти за пределы `assets/`.

Подробности: [Шаблоны и ресурсы](templates-and-assets.nomen).

## Полный пример

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')` использует макет сайта по умолчанию; чтобы поставить плагин с собственным макетом, напишите `'@<slug>/<布局名>'` — скин по-прежнему сможет его переопределить.
