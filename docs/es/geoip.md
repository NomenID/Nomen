<h1>GeoIP</h1>

Consulta el país y la ubicación por IP; se usa en dos lugares: rellenar el país en la página de registro (requiere la función `country`) y mostrar la ubicación del inicio de sesión en el registro de actividad.

**La dependencia y la base de datos no están en el paquete de versión** — debes instalarlas tú mismo. Sin ellas, la función se degrada silenciosamente; las páginas funcionan con normalidad.

## Tres pasos

```bash
# 1. 装库（别装 2.x，names 为 null 时会 fatal）
composer require geoip2/geoip2:^3.4

# 2. 下 mmdb（要 MaxMind 账号，GeoLite2 免费）
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

# 3. 看状态
# 管理员打开 /special/geoip
```

El plugin está activado en `enabled` de forma predeterminada. Coloca el mmdb en `data/`, **no en `public/`**.

## Comportamiento de degradación

| Situación | Comportamiento |
| --- | --- |
| El plugin no está activado | sin relleno previo; el registro muestra «ubicación desconocida» |
| `geoip2` no está instalado | igual que arriba; `/special/geoip` muestra la biblioteca faltante |
| mmdb faltante / dañado | igual que arriba; hay `[GeoIP]` en el registro |
| Intranet / IP local | «local» o «ubicación desconocida» |

**El registro y el inicio de sesión no se ven afectados**; solo es una función de comodidad menos.

## Detalles

Versiones de dependencias, actualizaciones de mmdb, IP reales tras un CDN, notas de privacidad: consulta [plugin oficial / GeoIP](plugins/geoip.nomen).
