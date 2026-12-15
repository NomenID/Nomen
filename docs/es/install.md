<h1>Instalación</h1>

Dos formas de instalar: el asistente web (recomendado) y la línea de comandos. Después de instalar, hay varias cosas obligatorias; saltárselas deja problemas ocultos.

## Requisitos

| Elemento | Requisito | Comando de comprobación |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Extensiones | `openssl`, `mbstring`, `pdo_mysql` o `pdo_sqlite` | `php -m` |
| Extensiones opcionales | `gd`, `fileinfo`, `curl`, `redis` | igual que arriba |
| Base de datos | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Servidor web | nginx (Apache también sirve; los ejemplos son de nginx) | — |

Las extensiones opcionales que faltan producen una **degradación**, no un error: sin `gd` la subida de avatar pasa a ser un campo de enlace; sin `fileinfo` decide la extensión del archivo; sin `redis` las sesiones y la caché vuelven a los archivos. `php bin/nomen doctor` lista lo que hay disponible actualmente.

Argon2 también es opcional: cuando PHP no se compiló con Argon2, las contraseñas cambian automáticamente a bcrypt, con una línea `[SECURITY] configuración de hash de contraseñas degradada` en el registro. En hosts con poca memoria puedes poner `memory_cost` en 19456 (19 MiB) dentro de `config/passwords.php` y seguir usando Argon2id.

## 1. Colocar los archivos

```bash
cd /www/wwwroot
unzip nomen-<version>.zip -d nomenid
```

**La raíz web debe apuntar a `public/`, no a la raíz del proyecto.** Si apunta mal, `config/` y `data/` quedan totalmente descargables.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Sin `try_files` solo abre la página de inicio; sin `/plugin-assets/` desaparecen todos los estilos de los plugins; sin `/.well-known/` el documento de descubrimiento OIDC da 404.

## 2. Permisos

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

Los archivos extraídos del paquete de lanzamiento suelen estar en 666; **deben estar en 644**, si no, el panel y los scripts no pueden modificarlos y podrían tratarse como ejecutables.

## 3. Ejecutar el asistente de instalación

Abre la raíz del sitio en el navegador; redirige (302) a `/nomen-install/`. Los pasos:

1. **Comprobación del entorno**: extensiones, permisos de escritura de directorios, versión de PHP. Arregla primero lo que salga en rojo.
1. **Base de datos**: indica host, nombre de la base, cuenta y contraseña. **Usa una cuenta propia de esa base, no root**.
1. **Información del sitio**: nombre del sitio, dirección (empieza por `https://`, sin barra final), idioma predeterminado, si se permite cambiar de idioma. Este paso también tiene el interruptor de «direcciones cortas» — desactívalo si el servidor no tiene reescritura de URL.
1. **Administrador**: cuenta, correo, contraseña.
1. **Extensiones**: marca los plugins que quieras activar.
1. **Correo**: SMTP. Puede quedar vacío y completarse luego en el panel de administración.
1. **Confirmar**: repasa todo y pulsa instalar.

Tras instalar, borra o renombra `public/nomen-install/` (opcional, pero recomendado en sitios públicos).

## 4. Obligatorio después de instalar

### 1. Definir el pepper

```env
APP_PEPPER=<64 caracteres aleatorios>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**En cuanto existan usuarios, el pepper no debe volver a cambiar jamás**: participa en todos los hash de contraseñas — cambiarlo deja a todos fuera sin vuelta atrás. El instalador genera uno, pero **al migrar un sitio antiguo desde otro programa, confirma que esté definido**. Si no lo está, en el registro de errores aparece `[SECURITY] APP_PEPPER no configurado`.

### 2. Apagar la depuración

```env
APP_DEBUG=0
```

### 3. Configurar SMTP

Sin configurar también funciona, solo que no envía nada (la activación de registro, la recuperación de contraseña y las notificaciones se saltan en silencio).

### 4. Revisarlo todo

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://tu-sitio.example/api/version
```

`doctor` informa de la conexión a la base de datos, los permisos de directorios, el pepper y las extensiones opcionales.

Plugins como GeoIP y búsqueda necesitan dependencias adicionales (geoip2 / mmdb, un motor de búsqueda externo); sin ellas funcionan, con las funciones en vacío; cómo instalarlos está en [plugins oficiales](plugins/index.nomen).

## 5. Instalación por línea de comandos

¿No quieres el asistente web?

```bash
php bin/nomen install
```

Pregunta lo mismo de forma interactiva. Adecuado para despliegues con scripts; después aplican las mismas cuatro cosas de arriba.

## 6. Actualización

Desde 1.9.1 se recomienda `bin/nomen deploy`: comparte las reglas con la autoactualización — primero una simulación, tras confirmar hace copia de seguridad automática, omite los archivos privados del sitio y ejecuta las migraciones.

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<version>.zip
```

Si sobrescribes a mano:

```bash
# 1. Copia de seguridad
mysqldump --single-transaction -u<usuario> -p <base> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. Reemplaza los archivos, excluyendo estos
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini (bloqueado con chattr +i)
#    config/autoupdate.php (si cambiaste la fuente de actualización / las copias / el plan)
#
#    Las listas enabled de plugins.php y skins.php son configuración del sitio, no plantillas del paquete —
#    si el paquete las sobrescribe, tus plugins / skins activados vuelven a los valores por defecto.

# 3. Migrar
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. Verificar
curl -s https://tu-sitio.example/api/version
```

El sitio también puede ejecutar él mismo [autoactualización](ops/auto-update.nomen): primero hace copia de la base y los archivos, luego sobrescribe, migra y vuelve a visitarlo.

Los detalles de la actualización y «qué cuenta como cambio incompatible» están en [compatibilidad y actualizaciones](internals/compatibility.nomen).

## 7. Montar uno en local

Funciona sin nginx; el servidor integrado de PHP basta:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` simula el `try_files` de nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// El servidor integrado de PHP pone SCRIPT_NAME en la propia ruta pedida para direcciones con extensión;
// bajo nginx real es /index.php. Sin esta corrección, /plugin-assets/*.css y /sitemap.xml dan 404.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Solución de problemas

| Síntoma | Causa |
| --- | --- |
| Todas las páginas dan 404, solo abre la de inicio | falta `try_files` |
| Las direcciones de directorio (`/w/`) dan 404 | a `try_files` le falta `$uri/` |
| Desaparecen todos los estilos de plugins, las páginas abren | el vhost tiene un `location ~ .*\.(js\|css)?$` que se adelanta a PHP; añade `^~ /plugin-assets/` |
| 500 con `[nomen] [xxxxxxxx]` en el registro | haz grep del registro de errores con ese número |
| Redirige siempre a `/nomen-install/` | no se generó `config/installed.php`; la instalación no terminó |
| Nadie puede iniciar sesión | cambió el pepper, o la base y `installed.php` no corresponden |
| El chino se convierte en signos de interrogación | la conexión a la base no es utf8mb4 |

## Lista de comprobación

- [ ] la raíz apunta a `public/`
- [ ] `try_files` lleva `$uri/`; `/plugin-assets/` y `/.well-known/` pasan
- [ ] Propietario de archivos `www:www`, 644; directorios escribibles 775
- [ ] `APP_PEPPER` es un valor aleatorio guardado en un lugar seguro
- [ ] `APP_DEBUG` está apagado
- [ ] SMTP configurado (o decisión explícita de no enviar correo)
- [ ] `/api/version` responde
- [ ] Script de copia de seguridad programado
