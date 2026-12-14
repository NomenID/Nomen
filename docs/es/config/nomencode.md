# config/nomencode.php

> Esta página la genera `code-scripts/docgen.php`; basta con regenerarla tras cambiar el código; los cambios manuales se sobrescriben.
>
> Fuente: `config/nomencode.php`

Configuración del analizador NomenCode: si se usa PHP o un demonio residente / el ejecutable C instalado localmente, si se deben expandir las plantillas de archivos, el interruptor de la lista blanca de HTML y el valor predeterminado que se usa cuando `@redirect` no especifica un código de estado.

9 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `engine` | — | php | Analizador: `php` usa la implementación incluida en el núcleo (predeterminado), `c` usa el demonio residente o el ejecutable de NomenCode indicado por `binary`, y `auto` usa C si existe alguna de las dos. |
| `socket` | — | '' | Ruta del socket Unix de `nomencode daemon --socket`, por ejemplo `/run/nomencode/render.sock`. Si está definida, se usa primero el proceso residente; un solo renderizado cuesta solo un viaje de ida y vuelta local; si no se puede conectar, se recurre automáticamente a `binary` y PHP. |
| `endpoint` | — | '' | `host:port` del demonio, para Windows u otra máquina; `socket` tiene prioridad. |
| `binary` | — | '' | Ruta absoluta del analizador C; se usa para iniciar un subproceso cuando no hay demonio. Dejarlo vacío equivale a no usar C. En hosts BaoTa, este directorio debe añadirse a `open_basedir`. |
| `templates` | — | true | Si se expande `{{Name\|arg}}` mediante el hook `nomencode.template`. El núcleo no lee archivos por sí mismo; las plantillas las proporciona Pages. |
| `template_depth` | — | 16 | Nivel máximo de anidamiento de plantillas; si se supera, se conserva el texto original y se escribe un registro. |
| `html` | — | true | Si se permite HTML sin procesar y bloques `::html`. Si se desactiva, ambas formas se muestran como código y todo el contenido se escapa. |
| `timeout` | — | 1 | Cuántos segundos espera como máximo un único renderizado C (demonio o subproceso); si se supera, esa vez se recurre a PHP. |
| `redirect_status` | — | 301 | Código de estado que se usa cuando `@redirect` no especifica `code=` / `status=` / `permanent` / `temporary`; solo puede ser 301 o 302. Pages usa 301 de forma predeterminada; escribe 302 para coincidir con la versión C de línea de comandos. |
