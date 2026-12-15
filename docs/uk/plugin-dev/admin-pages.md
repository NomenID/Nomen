<h1>Сторінки адмінки</h1>

Оболонка адмінки — це Vue-застосунок на одній сторінці; сторінки плагінів і досі є **HTML, який повертає сервер**: фронтенд бере `{title, description, tabs, body}` з `/api/admin/plugin/<slug>` і вставляє `body` у панель. Тож плагіну не потрібно знати Vue — достатньо вивести HTML.

## Реєстрація

Пишеться в маніфесті:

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

Або кодом у `boot` (еквівалентно):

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

| Поле | Опис |
| --- | --- |
| `title` | Назва сторінки, пишеться англійською вихідною фразою; під час рендеру проходить через `t()` |
| `description` | Рядок опису під назвою сторінки; теж проходить через `t()` |
| `handler` | Повертає рядок HTML |
| `menu` | Рядок = текст меню; `false` = не потрапляє в меню, доступна лише напряму за `/admin/<slug>` |
| `ability` | Необов'язково. Можливість, потрібна для перегляду сторінки й виклику API даних (наприклад, `bookmarks.manage`); якщо не вказано, потрібен лише `admin.access`. За нею блокуються меню, `/api/admin/plugin/<slug>` і контролери |
| `group` | Назва групи в бічній панелі; якщо не вказана, сторінка йде врівень зі сторінками ядра |
| `order` | Чим менший, тим ближче до початку; сторінки ядра використовують 10–30 |

У slug допустимі лише `a-z`, `0-9` і дефіс; якщо написати неправильно, у журналі з'явиться запис, а сторінка не зареєструється. Коли самі реєструєте маршрут POST-ендпоінта форми, додавайте те саме middleware можливості — не обмежуйте лише API сторінки.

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

Коли є `tabs`, `handler` більше не використовується. Фронтенд перемикає вкладки, змінюючи `?tab=<id>` і заново забираючи JSON, тож handler кожної вкладки має вміти рендерувати самостійно.

## Форми

Додайте формі `data-admin-ajax` — надсилання бере на себе оболонка: вона робить POST на `action` форми, і після успіху панель оновлюється автоматично.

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

- Якщо спочатку потрібно показати вікно підтвердження: `data-admin-confirm="Delete this bookmark?"` (текст екранується, тож пишіть текст напряму).
- Якщо після обробки потрібно повернутися на сторінку адмінки: додайте у форму `<input type="hidden" name="_return" value="admin">` та обробіть його в контролері.
- **CSRF обов'язковий**: `Csrf::field()` виводить приховане поле; у функції обробки викликайте `Csrf::verify()`.
- Посилання на `/admin/...` перехоплює SPA; зовнішнім посиланням додавайте `target="_blank"`.

## Стилі

В адмінці є готовий набір класів — використовуйте їх напряму, не копіюйте свій:

| Клас | Призначення |
| --- | --- |
| `a-card` | Білий контейнер-картка |
| `a-table` | Таблиця |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Кнопки |
| `a-input` / `a-select` / `a-textarea` | Елементи форм |
| `a-field` | Обгортка мітки + елемента |
| `a-tabs` | Панель вкладок |
| `a-empty` | Порожній стан |

Потрібні додаткові CSS / JS:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Обидва виводяться лише в макеті адмінки. Шляхи — відносні адреси від кореня сайту, а не від каталогу плагіна.

## Зміна сторінок ядра в адмінці

Кожен список в адмінці відкриває `filter`; плагіни можуть додавати до даних (не видаляючи сенсу полів ядра):

| Хук | Отримує | Додає |
| --- | --- | --- |
| `admin.menu.items` | Пункти меню бічної панелі | Власні пункти меню (ті, що не потрапляють у реєстр `pages`) |
| `admin.dashboard.stats` | Цифри статистики сторінки огляду | Віднімати спеціальні акаунти за правилами сайту |
| `admin.dashboard.cards` | Картки статистики огляду | Власні картки-лічильники плагіна |
| `admin.dashboard.online` | Онлайн-користувачі | Фільтрувати список онлайну |
| `admin.dashboard.recent_logs` | Останні дії | Фільтрувати останні логи |
| `admin.dashboard.site` | Блок інформації про сайт на сторінці огляду | Доповнення на кшталт статусу роботи, версії |
| `admin.dashboard.news` | Картка новин огляду | Власні оголошення / новини плагіна |
| `admin.dashboard.data` | Весь пакет даних огляду | Останній рубіж: міняти поля чи пагінацію |
| `admin.site_health.tests` | Список тестів здоров'я сайту | Власні перевірки здоров'я плагіна |
| `admin.users.query` | Запит списку користувачів | Додавати `where` / `from` / `order` |
| `admin.users.filters` | Опції фільтра списку користувачів | Додавати опції фільтра |
| `admin.users.sorts` | Опції сортування списку користувачів | Додавати способи сортування |
| `admin.users.rows` | Рядки списку користувачів | Колонка даних для кожного користувача |
| `admin.users.data` | Весь пакет даних списку користувачів | Останній рубіж: міняти поля чи пагінацію |
| `admin.user.detail` | Payload деталей користувача | Блок на сторінці деталей |
| `admin.apps.list` / `admin.apps.detail` | Список / деталі застосунків | Як вище |
| `admin.logs.rows` | Рядки журналу активності | Як вище |
| `admin.settings.data` | Дані сторінки налаштувань | Секція на сторінці налаштувань |
| `admin.settings.saved` | Збережені значення налаштувань | Зберігати чи чистити кеш відповідно |
| `admin.plugin.page.body` | HTML сторінки плагіна в адмінці | Додавати щось на сторінки чужих плагінів (рідко) |

### Запит списку користувачів

`admin.users.query` отримує `select`, `from`, `where`, `params`, `order`, `limit`, `offset` та `search` / `filter` / `sort` / `page` і повертає ту саму структуру. `where` — масив фрагментів SQL, `params` — іменовані плейсхолдери; `from` і `order` вставляються в SQL як є, безпеку плагін забезпечує сам. Для фільтра за пов'язаною таблицею використовуйте `EXISTS`, не робіть JOIN «один до багатьох» — інакше підсумок пагінації задвоїться. Опції фільтра додавайте в `admin.users.filters`, а в запиті додавайте відповідний `where` за `filter`.

### Формат тестів здоров'я сайту

Кожен елемент, який додається в `admin.site_health.tests`:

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

`label` / `description` перекладає сам плагін; ядро лише класифікує та показує.

Елементи новин на сторінці огляду (`admin.dashboard.news`) використовують `{id, title, date, url, priority, summary}`; `priority` приймає `security` / `critical` / `normal` / `feature` і впливає лише на колір бейджа.

Додаючи поля в `admin.users.rows`, пам'ятайте: **не кладіть туди чутливі значення** — списки адмінки експортуються в CSV.

## Повний приклад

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

Адреса `save` — це не сторінка `/admin/...`, а звичайний POST-маршрут, який реєструється в `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

Ціль POST форми адмінки може бути будь-якою адресою; `data-admin-ajax` вимагає лише повернення JSON.
