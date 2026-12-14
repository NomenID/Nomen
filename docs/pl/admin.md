<h1>Panel administracyjny</h1>

`/admin` to wejście do panelu administracyjnego. Interfejs to aplikacja Vue typu single-page (SPA), dane chodzą przez `/api/admin/*`, ale **strony wtyczek wciąż są renderowane po stronie serwera jako HTML**, a powłoka wstawia je do panelu.

## Pasek boczny

| Menu | Adres | Do czego służy |
| --- | --- | --- |
| Przegląd | `/admin` | statystyki, wersja, ostatnia aktywność, status wtyczek |
| Uprawnienia | `/admin/permissions` | siatka grup × możliwości, przełącznik trójstanowy: zezwól / odmów / domyślnie |
| Strona główna | `/admin/homepage` | tryb strony głównej, tytuł, przyciski, linki w stopce |
| Użytkownicy | `/admin/users` | lista, wyszukiwanie, włączanie/wyłączanie, zmiana roli, przydzielanie grup, podgląd szczegółów |
| Aplikacje | `/admin/apps` | aplikacje OAuth: tworzenie, edycja, resetowanie secret, usuwanie |
| Metody logowania | `/admin/identities` | przełączniki pięciu metod, domyślna metoda logowania, metoda weryfikacji dwuetapowej, zarządzanie zewnętrznymi dostawcami |
| Punkty podłączenia | `/admin/mounts` | publiczne adresy zajmowane przez wtyczki, można zmieniać ścieżkę |
| Wnioski o odzyskanie | `/admin/recovery` | weryfikacja odwołań |
| Dziennik aktywności | `/admin/logs` | rejestr logowań i operacji, eksport do CSV |
| Ustawienia | `/admin/settings` | polityka weryfikacji dwuetapowej, backend pamięci podręcznej i czyszczenie, przełącznik API witryny |
| Strony wtyczek | `/admin/<slug>` | strony rejestrowane przez wtyczki, w grupach takich jak „Treść” |

Strony wtyczek rejestruje się przez `adminPages` lub `Admin::page()`; tekst menu i grupę podaje wtyczka.

Menu pojawia się tylko wtedy, gdy istnieje odpowiadająca możliwość (np. bez `users.manage` nie zobaczysz „Użytkownicy”), ale prawdziwa blokada siedzi na API: każdy `/api/admin/*` ma własny middleware `can:<能力>`. Szczegóły w [Model uprawnień](internals/permissions.nomen).

## Strona uprawnień

Siatka grup i możliwości. Wiersze to grupy, kolumny to możliwości (rdzenne w środku, rejestrowane przez wtyczki pojawiają się automatycznie).

- Cykl trzech stanów komórki: domyślnie → zezwól → odmów → domyślnie. **Odmowa zawsze przeważa nad zezwoleniem**, także przy wielu grupach naraz.
- „Domyślnie” pochodzi z `config/permissions.php`; kliknięte reguły trafiają do tabeli `group_rules`; komórki z kropką są nadpisane regułą z bazy.
- Grupy niejawne (`*` / `user`) są tylko do wyświetlenia: nie można ich przypisać ani zmienić ich reguł.
- Ustawienie grupie `administrator` „nic nie wolno” też się zapisze — to wolność właściciela witryny; potem można to odzyskać tylko poleceniem `php bin/nomen group:assign <账号> administrator`.

## Strona użytkowników

