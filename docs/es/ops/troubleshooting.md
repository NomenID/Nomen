<h1>Solución de problemas</h1>

Busca por síntoma. Cada entrada indica « qué mirar primero » y « cómo confirmarlo »; no reinicies a la primera.

## El sitio no se abre

Primero distingue si es la **capa de red** o la **capa de aplicación**.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Resultado | Diagnóstico |
| --- | --- |
| TCP no responde | Es cosa de la máquina o de la red, no de Nomen |
| TCP responde, HTTP no responde | La capa de aplicación está bloqueada: PHP-FPM saturado, base de datos inaccesible |
| HTTP responde pero 5xx | Mira el registro de errores, ver « 500 » más abajo |

**TCP responde pero la autenticación SSH se queda colgada**: la máquina puede estar saturada (no hay CPU, sshd ni siquiera responde). No reintentes; mira cada uno o dos minutos y, mientras tanto, prepara el acceso desde el panel / la consola.

## 500

1. En la página hay un identificador de 8 caracteres (`[3f9a1c7e]`); haz un `grep` de él.
1. En el registro aparecerán el tipo de excepción, el archivo y el número de línea.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Causas frecuentes:

| Visto en el registro | Causa |
| --- | --- |
| `SQLSTATE` | Base de datos inaccesible / base inexistente / permisos |
| `Class "..." not found` | El prefijo de autoload del plugin y su namespace no coinciden |
| `Undefined variable` / llamada a método sobre `null` | Faltan variables de plantilla (muy común al sobrescribir skins) |
| `Allowed memory size exhausted` | Memoria insuficiente; mira si alguna consulta carga demasiado |

Para activar temporalmente el error detallado: `APP_DEBUG=1` en `.env`; **vuelve a ponerlo en 0 en cuanto termines**.

## 404

| Síntoma | Causa |
| --- | --- |
| Solo abre la portada, todo lo demás da 404 | A nginx le falta `try_files` |
| Direcciones de directorio (`/w/`) dan 404 | A `try_files` le falta `$uri/` |
| Páginas de plugin dan 404 | El plugin no está habilitado, o la ruta no está registrada (mira el estado con `plugins list`) |
| `/special/*` da 404 | El slug está mal escrito, o el plugin no se cargó |
| La página tiene contenido pero devuelve 404 | Las reglas de archivos sensibles del panel bloquean por extensión; mira las reglas de bloqueo de nginx |
| Está vivo pero la prueba da 404 | Probado con `curl -I` (HEAD): la ruta solo registra GET, HEAD siempre da 404. Para verificar usa `curl -s -o /dev/null -w '%{http_code}'`; `-I` solo vale para las cabeceras de caché de los recursos estáticos |

## Estilos / scripts del plugin perdidos del todo

Síntoma: la página abre, pero el CSS y el JS del plugin no se cargan (iconos descolocados, interacciones rotas).

Causa: en el vhost hay un bloque regex como `location ~ .*\.(js|css)?$` que busca `/plugin-assets/xxx.css` en disco antes que PHP; si no lo encuentra, da 404.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

El prefijo `^~` tiene prioridad sobre las regex. Después de añadirlo, haz `nginx -t` y luego `reload`.

## Redirige en bucle 302 a /activate

La cuenta no tiene ningún correo verificado.

- Te registraste tú: ve a por el correo de activación, o reenvíalo.
- Cambiaste el correo pero no lo verificaste: la fila en `user_emails` tiene `verified = 0`.
- Cuenta de menor: el consentimiento de los padres (`consent_at`) también vale; revisa `family_members`.

## Redirige en bucle 302 a /recovery/secure

La cuenta está en « modo de recuperación » (la reparación de seguridad no ha terminado).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

Se libera cuando el flujo de recuperación termina (`status = completed`). Si se queda atascado, mira si el token se consumió sin completar el flujo.

## No se puede iniciar sesión

| Síntoma | Causa |
| --- | --- |
| La contraseña es correcta y avisa error | El pepper cambió (la base y `installed.php` no son del mismo juego) |
| La contraseña es correcta pero vuelve a la página de inicio | Cookies borradas, `session_name` cambiado, cross-domain |
| El segundo factor es correcto pero te devuelve | `two_factor_pending_ttl` demasiado corto, o el almacenamiento de sesión no es escribible |
| El admin no entra al panel | `users.role` no es `admin`; `php bin/nomen user:promote <nombre de usuario>` |
| Los cinco métodos están desactivados | `php bin/nomen auth:reset` |

## No llegan los correos

1. ¿Está vacío `smtp.host`? (vacío = no se envía, y la **página avisa éxito igualmente**).
1. Busca `SMTP` en el registro de errores.
1. Pruébalo aparte en la línea de comandos: `swaks ...` (ver [SMTP](../integrate/smtp.nomen)).
1. Bandeja de spam del destinatario: revisa SPF / DKIM / DMARC.

## Cambiaste el contenido pero la página sigue mostrando lo viejo

Sigue este orden:

1. **Capa PHP**: opcache activado con la comprobación de timestamp desactivada → reload PHP-FPM.
1. **Caché**: `data/cache/` o Redis (página de versiones 60 segundos, comprobación de actualizaciones 30 minutos).
1. **CDN**: con `curl -skI -A 'Mozilla/5.0' <url>` mira `cf-cache-status`. `HIT` es caché; añade un `?v=1` inútil para sortearlo y verificar.
1. **Navegador**: recarga forzada (Ctrl+F5).

Si cambias recursos estáticos (CSS/JS), cambia el `?v=`; si no, ni el navegador ni el CDN irán a por la versión nueva.

## La subida falla

| Síntoma | Causa |
| --- | --- |
| Avisa éxito pero el archivo no cambia | `public/assets/...` no es escribible (el propietario no es `www`) |
| 413 | El `client_max_body_size` de nginx es demasiado pequeño |
| Solo falla el avatar | Faltan GD / fileinfo; la subida degrada automáticamente a « poner enlace » |
| La subida de justificantes falla | Límite: 1 MB por imagen, 5 imágenes como máximo |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## De repente va muy lento

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| Indicador | Normal | Tenso |
| --- | --- | --- |
| `full avg300` de `pressure/memory` | \< 5 | \> 10 |
| `full avg300` de `pressure/io` | \< 10 | \> 20 |
| `si` / `so` del swap | 0 | distinto de 0 de forma sostenida |

**No juzgues la memoria con la suma de used o RSS de `free`**: las páginas compartidas se cuentan varias veces. Para la ocupación real, suma los `Pss` de `/proc/*/smaps_rollup`.

## El disco está lleno

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Clasifica antes de borrar: basura de una vez (logs viejos, backups viejos), cachés que crecen (logs, temporales), datos de verdad. **No hagas comprobaciones completas sobre archivos de varios GB**; en discos lentos tarda muchísimo.

La rotación de logs sin configurar es la causa más común de « el disco se llena poco a poco ».

## Orden básico del diagnóstico

1. **Solo lectura**: logs, códigos de estado, `df`/`free`/`uptime`.
1. **Confirma**: ¿se reproduce?, ¿les pasa a todos?
1. **Cambio mínimo**: prueba primero reload, luego plantéate reiniciar.
1. **Plan de rollback**: antes de tocar, piensa cómo volver atrás.

« Yo creo que se va a caer » no es razón para tocar por tu cuenta — para parar servicios, cambiar configuración o mover datos, di primero qué, por qué y cómo volver atrás.
