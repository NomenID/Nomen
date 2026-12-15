<h1>Strony administracyjne</h1>

Powłoka panelu administracyjnego to aplikacja Vue typu single-page; strony wtyczek nadal są **HTML-em zwracanym przez serwer**: frontend pobiera `{title, description, tabs, body}` z `/api/admin/plugin/<slug>` i wstawia `body` do panelu. Wtyczka nie musi więc znać Vue; wystarczy, że zwróci HTML.

## Rejestracja

Zapisz w manifeście:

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

Albo napisz kod w `boot` (odpowiednik):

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

| Pole | Opis |
| --- | --- |
| `title` | Nazwa strony, zapisana jako angielskie oryginalne zdanie; podczas renderowania przechodzi przez `t()` |
| `description` | Linia opisu pod nazwą strony; również przechodzi przez `t()` |
| `handler` | Zwraca ciąg HTML |
| `menu` | Ciąg = tekst menu; `false` = nie trafia do menu, dostępna tylko bezpośrednio pod `/admin/<slug>` |
| `ability` | Opcjonalne. Zdolność wymagana do przeglądania strony i wywoływania endpointów danych (np. `bookmarks.manage`); jeśli pominięta, wymagany jest tylko `admin.access`. Menu, `/api/admin/plugin/<slug>` i kontrolery są blokowane na tej podstawie |
| `group` | Nazwa grupy paska bocznego; jeśli nie podana, strona jest wyświetlana płasko razem ze stronami rdzenia |
| `order` | Im mniejszy, tym bliżej początku; strony rdzenia używają 10–30 |

slug może zawierać tylko `a-z`, `0-9` i myślniki; literówka zostawi wpis w dzienniku, a strona nie zostanie zarejestrowana. Rejestrując własne trasy dla endpointów POST z formularzy, dodaj ten sam middleware zdolności — nie blokuj tylko endpointów strony.

## Zakładki

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

Gdy jest `tabs`, `handler` nie jest już używany. Frontend przełącza zakładki, zmieniając `?tab=<id>` i ponownie pobierając JSON, więc handler każdej zakładki musi umieć renderować niezależnie.

## Formularze

Dodaj `data-admin-ajax` do formularza; wysyłanie przejmuje powłoka: wysyła POST do `action` formularza, a po sukcesie panel odświeża się automatycznie.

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

- Jeśli najpierw ma się pojawić okno potwierdzenia: `data-admin-confirm="Delete this bookmark?"` (tekst jest escapowany, więc napisz tekst wprost).
- Jeśli po przetworzeniu chcesz wrócić na stronę administracyjną: umieść w formularzu `<input type="hidden" name="_return" value="admin">` i sam oceń to w kontrolerze.
- **CSRF jest obowiązkowy**: `Csrf::field()` wyprowadza ukryte pole; w funkcji przetwarzającej `Csrf::verify()`.
- Linki prowadzące do `/admin/...` przejmuje SPA; linkom zewnętrznym dodaj `target="_blank"`.

## Style

Panel administracyjny ma gotowy zestaw klas; używaj ich bezpośrednio, nie kopiuj własnego zestawu:

| Klasa | Zastosowanie |
| --- | --- |
| `a-card` | Biały kontener karty |
| `a-table` | Tabela |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Przyciski |
| `a-input` / `a-select` / `a-textarea` | Elementy formularza |
| `a-field` | Opakowanie etykiety + elementu |
| `a-tabs` | Pasek zakładek |
| `a-empty` | Stan pusty |

Potrzebujesz dodatkowego CSS / JS:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Oba są wyprowadzane tylko w układzie administracyjnym. Ścieżki są względne do katalogu głównego witryny, a nie do katalogu wtyczki.

## Modyfikowanie stron rdzenia w panelu

Każda lista w panelu otwiera `filter`; wtyczki mogą dodawać coś do danych (bez usuwania semantyki pól rdzenia):

