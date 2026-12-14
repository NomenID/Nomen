<h1>Salud del sitio</h1>

La página «Salud del sitio» del panel de administración (`/admin/site-health`) reúne en una sola lista de comprobación: PHP, extensiones, base de datos, migraciones, permisos de directorios, tareas programadas, correo, dirección del sitio, caché, actualizaciones automáticas, soporte de Nomen, Opcache, disco, hash de contraseñas y dependencias de plugins. El elemento Versión de PHP comprueba además PHP2Shell (CVE-2026-109618 / CVE-2026-109619); si está afectado, muestra un aviso para actualizar o cerrar el sitio, junto con enlaces de referencia. «Hash de contraseñas» calcula realmente un hash y lo verifica, y de paso cuenta cuántas cuentas siguen usando el algoritmo antiguo; si el servidor no dispone de Argon2 o degrada automáticamente a bcrypt por falta de memoria, muestra una nota. Cada resultado se clasifica en uno de tres niveles:

| Estado | Significado |
| --- | --- |
| `critical` | Ya afecta al uso; tratar primero |
| `recommended` | No impide el funcionamiento, pero conviene cambiarlo |
| `good` | Normal |

Puedes pulsar «Volver a comprobar» en cualquier momento; la página de resumen también muestra una tarjeta de resumen. Cada comprobación está plegada por defecto; al desplegarla se ve la descripción completa, los enlaces de referencia y «Ignorar este elemento».

## Ignorar comprobaciones

Las comprobaciones ignoradas no cuentan para el estado general ni aparecen en la lista agrupada; solo quedan en «Comprobaciones ignoradas» al final de la página y pueden restaurarse en cualquier momento. Las reglas de ignorado se guardan en `health.ignored` de `site_settings` (una matriz JSON). Cuando se desactiva un plugin, sus comprobaciones ya no pueden ejecutarse, pero siguen en la lista de ignoradas para poder restaurarlas fácilmente.

Ignorar solo detiene el aviso; no cambia nada. En comprobaciones como la versión de PHP o las migraciones de la base de datos, el problema sigue existiendo después de ignorarlo.

## Añadir comprobaciones desde plugins

Se añaden mediante el filtro `admin.site_health.tests`, con este formato:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` solo puede empezar por una letra minúscula y contener `a-z0-9._-`, con un máximo de 64; si `status` no es uno de los tres niveles, se trata como `good`. `label` / `description` son directamente el texto final; el propio plugin los traduce. `links` se muestran en el elemento desplegado.

## Tarjetas de la página de resumen

Las tarjetas «Salud del sitio», «Redis», «Plugins», «Noticias» y «Actividad» de la página de resumen pueden moverse arriba y abajo; el orden se guarda por administrador, en `users.dashboard_order`; las estadísticas numéricas de arriba permanecen fijas. Los plugins pueden añadir entradas a la tarjeta de noticias:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
