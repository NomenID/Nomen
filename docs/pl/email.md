<h1>E-mail i powiadomienia</h1>

E-mail służy do dwóch celów: **związane z kontem** (aktywacja, odzyskiwanie, kod weryfikacji dwuetapowej) oraz **kopie powiadomień wewnętrznych witryny**. Gdy SMTP nie jest skonfigurowane, oba są po cichu pomijane——funkcja nie jest zepsuta, po prostu użytkownik ich nie otrzymuje.

Jak skonfigurować SMTP i ustawić SPF/DKIM, zobacz [E-mail (SMTP)](integrate/smtp.nomen). Ta strona opisuje wewnętrzny mechanizm e-maili i powiadomień witryny.

## Szablony e-maili

| E-mail | Wyzwalacz | Szablon |
| --- | --- | --- |
| Aktywacja | Po rejestracji | Wbudowany, przycisk prowadzi do `/activate` |
| Potwierdzenie zmiany e-maila | Użytkownik dodaje/zmienia e-mail | Wbudowany |
| Resetowanie hasła | Prośba użytkownika | Wbudowany |
| Kod weryfikacji dwuetapowej | Logowanie wymaga drugiego czynnika i wybrano e-mail | Wbudowany (krótki tekst) |
| Zgłoszenie odzyskiwania zatwierdzone | Zatwierdzone przez administratora | Wbudowany, przycisk prowadzi do jednorazowego linku |
| Powiadomienie administratora o nowym zgłoszeniu | Jest nowe odwołanie | Wbudowany, podsumowanie w oknie |
| E-mail powiadomienia | Po zapisaniu powiadomienia wewnętrznego | Zgodnie z treścią powiadomienia |

Wszystkie e-maile przechodzą przez `EmailTemplate`: ujednolicony nagłówek (nazwa witryny, logo), styl przycisków, stopka (marka + e-mail wsparcia). **Nazwa witryny, logo i adres pochodzą z konfiguracji marki**, nie wpisuj ich na sztywno w szablonie.

Prefiks tematu to `EmailTemplate::subjectPrefix()`, a treść ma postać `[Nazwa witryny] temat`.

## Co może kontrolować użytkownik

| Ustawienie | Gdzie się znajduje |
| --- | --- |
| Przełącznik kategorii powiadomień | `user_notification_settings` |
| Adres e-mail | `user_emails` (główny e-mail decyduje o adresie odbiorcy) |

Brak rekordu oznacza ustawienie domyślne (wyślij). Użytkownik zmienia to w `/settings/notifications`.

## Kategorie powiadomień

Powiadomienia wewnętrzne dzielą się na trzy kategorie (`NotificationHelper::CATEGORY_LABELS`):

| Typ | Opis |
| --- | --- |
| Ważne powiadomienia systemowe | Związane z bezpieczeństwem, **niezależne od przełącznika użytkownika** |
| Ogólne powiadomienia systemowe | Typ ogłoszeń witryny |
| Interakcje systemowe | Ktoś cię wspomniał, coś twojego zostało obsłużone, itp. |

Ważnych powiadomień nie można wyłączyć——wyłączenie oznaczałoby, że użytkownik przegapi wiadomości typu „twoje hasło zostało zmienione".

## Ograniczanie wysyłki

| Scenariusz | Ograniczenie |
| --- | --- |
| Ponowne wysłanie e-maila aktywacyjnego | `email_verify_last_sent_at`, ten sam adres wysyłany tylko raz w krótkim czasie |
| Powiadomienie administratora o nowym zgłoszeniu | `admin_notify_window` (domyślnie 86400 sekund = maks. jeden dziennie) |

Zasada powiadomień o zgłoszeniach: gdy w oknie pojawi się **pierwsze** zgłoszenie, natychmiast wysyłane jest jedno podsumowanie; kolejne zgłoszenia w oknie są tylko zapisywane, nie wysyłane, i wysyłane razem po otwarciu następnego okna.

## Odrzucane adresy

`config/email-policy.php` blokuje zarezerwowane domeny i zarezerwowane TLD (`example.com`, `.test`, `.invalid` itp.). Zablokowane adresy otrzymują **ten sam komunikat**, bez rozróżniania powodów według domeny.

Dodawanie domen, z których nie chcesz otrzymywać e-maili:

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Rozwiązywanie problemów z niewysłanymi e-mailami

1. Sprawdź, czy `smtp.host` w `.env` / `installed.php` nie jest pusty.
1. Poszukaj `SMTP` lub `mail` w dzienniku błędów, sprawdź wynik połączenia i kod błędu.
1. Spróbuj raz osobno z wiersza poleceń za pomocą `swaks` (polecenie jest w [SMTP](integrate/smtp.nomen)).
1. Odbiorca trafia do spamu? Sprawdź SPF / DKIM / DMARC.

**Strona zawsze pokazuje „Wysłano"**, niezależnie od tego, czy faktycznie wysłano——to zapobiega wykrywaniu istnienia adresu e-mail na podstawie „czy wysłano pomyślnie". Więc można oceniać tylko na podstawie logów.

## Zmiana szablonów e-maili

Główne szablony znajdują się w `src/EmailTemplate.php` (struktura) oraz w treści e-maili kontrolerów. Teksty zmieniaj przez klucze `t()`, nie edytuj bezpośrednio stringów: e-maile też muszą podążać za językiem.

```php
$subject = t('Your password was changed');
```

## Pułapki

- **`from_email` nie zgadza się z kontem SMTP**: odrzucone przez odbiorcę.
- **Względne linki w e-mailu**: użytkownik otwiera `http://localhost/...`. Linki zawsze buduj jako adresy bezwzględne za pomocą `base_url`.
- **Duże załączniki**: nie wrzucaj dokumentów do e-maila, wysyłaj tylko linki.
- **Wrażliwe dane w e-mailach powiadomień**: e-maile mogą być przekazywane dalej; w treści powiadomienia pisz tylko „co się stało", nie szczegóły.

## Lista kontrolna

- [ ] SMTP skonfigurowany, na prawdziwy adres e-mail przyszła jedna wiadomość
- [ ] Prefiks tematu pokazuje nazwę witryny, nie wartość domyślną
- [ ] Linki w e-mailu są adresami bezwzględnymi i da się je otworzyć
- [ ] Ważne powiadomienia nie są wyłączane przełącznikiem użytkownika
- [ ] Zablokowane domeny dodane w razie potrzeby
- [ ] W dzienniku błędów nie ma błędu uwierzytelniania SMTP
