<h1>Сторінки та маршрути</h1>

Плагін може надавати адреси назовні трьома способами, кожен зі своїм призначенням:

| Спосіб | Адреса | Підходить для |
| --- | --- | --- |
| Спеціальна сторінка | `/special/<slug>` | сторінки статусу, пояснювальні сторінки, перевірні сторінки для адміністраторів |
| Точка підключення + маршрути | ви визначаєте самі, за замовчуванням `/example` | основний вхід плагіна; адміністратор сайту може змінити шлях |
| Лише маршрути | фіксований шлях | внутрішні кінцеві точки, віддача ресурсів, адреси зворотного виклику |

## Спеціальна сторінка

Достатньо зареєструвати її в маніфесті; писати маршрути не потрібно:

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

У slug допустимі слеші: `"pages/allpages"` означає `/special/pages/allpages`. Власний префікс плагіна не обов'язковий.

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

- Обробник повертає **рядок HTML**; ядро розміщує його в оболонці `templates/special.php` (за заголовок і хлібні крихти відповідає оболонка).
- `access` — це `public`, `auth`, `admin` або `can:bookmarks.manage` (для кількох — `can:a|b`). `auth` без входу робить 302 на сторінку входу з адресою повернення; `admin` також відсікає не-адміністраторів; `can:` вимагає входу й наявності відповідної можливості.
- `styles` — список адрес додаткових таблиць стилів, які з'являються в head сторінки; файли таблиць стилів віддаєте самі, через маршрути або точки підключення.
- `title` пишеться оригінальною англійською фразою і під час рендерингу проходить через `t()`.

Перевага спеціальної сторінки — ні про що не треба дбати: адреса фіксована, навігація нічого не займає, а оболонка збігається зі скіном сайту. **Використовуйте спеціальну сторінку, коли можете, замість того щоб будувати власні маршрути.**

## Точки підключення + маршрути

Точка підключення оголошує, яку публічну адресу займає плагін; адміністратор сайту бачить і редагує її на сторінці «Точки підключення» в панелі:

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

`config` вказує на ключ у `config/plugins/<slug>.json`. Коли адміністратор змінює шлях, його записують у цей файл, і плагін перечитує його:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` повертає `null`, коли плагін не встановлено; для використання на власному сайті просто поверніться до значення за замовчуванням.

Маршрути реєструються у `boot`; шлях береться з `basePath()`:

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

### Параметри шляху

`{name}` відповідає одному сегменту (без `/`); `{path:.*}` — кільком. Аргументи передаються в обробник за **ім'ям**:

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

Ім'я має точно збігатися з тим, що всередині `{}`. Якщо написати `$name`, а в маршруті `{slug}`, буде помилка аргументу.

Дві форми:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Проміжне ПЗ

Третій параметр — масив middleware:

| Ім'я | Ефект |
| --- | --- |
| `auth` | Неавторизовані відвідувачі отримують 302 на `/login` з посиланням повернення |
| `admin` | Поверх `auth` також вимагає адміністратора, інакше 403 |
| `can:<можливість>` | Вимагає, щоб у поточного користувача була ця можливість, інакше 403; для кількох пишіть `can:a\|b`, достатньо будь-якої |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

POST-обробники мають самі перевіряти CSRF (`Csrf::verify()`); шар маршрутів цього не робить.

## Два глобальні заслони

Два заслони — непідтверджений e-mail і «режим відновлення» — спрацьовують до маршрутів:

- Акаунти з непідтвердженим e-mail отримують 302 на `/activate`. Сторінки плагінів не в білому списку, **тому не плануйте показувати сторінки непідтвердженим користувачам**.
- Коли активний режим відновлення, звичайні сторінки блокуються, але POST-кінцеві точки плагіна залишаються доступними. Де блокування справді потрібне, вирішуйте самі:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Порядок маршрутів

Маршрути плагінів реєструються **до** маршрутів ядра, тому збіжний точний шлях перекривається ядром. Звідси:

- Перекрити адресу плагін не може (це навмисно);
- Дуже широкий wildcard-маршрут (наприклад, `/{path:.*}`) перехопить усі адреси ядра — так робити не варто.

## Статичні ресурси

Два види:

1. Каталог `assets/` + `/plugin-assets/<slug>/<path>`; ядро вже зареєструвало його, залишається лише оголосити стилі:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Зареєструйте власний маршрут для віддачі файлів (коли потрібні перевірки прав або файли лежать не в `assets/`). `/plugin-assets/` ядра віддає лише типи з білого списку (css, js, зображення, шрифти, json); шляхи не можуть вийти за межі `assets/`.

Деталі: [Шаблони та ресурси](templates-and-assets.nomen).

## Повний приклад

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

`Response::view('@<slug>/<模板>', $数据, 'default')` використовує макет сайту за замовчуванням; щоб поставити плагін із власним макетом, напишіть `'@<slug>/<布局名>'` — скін усе одно зможе його перевизначити.
