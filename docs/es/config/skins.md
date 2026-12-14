# config/skins.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — los cambios manuales se sobrescriben.
>
> Fuente: `config/skins.php`

Temas (Skins): cuál usa el sitio por defecto y cuáles pueden elegir los usuarios. La elección propia del usuario se guarda en `users.skin`; los dispositivos sin sesión iniciada usan `default`.

2 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Valor por defecto | Descripción |
|---|---|---|---|
| `default` | `DEFAULT_SKIN` | nomen-2026 | Tema por defecto del sitio (la variable de entorno DEFAULT_SKIN tiene prioridad). |
| `enabled` | — | nomen-2027 | Temas activados. Elimina una entrada para desactivar ese tema; omite la clave para permitir todos. |
