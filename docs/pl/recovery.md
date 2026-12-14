<h1>Odzyskiwanie konta</h1>

Ostatnia droga, gdy hasło, adres e-mail i weryfikacja dwuskładnikowa zostały utracone. **To proces ręcznej weryfikacji, a nie automatyczny reset**——to celowy projekt, bo automatyczny reset oznacza otwarte drzwi dla socjotechnik.

## Przebieg

```
Użytkownik składa odwołanie  →  Zgłoszenie pending  →  Administrator weryfikuje
                                 ├─ Odrzuć → rejected (użytkownik widzi tylko jednolitą odpowiedź, powód nie jest ujawniany)
                                 └─ Zatwierdź → approved, wysyłka jednorazowego linku odzyskiwania (7 dni)
                                             ↓
                                       Użytkownik klika link → wymuszona naprawa zabezpieczeń
                                             ↓
                                      completed (nowe hasło + nowa weryfikacja dwuskładnikowa)
```

## Strona użytkownika

Wejście: `/recovery`.

1. Wypełnij dane konta (nazwa użytkownika, możliwy adres e-mail, data urodzenia/płeć podane przy rejestracji itd.).
1. Zostaw dane kontaktowe.
1. Prześlij materiały dowodowe (opcjonalnie, maks. 5 plików, 1 MB każdy).
1. Wyślij.

Po wysłaniu trafiasz na `/recovery/sent`; **niezależnie od tego, czy zgłoszenie faktycznie istnieje, wyświetlany jest ten sam komunikat**——aby nie można było użyć tego do wykrywania kont.

Powiązane interfejsy:

| Ścieżka | Działanie |
| --- | --- |
| `POST /recovery` | Złożenie odwołania |
| `POST /recovery/upload` | Przesłanie materiałów dowodowych (przechowywane tymczasowo) |
| `GET /recovery/ticket` | Sprawdzenie statusu własnego zgłoszenia |
| `GET /recovery/secure` | Strona naprawy zabezpieczeń dostępna przez jednorazowy link |
| `POST /recovery/secure/finish` | Wysłanie nowego hasła / nowej weryfikacji dwuskładnikowej, zakończenie trybu odzyskiwania |

## Strona administratora

Strona "Odzyskiwanie" w panelu administracyjnym listuje zgłoszenia; można zobaczyć:

- Dane wypełnione przez użytkownika oraz **wynik porównania z bazą danych** (czy data urodzenia/płeć się zgadzają, `birth_date_match` / `gender_match`).
- Przesłane materiały dowodowe.
- Jakie czynniki są jeszcze dostępne dla tego konta (czy jest hasło, zweryfikowany e-mail, TOTP) — podstawa oceny wiarygodności.

Akcje weryfikacji wykonuje się przez `POST /admin/recovery/{unid}/{approve,reject}` itp.; zgłoszenia są identyfikowane po UNID, nie ujawnia się auto-inkrementowanego id.

Po zatwierdzeniu system wysyła e-mail z jednorazowym linkiem; link zawiera hash tokenu, który **traci ważność po jednorazowym użyciu**.

## Tryb odzyskiwania

Gdy użytkownik otworzy link, konto przechodzi w "tryb odzyskiwania":

- Wszystkie **strony GET** poza stronami potrzebnymi do naprawy są przekierowywane kodem 302 na `/recovery/secure`.
- POST / AJAX nie jest blokowany (sama akcja naprawy to POST).
- Lista dozwolonych: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`.

Aby sprawdzić ten status w wtyczce:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // To konto jest w trakcie wymuszonej naprawy. Czy własne API wtyczki ma odmówić?
}
```

Po zakończeniu naprawy status zmienia się na `completed` i tryb odzyskiwania zostaje zdjęty.

## Dane

`account_recovery_requests`:

| Pole | Opis |
| --- | --- |
| `unid` | Zewnętrzny numer, używany w adresach URL panelu |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | Wynik porównania tego, co podał użytkownik, z bazą danych |
| `recovery_token_hash` | Hash tokenu jednorazowego linku |
| `recovery_token_expires_at` | 7 dni |
| `recovery_token_used_at` | Czas wykorzystania tokenu |
| `admin_note` / `reviewed_by` / `reviewed_at` | Rekord weryfikacji |

Pliki materiałów dowodowych trafiają do `public/assets/recovery/`; **do których dostęp mają tylko administratorzy**, nie umieszczaj ich w katalogu publicznym.

## Limit częstotliwości

| Pozycja | Domyślnie |
| --- | --- |
| Składanie odwołań na IP | 5 razy / godz. |
| Przesyłanie na IP | 40 razy / godz. |
| Czyszczenie tymczasowych obrazów | Usunięcie, gdy nie złożono wniosku przez 2 godziny |
| Link jednorazowy | 7 dni |

Wszystko znajduje się w kluczach `recovery_*` w `config/app.php`.

## Pułapki

- **Katalog materiałów dowodowych musi być zapisywalny, ale niewykonywalny**: `public/assets/recovery/` nie przyjmuje `.php`.
- **Nie umieszczaj szczegółów zgłoszenia w e-mailu**: e-mail może być przekazany dalej. Wyślij tylko link.
- **Link jednorazowy prefetchowany przez klienty poczty**: niektóre firmowe skrzynki prefetchują linki, przez co token zostaje zużyty. Złagodzenie: link prowadzi najpierw na stronę potwierdzenia, a token jest faktycznie zużywany dopiero po kliknięciu przycisku.
- **Weryfikacja przez administratorów wymaga dwóch osób**: weryfikacja przez jedną osobę niesie wysokie ryzyko socjotechniczne; na małej stronie trudno inaczej, ale trzeba znać ten kompromis.
- **Stare sesje nie są czyszczone po zakończeniu odzyskiwania**: użytkownik może być nadal zalogowany w innej przeglądarce; po zakończeniu procesu odzyskiwania wyczyść pozostałe sesje.

## Lista kontrolna

- [ ] Strona odwołania da się wysłać, materiały dowodowe da się przesłać
- [ ] Zgłoszenie widać w panelu, wyniki porównania wyświetlają się poprawnie
- [ ] Po zatwierdzeniu e-mail dociera, link działa tylko raz
- [ ] W trybie odzyskiwania zwykłe strony faktycznie są blokowane
- [ ] Po naprawie tryb odzyskiwania zostaje zdjęty
- [ ] Katalog materiałów dowodowych nie jest publiczny
