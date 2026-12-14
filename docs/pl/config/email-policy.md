# config/email-policy.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu po prostu wygeneruj ją ponownie — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/email-policy.php`

Czarna lista domen e-mail. Rejestracja i zmiana e-maila są blokowane tutaj; wszystkie zablokowane żądania otrzymują ten sam tekst, bez rozróżniania powodu według domeny — rozróżnianie oznaczałoby powiedzenie drugiej stronie, że brakuje jej tylko jednej domeny.

Łącznie 11 pozycji.

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## Inne

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `blocked_domains` | — | pusta tablica | Add extra blocked domains here; the message stays the same. |
