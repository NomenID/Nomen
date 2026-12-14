<h1>Konta i logowanie</h1>

Wszystkie punkty wejścia i struktury danych, przez które przechodzi konto od rejestracji do usunięcia. Wszystko, co powinni wiedzieć administratorzy, jest tutaj.

## Przepływ rejestracji

```
Wypełnij formularz → zapisz do pending_registrations → wyślij e-mail aktywacyjny → kliknij link → utwórz wiersz users → automatyczne logowanie
```

- Formularz najpierw przechodzi przez politykę e-mail (`config/email-policy.php`); zarezerwowane domeny i zarezerwowane TLD są odrzucane od razu.
- Wiek wyrażenia zgody jest ustalany przez `config/consent-age.php`; konta poniżej progu potrzebują opiekuna.
- Konto pozostaje w `pending_registrations` najwyżej przez czas wygaśnięcia tabeli `pending_registrations`; wygasłe wiersze są czyszczone automatycznie.
- **Link aktywacyjny zawiera jednorazowy token**; konto jest tworzone dopiero po pomyślnej weryfikacji.

Strona aktywacji to `/activate`; ponowne wysłanie to `POST /activate/send`.

## Metody logowania

Pięć metod podstawowych; strona „Metody logowania" w panelu administracyjnym może włączać i wyłączać każdą z osobna. Żyją one w `site_settings` jako `login.method_*`:

| Metoda | Punkt wejścia | Zależność |
| --- | --- | --- |
| Hasło | `POST /login` | brak |
| Kod e-mail | `POST /login/send-code` → `/login/code` | SMTP + zweryfikowany e-mail |
| Klucz tymczasowy | `GET /fast-pass`, `POST /login/temp-key` | użytkownik najpierw generuje go na swojej stronie ustawień |
| Biometria | `/biometric/auth/options` → `verify` | przeglądarka obsługuje WebAuthn, a użytkownik zarejestrował poświadczenie |
| Strony trzecie | `/auth/<slug>/redirect` | dostawca utworzony w panelu administracyjnym |

Wtyczki mogą również rejestrować nowe metody logowania (hak `login.methods` — na przykład logowanie kodem przez punkt końcowy api-code). Metody wtyczek pojawiają się w sekcji „Więcej opcji logowania" na stronie logowania i, podobnie jak metody podstawowe, mogą być ustawione jako domyślne; wtyczka, która nie skonfigurowała swojego punktu wejścia, nie zostanie zarejestrowana, więc nie zostaje nieużywalna opcja.

**Domyślna metoda logowania**: strona „Metody logowania" w panelu administracyjnym może wskazać jedną (`login.default` w `site_settings`), a strona logowania poleca ją jako pierwszą. Gdy wartość przestaje być ważna (metoda wyłączona, dostawca zatrzymany, wtyczka wyłączona), automatycznie wraca do „włączone metody podstawowe → metody wtyczek".

**Zostaw co najmniej jedną użyteczną metodę**: jeśli wszystko wyłączysz, zapisanie zwróci 422. Logowanie przez strony trzecie liczy się jako „użyteczne" tylko wtedy, gdy istnieje co najmniej jeden włączony dostawca.

Metody wyłączone: nie są pokazywane na stronie, punkty końcowe odrzucają je od razu, bez obejść.

## Sesje

| Scenariusz | Ważność |
| --- | --- |
| Niezalogowany gość | 2 godziny (`session_lifetime`) |
| Normalne logowanie | 30 dni przesuwane, odnawiane przy każdej wizycie (`login_ttl`) |
| Od momentu logowania | maksymalnie 90 dni (`login_max_ttl`) |
| Zaznaczone «to jest urządzenie publiczne» | cookie sesji przeglądarki, znika po zamknięciu przeglądarki |

**Nie ma opcji «Zapamiętaj mnie»** (od 1.4.1). Domyślnie sesje są długotrwałe; tylko urządzenia publiczne są degradowane — dzięki temu wszystkie metody logowania zachowują się tak samo.

`last_login_at` jest zapisywany tylko przez udany punkt wejścia logowania (`AuthController::touchLogin()`); «Nigdy nie zalogowano» w panelu oznacza po prostu, że nigdy nie został zapisany.

## Strony ustawień

`/settings` przekierowuje do `/settings/profile`. Łącznie cztery podstrony, dostępne po zalogowaniu:

| Podstrona | Co zawiera |
| --- | --- |
| `/settings/profile` | profil, awatar, informacje o koncie, rodzina |
| `/settings/security` | e-mail, hasło, reset kodu weryfikacyjnego, weryfikacja dwustopniowa, TOTP, kody odzyskiwania, biometria |
| `/settings/access` | powiązania logowania przez strony trzecie, aktywne urządzenia, klucze tymczasowe, wszystkie urządzenia |
| `/settings/prefs` | język, wygląd, powiadomienia |

