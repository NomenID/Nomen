# config/passwords.php

> Diese Seite wird von `code-scripts/docgen.php` erzeugt; nach einer Code-Änderung einfach neu erzeugen — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/passwords.php`

Passwort-Hashing. Standardmäßig wird je nach Host-Fähigkeit automatisch Argon2id gewählt; fehlt Argon2 in PHP oder ist `memory_limit` zu klein, wird automatisch bcrypt verwendet. Änderungen wirken nur auf neue Hashes, die danach geschrieben werden; vorhandene Hashes werden beim nächsten Login des Benutzers gemäß `upgrade` automatisch neu geschrieben.

Insgesamt 3 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | leeres Array | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
