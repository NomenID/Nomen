<h1>Tareas programadas</h1>

Una línea de crontab en el servidor llama al núcleo cada minuto; qué se ejecuta realmente lo decide el intervalo que cada tarea declara para sí misma.

## Configuración

Añade una línea al crontab, sustituyendo la ruta por la raíz del sitio:

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

Panel BT: Tareas programadas → Script de Shell → una vez por minuto, comando `php /www/wwwroot/.../bin/nomen schedule run`. La versión de PHP elegida en el panel debe coincidir con la del sitio; cuando el comando `php` no está en el PATH, escribe la ruta completa (`/www/server/php/83/bin/php`).

Tras configurarlo, espera un minuto — en el panel de administración, «Ajustes → Tareas programadas», se ve la hora del latido; si no ha corrido, muestra cuándo fue el último latido.

## Qué ocurre sin configurarlo

El sitio sigue funcionando con normalidad. Sin cron, las tareas no se ejecutan a su hora: el sitemap de Pages vuelve a calcularse al recibir la solicitud, y las tareas registradas por los complementos requieren que el administrador pulse «Ejecutar ahora» en el panel de administración. Las funciones no desaparecen sin cron — solo se quedan obsoletas.

## De dónde salen las tareas

- Núcleo: `core.tick`, una vez por minuto, no hace nada por sí mismo — su `last_run_at` es la señal de salud del cron.
- Núcleo: `update.check` se llama cada hora, pero si comprueba realmente lo decide `config/autoupdate.php` (`interval` / `check_at`) en [Actualización automática](auto-update.nomen); con el interruptor del panel apagado, solo comprueba y no instala.
- Complementos: registran un hook `schedule.tasks`; ver [Referencia de hooks](../hooks/index.nomen).

Los id de las tareas contienen puntos (`pages.sitemap`); para el mismo id vale el que se registró primero, y las tareas del núcleo no pueden ser desplazadas por los complementos.

## Ver el estado / ejecutar manualmente

```bash
php bin/nomen schedule list
```

Enumera el intervalo de cada tarea, la última / próxima hora de ejecución, el número de fallos y la línea de crontab que hay que añadir. El panel de administración «Ajustes → Tareas programadas» muestra los mismos datos; «Ejecutar ahora» solo pone la tarea en cola para el siguiente latido — no se ejecuta dentro de la solicitud web.

## Comportamiento

- Antes de ejecutarse, toma una fila de bloqueo en `scheduled_tasks`, retenida durante 10 minutos como máximo; si dos procesos arrancan en el mismo minuto, solo se ejecuta uno.
- Un `schedule run` corre como máximo 45 segundos; las tareas restantes esperan al siguiente minuto (`NOMEN_SCHEDULE_BUDGET` es ajustable).
- Una tarea fallida solo registra `last_error` y el número de fallos — no se desactiva automáticamente ni hace que el sitio dé error.
- Las tareas perdidas no se recuperan: tras un día de inactividad, una tarea se ejecuta una vez y luego vuelve a cronometrarse según su propio intervalo.
- `daily_at` se calcula en la zona horaria de PHP (`date_default_timezone_get()`), no en UTC.

## La tabla

`scheduled_tasks`, creada por `php bin/nomen upgrade`. Las columnas de tiempo son marcas de tiempo Unix. Para pausar una tarea temporalmente, pon su `next_run_at` muy lejos en el futuro (por ejemplo, dentro de un año) — el latido solo rellena las filas que faltan, no cambia este valor; si se borra toda la fila, el siguiente latido la recrea, tratándola como «vencida ahora».

## Relación con la cola de correo

Los reintentos de los correos de notificación siguen pasando por el proceso residente `scripts/mail-drain.php` (ver la sección «Correo» de [la documentación de instalación](../install.nomen)), no por este programador.
