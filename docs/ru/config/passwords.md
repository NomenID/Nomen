# config/passwords.php

> Эта страница генерируется скриптом `code-scripts/docgen.php`; после изменения кода просто сгенерируйте её заново — ручные правки будут перезаписаны.
>
> Источник: `config/passwords.php`

Хеширование паролей. По умолчанию Argon2id выбирается автоматически в зависимости от возможностей хоста; если в PHP нет Argon2 или `memory_limit` не вмещает, автоматически используется bcrypt. Изменение влияет только на новые хеши, записанные после него; существующие хеши автоматически переписываются при следующем входе пользователя согласно `upgrade`.

Всего 3 элемента.

## Параметры конфигурации

| Ключ | Переменная окружения | Значение по умолчанию | Описание |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | пустой массив | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
