<h1>Escribir un plugin</h1>

Un plugin es un directorio `plugins/<slug>/` que contiene un `plugin.json`. Instalarlo no toca el código del núcleo: colócalo en `plugins/` y habilítalo con `php bin/nomen plugins enable <slug>` (lo que escribe el nombre del directorio en `enabled` de `config/plugins.php`).

Esta página parte del repositorio esqueleto y lo convierte en un plugin funcional paso a paso. Las páginas siguientes cubren el manifiesto, los hooks, las páginas, las páginas de administración, las plantillas, los slots del front-end, las migraciones, la API y el soporte multilingüe.

## 1. Obtener el esqueleto

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

O simplemente copia el directorio. El esqueleto ya trae una página especial, un hook y una hoja de estilos:

```
example/
├── plugin.json            清单
├── src/Plugin.php         boot + 钩子处理函数
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

Habilítalo:

```bash
php bin/nomen plugins enable example
```

Este paso ejecuta las migraciones propias del plugin, llama a las devoluciones de llamada `install` / `enable` del manifiesto y luego escribe `config/plugins.php`. También puedes editar directamente el array `enabled` de ese archivo — el mismo efecto, solo que se omiten las devoluciones de llamada.

Visita `/special/example` para ver la pequeña tabla que trae el esqueleto; la página de inicio de sesión gana una línea de aviso en la parte superior.

```bash
php bin/nomen plugins list
```

lista todos los plugins y sus tres estados: `habilitado` / `no habilitado` / `habilitado pero no se pudo cargar`. Una fila fallida suele tener una línea con el motivo encima, como `requiere Nomen >=1.5.0, actual 1.3.10`.

## 2. Qué ocurre cuando llega una solicitud

1. `public/index.php` llama a `Plugins::boot()`.
1. Lee `enabled` de `config/plugins.php`, ordena la secuencia según `requires.plugins` y luego lee cada `plugins/<slug>/plugin.json`.
1. Valida `requires` (la versión de Nomen, las extensiones de PHP, los plugins de los que depende). Lo que no se cumple hace que el plugin se omita, una línea va a `error_log` y no se muestra nada en la página.
1. Registra el prefijo PSR-4 de `autoload`, adjunta `hooks`, `provides`, `permissions`, `settings`, páginas, puntos de montaje, `assets` y `schedule`, y llama a `boot` al final.
1. Las rutas del núcleo se registran después de las rutas de los plugins, así que los plugins no pueden sobrescribir entradas como `/login` o `/oauth/*`.

`boot` se ejecuta una vez por proceso y sirve para registrar rutas, páginas de administración y comandos de CLI. **No** consultes la base de datos, envíes correos ni escribas registros en `boot` — se ejecuta en cada solicitud.

## 3. Primer cambio: renombrar el slug

El slug del esqueleto es `example`; renombrarlo al tuyo propio (por ejemplo, `bookmarks`) toca cuatro lugares:

| Lugar | Qué cambiar |
| --- | --- |
| El nombre del directorio | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, el prefijo de `autoload` y los nombres de clase en `boot` y en los hooks |
| `src/Plugin.php` | La línea `namespace Nomen\Plugin\Bookmarks;` |
| El registro de `Assets` | `Plugins::style('bookmarks', 'bookmarks.css')`, además del nombre del archivo de recursos |

El prefijo de espacio de nombres habitual es `Nomen\Plugin\<slug con la primera letra en mayúscula>`, con el directorio `src/`. Los nombres de clase y de archivo deben coincidir; de lo contrario, PSR-4 no puede encontrarlos.

## 4. Cambiar esta página

`renderStatus()` de `src/Plugin.php` devuelve una cadena HTML y el núcleo la coloca en el armazón de la página especial:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<plantilla>', $datos)` renderiza `templates/status.php` y devuelve el resultado como una cadena. Los datos se pasan como un array asociativo y se usan directamente como variables en la plantilla (se les aplica `extract()`).

Toda salida en las plantillas debe escaparse; es un requisito ineludible:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Cambiar el texto implica cambiar el diccionario

Las claves de `t()` son **frases originales en inglés**, no identificadores cortos. `t('Bookmarks')` se emite tal cual en un sitio en inglés; en un sitio en chino busca la traducción de `"Bookmarks"` en `i18n/zh-hans.json` y recurre a la frase en inglés cuando no hay ninguna.

Así que añadir un texto nuevo implica dos cosas: escribe `t('English sentence.')` en el código y luego agrega la frase a `i18n/en.json` (clave = valor) y a `i18n/zh-hans.json` (clave = traducción al chino). Los idiomas que falten solo recurren al inglés, sin error.

## 6. Depuración

- **Pantalla en blanco / 500**: revisa el registro de errores de PHP (`/www/wwwlogs/<dominio>.error.log`; localmente, observa la salida de `php -S`). Que un plugin no cargue no es necesariamente un error fatal; `plugins list` lo marca.
- **Los cambios no surten efecto**: con opcache activado y la verificación de marcas de tiempo desactivada, recarga PHP-FPM; los archivos PHP puros suelen funcionar tras guardar y refrescar.
- **La ruta devuelve 404**: `Plugins::route()` solo funciona dentro de `boot`; incluso con un punto de montaje declarado en `plugin.json`, debes registrar las rutas tú mismo.
- **Los hooks no se ejecutan**: primero confirma que el plugin está `habilitado` con `php bin/nomen plugins list`, y luego revisa que los nombres de clase y método en el `hooks` del manifiesto estén bien escritos.

## 7. Lo que no debes hacer

- **No hagas ALTER a las tablas del núcleo.** Las estructuras de las tablas del núcleo no son una API de plugins y cambian entre actualizaciones. Para guardar datos, usa tus propias tablas (consulta [Migraciones y comandos](migrations.nomen)).
- **No metas `vendor/` en el directorio del plugin.** Instala las dependencias en la raíz del proyecto; el plugin solo usa el autocargador.
- **No escribas secretos, tokens o contraseñas en `ActivityLog` ni en los cuerpos de las notificaciones.** El área de administración y las exportaciones CSV los sacarán ambos.
- **Los plugins ejecutan PHP con todos los permisos**, equivalente al código del sitio. Instala solo plugins de confianza.

## Qué sigue

| Lo que quiero ver | Ir a |
| --- | --- |
| Cada campo de `plugin.json` | [Campos del manifiesto](manifest.nomen) |
| Escribir descripciones, registrar sintaxis | [NomenCode](../nomencode.nomen) |
| Engancharme y cambiar el comportamiento | [Hooks](hooks.nomen) |
| Añadir páginas, rutas y puntos de entrada públicos | [Páginas y rutas](pages-and-routes.nomen) |
| Añadir páginas de administración | [Páginas de administración](admin-pages.nomen) |
| Colocar UI en páginas del front-end | [Slots del front-end](ui-slots.nomen) |
| Plantillas y recursos estáticos | [Plantillas y recursos](templates-and-assets.nomen) |
| Crear tablas, ejecutar migraciones, registrar comandos | [Migraciones y comandos](migrations.nomen) |
| Habilitar, deshabilitar, desinstalar, actualizar | [Ciclo de vida](lifecycle.nomen) |
| Añadir módulos a `/nomen-api` | [API del sitio](api.nomen) |
| Soporte multilingüe | [Soporte multilingüe](i18n.nomen) |
| Sondeo del estado móvil | [Estado móvil y confirmación en el teléfono](mobile-status.nomen) |
| Publicar | [Lanzamiento](release.nomen) |
