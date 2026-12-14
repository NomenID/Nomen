# config/email-policy.php

> Цю сторінку генерує `code-scripts/docgen.php`; після зміни коду просто згенеруйте її заново — ручні правки буде перезаписано.
>
> Джерело: `config/email-policy.php`

Чорний список доменів електронної пошти. Реєстрація та зміна пошти блокуються тут; усі заблоковані запити отримують один і той самий текст, без розрізнення причини за доменом — розрізняти причини означає сказати співрозмовнику, що йому бракує лише одного домена.

Усього 11 елементів.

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

## Інше

| Ключ | Змінна середовища | Значення за замовчуванням | Опис |
|---|---|---|---|
| `blocked_domains` | — | порожній масив | Add extra blocked domains here; the message stays the same. |
