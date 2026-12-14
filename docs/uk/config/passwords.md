# config/passwords.php

> Цю сторінку генерує `code-scripts/docgen.php`; після зміни коду просто згенеруйте її заново — ручні правки буде перезаписано.
>
> Джерело: `config/passwords.php`

Хешування паролів. За замовчуванням Argon2id вибирається автоматично залежно від можливостей хоста; якщо в PHP немає Argon2 або `memory_limit` не вміщує, автоматично використовується bcrypt. Зміна впливає лише на нові хеші, записані після неї; наявні хеші автоматично переписуються під час наступного входу користувача згідно з `upgrade`.

Усього 3 елементи.

## Параметри конфігурації

| Ключ | Змінна середовища | Значення за замовчуванням | Опис |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | порожній масив | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
