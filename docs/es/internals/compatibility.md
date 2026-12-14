<h1>Compatibilidad y actualización</h1>

## Dónde está el número de versión

Solo en un lugar: la clave `version` en `config/app.php`. `build-dist.php` toma de ahí el nombre del paquete, `/special/version` lo muestra y `/api/version` lo informa.

`/api/version` **informa solo de la versión que realmente corre en este sitio** (el sufijo `+qb` de quickbuild también se devuelve tal cual); ya no se divide en dos niveles: «última versión oficial / versión del sitio».

Para saber si hay una versión nueva, mira la fuente de lanzamientos: el sitio oficial ofrece `/official-api/releases/latest` a través del plugin `official` (que lee `data/releases.json`); los sitios normales no tienen este endpoint por defecto, solo si apuntas `feed` a la dirección oficial en `config/autoupdate.php`. La fuente de lanzamientos incluye la dirección de descarga, SHA-256, la prioridad y la versión mínima soportada.

## Procedimiento de actualización

Lo más seguro es dejar que el propio programa instale — conoce los archivos privados del sitio, hace su propia copia de seguridad y ejecuta sus propias migraciones:

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy` y la actualización automática usan el mismo `UpdatePackage`: las mismas reglas, el mismo ensayo, la misma copia de seguridad de archivos. La lista «omitidos» que imprime `--dry-run` son justo las cosas propias del sitio; no se toca ni un byte.

`upgrade` hace cuatro cosas: ejecutar las migraciones del núcleo, rellenar UNID (en lotes de 500 líneas), actualizar el registro de versión y limpiar la caché temporal. **No modifica** nada dentro de `config/` ni toca los plugins.

Los plugins se ejecutan por separado:

```bash
php bin/nomen plugins migrate
```

### Al reemplazar archivos a mano

No copies la lista de exclusiones a mano; genérala con un comando:

```bash
php bin/nomen deploy:exclude
```

La salida es una línea de argumentos rsync lista para usar; las reglas comparten la misma fuente que la lógica de instalación de paquetes.

## Los archivos en tres categorías

Al instalar un paquete, cada archivo se trata según tres categorías; las reglas se escriben en un solo lugar, en `src/PackageRules.php`:

| Categoría | Ejemplos | Al instalar el paquete |
| --- | --- | --- |
| Privado del sitio | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, directorio de subidas, `public/.user.ini` | ni se sobrescribe ni se borra |
| Se conserva si existe | `vendor/`, `composer.json`, `composer.lock`, otros archivos bajo `config/` salvo `app.php`, `public/assets/brand/` | se añade lo que falta, lo existente no se toca |
| Archivos del programa | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`… | se sobrescriben; lo que la versión nueva ya no necesita se borra según la lista |

`config/app.php` es la única excepción: sigue a la versión nueva; a través de él se distribuyen el número de versión y las nuevas claves de configuración.

Si el sitio tiene archivos que el programa no conoce (plantilla de portada personalizada, dependencias instaladas a mano), escríbelos en `protect` de `config/autoupdate.php`; tampoco se tocarán al instalar el paquete.

**¿Por qué esto va en el código y no en la documentación?**: antes, el script de empaquetado, el comando de despliegue y la documentación de operaciones tenían cada uno su propia lista de exclusiones; añadir un archivo privado del sitio exigía cambiar tres sitios. Si se olvidaba uno, el archivo se borraba en el siguiente despliegue — no es que no estuviera documentado, es que estaba documentado tres veces y luego las listas derivaron.

## Qué cuenta como cambio disruptivo

