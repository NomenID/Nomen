# config/recovery.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — las ediciones manuales se sobrescriben.
>
> Fuente: `config/recovery.php`

3 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Predeterminado | Descripción |
|---|---|---|---|
| `require_reset` | — | true | Exige un cambio de contraseña o un correo recién añadido y verificado después de la recuperación. false lo desactiva. |
| `extra_methods` | — | off | Requisito de métodos de inicio de sesión adicionales; ver arriba. |
| `min_methods` | — | 3 | Número mínimo de métodos de inicio de sesión bajo require (contraseña / correo / códigos de recuperación / autenticador). |
