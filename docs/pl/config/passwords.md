# config/passwords.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu po prostu wygeneruj ją ponownie — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/passwords.php`

Haszowanie haseł. Domyślnie Argon2id jest wybierany automatycznie zależnie od możliwości hosta; gdy PHP nie ma Argon2 lub `memory_limit` nie wystarcza, automatycznie używany jest bcrypt. Zmiana wpływa tylko na nowe hasze zapisywane od tego momentu; istniejące hasze są automatycznie przepisywane przy następnym logowaniu użytkownika zgodnie z `upgrade`.

Łącznie 3 pozycje.

## Pozycje konfiguracji

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | pusta tablica | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
