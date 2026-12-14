<h1>Publicar complementos</h1>

El número de versión, el README, la licencia y el proceso de publicación de un complemento son cosas independientes del núcleo. Una actualización del núcleo no debería obligar al complemento a actualizarse con él, y un complemento no debería suponer que siempre se publica en sincronía con el núcleo.

## Número de versión

`major.minor.patch`, escrito en `version` de `plugin.json`:

| Posición | Cuándo cambiar |
| --- | --- |
| `patch` | solo corregir errores, cambiar textos, cambiar licencia |
| `minor` | se añaden capacidades (nuevos hooks, nuevas páginas, nuevos comandos) |
| `major` | cambios incompatibles: claves de configuración eliminadas, estructura de tablas cambiada, se exige una versión superior del núcleo |

`requires.Nomen` se cambia también: si usas una interfaz que solo existe en un núcleo nuevo, sube el límite inferior. **Poner el límite inferior un poco más bajo no hace daño**; ponerlo demasiado alto deja fuera a sitios antiguos que aún funcionan.

## Antes de publicar

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

El punto 4 se olvida fácilmente: por muy bien escrito que esté `.mysql.sql`, la versión SQLite puede tener una diferencia de sintaxis; si no lo pruebas localmente, tendrás que esperar a que los usuarios lo reporten.

## Qué debe incluir el paquete

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

La primera sección de `LICENSE` escribe la declaración propia del autor, luego una línea en blanco y después el texto completo de la licencia; `license` en `plugin.json` escribe el identificador SPDX, y ambos deben coincidir. Las cabeceras de los archivos fuente siguen el mismo esquema (la costumbre de este repositorio son siete líneas: copyright, licencia, referencia a LICENSE, Source, Project).

## Lo que el README debe dejar claro

- Qué hace el complemento, dónde se instala (`enabled` en `config/plugins.php`)
- Qué direcciones abre: páginas especiales, puntos de montaje, páginas de administración, rutas
- Si crea tablas, qué migraciones ha ejecutado
- Qué comandos registra
- Qué extensiones de PHP necesita, requisitos de versión del núcleo
- Licencia

**No dejes que la próxima persona que mantenga el código adivine.** Este es el único punto del contrato de complementos que no se puede comprobar automáticamente, pero es el que más afecta al mantenimiento a largo plazo.

## Publicación

```bash
git tag v1.2.0
git push origin main --tags
```

En GitHub Release escribe qué cambió en esta versión (cambios que los usuarios puedan sentir, no títulos de commits) y adjunta el zip o el paquete de fuentes. Los complementos normalmente no necesitan un sitio de descargas aparte: `git clone` es el método de instalación.

## Distribución con el paquete del núcleo

Si el complemento se distribuirá con el paquete de publicación del núcleo (actualmente seis: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), hay que hacer tres cosas:

1. Añadir el slug a `$bundledPlugins` en `code-scripts/build-dist.php` del repositorio del núcleo;
1. La lista predeterminada de `enabled` en `config/plugins.php` decide si se activa por defecto tras la instalación — **ten cuidado**, activarlo por defecto significa que cada sitio nuevo suma una superficie de ataque y una carga de mantenimiento más; `search` es un ejemplo de incluido pero desactivado por defecto;
1. Añadir una fila a la tabla oficial de complementos en `docs/plugins/index.md`.

La máquina de empaquetado clona estos complementos en `plugins/` antes de empaquetar; si falta uno, el script sale directamente con un error.

## No distribuir con el paquete

El complemento puede publicarse solo en su propio repositorio; los usuarios lo clonan en `plugins/<slug>` y lo activan. Así el paquete del núcleo no crece por culpa del complemento. El oficial `quick-central-login` es de este tipo.

## No pierdas los datos del usuario al actualizar

- Las migraciones solo añaden hacia adelante; los archivos ya publicados no se cambian.
- Renombrar claves de configuración debe leer también la clave antigua (`Plugins::config()` fusiona el archivo sobre los valores predeterminados, la clave antigua sigue leyéndose), y se elimina en la siguiente versión principal.
- Desinstalar un complemento **no es** borrar tablas. Que los datos sigan en la base de datos después de que el usuario borre el directorio es bueno; si de verdad quieres limpiar, ofrece un comando `example:uninstall` y deja que el usuario decida.
