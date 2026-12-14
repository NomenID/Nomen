<h1>Migraciones y comandos</h1>

Para guardar datos, un plugin crea **sus propias tablas**. La estructura de tablas del núcleo no es una API de plugins: cambia con cada versión y los plugins no deben tocarla.

## Archivos de migración

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Regla de nombres: `<fecha>_<qué>.sql`; cuando haga falta distinguir la base de datos, usa el sufijo `.mysql.sql` / `.sqlite.sql`.

| Sufijo | Cuándo se ejecuta |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` se trata como `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | Se ejecuta en ambas (el SQL debe escribirse de una forma que ambas entiendan) |

Se ejecutan en **orden lexicográfico del nombre del archivo**, así que el prefijo de fecha debe tener una longitud fija, como `YYYYMMDD`; no escribas `2026-1-3`.

Ejecución:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Los archivos ya ejecutados se registran en la tabla `plugin_migrations` (clave primaria `plugin` + `filename`). **No modifiques** un archivo de migración ya publicado: no se volverá a ejecutar, y cambiarlo no tiene ningún efecto en los sitios que ya lo ejecutaron; solo hará que la estructura de tablas de los sitios nuevos difiera de la de los antiguos. Para cambiarlo, añade uno nuevo.

## Notas al escribir migraciones

```sql
-- MySQL
CREATE TABLE `bookmarks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `unid` char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` int unsigned NOT NULL,
  `url` varchar(2048) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_unid` (`unid`),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

```sql
-- SQLite
CREATE TABLE bookmarks (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  unid TEXT NOT NULL UNIQUE,
  user_id INTEGER NOT NULL,
  url TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX idx_bookmarks_user ON bookmarks (user_id);
```

Unas cuantas lecciones:

- Los nombres de tabla no llevan prefijo (el núcleo también usa nombres sin prefijo).
- Para exponer un número hacia afuera, añade `unid`, generado con `\Nomen\Src\Unid::generate()`; no expongas el id autoincremental a los usuarios.
- Que `user_id` apunte a `users.id` del núcleo es válido (es una referencia, no una modificación), pero **no añadas restricciones de clave foránea**: el núcleo no quiere que un plugin lo bloquee al borrar usuarios, el plugin limpia por su cuenta tras el borrado del usuario, o deja filas huérfanas.
- Usa `datetime` de forma uniforme para los tiempos; no uses `timestamp` (problemas de zona horaria y del año 2038 en MySQL).
- Crea índices según las consultas; los de tipo `user_id` casi siempre hacen falta.

## Comandos

Los plugins pueden registrar comandos CLI para completar datos, reconstruir índices o ejecutar reparaciones puntuales:

```php
public static function boot(): void
{
    Plugins::command('example:prune', [Commands::class, 'prune'], '删掉三天前的书签');
}
```

```php
final class Commands
{
    public static function prune(): int
    {
        $db = \Nomen\Src\Database::getInstance();
        $stmt = $db->prepare('DELETE FROM bookmarks WHERE created_at < :cut');
        $stmt->execute([':cut' => gmdate('Y-m-d H:i:s', time() - 3 * 86400)]);

        return $stmt->rowCount();       // 返回整数会打印「完成（N）」
    }
}
```

Convención del valor de retorno:

| Retorno | Salida |
| --- | --- |
| Cadena | Se imprime tal cual |
| Entero | `Completado (N)` |
| `null` | No imprime nada |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Los nombres de comando siguen la convención `<slug>:<acción>`. El manejo de argumentos queda de tu cuenta: `$argv` contiene la línea de comando completa; para una escritura como `php bin/nomen plugins example:sync --dry-run`, tendrás que analizar `$GLOBALS['argv']` tú mismo en tu función de manejo.

## Diferencias con las migraciones del núcleo

|  | Núcleo | Plugin |
| --- | --- | --- |
| Directorio | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Comando | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Tabla de registro | La versión se registra en `app_meta` | `plugin_migrations` |
| Responsable | Mantenedores del núcleo | Autores de plugins |

`upgrade` también se encarga de registrar el número de versión y de rellenar datos (por ejemplo, completar números UNID); los plugins no tienen que ocuparse de eso.

## Copias de seguridad

Haz una copia de seguridad de la base de datos antes de migrar: es sentido común, pero merece la pena ponerlo en el README del plugin:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**No pongas las copias de seguridad en la raíz web**; los archivos `.sql` se pueden descargar directamente.

## Lista de comprobación

- [ ] Has escrito tanto `.mysql.sql` como `.sqlite.sql` y has ejecutado ambas en local
- [ ] El nombre del archivo empieza por `YYYYMMDD_`
- [ ] No hay ALTER sobre tablas del núcleo
- [ ] No hay claves foráneas que apunten a tablas del núcleo
- [ ] El comando, al terminar, da una salida comprensible (un número o una frase)
