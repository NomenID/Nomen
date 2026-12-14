# config/passwords.php

> Esta página la genera `code-scripts/docgen.php`; tras cambiar el código, vuelve a generarla: los cambios manuales se sobrescriben.
>
> Fuente: `config/passwords.php`

Hashing de contraseñas. Por defecto se elige automáticamente Argon2id según la capacidad del servidor; cuando PHP no tiene Argon2 o `memory_limit` no alcanza, se usa bcrypt automáticamente. El cambio solo afecta a los hashes nuevos que se escriban a partir de entonces; los hashes existentes se reescriben automáticamente en el próximo inicio de sesión del usuario según `upgrade`.

3 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | array vacío | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
