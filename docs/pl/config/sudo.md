# config/sudo.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu po prostu wygeneruj ją ponownie — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/sudo.php`

Tryb sudo: czas ważności sesji przy bezczynności, limit prób weryfikacji oraz ile razy pokazywany jest klasyczny komunikat. Terminal web ponownie weryfikuje przez link weryfikacyjny (TOTP lub hasło); CLI nadal przyjmuje hasło.

Łącznie 4 pozycje.

## Pozycje konfiguracji

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `ttl` | — | 900 | Po ilu sekundach bezczynności wygasa sesja sudo, domyślnie 900 = 15 minut. Każde polecenie sudo przesuwa okno do przodu; interfejs nie pokazuje odliczania. |
| `max_attempts` | — | 5 | Dozwolona liczba nieudanych prób hasła / kodu w ciągu `window` sekund, domyślnie 5. |
| `window` | — | 600 | Okno limitu (sekundy), domyślnie 600. |
| `lecture` | — | until_success | Ile razy pokazywany jest klasyczny komunikat sudo: `until_success` pokazuje go za każdym razem przed pierwszą udaną weryfikacją (domyślnie), `once` tylko przy pierwszym uruchomieniu sudo przez każde konto, `always` za każdym razem, `off` wcale. |
