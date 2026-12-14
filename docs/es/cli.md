<h1>Línea de comandos</h1>

`php bin/nomen` es el único punto de entrada. Todos los comandos se ejecutan desde la raíz del sitio y necesitan leer `config/installed.php`.

```bash
php bin/nomen help
```

## Todos los comandos

| Comando | Función |
| --- | --- |
| `install` | instalación por línea de comandos (interactiva) |
| `upgrade` | ejecutar migraciones del núcleo, rellenar UNIDs, actualizar el registro de versión |
| `migrate` | ejecutar solo las migraciones del núcleo (sin subir la versión) |
| `deploy <包.zip> [--dry-run]` | despliegue manual: instalar un paquete local con las mismas reglas que la actualización automática |
| `deploy:exclude` | imprimir los parámetros de exclusión de rsync (reglas de `src/PackageRules.php`) |
| `update check\\|run\\|status\\|reset` | actualización automática: comprobar, instalar, ver el estado, borrar registros de fallos |
| `doctor` | chequeo: base de datos, permisos de directorios, pepper, extensiones, directorios de skins/plugins |
| `plugins list` | listar los tres estados de los plugins y los comandos que registran |
| `plugins migrate [slug]` | ejecutar migraciones de plugins |
| `plugins <命令>` | ejecutar comandos registrados por plugins (por ejemplo `pages:import`) |
| `schedule run` | ejecutar las tareas programadas que vencen este minuto (crontab lo llama cada minuto) |
| `schedule list` | listar tareas, hora anterior / siguiente y la línea de crontab que hay que añadir |
| `user:passwd <用户>` | cambiar una contraseña |
| `user:promote <用户>` | convertir en administrador |
| `user:demote <用户>` | quitar el rol de administrador |
| `group:assign <用户> <组>` | añadir un usuario a grupos de permisos (pueden ser varios grupos; las capacidades se unen) |
| `group:remove <用户> <组>` | quitar de un grupo |
| `group:list` | listar grupos, número de miembros y las capacidades expandidas |
| `perms:list` | listar todas las capacidades registradas (incluidas las de plugins) |
| `auth:reset` | volver a activar los cinco métodos de inicio de sesión (la red de seguridad cuando todo está apagado) |
| `backup [目录]` | hacer una copia de seguridad de la base de datos |
| `restore <文件> [--yes]` | restaurar la base de datos |

## Escenarios habituales

### Chequeo primero tras la instalación

```bash
php bin/nomen doctor
```

Informa de: si la base de datos se puede conectar, permisos de directorios, si pepper tiene el valor por defecto, el algoritmo de hash de contraseñas (incluidos los degradados automáticos), extensiones opcionales, y si los directorios de skins y plugins son legibles. **Ejecútalo al cambiar de máquina, después de actualizar y antes de que pasen cosas raras.**

### Un administrador se quedó fuera

```bash
# 密码忘了但有 SSH
php bin/nomen user:passwd yunyun

# 权限没了
php bin/nomen user:promote yunyun

# 五种登录方式全被关掉了
php bin/nomen auth:reset
```

`user:passwd` pide la nueva contraseña sin mostrarla en pantalla.

### Actualización

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` es idempotente: las migraciones ya ejecutadas no se repiten y UNID solo rellena los huecos vacíos.

### Despliegue manual (instalar un paquete local)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # 先看：覆盖哪些、跳过哪些、删哪些
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # 确认后执行，自动跑迁移
```

Pasa por el mismo `UpdatePackage` que la actualización automática: las mismas reglas de «qué archivos no se pueden tocar» (`src/PackageRules.php`), la misma simulación, el mismo respaldo de archivos. La lista de «omitidos» que imprime `--dry-run` es exactamente lo propio del sitio (`config/`, `vendor/`, directorios de subida...).

Opciones: `--yes` salta la confirmación (para scripts), `--sha256=<值>` verifica el origen, `--no-backup` / `--no-migrate` omiten el paso correspondiente (no recomendado).

Si insistes en usar rsync, no copies los parámetros de exclusión a mano:

```bash
php bin/nomen deploy:exclude
```

Imprime una línea de parámetros rsync lista para usar; las reglas comparten origen con la lógica de instalación de paquetes. La regla central es una sola: excluir `config/` por completo, dejando pasar solo `config/app.php`.

### Comandos de plugins

```bash
php bin/nomen plugins list                       # 先看有哪些
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Tareas programadas

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

En el servidor, un crontab llama a `schedule run` cada minuto. Tras configurarlo, usa `schedule list` para ver la hora del latido; si no se ha ejecutado, revisa la línea que imprime. Detalles en [Tareas programadas](ops/schedule.nomen).

### Copia de seguridad

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Solo se trata la base de datos. Los archivos (`config/installed.php`, `.env`, `data/`, el directorio de subida) se respaldan aparte, ver [Copia de seguridad y restauración](integrate/backup-restore.nomen).

## Códigos de salida

| Código | Significado |
| --- | --- |
| 0 | éxito |
| 1 | fallo (ver stderr) |

Antes de encadenar comandos con `&&` en scripts, confirma que el anterior realmente devuelve 0 — `doctor` también sale con 1 cuando encuentra problemas.

## En CI / contenedores

```bash
php bin/nomen upgrade --yes     # 非交互
php bin/nomen doctor || exit 1
```

`install` es interactivo; en contenedores es más fácil usar variables de entorno más el `installed.php` que escribió el instalador.

## Escollos

- **Ejecutar en el directorio equivocado**: `bin/nomen` busca la configuración mediante `dirname(__DIR__)`; `php /path/bin/nomen` desde otro lugar también funciona, siempre que `config/` esté a su lado.
- **Sin copia de seguridad antes de `upgrade`**: cambia la estructura de las tablas; si algo falla, solo la copia te salva.
- **`restore` sobrescribe sin confirmar**: por defecto pregunta, `--yes` lo salta; usar `--yes` en scripts requiere cuidado extra.
- **La CLI y FPM usan PHP distintos**: las extensiones y versiones pueden diferir. Compara `which php` con la versión de FPM del panel.

## Lista de comprobación

- [ ] Ejecuté `doctor` tras instalar
- [ ] Hice una copia de seguridad antes de actualizar
- [ ] Los scripts comprueban los códigos de salida
- [ ] Puedo iniciar sesión después de `user:passwd`
