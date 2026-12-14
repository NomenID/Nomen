# config/recovery.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/recovery.php`

Łącznie 3 elementy.

## Elementy konfiguracji

| Klucz | Zmienna środowiskowa | Domyślna | Opis |
|---|---|---|---|
| `require_reset` | — | true | Wymaga zmiany hasła lub nowo dodanego i zweryfikowanego adresu e-mail po odzyskaniu konta. false wyłącza ten wymóg. |
| `extra_methods` | — | off | Wymóg dodatkowych metod logowania; patrz wyżej. |
| `min_methods` | — | 3 | Minimalna liczba metod logowania w trybie require (hasło / e-mail / kody odzyskiwania / aplikacja uwierzytelniająca). |
