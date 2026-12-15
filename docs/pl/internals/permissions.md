<h1>Model uprawnień</h1>

W Nomen „kto może co zrobić" to system **grup + zdolności**: sprawdzanie pyta tylko o zdolność, nie o rolę. Kto to pomyli, łatwo uwierzy, że „zalogowanie wystarczy, żeby widzieć" albo że „strony administracyjne są dostępne dla każdej wtyczki".

Z każdego z trzech systemów referencyjnych po jednym punkcie: sprawdzanie zdolności na wzór WordPressa (`current_user_can`), nakładanie grup na wzór MediaWiki (`$wgGroupPermissions`) i deklaracja wtyczek na wzór Flarum (rozszerzenie samo rejestruje swoje ability).

## Struktura trzech warstw

| Warstwa | Gdzie istnieje | Kto ją zmienia |
| --- | --- | --- |
| Zdolność ability | zarejestrowana w kodzie, np. `users.manage` | rdzeń i wtyczki |
| Grupa group | Grupy wbudowane są deklarowane w `config/permissions.php`, a grupy utworzone w panelu są przechowywane w `permission_groups`; nadpisania reguł zapisuje się w tabeli `group_rules` | Właściciel strony |
| Grupy użytkownika | tabela `user_groups` | strona szczegółów użytkownika w panelu / CLI |

Użytkownik może należeć do kilku grup jednocześnie; zdolności są sumowane. Grupy domyślne znajdują się w `config/permissions.php`:

- `*`: grupa niejawna, wszyscy żądający (w tym niezalogowani). Nie umieszczaj tu wrażliwych zdolności.
- `user`: grupa niejawna; każde zalogowane konto w normalnym stanie jest w niej automatycznie.
- `administrator`: administratorzy, domyślnie `*` (wszystkie zdolności, w tym te, które wtyczki zarejestrują w przyszłości).

`users.role` nadal istnieje, ale tylko jako migawka zgodności: sprawdzanie opiera się na grupach; `role = 'admin'` w starej bazie bez migracji traktowane jest jak przynależność do grupy `administrator`. `user:promote` / `user:demote` oraz „Nadanie uprawnień administratora" w panelu zmieniają obie strony naraz.

## Sprawdzanie

```php
Gate::can('users.manage');
Gate::can('pages.edit', $page);
Gate::allows('logs.view');
Gate::userCan($userId, 'logs.view');
Gate::userCanAny($userId, ['users.view', 'users.manage']); // wystarczy, że dowolna zdolność zostanie spełniona
```

Zasady, w kolejności:

1. Wszystkie grupy użytkownika są sumowane; **jeśli jakakolwiek grupa jawnie odmówi zdolności, następuje odmowa**; w przeciwnym razie przechodzi, jeśli pozwala na nią jakakolwiek grupa.
1. Żadna grupa nie wspomina tej zdolności → domyślna odmowa.
1. Zdolności z zarejestrowanym checkerem, po przejściu sprawdzania grup, przechodzą również przez checker („czy ten rekord jest mój?").
1. Hak filtrujący `gate.check` daje wtyczkom ostatni głos.

Wynik sprawdzania jest buforowany per żądanie, nie w sesji: **zmiana grup lub reguł działa natychmiast w bieżącej sesji**, bez ponownego logowania.

## Wyświetlanie i prywatność

Wyświetlanie też jest uprawnieniem; odczyt i zapis są rozdzielone:

| Zdolność | Co widać / co można zrobić |
| --- | --- |
| `users.view` | Lista użytkowników i podstawowe dane |
| `users.view.private` | E-mail, data urodzenia, kraj/region, płeć, IP logowania / aktywności oraz metody logowania, autoryzowane aplikacje, zapisy odzyskiwania i relacje rodzinne |
| `users.manage` | Tworzenie kont, włączanie/wyłączanie, resetowanie hasła, przełącznik dostarczania, polityka uwierzytelniania dwuskładnikowego |
| `users.groups` | Zmiana grup użytkownika i uprawnień administrator |
| `permissions.manage` | Wyświetlanie i zmiana siatki uprawnień oraz grup niestandardowych |

Lista i szczegóły użytkowników wymagają jednego z: `users.view`, `users.manage` lub `users.groups`; bez `users.view.private` serwer po prostu usuwa pola prywatne, a wyszukiwanie po e-mailu również jest niedostępne. Dzienniki nadal wymagają osobnego `logs.view`; na stronie przeglądu dzienniki, użytkownicy online, stan strony, Redis i karty statystyk są wyświetlane zgodnie z odpowiednimi zdolnościami.

## Middleware tras

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);
```

Trasy bez middleware są publiczne i dostępne anonimowo. Błędnie zapisana nazwa middleware powoduje błąd 500 i nie przepuszcza domyślnie. `can:pages.view|pages.manage` oznacza, że wystarczy, iż dowolna zdolność zostanie spełniona.

Własne endpointy panelu administracyjnego są podzielone według zdolności: lista i szczegóły użytkowników wymagają `users.view`, `users.manage` lub `users.groups`; strona dzienników wymaga `logs.view`; strona ustawień wymaga `settings.manage`; strona uprawnień wymaga `permissions.manage`… powłoka `/admin` wymaga tylko `admin.access`. Grupa `administrator` to `*`, więc administratorzy widzą to samo co wcześniej.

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
    'label' => 'Manage pages',
    'description' => 'Create and edit documentation pages',
]);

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
Gate::can('pages.edit', $page)
```

