<h1>Model uprawnień</h1>

W Nomen „kto może co zrobić" to system **grup + zdolności**: sprawdzanie pyta tylko o zdolność, nie o rolę. Kto to pomyli, łatwo uwierzy, że „zalogowanie wystarczy, żeby widzieć" albo że „strony administracyjne są dostępne dla każdej wtyczki".

Z każdego z trzech systemów referencyjnych po jednym punkcie: sprawdzanie zdolności na wzór WordPressa (`current_user_can`), nakładanie grup na wzór MediaWiki (`$wgGroupPermissions`) i deklaracja wtyczek na wzór Flarum (rozszerzenie samo rejestruje swoje ability).

## Struktura trzech warstw

| Warstwa | Gdzie istnieje | Kto ją zmienia |
| --- | --- | --- |
| Zdolność ability | zarejestrowana w kodzie, np. `users.manage` | rdzeń i wtyczki |
| Grupa group | zadeklarowana w `config/permissions.php`; reguły z panelu administracyjnego nadpisują tabelę `group_rules` | administrator witryny |
| Grupy użytkownika | tabela `user_groups` | strona szczegółów użytkownika w panelu / CLI |

Użytkownik może należeć do kilku grup jednocześnie; zdolności są sumowane. Grupy domyślne znajdują się w `config/permissions.php`:

- `*`: grupa niejawna, wszyscy żądający (w tym niezalogowani). Nie umieszczaj tu wrażliwych zdolności.
- `user`: grupa niejawna; każde zalogowane konto w normalnym stanie jest w niej automatycznie.
- `administrator`: administratorzy, domyślnie `*` (wszystkie zdolności, w tym te, które wtyczki zarejestrują w przyszłości).

`users.role` nadal istnieje, ale tylko jako migawka zgodności: sprawdzanie opiera się na grupach; `role = 'admin'` w starej bazie bez migracji traktowane jest jak przynależność do grupy `administrator`. `user:promote` / `user:demote` oraz „Nadanie uprawnień administratora" w panelu zmieniają obie strony naraz.

## Sprawdzanie

```php
Gate::can('users.manage');                  // 当前会话
Gate::can('pages.edit', $page);             // 带上下文，走插件注册的 checker
Gate::allows('logs.view');                  // 模板友好别名
Gate::userCan($userId, 'logs.view');        // 指定用户（OAuth 令牌、CLI、后台）
```

Zasady, w kolejności:

