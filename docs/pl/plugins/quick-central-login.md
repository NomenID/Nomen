<h1>Quick Central Login: strona pierwsza bez potwierdzenia</h1>

Żądania autoryzacji z aplikacji pierwszej strony (`developer_id = 1`) wydają kod bezpośrednio, bez wyświetlania strony potwierdzenia; adres zwrotny (callback) niesie znacznik `spicallogin`, na podstawie którego strona integrująca pokazuje komunikat «Szybkie logowanie powiodło się».

**Nie jest dystrybuowany z pakietem wydania**; jeśli potrzebujesz, sklonuj go samodzielnie. Ta wtyczka jest w istocie implementacją «centralnego logowania CaelLabID»; instalowanie jej na innych stronach nie ma sensu.

## Instalacja

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Wymaga rdzenia **≥ 1.10.2** (`oauth.authorize.quick` istnieje od 1.3.2; `oauth.authorize.quick.settings`, używane przez wtyczkę od 1.1.0, istnieje od 1.10.2).

## Co robi

1. Podpina się do `oauth.authorize.quick`: ustala, czy żądanie pochodzi z aplikacji pierwszej strony i czy użytkownik nie wyłączył szybkiego logowania.
1. Jeśli tak, zwraca ciąg znacznika, a rdzeń pomija listę uprawnień pozycja po pozycji:
  - Aplikacja **została już autoryzowana**: kod jest wydawany bezpośrednio, a callback niesie `spicallogin=<标记>`;
  - **Nie została jeszcze autoryzowana**: wyświetlana jest strona pośrednia (animacja znacznika + automatyczne wysłanie), użytkownik wraca od razu po obejrzeniu, a callback **nie niesie** `spicallogin`.
1. Podpina się do `oauth.authorize.quick.settings`: informuje stronę pośrednią, że wejście do «wyłączenia szybkiego logowania» to `/special/quick-login`.
1. Daje użytkownikowi stronę przełącznika pod adresem `/special/quick-login`.

Preferencja użytkownika jest przechowywana we własnej tabeli wtyczki `quick_login_prefs`; **brak rekordu = włączone** (włączone domyślnie).

## Co widzi użytkownik

- Włączone i aplikacja już autoryzowana: logowanie z aplikacji pierwszej strony przenosi cię z powrotem od razu, strona nie miga.
- Włączone, pierwsze użycie: najpierw widzisz stronę pośrednią ze znacznikiem, która automatycznie wraca do aplikacji po 1,2 sekundy.
- Wyłączone: strona potwierdzenia pojawia się normalnie.
- Użytkownik może to zmienić pod adresem `/special/quick-login`; strona pośrednia też ma wejście.

## Co musi zrobić strona integrująca

Gdy callback niesie `spicallogin`, pokaż komunikat «Szybkie logowanie powiodło się» — bo na tej ścieżce **strona autoryzacji mogła nigdy nie zostać wyrenderowana**; użytkownik wraca niezauważenie, a bez komunikatu uzna, że nic nie zadziałało.

```php
$quick = isset($_GET['spicallogin']);
```

**Sprawdzaj tylko, czy parametr istnieje; nigdy nie porównuj jego wartości**: wartość to znacznik produktu (`caellab-launch-plan-sister-project-quick-login`), który może się zmieniać i różni się między instancjami.

## Pułapki

- **`developer_id = 1` to twardo zakodowana kontrola pierwszej strony**. Jeśli aplikacja własna strony nie ma id 1, najpierw popraw `developer_id` w panelu administracyjnym; w przeciwnym razie zawsze będzie przechodzić przez proces potwierdzania.
- **Rdzeń usunął wbudowane szybkie logowanie** (od 1.3.2). Starsze wersje rdzenia miały tę funkcję wbudowaną; nie włączaj ich razem z wtyczką.
- **Przejście przez stronę potwierdzenia to bezpieczna wartość domyślna**. Nie instaluj tej wtyczki na każdej stronie tylko po to, by proces był «płynniejszy» — zakłada ona, że «ta aplikacja należy do tej właśnie strony».
- **Po tym, jak użytkownik ją wyłączy**, `quick_login_prefs` będzie zawierać wiersz `0`; usunięcie tego wiersza jest równoznaczne z ponownym włączeniem.

## Lista kontrolna

- [ ] Rdzeń ≥ 1.3.2
- [ ] `developer_id` aplikacji pierwszej strony to 1
- [ ] `/special/quick-login` się otwiera i przełącznik się zapisuje
- [ ] Logowanie z aplikacji pierwszej strony: bez strony potwierdzenia, callback niesie `spicallogin`
- [ ] Po wyłączeniu strona potwierdzenia pojawia się ponownie