- Lista pokazuje UNID — **autoinkrementowane id nie pojawiają się w interfejsie**.
- Można szukać po nazwie użytkownika / e-mailu / UNID.
- „Nowy użytkownik” zakłada konto od razu: nazwa użytkownika, e-mail, nazwa wyświetlana, hasło (puste = wygenerowane automatycznie); kraj / region, data urodzenia i płeć są opcjonalne. Konta zakładane przez administratora są uznawane za aktywowane i nie wymagają e-maila weryfikacyjnego.
- Gdy e-mail pozostaje pusty, jako adres zastępczy używany jest `用户名@0user.nomenid.org` (pole email w OAuth nie może być puste), a ten adres automatycznie traktowany jest jako „nigdy nie wysyłaj”.
- Przy zakładaniu konta można zaznaczyć „e-mail uznany za aktywowany, ale nigdy na niego nie wysyłaj”. Po zaznaczeniu `users.email_send_disabled = 1` i **żadna wiadomość nie zostanie już dostarczona na ten adres w całej witrynie** (`Email::sendDetailed()` przechwytuje wszystko); nadaje się do nieistniejących adresów testowych. Gdy użytkownik sam ustawi i zweryfikuje nowy e-mail, znacznik jest automatycznie kasowany; administrator może go też przełączyć ręcznie na stronie szczegółów.
- Operacje w wierszu: wyłącz / włącz, ustaw administratora / zdejmij administratora. Te dwie akcje wyzwalają hooki `admin.user.status_changed` i `admin.user.role_changed`.
- Strona szczegółów: profil, lista e-maili, urządzenia, stan weryfikacji dwuetapowej, powiązania zewnętrzne, **grupy uprawnień** (zaznaczenie i zapis wyzwala `admin.user.groups_changed`), ostatnia aktywność.
- Na stronie szczegółów można **zresetować hasło**: wpisz nowe lub zostaw puste do automatycznego wygenerowania; można zaznaczyć „wyślij nowe hasło na e-mail tego konta”. Gdy adres jest oznaczony jako „nigdy nie wysyłaj”, albo konto nie ma żadnego użytecznego adresu, wiadomość nie poleci — interfejs poda powód. Reset cofa wszystkie tokeny OAuth i inne sesje tego konta.
- Rozwijana lista **weryfikacji dwuetapowej** na stronie szczegółów pozwala wybrać „nigdy nie włączaj” (`users.two_factor_disabled = 1`). Ta opcja przeważa nad polityką witryny; nadaje się do kont, których e-mail jest adresem zastępczym i kody nie docierają; gdy użytkownik sam zmieni politykę w ustawieniach, nadpisanie znika.
- **Usunięcie konta** występuje tylko na stronie szczegółów i tylko dla zwykłych kont w 7 dni od utworzenia (nie można usunąć siebie ani innych administratorów). Przed usunięciem nazwa użytkownika, e-mail, kraj, data urodzenia i płeć trafiają do dziennika aktywności (`admin.user_delete`); potem tabele runtime bez kluczy obcych są czyszczone zgodnie z procedurą rezygnacji; hook `user.deleted` działa jak zwykle.
- Kolumny eksportu CSV nazywają się „编号 / 操作者编号 / 目标编号”, a wartościami są UNID.

## Strona aplikacji

Utworzenie aplikacji wymaga: nazwy, adresów zwrotnych (wiele, po jednym w linii), scopes oraz decyzji, czy PKCE jest wymuszony.

- `client_secret` jest **pokazywany tylko raz**; potem można go tylko zresetować.
- Reset sekretu natychmiast unieważnia stary sekret.
- Usunięcie aplikacji **nie cofa wydanych tokenów** (tokeny wygasają naturalnie).

## Dziennik aktywności

Zapisuje logowania, zmiany haseł, operacje w panelu i zmiany weryfikacji dwuetapowej. Można filtrować po akcji, kategorii i czasie.

**Nie wpisuj do niego wartości wrażliwych**: haseł, tokenów ani sekretów — dziennik jest eksportowany i archiwizowany. `ActivityLog` ma czarną listę pól; wtyczki też powinny ich unikać przy zapisie.

## Strona ustawień

| Sekcja | Co można zmienić |
| --- | --- |
| Weryfikacja dwuetapowa logowania | `off` / `new_device` / `every_login` |
| Pamięć podręczna | `auto` / `redis` / `file` / `db` oraz „wyczyść pamięć podręczną” (tylko prefiks tej witryny) |
| API witryny | główny przełącznik |
| Strona główna | tryb, tytuł, podtytuł, przyciski, linki |
| Metody logowania | przełączniki pięciu metod, domyślna metoda logowania, metoda dwuetapowa |

Zmiany działają od razu (zapisywane w `site_settings`; następne żądanie czyta już z bazy).

## Wnioski o odzyskanie

Na stronie weryfikacji widać dane wypełnione przez użytkownika, dowody, wynik porównania z bazą i czynniki aktualnie dostępne na koncie. Po zatwierdzeniu wysyłany jest jednorazowy link.

Szczegóły w [Odzyskiwanie konta](recovery.nomen).

## Ślepe punkty

- **Panel nie pokazuje autoinkrementowanych id**: przy diagnozowaniu używaj UNID, nie porównuj id w bazie.
- **Styl stron wtyczek**: używaj klas `a-*`, nie pisz własnego zestawu (będzie gryzł się z motywem panelu).
- **Panel nie jest przystosowany do urządzeń mobilnych**: na telefonie ledwo działa; poważne operacje robi się na desktopie.
- **Języki panelu**: interfejs jest na stałe po chińsku (`tIn('zh-hans', ...)`). To celowy projekt, nie brak tłumaczenia.
- **Pamięć podręczna panelu**: `/api/admin/*` nie jest cache'owane; dane zawsze na żywo.

## Lista kontrolna

- [ ] Co najmniej dwa konta administratora (jak jedno zablokują, jest drugie)
- [ ] Wnioski o odzyskanie mają jasną procedurę weryfikacji (kto weryfikuje, jak szybko)
- [ ] Dziennik aktywności ma politykę przechowywania (niech nie rośnie w nieskończoność)
- [ ] Strony wtyczek wyświetlają się poprawnie w panelu
