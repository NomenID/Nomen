<h1>Rendimiento y capacidad</h1>

El costo de una solicitud se concentra en cuatro cosas: el arranque de PHP y la carga del framework, las consultas a la base de datos, las plantillas y los hooks, y los servicios externos (Redis / búsqueda / SMTP). Optimice en ese orden; el beneficio va de mayor a menor.

## Primero, mida

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Registro de consultas lentas de la base de datos (MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP debe analizar todos los archivos en cada solicitud. Con opcache, el resultado de la compilación queda en la memoria; **es la mejora con mejor relación costo-beneficio**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` significa que los cambios de archivos surten efecto en un máximo de 2 segundos; **no hace falta reload al desplegar**. Si lo desactiva (`=0`), el rendimiento mejora un poco, pero hay que recargar PHP-FPM tras cada cambio de código; si se olvida, es el clásico «lo cambié y no se ve».

```bash
php -i | grep opcache
```

## Redis

Las sesiones y la caché pueden vivir en Redis. Si Redis se cae, se vuelve a los archivos, pero las escrituras concurrentes de la caché de archivos se bloquean entre sí esperando locks; con mucha concurrencia la diferencia es notable.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

Si la tasa de aciertos se mantiene por debajo del 80 %, el diseño de las claves de caché tiene un problema (TTL demasiado corto, claves demasiado fragmentadas); añadir más caché no sirve.

Si comparte la instancia de Redis, ajuste `maxmemory-policy` a `volatile-lru`. `noeviction` rechaza directamente la escritura cuando la memoria está llena: si la caché no puede escribir, es solo un fallo; **si la sesión no puede escribir, el usuario se desloguea**. Cada sitio usa un `REDIS_DB` distinto; no se amontonen en la misma base.

## Base de datos

| Problema | Síntoma | Solución |
| --- | --- | --- |
| Falta de índice | Las páginas de lista se vuelven más lentas hacia el final | Crear un índice según `WHERE` / `ORDER BY` |
| `LIKE '%palabra%'` | Búsqueda lenta (motor predeterminado del plugin de búsqueda) | Con más de 10.000 páginas, pasar a Meilisearch |
| `COUNT(*)` en tablas grandes | Total de paginación lento | Cachear el total, o cambiar a «hay más» |
| Consultas N+1 | Cientos de consultas en páginas de lista | Traerlo todo de una vez con un `IN (...)` |

Compruebe si el índice se está usando:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

Si `type` es `ALL`, es un escaneo completo de la tabla.

## Disco: la lectura aleatoria y la lectura/escritura secuencial son dos cosas distintas

Dos discos en la misma máquina: la escritura secuencial puede ser rápida en ambos, **pero la lectura aleatoria puede diferir decenas de veces**:

| Escenario | Dónde ponerlo |
| --- | --- |
| Registros, respaldos, archivos | El disco lento da igual (escritura secuencial) |
| Base de datos, índice de búsqueda | Debe ir al disco rápido (lectura aleatoria intensiva) |

Datos medidos: al poner el índice de Meilisearch en el disco lento, la misma consulta pasó de **60ms a 9645ms**; al volver al disco rápido, regresó de inmediato a 46ms.

Para medir la velocidad real de un disco (**es obligatorio `iflag=direct`**; si no, se lee la caché de páginas y ambos discos parecen rapidísimos):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

No confíe en `/sys/block/*/queue/rotational`: en las máquinas virtuales ese valor suele estar invertido.

## Memoria

**No juzgue por el `used` de `free` ni por la suma de RSS de `ps`**: las bibliotecas compartidas y opcache se cuentan dos veces, y el número queda inflado dos o tres veces.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` por encima de 10 es cuando de verdad hay tensión. Si el uso de swap es alto pero `so` en `vmstat` es 0, solo son páginas frías del pico histórico; **no las limpie con `swapoff -a`** — si la memoria disponible no alcanza para esas páginas, se produce un OOM directo.

## Concurrencia

`pm.max_children` de PHP-FPM define el límite de concurrencia. Valor de referencia:

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

La ocupación real por proceso se calcula con Pss (no con RSS). Demasiado grande → se agota la memoria; demasiado pequeño → las solicitudes se ponen en cola (502 / 504).

## Artefactos del frontend

`public/assets/dist/` contiene el JS/CSS ya compilado. Viene en el paquete de la versión; no hace falta compilar en el sitio.

- Si cambia el código fuente de `frontend/`, debe ejecutar `npm run build`.
- Los recursos estáticos llevan `?v=`; al cambiarlos hay que cambiar el número de versión.
- No excluya `dist/` del respaldo pensando «se puede reconstruir, no importa» — en el servidor no está instalado node, no se puede reconstruir.

## Referencia de capacidad

| Escala | Recomendación |
| --- | --- |
| Cientos de usuarios, miles de páginas | Una máquina 2C4G + SQLite o MySQL; la caché de archivos alcanza |
| Decenas de miles de usuarios, cien mil páginas | 4C8G + MySQL + Redis, Meilisearch para la búsqueda (en disco rápido) |
| Más arriba | Base de datos y búsqueda en máquinas separadas, con un CDN delante |

**Primero mida, luego escale**. Añadir memoria y pasar a un disco rápido suele ser más eficaz que cambiar la arquitectura, y «pasar a microservicios» no aporta nada a esta escala.
