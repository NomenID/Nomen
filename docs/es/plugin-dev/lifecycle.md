<h1>Habilitar, deshabilitar, desinstalar, actualizar</h1>

Poner un directorio de plugin en `plugins/` solo significa «instalado». Cuándo se ejecuta la lógica de instalación y cuándo se limpia la configuración lo decide el siguiente grupo de cuatro comandos:

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` modifica el array `enabled` de `config/plugins.php`; antes de modificar, guarda una copia `config/plugins.php.bak`. Los comentarios y el resto de la configuración del archivo se conservan tal cual. También se puede habilitar editando ese archivo a mano, pero entonces se saltan las migraciones y las devoluciones de llamada del ciclo de vida.

## enable 做了什么

1. Comprueba `requires`: la versión de Nomen, las extensiones de PHP y las dependencias de `requires.plugins` deben estar ya habilitadas.
1. Ejecuta `plugins/<slug>/database/migrations/*.sql`.
1. En la primera habilitación llama a `lifecycle.install` del manifiesto y luego a `lifecycle.enable`.
1. Escribe el slug en `config/plugins.php`.
1. Registra la versión instalada y la hora en `config/plugins/state.json`.

Si falla cualquier paso, se aborta y `enabled` no se escribe. Si falla una migración, se imprime el error SQL tal cual; primero corrige el SQL y luego reintenta.

## disable 做了什么

Llama a `lifecycle.disable` y luego quita el slug de `enabled`. **Los datos y la configuración se conservan**; un `enable` posterior no vuelve a ejecutar `install` (el número de versión sigue en `state.json`).

## uninstall 做了什么

Primero debe ejecutarse `disable`; si no, se rechaza. Llama a `lifecycle.uninstall($purge)`. El comando **no elimina el directorio del plugin**; el directorio del código lo eliminas tú mismo (o se limpia en el flujo de despliegue/empaquetado):

- Por defecto solo se elimina el código del plugin; `config/plugins/<slug>.json` y `<slug>.settings.json` se conservan.
- Solo con `--purge` se eliminan estos dos archivos de configuración del sitio y se quitan los registros de `state.json`.
- **Las tablas de datos nunca se eliminan automáticamente.** Una ejecución accidental no debería llevarse años de datos; para limpiar las tablas, escribe tu propio SQL.

## upgrade 做了什么

Compara una a una la versión registrada en `state.json` con la `version` de `plugin.json`:

1. Solo se procesa si la versión es más alta; los downgrades y las versiones iguales se omiten.
1. Ejecuta las migraciones nuevas.
1. Llama a `lifecycle.upgrade($from, $to)`.
1. Actualiza `state.json` y dispara `plugin.upgraded`.

Sin slug se actualizan todos los plugins habilitados. La actualización automática del núcleo ejecuta las migraciones de plugins de paso, pero no llama a la devolución de llamada `lifecycle.upgrade`; si un plugin necesita mover datos entre sus propias versiones, tras la actualización ejecuta una vez `php bin/nomen plugins upgrade`.

## 状态文件

`config/plugins/state.json`:

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

Sigue al sitio, no está en el directorio del plugin; no se pierde aunque el plugin se sobrescriba o se reinstale. Eliminar este archivo equivale a «olvidar lo que estaba instalado»; el siguiente `enable` volverá a ejecutar `install`.

## 生命周期钩子

Acciones como habilitar/deshabilitar también son eventos hacia afuera; otros plugins pueden reaccionar:

| Hook | Momento | Parámetros |
| --- | --- | --- |
| `plugin.installed` | Tras la primera habilitación, después de la devolución de llamada `install` | `slug, manifest` |
| `plugin.enabled` | Al completarse la habilitación, con `enabled` ya escrito | `slug, manifest, firstTime` |
| `plugin.disabled` | Al completarse la deshabilitación | `slug, manifest` |
| `plugin.uninstalled` | Después de la desinstalación | `slug, purge` |
| `plugin.upgraded` | Al completarse la actualización de versión | `slug, from, to, manifest` |

Al escribir devoluciones de llamada ten en cuenta: estos hooks solo se disparan en la línea de comandos (o en operaciones en segundo plano que se añadan en el futuro); no asumas que hay un usuario con sesión iniciada.

## 回滚

- Habilitación rotó: ejecuta `php bin/nomen plugins disable <slug>` o restaura `plugins.php.bak` por encima.
- Migración rotó: el archivo de migración ya quedó registrado en la tabla `plugin_migrations`; cambiar el SQL no hará que se vuelva a ejecutar. Primero revierte la estructura de tablas manualmente, luego borra la fila correspondiente en `plugin_migrations` y vuelve a ejecutar `enable`.
- Actualización rotó: vuelve al directorio antiguo del plugin, restablece `installed_version` en `state.json` al número de versión anterior y ejecuta una vez `plugins upgrade` (si la versión antigua no tiene migración correspondiente, se omite directamente).
