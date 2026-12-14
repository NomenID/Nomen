# config/passwords.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw na een wijziging in de code — handmatige aanpassingen worden overschreven.
>
> Bron: `config/passwords.php`

Wachtwoord-hashing. Standaard wordt Argon2id automatisch gekozen op basis van de mogelijkheden van de host; wanneer PHP geen Argon2 heeft of `memory_limit` te klein is, wordt automatisch bcrypt gebruikt. De wijziging geldt alleen voor nieuwe hashes die daarna worden geschreven; bestaande hashes worden bij de volgende login van de gebruiker automatisch herschreven volgens `upgrade`.

Totaal 3 items.

## Configuratie-items

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | lege array | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
