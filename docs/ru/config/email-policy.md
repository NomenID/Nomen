# config/email-policy.php

> Эта страница генерируется скриптом `code-scripts/docgen.php`; после изменения кода просто сгенерируйте её заново — ручные правки будут перезаписаны.
>
> Источник: `config/email-policy.php`

Чёрный список доменов электронной почты. Регистрация и смена почты блокируются здесь; всем заблокированным запросам возвращается один и тот же текст, без различия причины по домену — разделять причины значит сказать собеседнику, что ему не хватает всего одного домена.

Всего 11 элементов.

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

## Прочее

| Ключ | Переменная окружения | Значение по умолчанию | Описание |
|---|---|---|---|
| `blocked_domains` | — | пустой массив | Add extra blocked domains here; the message stays the same. |