Ta kolumna pojawia się automatycznie na stronie „Uprawnienia" w panelu; administrator witryny przyznaje ją dowolnej grupie i tylko ta grupa może jej używać — **wtyczka nie musi zmieniać rdzenia ani dodawać przełącznika w panelu**.

Wtyczki nadal muszą same weryfikować przynależność swoich zasobów. `Gate` odpowiada „czy można dotykać tego rodzaju rzeczy", nie „czy ten rekord jest twój" — to drugie albo przez checker, albo w zapytaniu przez `WHERE user_id = :me`:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**Najczęstszy wzorzec przekraczania uprawnień** to pobranie id, a potem usunięcie bez weryfikacji przynależności. Istotą powyższego kodu jest linia `$row['user_id'] !== $userId`.

Punkty wejścia do podłączenia wtyczki do systemu uprawnień:

- Dla stron panelu wpisz `ability` (manifest `adminPages.<slug>.ability` lub `Admin::page()['ability']`); menu, trasy endpointów i kontrolery są blokowane na tej podstawie.
- Na stronach specjalnych `access` może wynosić `can:bookmarks.manage` (lub `can:a|b`) — nie trzeba pisać własnych sprawdzeń logowania i administratora.
- W kodzie używaj `Gate::canAny()` / `Gate::userCanAny()` do sprawdzania „dowolnej zdolności”, a `Permissions::canManageTarget()` / `canGrantGroup()` do granic operacji.
- Hook filtra `gate.groups` dodaje lub usuwa grupy użytkownika przed oceną (mapowanie SSO, katalog zewnętrzny); `permissions.changed` jest wyzwalany po zmianie reguł, ról, grup niestandardowych i przynależności, służąc do czyszczenia cache lub synchronizacji z systemami zewnętrznymi.
- Grupy niestandardowe i reguły można obsługiwać przez endpointy panelu albo wywoływać `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()` (przekaż id bieżącego operatora; walidacja jest taka sama jak w panelu).

## Role wstępnie zdefiniowane

Administrator witryny nie musi zaznaczać zdolności pole po polu. Sekcja `roles` w `config/permissions.php` nadaje nazwy typowym kombinacjom (np. `moderator` = zarządzanie użytkownikami + przegląd odzyskiwań + podgląd logów); na stronie „Uprawnienia" w panelu wybierasz grupę + rolę i stosujesz jednym kliknięciem.

Zastosowanie zapisuje zdolności roli pojedynczo jako reguły allow tej grupy, **tylko dodaje, nigdy nie usuwa** — po zastosowaniu można jeszcze zmienić konkretną pozycję. Przechodzi przez tę samą weryfikację co tabela: grupy niejawne i grupa superadmin nie mają zastosowania, zdolności chronione nadal wymagają sudo do nadania. Zmiana definicji roli wpływa tylko na kolejne zastosowania, nie cofa się do już zastosowanych grup.

## Grupy niestandardowe

Na stronie „Uprawnienia” w panelu można utworzyć, zmienić nazwę i usunąć grupy niestandardowe (przechowywane w `permission_groups`); grupy wbudowane nadal definiuje się w konfiguracji. Usunąć można tylko puste grupy, grup wbudowanych i `superadmin` nie można usunąć; reguły jak zwykle zapisuje się w `group_rules`.

## Granice delegowania

Administrator nie jest z definicji menedżerem uprawnień; każda akcja musi spełniać jednocześnie zdolność i zakres:

- Zmiana siatki uprawnień wymaga `permissions.manage`. Przyznawać można tylko zdolności, które się samemu ma (wildcardy są rozwijane na aktualnie zarejestrowane zdolności i sprawdzane po kolei), a reguł grup o zdolnościach wykraczających poza własne nie można zmieniać; chronione zdolności nadal uznają wyłącznie `sudo.access`.
- Zmiana grup wymaga `users.groups`. Można dodawać tylko grupy, które się obejmuje, nie można zmieniać kont o zdolnościach wyższych niż własne (poza superadministratorem), nie można zmieniać własnych grup, a ostatniego roota nie można odebrać.
- Konto docelowe modyfikacji konta (reset hasła, polityka uwierzytelniania dwuskładnikowego, dezaktywacja itp.) nie może mieć uprawnień wyższych niż operator; usunięcie administratora nadal wymaga `users.delete.any`.

## Co widzi użytkownik

W „Ustawienia → Co mogę zrobić" użytkownik widzi listę zdolności otrzymywanych według grup i wie, co jego konto może zrobić na tej witrynie. Zdolności z weryfikacją przynależności są oznaczone jako „tylko twoja treść" bez rozwijania szczegółów; zdolności chronione nie są wyświetlane.

## Wiersz poleceń

```bash
php bin/nomen group:list
php bin/nomen group:list alice
php bin/nomen group:assign alice support
php bin/nomen group:remove alice support
php bin/nomen perms:list
php bin/nomen group:assign alice administrator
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
- [ ] Endpointy do przeglądania pól prywatnych wymagają osobnego `users.view.private` — to nie jest „skoro można wejść do panelu, to można zobaczyć”
- [ ] Operacje przyznawania sprawdzają, czy operator ma tę zdolność i czy konto docelowe stoi wyżej niż on — nie patrzą tylko na menu czy nazwę roli
- [ ] Nowe funkcje wtyczek rejestrują zdolności, zamiast zostawiać konfigurację administratorowi witryny
- [ ] Nieuprawniony dostęp do prywatnego zasobu zwraca 404, nie 403