| Cambio | ¿Disruptivo? | Por qué |
| --- | --- | --- |
| Añadir tabla / columna (nullable) | No | los datos antiguos no necesitan cambios |
| Añadir hook / parámetro (al final) | No | los callbacks antiguos ignoran los parámetros extra |
| Cambiar el orden de parámetros de un hook / borrar un hook | Sí | los callbacks de plugins recibirán datos descolocados |
| Cambiar la estructura de una tabla del núcleo (borrar columna, cambiar tipo) | Sí | los plugins podrían leer esa columna |
| Cambiar los campos obligatorios de `plugin.json` | Sí | los plugins antiguos no se cargan |
| Cambiar nombres de variables de plantilla | Sí | las plantillas sobrescritas por un skin reciben undefined |
| Añadir una variable de plantilla | No (pero el skin no la usa) | las plantillas antiguas ignoran la variable nueva |
| Cambiar nombres de claves en `config/` | Sí | la configuración de sitios antiguos se invalida y cae silenciosamente a valores por defecto |

Los cambios disruptivos deben ir en la posición `major`, y en la documentación de actualización hay que explicar claramente cómo migrar.

## Diferencias silenciosas al actualizar sitios antiguos

Más molesto que un fallo es «no da error pero el comportamiento cambió»:

- Las claves nuevas que faltan en `config/installed.php` se usarán con valores por defecto. En la mayoría de los casos no hay problema, pero claves como `pretty_urls`, donde **no escribir nada equivale a true**, conviene tenerlas en cuenta.
- Cuando no se cumple `requires.Nomen` de un plugin, este se **omite silenciosamente** y solo se registra una línea en `error_log`. Tras actualizar, ejecuta siempre `php bin/nomen plugins list` y revisa si hay algún `no activado`.
- Cuando a un skin le falta un layout, vuelve al skin por defecto: se ve «el estilo raro» en lugar de dar error.
- `data/build.json` es la marca de una versión quickbuild; el paquete oficial no la lleva. Al pasar de quickbuild al paquete oficial hay que borrarla, si no, la página de versión mostrará siempre la información de compilación.

## Modo sin pretty URLs

`app.pretty_urls` en `config/installed.php`:

| Valor | Comportamiento |
| --- | --- |
| `true` / sin escribir | rutas normales (`/login`) |
| `false` | modo query-string (`index.php?page=login`) |

En sitios sin pretty URLs, `Router` toma la ruta de `$_GET['page']`, y `Response::redirect()` y los enlaces internos de las plantillas son reescritos por `Url::filterHtml()`. **Los plugins y los skins no necesitan cambiar código por esto**, pero las direcciones absolutas escritas a mano deben pasar por `Url::to()`:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

Un `<a href="/example">` escrito a mano será modificado por `filterHtml()` en modo query-string (solo modifica direcciones que no tienen un archivo real bajo `public/`), así que normalmente no hay que preocuparse; pero las direcciones armadas con JS no se pueden modificar — hay que llamar tú mismo a `window.Nomen.url()`.

## Entorno de ejecución

| Punto | Requisito |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3 (CI los ejecuta los tres) |
| Extensiones | `openssl`, `pdo_mysql` o `pdo_sqlite`; opcionalmente `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

Sin `openssl`, OIDC solo envía OAuth normal (no envía id\_token); sin `gd`, la subida de avatar se degrada a indicar un enlace; sin `fileinfo`, la subida se decide por la extensión del archivo; sin `redis`, las sesiones y la caché vuelven a archivo / base de datos.

**Estas degradaciones son todas silenciosas**; `php bin/nomen doctor` lista las capacidades del entorno actual.

## Forma compatible de escribir migraciones

Al escribir migraciones, asume que «la versión de este sitio podría ser muy antigua»:

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Los cambios irreversibles (borrar columna, cambiar tipo) necesitan una versión aparte, y primero hay que hacer que todo el código que la lee deje de leerla, antes de borrarla.

## Lista de verificación

- [ ] Antes de actualizar se respaldaron la base de datos y los archivos, y el respaldo no está en el web root
- [ ] Se ejecutaron tanto `upgrade` como `plugins migrate`
- [ ] En `plugins list` no hay plugins omitidos silenciosamente
- [ ] `/api/version` muestra el número nuevo
- [ ] En la página de versión no queda un `data/build.json`
- [ ] En un sitio sin pretty URLs se revisaron por muestreo los enlaces internos
