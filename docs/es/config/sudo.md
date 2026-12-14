# config/sudo.php

> Esta página la genera `code-scripts/docgen.php`; tras cambiar el código, vuelve a generarla: los cambios manuales se sobrescriben.
>
> Fuente: `config/sudo.php`

Modo sudo: validez de la sesión en inactividad, límite de intentos de verificación y cuántas veces se muestra el aviso clásico. La terminal web re-verifica mediante un enlace de verificación (TOTP o contraseña); la CLI sigue aceptando la contraseña.

4 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `ttl` | — | 900 | Tras cuánto tiempo de inactividad caduca la sesión sudo (segundos), predeterminado 900 = 15 minutos. Cada comando sudo empuja la ventana hacia adelante; la interfaz no muestra una cuenta atrás. |
| `max_attempts` | — | 5 | Intentos fallidos de contraseña / código permitidos dentro de `window` segundos, predeterminado 5. |
| `window` | — | 600 | Ventana de límite (segundos), predeterminado 600. |
| `lecture` | — | until_success | Cuántas veces se muestra el aviso clásico de sudo: `until_success` lo muestra cada vez antes de la primera verificación con éxito (predeterminado), `once` solo la primera vez que cada cuenta ejecuta sudo, `always` cada vez, `off` nunca. |
