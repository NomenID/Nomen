<h1>GeoIP: consultar la ubicación por IP</h1>

La página de registro rellena el país según la IP y el registro de actividad muestra la ubicación de inicio de sesión. Usa la base de datos GeoLite2 de MaxMind; **tanto la base de datos como la dependencia de PHP debes instalarlas tú mismo** — no van en el paquete de la versión.

## Instalación

Viene incluido con el paquete y está habilitado por defecto, pero **sin la dependencia no hace nada**:

- `class_exists(\GeoIp2\Database\Reader::class)` es false → solo muestra «base de datos no instalada», sin errores.
- El archivo mmdb no existe → igual que arriba.

Así que «instalado pero no pasa nada» es un comportamiento normal, no una avería.

## Instalar la dependencia

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **No instales 2.x**: en 2.x, cuando `names` es null, lanza un `TypeError` y falla directamente.
- Con un mirror local va mucho más rápido: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **Sitios sin composer**: descarga los tres paquetes `geoip2/geoip2`, `maxmind-db/reader` y `maxmind/web-service-common` desde GitHub y colócalos a mano en `vendor/`, o simplemente no instales este plugin — no es imprescindible.

Después descarga la base de datos (se necesita cuenta de MaxMind; GeoLite2 es gratis):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**Ponla en `data/`** (es la ubicación por defecto), no en `public/` — son datos de pago y no deberían poder descargarse públicamente.

## Ver el estado

Los administradores visitan `/special/geoip`: lista si la biblioteca PHP está presente, la ruta del mmdb, el tamaño del archivo, la versión de la base de datos y la fecha de copyright.

## Qué cambia concretamente

| Comportamiento | Descripción |
| --- | --- |
| Rellenar el país en el registro | Solo afecta a sitios con la función opcional `country` (`features.country`) |
| Mostrar ubicación en el registro de actividad | Añade una columna de país / ciudad a los registros de inicio de sesión |
| No bloquea el inicio de sesión | Si la consulta falla, queda vacío; una base de datos rota no deja fuera a nadie |

**No cambia el campo de país de la cuenta** — los usuarios aún pueden modificarlo a mano; el autocompletado es solo comodidad.

## Trampas

- **Mantén la base de datos actualizada**. GeoLite2 se actualiza semanalmente; si la dejas de lado, la ubicación a nivel de ciudad se desvía al cabo de seis meses. Escribe un cron que la descargue cada mes.
- **Cuando la IP pasa por una CDN, todas las direcciones son de la CDN**. Si hay Cloudflare delante, debes configurar `real_ip_header CF-Connecting-IP`, si no, todos los visitantes aparecerán en la ubicación del centro de datos de Cloudflare.
- **IPv6**: la mmdb lo soporta, pero la columna `ip_address` de la tabla de registros es `varchar(45)` — no la cambies a 15.
- **Privacidad**: la geolocalización por IP cuenta como dato personal en algunas jurisdicciones; menciónalo en la política de privacidad.

## Lista de verificación

- [ ] Se ejecutó `composer require geoip2/geoip2:^3.4`
- [ ] `data/GeoLite2-City.mmdb` existe y no tiene 0 bytes
- [ ] `/special/geoip` muestra «Listo»
- [ ] La CDN pasa la IP real
- [ ] Hay una forma de actualizar la base de datos periódicamente
