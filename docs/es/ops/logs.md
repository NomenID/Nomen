<h1>Registros y supervisión</h1>

Cuando algo falla, lo más valioso son los registros. Los registros de Nomen se dividen en tres capas: nginx, PHP-FPM y la aplicación.

## Dónde están

| Registro | Ubicación (panel BT) | Contenido |
| --- | --- | --- |
| acceso nginx | `/www/wwwlogs/<domain>.log` | Por solicitud: IP, UA, código de estado, tiempo |
| error nginx | `/www/wwwlogs/<domain>.error.log` | Tiempos de espera del upstream, fallos de PHP |
| PHP-FPM | Igual (el `error_log` apunta allí) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Aplicación | Igual | Salida de `error_log()` |

Sin panel BT: consulta el `error_log` en `php.ini` y las directivas `access_log` / `error_log` de nginx.

## Convenciones de prefijos

| Prefijo | Origen | ¿Hay que ocuparse? |
| --- | --- | --- |
| `[nomen]` | Errores del núcleo; los 500 llevan un código de 8 caracteres | Sí |
| `[Plugins]` | Fallos al cargar plugins / registrar hooks | Sí |
| `[SECURITY]` | Cosas como un pepper sin configurar | **Imprescindible** |
| `[Session]` / `[redis]` / `[cache]` | Repliegues del backend | A veces |
| `[GeoIP]` | Biblioteca faltante / fallos de análisis | Ignorar |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## Cómo investigar un error reportado por el usuario

El usuario te da un código de 8 caracteres (el que aparece en la página):

```bash
grep '3f9a1c7e' <域名>.error.log
```

Los códigos solo existen para errores por encima de 500; los 4xx no generan ninguno (eso es un rechazo normal).

¿Sin código? Da un punto en el tiempo más la dirección de la página:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## Qué se ve en el registro de acceso

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**Cuidado con el log\_format de nginx**: el formato predeterminado no incluye el tiempo; añade `$request_time` tú mismo en el vhost.

## Qué no esperar de los registros

- **El registro de errores de PHP puede estar desactivado**: con `display_errors=Off` y `log_errors=Off` no se escribe nada. Compruébalo con `php -i | grep log_errors`.
- **Los registros de CLI y FPM no están en el mismo sitio**: los errores de `php bin/nomen` van a stderr, no a los registros de nginx.
- **`error_log()` escribe en el error\_log de PHP**, no en un archivo propio de la aplicación. Para separarlos, usa `error_log($msg, 3, '/path')`.

## Supervisión

Si las sondas externas bastan, no instales un montón de agentes. Como mínimo:

1. **Sonda HTTP**: golpea una dirección que realmente renderice PHP (`/special/version`), una vez por minuto, alerta tras 3 fallos consecutivos.
1. **Disco**: alerta por encima del 85 %.
1. **Certificados**: alerta 14 días antes del vencimiento.
1. **Copias de seguridad**: alerta cuando un archivo no se ha actualizado en más de 26 horas.

Si alojas Uptime Kuma tú mismo, los datos de heartbeat están en MySQL (no en SQLite). Para consultar el último estado:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

Cuando algo se caiga, mira primero la **línea de tiempo** (a qué hora, qué sitios, por qué) — más fiable que muestrear por tu cuenta una y otra vez.

## Retención y privacidad

- Los registros de acceso contienen IPs y UAs — información personal; escribe el período de retención en la política de privacidad.
- **No registres tokens, contraseñas ni códigos de correo**. Tras depurar, recuerda eliminar la línea de `error_log`.
- Conservar los registros comprimidos 14 días basta para localizar problemas recientes; las tendencias a largo plazo se ven en la supervisión, no en los registros.

## Lista de verificación

- [ ] `log_errors` está activado y los errores tienen dónde caer
- [ ] La rotación de registros está configurada y `logrotate -d` se ha ejecutado en seco
- [ ] Los códigos de 500 se pueden buscar en los registros
- [ ] Hay una sonda HTTP que golpea una página dinámica
- [ ] No hay valores sensibles en los registros
