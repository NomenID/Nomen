<h1>Kondycja witryny</h1>

Strona „Kondycja witryny“ w panelu administracyjnym (`/admin/site-health`) zbiera w jedną listę kontrolną: PHP, rozszerzenia, bazę danych, migracje, uprawnienia do katalogów, zaplanowane zadania, pocztę e-mail, adres witryny, pamięć podręczną, automatyczne aktualizacje, wsparcie Nomen, Opcache, dysk, hashowanie haseł i zależności wtyczek. Pozycja Wersja PHP sprawdza również PHP2Shell (CVE-2026-109618 / CVE-2026-109619); jeśli witryna jest zagrożona, wyświetla ostrzeżenie z zaleceniem aktualizacji lub zamknięcia witryny oraz linkami referencyjnymi. „Hashowanie haseł“ faktycznie oblicza hash i weryfikuje go, a przy okazji podlicza, ile kont nadal używa starego algorytmu; jeśli host nie ma Argon2 lub automatycznie przechodzi na bcrypt z powodu braku pamięci, pokazuje komunikat. Każdy wynik należy do jednego z trzech poziomów:

| Status | Znaczenie |
| --- | --- |
| `critical` | Już wpływa na działanie – zająć się tym najpierw |
| `recommended` | Nie przeszkadza w działaniu, ale warto zmienić |
| `good` | Normalny |

Na stronie można w każdej chwili kliknąć „Sprawdź ponownie“; strona przeglądowa zawiera też kartę podsumowania. Każde sprawdzenie jest domyślnie zwinięte; po rozwinięciu widać pełny opis, linki referencyjne i „Ignoruj ten element“.

## Ignorowanie sprawdzeń

Zignorowane sprawdzenia nie wliczają się do ogólnego statusu ani nie pojawiają się na liście grupowej; pozostają tylko w „Zignorowanych sprawdzeniach“ na dole strony i można je przywrócić w każdej chwili. Reguły ignorowania są zapisywane w `health.ignored` z `site_settings` (tablica JSON). Gdy wtyczka zostanie wyłączona, jej sprawdzenia nie mogą już działać, ale pozostają na liście zignorowanych, aby można je było łatwo przywrócić.

Ignorowanie tylko zatrzymuje komunikat; niczego nie zmienia. W przypadku sprawdzeń takich jak wersja PHP czy migracje bazy danych sam problem pozostaje po zignorowaniu.

## Dodawanie sprawdzeń przez wtyczki

Sprawdzenia dodaje się filtrem `admin.site_health.tests`; format:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` może zaczynać się tylko od małej litery i składać się z `a-z0-9._-`, maksymalnie 64 znaki; jeśli `status` nie jest jednym z trzech poziomów, jest traktowany jak `good`. `label` / `description` podają bezpośrednio finalny tekst; tłumaczy je sama wtyczka. `links` są wyświetlane w rozwiniętym elemencie.

## Karty strony przeglądowej

Karty „Kondycja witryny“, „Redis“, „Wtyczki“, „Wiadomości“ i „Aktywność“ na stronie przeglądowej można przesuwać w górę i w dół; kolejność jest zapisywana dla każdego administratora, w `users.dashboard_order`; statystyki liczbowe u góry pozostają na miejscu. Wtyczki mogą dodawać wpisy do karty wiadomości:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
