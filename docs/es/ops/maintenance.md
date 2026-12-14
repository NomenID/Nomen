<h1>Mantenimiento diario</h1>

Ordenado por frecuencia. Cada elemento puede comprobarse con un solo comando, sin depender de la memoria.

## A diario (o cuando se dispare una alerta)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## Semanalmente

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

El criterio para un respaldo es «que se pueda restaurar», no «que el archivo exista». Haz una práctica al menos una vez al mes (ver [Copias de seguridad y restauración](../integrate/backup-restore.nomen)).

## Mensualmente

| Elemento | Cómo comprobarlo |
| --- | --- |
| Vigencia del certificado | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| Actualización de la base GeoIP | Vuelve a descargar el mmdb (GeoLite2 se actualiza semanalmente; sin actualizar, la ubicación de ciudad se desvía) |
| Crecimiento del registro de actividad | `SELECT COUNT(*) FROM activity_logs;` — si es muy grande, archiva por tiempo |
| Seguridad de dependencias | `composer audit` (si hay composer) |
| Consultas lentas | Mira si ha aparecido algo nuevo en `slow_query_log` |

## Trimestralmente

- **Práctica de restauración**: Restaura una vez desde un respaldo en un entorno de prueba; solo cuenta si puedes iniciar sesión.
- **Revisión de permisos**: `SELECT id, unid, username, role FROM users WHERE role='admin';` Retira lo que haya que retirar.
- **Limpieza de tokens**: Los `oauth_access_tokens` / `oauth_refresh_tokens` caducados pueden eliminarse.
- **Actualizaciones de plugins**: Usa `php bin/nomen plugins list` para ver si algo se omitió por requisitos de versión.

## Rotación de registros

Sin rotación, los registros acabarán llenando el disco.

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

Deben cubrirse tanto el registro de errores de PHP-FPM como los de nginx. **Tras el cambio, haz una ejecución en seco con `logrotate -d`** para confirmar que los archivos coinciden.

## Qué vigilar

| Métrica | Normal | Umbral de alerta |
| --- | --- | --- |
| Código de estado HTTP | 2xx/3xx | 5xx de forma consecutiva |
| Tiempo de respuesta | \< 500ms | \> 2s durante 1 minuto |
| Presión de memoria `full avg300` | \< 5 | \> 10 |
| Presión de IO `full avg300` | \< 10 | \> 20 |
| Uso del disco | \< 80% | \> 90% |
| Conexiones a la base de datos | Estable | Cerca del límite |

Para sondas externas se recomienda una URL **que realmente renderice PHP** (por ejemplo, `/special/version`), ya que refleja mejor el estado real que una página de inicio estática.

## Actualizar el programa

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

Para el procedimiento completo y las exclusiones, ver [Instalación / Actualización](../install.nomen) y [Compatibilidad y actualizaciones](../internals/compatibility.nomen).

## Asuntos estacionales

- Revisa la capacidad antes del inicio del curso / de un evento; no amplíes el mismo día del evento.
- Anota en el calendario las fechas de vencimiento del dominio y del certificado.
- Antes de entregar la operación (incluido a tu propia memoria dentro de tres meses), escribe «qué máquina, qué directorio, dónde están los respaldos».
