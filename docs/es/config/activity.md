# config/activity.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla después de cambiar el código: las ediciones manuales se sobrescriben.
>
> Fuente: `config/activity.php`

Seguimiento de la última actividad y la lista en línea: limitación de escritura, el interruptor de la tarjeta «Usuarios en línea» en el panel de administración y la ventana de determinación de en línea (segundos). La tabla `user_activity` solo almacena la última hora de actividad y la IP; no modifica la marca de tiempo del perfil del usuario.

3 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Segundos entre escrituras de última actividad para usuarios conectados. 0 = cada solicitud; el predeterminado es 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Mostrar la tarjeta «Usuarios en línea» en el panel de administración. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Segundos dentro de los cuales un latido cuenta como en línea; el predeterminado es 900 = 15 minutos. |