1. Wszystkie grupy użytkownika są sumowane; **jeśli jakakolwiek grupa jawnie odmówi zdolności, następuje odmowa**; w przeciwnym razie przechodzi, jeśli pozwala na nią jakakolwiek grupa.
1. Żadna grupa nie wspomina tej zdolności → domyślna odmowa.
1. Zdolności z zarejestrowanym checkerem, po przejściu sprawdzania grup, przechodzą również przez checker („czy ten rekord jest mój?").
1. Hak filtrujący `gate.check` daje wtyczkom ostatni głos.

Wynik sprawdzania jest buforowany per żądanie, nie w sesji: **zmiana grup lub reguł działa natychmiast w bieżącej sesji**, bez ponownego logowania.

## Middleware tras

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);                 // 登录就行
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);       // 旧写法，等价 can:admin.access
```

Trasy bez middleware są publiczne i dostępne anonimowo. Błędna nazwa middleware daje 500, nigdy domyślne przepuszczenie.

Własne endpointy panelu administracyjnego są podzielone według zdolności: strona użytkowników wymaga `users.manage`, strona logów `logs.view`, strona ustawień `settings.manage`… powłoka `/admin` wymaga tylko `admin.access`. Grupa `administrator` to `*`, więc administratorzy widzą to samo co wcześniej.

## API witryny

Trzeci parametr `Api::action/list/meta/prop`:

| access | kto |
| --- | --- |
| `public` | czytelne anonimowo |
| `admin` | `admin.access`: sesja administratora lub token OAuth Bearer **administratora** |
| nazwa zdolności, np. `users.manage` | użytkownik sesji lub tokenu posiada tę zdolność |

Błędna nazwa access daje 500, nigdy domyślne przepuszczenie.

## Zakresy OAuth / OIDC

| scope | co daje |
| --- | --- |
| `openid` | `sub` (identyfikator na poziomie aplikacji) |
| `profile` | pseudonim, awatar |
| `email` | zweryfikowany e-mail |

**Zakres jest do wglądu dla aplikacji, nie jest uprawnieniem widocznym dla użytkownika**; to wymiar ortogonalny względem tego systemu zdolności. Na stronie potwierdzenia użytkownik widzi dokładnie te pozycje; sprawy typu „czy użytkownik może zmienić hasło" nie należą do zakresu.

`sub` jest generowany per aplikacja (`user_app_subjects`), więc ten sam użytkownik w różnych aplikacjach jest inną tożsamością — aplikacje nie mogą za jego pomocą łączyć kont.

## Wtyczki: deklaruj zdolności, nie oceniaj sam administratorów

Wtyczki rejestrują własne zdolności (wywoływane w `boot()`):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',            // 词典键，后台网格里显示
    'description' => 'Create and edit documentation pages',
]);

// 带归属判定的能力：组授权通过后，还要过这个闭包
Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

Do „operowania tylko na własnej treści" użyj gotowego `Permissions::owns()` zamiast pisać własne closure. Porównuje ono autora zasobu po polu i może też przepuszczać osoby z prawem zarządzania:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

Gdy drugi parametr zawiera nazwę zdolności zarządzania, jej posiadacz może edytować także cudzą treść; gdy jest pusty, uznawany jest tylko sam autor. `owns()` przyjmuje zarówno tablice, jak i obiekty.

Następnie:

```php
Gate::can('pages.edit', $page)   // false：不是作者
```

Ta kolumna pojawia się automatycznie na stronie „Uprawnienia" w panelu; administrator witryny przyznaje ją dowolnej grupie i tylko ta grupa może jej używać — **wtyczka nie musi zmieniać rdzenia ani dodawać przełącznika w panelu**.

Wtyczki nadal muszą same weryfikować przynależność swoich zasobów. `Gate` odpowiada „czy można dotykać tego rodzaju rzeczy", nie „czy ten rekord jest twój" — to drugie albo przez checker, albo w zapytaniu przez `WHERE user_id = :me`:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    // 不是自己的：给 404 而不是 403，别让人试探出「这条存在」
    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**Najczęstszy wzorzec przekraczania uprawnień** to pobranie id, a potem usunięcie bez weryfikacji przynależności. Istotą powyższego kodu jest linia `$row['user_id'] !== $userId`.

## Role wstępnie zdefiniowane

Administrator witryny nie musi zaznaczać zdolności pole po polu. Sekcja `roles` w `config/permissions.php` nadaje nazwy typowym kombinacjom (np. `moderator` = zarządzanie użytkownikami + przegląd odzyskiwań + podgląd logów); na stronie „Uprawnienia" w panelu wybierasz grupę + rolę i stosujesz jednym kliknięciem.

Zastosowanie zapisuje zdolności roli pojedynczo jako reguły allow tej grupy, **tylko dodaje, nigdy nie usuwa** — po zastosowaniu można jeszcze zmienić konkretną pozycję. Przechodzi przez tę samą weryfikację co tabela: grupy niejawne i grupa superadmin nie mają zastosowania, zdolności chronione nadal wymagają sudo do nadania. Zmiana definicji roli wpływa tylko na kolejne zastosowania, nie cofa się do już zastosowanych grup.

## Co widzi użytkownik

W „Ustawienia → Co mogę zrobić" użytkownik widzi listę zdolności otrzymywanych według grup i wie, co jego konto może zrobić na tej witrynie. Zdolności z weryfikacją przynależności są oznaczone jako „tylko twoja treść" bez rozwijania szczegółów; zdolności chronione nie są wyświetlane.

## Wiersz poleceń

```bash
php bin/nomen group:list                       # 组、成员数、各组生效能力
php bin/nomen group:list alice                 # 某人在哪些组
php bin/nomen group:assign alice support       # 加进组
php bin/nomen group:remove alice support       # 移出组
php bin/nomen perms:list                       # 全部已注册能力
php bin/nomen group:assign alice administrator # 把自己锁在门外时的救命命令
```

Tabela w panelu pozwala ustawić grupę `administrator` na „nic nie wolno" — to swoboda administratora witryny. Jeśli naprawdę się zablokujesz, ratuj się ostatnim poleceniem.

## Rodziny i nieletni

Włączenie funkcji `guardians` dodaje warstwę **relacji**, która nie jest zdolnością:

- Konta nieletnich należą do grupy rodzinnej; opiekunowie mogą widzieć część informacji o dziecku i wyrażać zgodę w jego imieniu.
- Gdy konto dziecka nie ma własnego e-maila weryfikacyjnego, potwierdzenie rodzica (`consent_at`) również liczy się jako przejście bramy weryfikacji.
- Relacje te żyją w `family_members`; `FamilyHelper` ma gotowe funkcje sprawdzające.

Do tego, co w wtyczce ma być „widoczne tylko dla opiekunów", użyj `FamilyHelper`, nie pisz własnego SQL do ustalania relacji.

## Czym to nie jest

- **Haki nie są uprawnieniami**. Hak `run` zwracający `false` może przerwać kolejne callbacki, ale nie służy do rozstrzygania „czy ta osoba może się zalogować".
- **Skórki nie są uprawnieniami**. Skórka decyduje tylko o wyglądzie; dane w szablonie daje kontroler; skórka może ukryć przycisk, ale nie endpoint.
- **Ukrycie menu nie jest uprawnieniem**. `menu => false` tylko nie pokazuje go na pasku bocznym; adres pozostaje dostępny; aby zablokować, potrzeba middleware lub `access`.
- **`users.role` nie jest źródłem uprawnień**. To migawka zgodności; sprawdzanie patrzy na grupy; przy rozbieżności liczy się suma grup i `role`.

## Lista kontrolna

- [ ] Każda trasa zmieniająca dane ma `auth` (lub surowsze)
- [ ] Każdy POST wywołuje `Csrf::verify()`
- [ ] Każde pobranie danych po id weryfikuje przynależność
- [ ] Endpointy zarządzania używają middleware (`can:xxx` / `admin`), a nie ręcznie napisanego `if (!isAdmin()) return 404;` w funkcjach
- [ ] Nowe funkcje wtyczek rejestrują zdolności, zamiast zostawiać konfigurację administratorowi witryny
- [ ] Nieuprawniony dostęp do prywatnego zasobu zwraca 404, nie 403