Stare linki `/settings#sec-xxx` są mapowane na kotwicę odpowiadającej podstrony; powiązanie OAuth wraca do `/settings/access#sec-identities`.

Punkty końcowe są wciąż te same, pogrupowane według funkcji:

| Funkcja | Adres |
| --- | --- |
| Profil (nazwa wyświetlana, bio) | `POST /settings/profile` |
| Awatar | `POST /settings/avatar` |
| Hasło | `POST /settings/password` (można wysłać kod weryfikacyjny zamiast starego hasła) |
| Zarządzanie e-mailami | `/settings/emails/{add,primary,remove,resend,verify}` |
| Urządzenia | `POST /settings/devices/revoke`, `revoke-all` |
| Biometria | `/settings/biometrics`, `/delete` |
| Klucze tymczasowe | `/settings/temp-keys`, `/generate`, `/delete` |
| Weryfikacja dwustopniowa | `/settings/two-factor/policy`, `/2fa/*` |
| Przełączniki powiadomień | `POST /settings/notifications` |
| Język | `POST /settings/locale` |
| Skórka | `POST /settings/skin` |
| Powiązania stron trzecich | `POST /settings/identities/unlink` |

## Wiele e-maili

Jedno konto może mieć kilka e-maili, z których jeden jest główny:

- Główny e-mail decyduje o domyślnym adresie do logowania i powiadomień.
- `users.email` to **pole legacy**; prawdziwe dane żyją w `user_emails`.
- Zmiana głównego e-maila wymaga zweryfikowania nowego adresu; przełączenie następuje dopiero po weryfikacji.
- Zmiana e-maila odbywa się w dwóch krokach: `pending_email` tymczasowo przechowuje nowy adres, a po weryfikacji jest zapisywany do `user_emails`.

**Przy ocenie, czy konto ma zweryfikowany e-mail, trzeba patrzeć na oba**: `users.email_verified` obejmuje tylko główny e-mail — konto dziecka może nie mieć żadnego.

## Urządzenia

Urządzenia, z których się logowano, są zapisywane w `user_devices`: `device_id`, nazwa, IP, UA, czas pierwszego/ostatniego pojawienia się oraz to, czy są zaufane.

- Użytkownicy mogą unieważnić pojedyncze urządzenie lub wszystkie ze strony ustawień.
- Niepusty `trusted_at` oznacza, że urządzenie było zaufane — gdy polityka weryfikacji dwustopniowej to `new_device`, zaufane urządzenia nie są proszone o drugi czynnik.

## Usuwanie konta

`POST /activate/delete-account`: usuwa konto i czyści sesje. **Powiązane dane są obsługiwane tabela po tabeli**:

- E-maile, urządzenia, weryfikacja dwustopniowa, kody odzyskiwania, klucze tymczasowe: usuwane razem.
- Dziennik aktywności, powiadomienia: zachowywane (potrzebne do audytu), ale nie są już powiązane z konkretną osobą.
- Powiązania stron trzecich: usuwane.
- Własne tabele wtyczek: obsługiwane przez wtyczkę (rdzeń ich nie zna).

Serwisy, które chcą «całkowitego wyczyszczenia», muszą po usunięciu wyczyścić także odwołania `user_id` w tabelach wtyczek.

## Rozwiązywanie problemów

| Objaw | Przyczyna |
| --- | --- |
| Natychmiast po zalogowaniu odsyłany na `/activate` | brak jakiegokolwiek zweryfikowanego e-maila |
| Hasło poprawne, ale logowanie nie działa | zmienił się pepper (baza danych i `installed.php` nie są jedną parą) |
| Kod weryfikacyjny nie dociera | SMTP nieskonfigurowany albo e-mail zablokowany przez politykę |
| Ta sama przeglądarka pojawia się kilka razy na liście urządzeń | `device_id` mieszka w cookie; wyczyszczenie cookie czyni je nowym urządzeniem |
| Panel pokazuje «nigdy nie zalogowano» | konto nigdy nie przeszło przez `touchLogin()` (ścieżki logujące od razu po rejestracji oraz kliknięcie linku aktywacyjnego zapisują go) |

## Lista kontrolna

- [ ] Co najmniej jedna metoda logowania włączona
- [ ] SMTP działa (kody e-mail i aktywacja oba na nim polegają)
- [ ] Konta bez zweryfikowanego e-maila są zatrzymywane na stronie aktywacji (nie od razu użyteczne)
- [ ] Sesje urządzeń publicznych nie zostają na długo
- [ ] Przepływ usuwania czyści weryfikację dwustopniową i kody odzyskiwania
