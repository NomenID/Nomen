<h1>Copia de seguridad y restauración</h1>

La copia de seguridad cubre dos partes: **la base de datos** y **los archivos**. Si falta una de ellas se puede restaurar, pero se pierde algo: sin la base de datos se pierden todas las cuentas; sin los archivos, los avatares, los documentos de respaldo y la configuración del sitio.

## Qué hay en la base de datos

Tablas que hay que respaldar sí o sí: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Se pueden reconstruir: `cache_items` (caché), `plugin_migrations` (registro de migraciones; si se pierde, se vuelven a ejecutar las migraciones).

## Qué hay en los archivos

| Ruta | Qué pasa si se pierde |
| --- | --- |
| `config/installed.php` | Se pierden la información de instalación, las credenciales de la DB y el pepper; el sitio queda directamente inutilizable |
| `.env` | Se pierden las sobreescrituras de entorno y se vuelve a los valores predeterminados (puede parecer que «la configuración se reinició») |
| `data/` | Clave privada OIDC, copias de seguridad, archivos de caché; **perder la clave privada OIDC equivale a cambiar la clave**; todos los id\_token emitidos dejarán de verificarse |
| `public/assets/avatars/` | Los avatares de los usuarios |
| `public/assets/recovery/` | Los documentos de respaldo de los tickets de recuperación |
| `public/assets/develops/` | El icono del sitio y los iconos de los proveedores |
| `config/plugins/*.json` | Configuración de los plugins (rutas de puntos de montaje, etc.) |
| `config/skins.php` | La selección del skin |

`vendor/` y `public/assets/dist/` no necesitan respaldo: ya están en el paquete de publicación.

## Usar la CLI

```bash
php bin/nomen backup                  # 默认写到 data/backups/
php bin/nomen backup /tmp/nomen-bak    # 指定目录
```

Solo se exporta la base de datos; con MySQL sale un archivo `.sql` y con SQLite un `.sqlite`. Los archivos te avisarán: «contienen todas las cuentas del sitio y los hashes de contraseñas, no los pongas en un directorio web».

Restauración:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <文件> --yes      # 不再问确认
```

La restauración **sobrescribirá los datos existentes**, así que detén primero el sitio o al menos detén las escrituras.

## Copia de seguridad manual (más segura)

La CLI solo trabaja con la base de datos; en el servidor lo más habitual es este conjunto:

```bash
# 1. 库
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<用户> -p<pw> <库名> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. 文件（排除不用备的）
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` hace que InnoDB exporte una instantánea consistente sin bloquear las tablas; **no lo quites**.
- Los archivos de respaldo **nunca deben colocarse en el web root**; un `.sql` puede descargarse directamente.
- Al terminar la exportación, mira el tamaño de inmediato: un `.sql` de unos pocos KB está prácticamente vacío (credenciales o nombre de base de datos incorrectos).

## Sitios con SQLite

`database/nomen.sqlite` es **un único archivo**; basta con copiarlo, pero asegúrate de que no haya escrituras:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

Usa `.backup` en lugar de `cp` — copiar con `cp` una base de datos que está siendo escrita puede dar un resultado inconsistente.

## Simulacro de restauración

Una copia de seguridad sin simulacro equivale a no tener copia. **Una vez por trimestre, haz el ejercicio en un entorno de prueba**:

1. Crea una base de datos vacía nueva e importa el archivo `.sql`.
1. Apunta la sección `db` de `config/installed.php` hacia ella (o copia todo el sitio).
1. Abre la página de inicio y confirma que abre.
1. Inicia sesión una vez con una cuenta conocida — **este paso revela si el pepper coincide**. Si el pepper no es correcto, fallan todas las verificaciones de contraseña.
1. Abre `/special/version` y comprueba si el número de versión coincide con el día de la copia.

El paso 4 es el que más se pasa por alto: la base de datos respaldada pero los archivos no, o el pepper de `installed.php` no es el mismo que el de los hashes de contraseñas en la base, el sitio abre, pero nadie puede iniciar sesión.

## El orden de la restauración

```
1. 停站点（或维护模式）
2. 恢复文件（先不动 config/installed.php，除非它也是从备份里恢复）
3. 恢复数据库
4. 清缓存（data/cache/ 或后台清）
5. php bin/nomen upgrade        # 备份可能比代码旧，跑一遍迁移
6. 起站点，验首页 / 登录 / 版本页
```

El paso 5 no se puede omitir: la copia es de la semana pasada, el código es de hoy, puede haber migraciones nuevas en el medio. `upgrade` las complementará.

## Copias fuera del sitio y retención

- Ten al menos tres copias: local, en otra máquina y en almacenamiento de objetos.
- La política de retención se define según «cuánto tardaría en descubrirse el peor caso»; lo habitual es 7 días de copias diarias + 4 semanas de semanales + 12 meses de mensuales.
- **Las copias deben estar cifradas**. Contienen todas las cuentas del sitio y los hashes de contraseñas; los hashes son hashes, pero si se filtran junto con el pepper es un desastre.
- El nombre del archivo de copia lleva fecha; no sobrescribas el mismo archivo.

## Lista de verificación

- [ ] Base de datos y archivos respaldados
- [ ] `config/installed.php` y `.env` están en la copia
- [ ] `data/` (incluida la clave privada OIDC) está en la copia
- [ ] El directorio de subidas está en la copia
- [ ] La copia no está en el web root
- [ ] Se ha hecho el simulacro de restauración y se puede iniciar sesión
- [ ] Hay una copia fuera del sitio
