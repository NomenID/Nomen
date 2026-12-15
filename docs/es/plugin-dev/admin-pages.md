<h1>Páginas de administración</h1>

La interfaz de administración es una aplicación Vue de una sola página; las páginas de los plugins siguen siendo **HTML devuelto por el servidor**: el frontend obtiene `{title, description, tabs, body}` desde `/api/admin/plugin/<slug>` e inserta `body` en el panel. Así que un plugin no necesita saber Vue; solo tiene que generar HTML.

## Registro

Escríbelo en el manifiesto:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

O escribe código en `boot` (equivalente):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Campo | Descripción |
| --- | --- |
| `title` | Nombre de la página, escrito como frase original en inglés; pasa por `t()` al renderizar |
| `description` | La línea de descripción bajo el nombre de la página; también pasa por `t()` |
| `handler` | Devuelve una cadena HTML |
| `menu` | Cadena = texto del menú; `false` = no aparece en el menú, solo se accede directamente en `/admin/<slug>` |
| `ability` | Opcional. Capacidad necesaria para ver la página y llamar a sus API de datos (p. ej. `bookmarks.manage`); si se omite, solo se exige `admin.access`. Los menús, `/api/admin/plugin/<slug>` y los controladores se controlan según ella |
| `group` | Nombre del grupo de la barra lateral; si no se indica, se muestra junto con las páginas del núcleo |
| `order` | Cuanto más pequeño, más arriba; las páginas del núcleo usan 10–30 |

El slug solo admite `a-z`, `0-9` y guion; si se escribe mal, queda una línea en el registro y la página no se registra. Los endpoints POST de envío de formularios, al registrar su propia ruta, también deben llevar el mismo middleware de capacidad; no basta con cerrar solo la API de la página.

## Pestañas

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

Cuando hay `tabs`, `handler` ya no se usa. El frontend cambia de pestaña cambiando `?tab=<id>` y volviendo a pedir el JSON, así que el handler de cada pestaña debe poder renderizar de forma independiente.

## Formularios

Añade `data-admin-ajax` al formulario; el envío lo gestiona la interfaz: hace un POST a la `action` del formulario y, al tener éxito, el panel se actualiza automáticamente.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Para mostrar primero un cuadro de confirmación: `data-admin-confirm="Delete this bookmark?"` (el texto se escapa, así que escribe el texto directamente).
- Para volver a una página de administración tras procesar: incluye `<input type="hidden" name="_return" value="admin">` en el formulario; hazlo tú en el controlador.
- **CSRF es obligatorio**: `Csrf::field()` genera un campo oculto; en la función de procesamiento, `Csrf::verify()`.
- Los enlaces a `/admin/...` los gestiona la SPA; a los enlaces externos añádeles `target="_blank"`.

## Estilos

La administración trae un conjunto de clases; úsalas directamente, no copies otro:

| Clase | Uso |
| --- | --- |
| `a-card` | Contenedor de tarjeta blanca |
| `a-table` | Tabla |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Botones |
| `a-input` / `a-select` / `a-textarea` | Controles de formulario |
| `a-field` | Envoltorio de etiqueta + control |
| `a-tabs` | Barra de pestañas |
| `a-empty` | Estado vacío |

¿Necesitas CSS / JS adicional?

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Ambos se generan solo en el diseño de administración. Las rutas son relativas a la raíz del sitio, no al directorio del plugin.

## Modificar páginas del núcleo en la administración

Cada lista de la administración expone un `filter`; los plugins pueden añadir datos (sin quitar la semántica de los campos del núcleo):

| Gancho | Recibe | Añade |
| --- | --- | --- |
| `admin.menu.items` | Elementos del menú lateral | Elementos de menú personalizados (los que no entran en el registro `pages`) |
| `admin.dashboard.stats` | Cifras de la página de resumen | Restar cuentas especiales según los criterios del sitio |
| `admin.dashboard.cards` | Tarjetas de estadísticas del resumen | Tarjetas de contador propias del plugin |
| `admin.dashboard.online` | Usuarios en línea | Filtrar la lista de en línea |
| `admin.dashboard.recent_logs` | Actividad reciente | Filtrar los registros recientes |
| `admin.dashboard.site` | Bloque de información del sitio en el resumen | Complementos como estado de funcionamiento, versión |
| `admin.dashboard.news` | Tarjeta de noticias del resumen | Avisos / novedades propias del plugin |
| `admin.dashboard.data` | Todo el paquete del resumen | Último recurso: cambiar campos o paginación |
| `admin.site_health.tests` | Lista de pruebas de salud del sitio | Comprobaciones de salud propias del plugin |
| `admin.users.query` | Consulta de la lista de usuarios | Añadir `where` / `from` / `order` |
| `admin.users.filters` | Opciones de filtro de la lista de usuarios | Añadir opciones de filtro |
| `admin.users.sorts` | Opciones de ordenación de la lista de usuarios | Añadir formas de ordenar |
| `admin.users.rows` | Filas de la lista de usuarios | Añadir una columna de datos por usuario |
| `admin.users.data` | Todo el paquete de la lista de usuarios | Último recurso: cambiar campos o paginación |
| `admin.user.detail` | Payload del detalle del usuario | Añadir un bloque a la página de detalle |
| `admin.apps.list` / `admin.apps.detail` | Lista / detalle de aplicaciones | Igual que arriba |
| `admin.logs.rows` | Filas del registro de actividad | Igual que arriba |
| `admin.settings.data` | Datos de la página de ajustes | Añadir una sección a la página de ajustes |
| `admin.settings.saved` | Valores de ajustes guardados | Guardarlos o limpiar la caché según corresponda |
| `admin.plugin.page.body` | HTML de la página del plugin en la administración | Añadir cosas a páginas de otros plugins (poco usado) |

### Consulta de la lista de usuarios

`admin.users.query` recibe `select`, `from`, `where`, `params`, `order`, `limit`, `offset` y `search` / `filter` / `sort` / `page`, y devuelve la misma estructura. `where` es un array de fragmentos SQL y `params` son marcadores de posición con nombre; `from` y `order` se insertan tal cual en el SQL, el plugin se encarga de que sean seguros. Para filtrar por una tabla relacionada usa `EXISTS`, no hagas JOIN uno-a-muchos, si no el total de la paginación se duplicará. Añade las opciones de filtro en `admin.users.filters` y en la consulta agrega el `where` correspondiente según `filter`.

### Formato de las pruebas de salud del sitio

Cada elemento añadido a `admin.site_health.tests`:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` los traduce el propio plugin; el núcleo solo los clasifica y muestra.

Los elementos de noticias de la página de resumen (`admin.dashboard.news`) usan `{id, title, date, url, priority, summary}`; `priority` usa `security` / `critical` / `normal` / `feature`, que solo afecta al color de la insignia.

Al añadir campos a `admin.users.rows`, ten cuidado: **no pongas valores sensibles**; las listas de la administración se exportan a CSV.

## Un ejemplo completo

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

`save` no es una página `/admin/...`, sino una ruta POST normal, registrada en `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

El destino POST de un formulario de administración puede ser cualquier dirección; `data-admin-ajax` solo exige que se devuelva JSON.
