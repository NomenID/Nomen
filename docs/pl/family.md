<h1>Rodzina i opieka</h1>

Przeznaczone dla kont nieletnich: jedna grupa rodzinna, kilku opiekunów i konta pod opieką. **Domyślnie wyłączone**; aby z tego korzystać, włącz `guardians` w `app.features` w pliku `config/installed.php` (lub `FEATURE_GUARDIANS=1`).

## Co się pojawia po włączeniu

| Możliwość | Opis |
| --- | --- |
| Sprawdzanie wieku zgody | przy rejestracji ustala się według kraju, czy konto należy do nieletniego (`config/consent-age.php`) |
| Zgoda rodzica | konto nieletniego ma albo zweryfikowany e-mail, albo potwierdzenie rodzica (`consent_at`) |
| E-mail rodzica | adres rodzica może odbierać e-maile potwierdzające dla dziecka |
| Strona rodziny | `/family`: zarządzanie członkami, zaproszeniami i rozwiązywaniem relacji |

Tabela wieku jest ustalana per kraj; kraje nieuwzględnione używają `default` (16). Wartości to decyzja produktowa; podstawa prawna jest zapisana w `config/consent-age-sources.php`.

## Dane

```
family_groups    grupy rodzinne (mają unid)
family_members   członkowie: kto jest czyim opiekunem, status zaproszenia, czy relacja została rozwiązana
```

Konto nieletniego należy do jednej grupy rodzinnej; opiekun może być w kilku grupach. **Rozwiązanie relacji nie jest usuwaniem wiersza** — oznacza się czas, zostaje ślad do audytu.

## Strony i punkty końcowe

| Ścieżka | Działanie |
| --- | --- |
| `/family` | strona rodziny: lista członków, oczekujące zaproszenia |
| `POST /family/invite-parent` | zaproszenie rodzica |
| `POST /family/accept` | przyjęcie zaproszenia |
| `POST /family/guardian/add` | dodanie opiekuna |
| `POST /family/child/create` | utworzenie konta dziecka |
| `POST /family/child/profile` | rodzic zmienia płeć / datę urodzenia dziecka |
| `POST /family/claim`, `/claim/send` | przejęcie (powiązanie konta dziecka z bieżącą rodziną) |
| `POST /family/leave` | opuszczenie grupy rodzinnej |
| `POST /family/release` | rozwiązanie stosunku opieki |
| `POST /family/child/reset`, `/reset/send` | zresetowanie hasła dziecka |
| `GET /family/child/status` | status konta dziecka |

## Związek z bramką weryfikacji

Po zalogowaniu „bramka weryfikacji e-mail” przepuszcza dwa przypadki:

1. `users.email_verified = 1` (własny e-mail konta jest zweryfikowany);
1. `FamilyHelper::guardianConfirmed($userId)` jest prawdziwe (rodzic potwierdził).

Konto dziecka może więc w ogóle nie mieć e-maila i dzięki ścieżce rodzica trafia do normalnego użytkowania. **Oznacza to też, że konta potwierdzone przez rodzica pomijają weryfikację e-mail** — to zamierzone, inaczej nieletnie dzieci nie mogłyby korzystać z usługi.

## Sprawdzanie opieki we wtyczkach

Nie pisz własnego SQL:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper` ma też `childMembership()`, `guardianConfirmed()` i `createUnclaimedGroup()`.

## Pułapki

- **Przełącznik funkcji decyduje tylko, czy jest włączona, nie zmienia wyniku oceny**: po włączeniu wiek zgody nadal liczy się według `consent-age.php`; włączenie funkcji niczego nie rozluźnia.
- **Konto dziecka bez e-maila to stan normalny**: nie zakładaj we wtyczkach, że każde konto ma e-mail.
- **E-mail rodzica a konto rodzica to nie to samo**: rodzic może nie mieć konta, tylko adres do odbierania wiadomości.
- **Rozwiązanie opieki działa natychmiast**: po rozwiązaniu konto dziecka wraca do stanu „musi samodzielnie zweryfikować e-mail” i może zostać przekierowane na stronę aktywacji.
- **Tabelę wieku zgody trzeba utrzymywać**: podążaj za zmianami przepisów, a po zmianie zrestartuj (PHP ponownie czyta pliki konfiguracyjne).

## Lista kontrolna

- [ ] `features.guardians` jest włączone
- [ ] `consent-age.php` ma wiek dla krajów docelowych
- [ ] Rodzice mogą otrzymywać e-maile z zaproszeniem (SMTP działa)
- [ ] Konto dziecka może zostać potwierdzone przez rodzica, a potem normalnie używane
- [ ] Zachowanie po rozwiązaniu opieki jest zgodne z oczekiwaniami