| Hak | Otrzymuje | Dodaje |
| --- | --- | --- |
| `admin.menu.items` | Pozycje menu paska bocznego | Własne pozycje menu (takie, które nie wchodzą do rejestru `pages`) |
| `admin.dashboard.stats` | Liczby statystyk strony podsumowania | Odejmowanie specjalnych kont według kryteriów witryny |
| `admin.dashboard.cards` | Karty statystyk strony podsumowania | Własne karty liczników wtyczki |
| `admin.dashboard.online` | Użytkownicy online | Filtrowanie listy online |
| `admin.dashboard.recent_logs` | Ostatnia aktywność | Filtrowanie ostatnich logów |
| `admin.dashboard.site` | Blok informacji o witrynie na stronie podsumowania | Uzupełnienia, np. status działania, wersja |
| `admin.dashboard.news` | Karta wiadomości na stronie podsumowania | Własne ogłoszenia / aktualności wtyczki |
| `admin.dashboard.data` | Cały pakiet danych podsumowania | Ostatnia siatka bezpieczeństwa: zmiana pól lub paginacji |
| `admin.site_health.tests` | Lista testów zdrowia witryny | Własne testy zdrowia wtyczki |
| `admin.users.query` | Zapytanie listy użytkowników | Dodanie `where` / `from` / `order` |
| `admin.users.filters` | Opcje filtrów listy użytkowników | Dodanie opcji filtrów |
| `admin.users.sorts` | Opcje sortowania listy użytkowników | Dodanie sposobów sortowania |
| `admin.users.rows` | Wiersze listy użytkowników | Kolumna danych dla każdego użytkownika |
| `admin.users.data` | Cały pakiet danych listy użytkowników | Ostatnia siatka bezpieczeństwa: zmiana pól lub paginacji |
| `admin.user.detail` | Payload szczegółów użytkownika | Dodanie bloku do strony szczegółów |
| `admin.apps.list` / `admin.apps.detail` | Lista / szczegóły aplikacji | Jak wyżej |
| `admin.logs.rows` | Wiersze dziennika aktywności | Jak wyżej |
| `admin.settings.data` | Dane strony ustawień | Dodanie sekcji do strony ustawień |
| `admin.settings.saved` | Zapisane wartości ustawień | Odpowiednio zapisanie lub wyczyszczenie cache |
| `admin.plugin.page.body` | HTML strony administracyjnej wtyczki | Dodawanie rzeczy do stron innych wtyczek (rzadko używane) |

### Zapytanie listy użytkowników

`admin.users.query` otrzymuje `select`, `from`, `where`, `params`, `order`, `limit`, `offset` oraz `search` / `filter` / `sort` / `page` i zwraca tę samą strukturę. `where` to tablica fragmentów SQL, `params` to nazwane placeholdery; `from` i `order` są wstawiane do SQL bez zmian, bezpieczeństwo zapewnia sama wtyczka. Do filtrowania po powiązanej tabeli użyj `EXISTS`, nie stosuj JOIN jeden-do-wielu, inaczej suma paginacji się zduplikuje. Dodaj opcje filtrów w `admin.users.filters`, a w zapytaniu dodaj odpowiedni `where` na podstawie `filter`.

### Format testów zdrowia witryny

Każdy element dodawany do `admin.site_health.tests`:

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

`label` / `description` tłumaczy sama wtyczka; rdzeń tylko kategoryzuje i wyświetla.

Elementy wiadomości na stronie podsumowania (`admin.dashboard.news`) używają `{id, title, date, url, priority, summary}`; `priority` używa `security` / `critical` / `normal` / `feature`, co wpływa tylko na kolor odznaki.

Dodając pola do `admin.users.rows`, uważaj: **nie umieszczaj wrażliwych wartości**; listy w panelu są eksportowane do CSV.

## Kompletny przykład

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

Adres `save` nie jest stroną `/admin/...`, tylko zwykłą trasą POST, rejestrowaną w `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

Cel POST formularza administracyjnego może być dowolnym adresem; `data-admin-ajax` wymaga jedynie zwrócenia JSON.
