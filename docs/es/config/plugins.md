# config/plugins.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — las ediciones manuales se sobrescriben.
>
> Fuente: `config/plugins.php`

La lista de complementos habilitados. Editarla es cómo se habilitan o deshabilitan los complementos; el código del complemento vive en `plugins/<slug>` (durante el desarrollo local puede ser un directorio externo al que apunta `paths.local.php`).

1 elemento en total.

## Elementos de configuración

| Clave | Variable de entorno | Predeterminado | Descripción |
|---|---|---|---|
| `enabled` | — | qr-login | Nombres de directorios dentro de plugins/. Instalar un complemento solo cambia esta lista. |
