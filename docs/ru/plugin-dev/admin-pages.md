<h1>Страницы админки</h1>

Оболочка админки — это Vue-приложение на одной странице; страницы плагинов по-прежнему остаются **HTML, который возвращает сервер**: фронтенд берёт `{title, description, tabs, body}` из `/api/admin/plugin/<slug>` и вставляет `body` в панель. Так что плагину не нужно знать Vue — достаточно вывести HTML.

## Регистрация

Пишется в манифесте:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

Или кодом в `boot` (эквивалентно):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Поле | Описание |
| --- | --- |
| `title` | Название страницы, пишется английской исходной фразой; при рендере проходит через `t()` |
| `description` | Строка описания под названием страницы; тоже проходит через `t()` |
| `handler` | Возвращает строку HTML |
| `menu` | Строка = текст меню; `false` = не попадает в меню, доступна только напрямую по `/admin/<slug>` |
| `ability` | Необязательно. Возможность, нужная для просмотра страницы и вызова API данных (например, `bookmarks.manage`); если не указана, требуется только `admin.access`. По ней блокируются меню, `/api/admin/plugin/<slug>` и контроллеры |
| `group` | Имя группы в боковой панели; если не указано, страница идёт вровень со страницами ядра |
| `order` | Чем меньше, тем ближе к началу; страницы ядра используют 10–30 |

В slug допустимы только `a-z`, `0-9` и дефис; при ошибке в журнале появится запись, а страница не зарегистрируется. Когда сами регистрируете маршрут POST-эндпоинта формы, добавляйте то же самое middleware возможности — не ограничивайте только API страницы.

## Вкладки

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

Когда есть `tabs`, `handler` больше не используется. Фронтенд переключает вкладки, меняя `?tab=<id>` и заново забирая JSON, поэтому handler каждой вкладки должен уметь рендерить самостоятельно.

## Формы

Добавьте форме `data-admin-ajax` — отправку берёт на себя оболочка: она делает POST на `action` формы, и после успеха панель обновляется автоматически.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Если нужно сначала показать окно подтверждения: `data-admin-confirm="Delete this bookmark?"` (текст экранируется, так что пишите текст напрямую).
- Если после обработки нужно вернуться на страницу админки: добавьте в форму `<input type="hidden" name="_return" value="admin">` и обработайте его в контроллере.
- **CSRF обязателен**: `Csrf::field()` выводит скрытое поле; в функции обработки вызывайте `Csrf::verify()`.
- Ссылки на `/admin/...` перехватывает SPA; внешним ссылкам добавляйте `target="_blank"`.

## Стили

В админке есть готовый набор классов — используйте их напрямую, не копируйте свой:

| Класс | Назначение |
| --- | --- |
| `a-card` | Белый контейнер-карточка |
| `a-table` | Таблица |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Кнопки |
| `a-input` / `a-select` / `a-textarea` | Элементы форм |
| `a-field` | Обёртка метки + элемента |
| `a-tabs` | Панель вкладок |
| `a-empty` | Пустое состояние |

Нужны дополнительные CSS / JS:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Оба выводятся только в макете админки. Пути — относительные адреса от корня сайта, а не от каталога плагина.

## Изменение страниц ядра в админке

Каждый список в админке открывает `filter`; плагины могут добавлять в данные (не удаляя смысл полей ядра):

| Хук | Получает | Добавляет |
| --- | --- | --- |
| `admin.menu.items` | Пункты меню боковой панели | Свои пункты меню (те, что не попадают в реестр `pages`) |
| `admin.dashboard.stats` | Цифры статистики страницы обзора | Вычитать специальные аккаунты по правилам сайта |
| `admin.dashboard.cards` | Карточки статистики обзора | Свои карточки-счётчики плагина |
| `admin.dashboard.online` | Онлайн-пользователи | Фильтровать список онлайна |
| `admin.dashboard.recent_logs` | Последние действия | Фильтровать последние логи |
| `admin.dashboard.site` | Блок информации о сайте на странице обзора | Дополнения вроде статуса работы, версии |
| `admin.dashboard.news` | Карточка новостей обзора | Свои объявления / новости плагина |
| `admin.dashboard.data` | Весь пакет данных обзора | Последний рубеж: менять поля или пагинацию |
| `admin.site_health.tests` | Список тестов здоровья сайта | Свои проверки здоровья плагина |
| `admin.users.query` | Запрос списка пользователей | Добавлять `where` / `from` / `order` |
| `admin.users.filters` | Опции фильтра списка пользователей | Добавлять опции фильтра |
| `admin.users.sorts` | Опции сортировки списка пользователей | Добавлять способы сортировки |
| `admin.users.rows` | Строки списка пользователей | Колонка данных для каждого пользователя |
| `admin.users.data` | Весь пакет данных списка пользователей | Последний рубеж: менять поля или пагинацию |
| `admin.user.detail` | Payload деталей пользователя | Блок на странице деталей |
| `admin.apps.list` / `admin.apps.detail` | Список / детали приложений | Как выше |
| `admin.logs.rows` | Строки журнала активности | Как выше |
| `admin.settings.data` | Данные страницы настроек | Секция на странице настроек |
| `admin.settings.saved` | Сохранённые значения настроек | Сохранять или чистить кэш соответственно |
| `admin.plugin.page.body` | HTML страницы плагина в админке | Добавлять что-то на страницы чужих плагинов (редко) |

### Запрос списка пользователей

`admin.users.query` получает `select`, `from`, `where`, `params`, `order`, `limit`, `offset` и `search` / `filter` / `sort` / `page` и возвращает ту же структуру. `where` — массив фрагментов SQL, `params` — именованные плейсхолдеры; `from` и `order` вставляются в SQL как есть, безопасность плагин обеспечивает сам. Для фильтра по связанной таблице используйте `EXISTS`, не делайте JOIN «один ко многим» — иначе итог пагинации задвоится. Опции фильтра добавляйте в `admin.users.filters`, а в запросе добавляйте соответствующий `where` по `filter`.

### Формат тестов здоровья сайта

Каждый элемент, добавляемый в `admin.site_health.tests`:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` переводит сам плагин; ядро только классифицирует и показывает.

Элементы новостей на странице обзора (`admin.dashboard.news`) используют `{id, title, date, url, priority, summary}`; `priority` принимает `security` / `critical` / `normal` / `feature` и влияет только на цвет бейджа.

Добавляя поля в `admin.users.rows`, помните: **не кладите туда чувствительные значения** — списки админки экспортируются в CSV.

## Полный пример

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

Адрес `save` — это не страница `/admin/...`, а обычный POST-маршрут, который регистрируется в `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

Целью POST формы админки может быть любой адрес; `data-admin-ajax` требует только возврата JSON.
