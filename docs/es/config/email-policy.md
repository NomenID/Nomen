# config/email-policy.php

> Esta página la genera `code-scripts/docgen.php`; tras cambiar el código, vuelve a generarla: los cambios manuales se sobrescriben.
>
> Fuente: `config/email-policy.php`

Lista negra de dominios de correo. El registro y el cambio de correo se bloquean aquí; las solicitudes bloqueadas reciben todas el mismo texto, sin distinguir la razón por dominio — distinguirlas equivaldría a decirle al otro que solo le falta un dominio.

11 elementos en total.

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

## Otros

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `blocked_domains` | — | array vacío | Add extra blocked domains here; the message stays the same. |
