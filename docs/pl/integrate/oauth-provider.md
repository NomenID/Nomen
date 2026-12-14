<h1>Integracja zewnętrznych dostawców tożsamości</h1>

Oprócz wbudowanych GitHub / Google / Microsoft / CaelLabID można podłączyć dowolnego standardowego dostawcę OAuth2. Konfigurację zmienia się w sekcji admina "Metody logowania", a nie w kodzie.

## Tworzenie w sekcji admina

Sekcja admina → "Metody logowania" → Nowy dostawca. Pola:

| Pole | Opis |
| --- | --- |
| slug | Używany w adresie URL. `/auth/<slug>/redirect` |
| Nazwa | Tekst na przycisku; wpisz oryginalną frazę angielską (przejdzie przez `t()`) |
| Typ | Na razie tylko `oauth2` |
| Adres autoryzacji | Dokąd przeglądarka jest przekierowywana |
| Adres tokena | Gdzie wymieniany jest token |
| Adres danych użytkownika | Skąd pobierany jest profil |
| Adres listy e-maili | Opcjonalne; używane przy pobieraniu wielu e-maili |
| scopes | Oddzielone spacjami, np. `read:user user:email` |
| Mapowanie pól | Który klucz ich JSON-a jest unikalnym ID / e-mailem / nazwą wyświetlaną / awatarem |
| Metoda uwierzytelniania tokena | `post` (domyślnie) lub `basic` |

**Adres zwrotny ma stały format obowiązujący w obrębie witryny**; jest wyświetlany na żywo na stronie administracyjnej, z przyciskiem kopiowania:

```
https://twoja-strona/auth/<slug>/callback
```

Wpisz go w sekcji admina aplikacji drugiej strony. Musi być zgodny **bajt po bajcie**, łącznie z http/https i ukośnikiem na końcu.

## Presety

Adresy i mapowanie pól czterech dostawców są wstępnie skonfigurowane w `config/identity-providers.php` i wypełniają się przy tworzeniu w sekcji admina. Edycja tego pliku wpływa tylko na wartości początkowe **przy tworzeniu**; to, co już utworzono w sekcji admina, pochodzi z bazy danych.

| Preset | Uwagi o mapowaniu pól |
| --- | --- |
| GitHub | `subject_field: id`; e-mail trzeba pobrać osobno przez `emails_url` |
| Google | Ma `email_verified` |
| Microsoft | Używa `sub` jako ID, a nie `id` |
| CaelLabID | `avatar` to względna ścieżka wewnątrz witryny; trzeba dodać prefiks |

## Co właściwie oznacza mapowanie pól

JSON, który zwracają, wygląda mniej więcej tak (przykład):

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

Mapowanie wypełnij tak:

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` to **unikalny ID** i musi pozostać stabilny. Używanie e-maila jako ID to błąd — e-maile się zmieniają.
- Pozostawienie `email_verified_field` pustego oznacza **zaufanie e-mailowi zwróconemu przez dostawcę**. Jeśli mają znacznik weryfikacji (np. `email_verified: true`), wpisz go — w przeciwnym razie niezweryfikowany e-mail może zostać automatycznie scalony z istniejącym kontem, co daje furtkę do podszywania się.
- Gdy pole jest **ścieżką z kropkami**, jest odczytywane zagnieżdżone (jak `user.email`); szczegóły znajdziesz we wskazówkach na stronie administracyjnej.

## Scalanie tylko zweryfikowanych e-maili

Gdy e-mail dostawcy jest **zweryfikowany** i zgadza się ze zweryfikowanym e-mailem konta w witrynie, jest scalany z tym kontem; w przeciwnym razie tworzone jest nowe.

Ta reguła decyduje o tym, czy e-mail może być używany jako tożsamość między witrynami:

- Zweryfikowany → ta sama osoba, scal.
- Niezweryfikowany → mógł go zarejestrować ktoś inny; załóż osobne konto, nie scalaj.

## Odpinanie i konflikty

Użytkownik może odpiąć tożsamość strony trzeciej w "Ustawieniach". Po odpięciu konto zostaje; po prostu nie można już logować się przez ten punkt wejścia.

Jedno konto może być przypięte do kilku dostawców. Jeśli dwie tożsamości wskazują ten sam e-mail, ale jedna z nich nigdy nie została zweryfikowana, każda dostaje własne konto — to oczekiwane zachowanie.

## Pułapki przy niestandardowych dostawcach

- **PKCE**: jeśli dostawca wymaga PKCE (`S256`), zaznacz to przy tworzeniu w sekcji admina; Nomen sam generuje i weryfikuje verifier.
- **Metoda uwierzytelniania tokena**: GitHub używa `post`; niektóre usługi akceptują tylko `Authorization: Basic`. Przy błędzie zobaczysz `invalid_client`.
- **Separator zakresów (scope)**: zdecydowana większość używa spacji. Nieliczne usługi chcą przecinków; te wymagają własnej implementacji.
- **Adres danych użytkownika wymaga tokena**: Nomen automatycznie dołącza `Authorization: Bearer <token>`.
- **Odpowiedź nie jest JSON-em**: niektóre usługi zwracają format formularza albo wymagają konkretnego nagłówka `Accept`; dla nich trzeba napisać osobny adapter.

## Rozwiązywanie problemów

Gdy przepływ logowania się zatnie, najpierw sprawdź, na której domenie zatrzymuje się przeglądarka:

| Gdzie się zatrzymuje | Znaczenie |
| --- | --- |
| Ich domena | Sprawa po ich stronie: konto nie jest zalogowane, aplikacja nie ma autoryzacji lub adres zwrotny nie został zarejestrowany |
| `/auth/<slug>/callback` Twojej witryny, ale 500 | Błąd w mapowaniu pól lub wymianie tokena; sprawdź dziennik błędów |
| Powrót na `/login` Twojej witryny, logowanie nieudane | `state` w adresie zwrotnym nie pasuje albo logika tworzenia użytkownika odrzuciła (e-mail zablokowany przez politykę) |

W dzienniku znajduje się kod statusu i treść błędu zwrócone przez nich; **nie zawiera tokenów**.

## Lista kontrolna

- [ ] Adres zwrotny wpisany bajt po bajcie w sekcji admina po stronie dostawcy
- [ ] `subject_field` używa stabilnego, niezmiennego pola
- [ ] `email_verified_field` wypełnione (jeśli dostawca je udostępnia)
- [ ] scopes obejmują e-mail (inaczej nie uda się pobrać email)
- [ ] Ten dostawca jest włączony w sekcji admina
- [ ] Zalogowano się raz nowym kontem przez dostawcę; potwierdzono, że działa zarówno tworzenie konta, jak i logowanie
