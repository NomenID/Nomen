<h1>Actualización automática</h1>

La actualización automática está activada por defecto: la fuente de actualización apunta a la fuente de publicación oficial, el interruptor general del panel está activado por defecto y, una vez que el programador del panel está en marcha, comprueba cada 12 horas. Por defecto solo se instala automáticamente la última parte (patch); la segunda / primera parte solo se notifica. `config/autoupdate.php` pertenece al propio sitio; la actualización automática y los paquetes de actualización no sobrescriben la configuración existente.

> ⚠️ **Si tienes necesidades especiales, desactiva primero la actualización automática.** Por ejemplo, si el sitio tiene directorios personalizados, una base de datos no estándar, directorios de carga adicionales o requisitos de copia de seguridad especiales: primero desactiva el interruptor general en el panel, ajusta `config/autoupdate.php`, ejecuta `php bin/nomen update check` para confirmar que se puede leer la fuente de publicación y, después, decide si quieres volver a activarla o cambiar el flujo de actualización. No cambies la configuración mientras la actualización automática está en marcha.

## Fuente de actualización

`feed` vacío usa la fuente de publicación oficial; solo con `'off'` se desactiva por completo la comprobación de actualizaciones:

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

Si un sitio antiguo que se actualiza todavía tiene `'feed' => ''` en el archivo, tras la actualización también comprobará contra la fuente oficial; no hace falta cambiarlo a mano.

También se puede sobrescribir con variables de entorno:

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` solo informa de la versión que el sitio está ejecutando realmente. La información de publicación oficial la proporciona el plugin `official` en el sitio oficial mediante `/official-api/releases/latest`, que lee `data/releases.json` del sitio oficial; los sitios normales no tienen este endpoint por defecto, solo hay que apuntar `feed` a la dirección oficial (también se puede apuntar a cualquier JSON estático con el mismo formato). El sitio oficial debe instalar y activar el plugin `official`; los sitios normales no lo necesitan. Este plugin **no se distribuye con el paquete de lanzamiento del núcleo**; el endpoint y el archivo de respuesta se escriben a mano en el `config/plugins/official.json` del propio sitio oficial:

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

Al publicar solo se modifica `data/releases.json`; el plugin en sí no se toca.

## Ámbito permitido para la actualización automática

`scope` por defecto es `patch`: **solo permite cambios en la última parte** (`1.7.0 → 1.7.1`).

| Valor | Instalación automática permitida |
| --- | --- |
| `patch` (predeterminado) | Solo permite `x.y.z → x.y.z+1` |
| `minor` | También permite la segunda parte (`1.7 → 1.8`) |
| `major` | También permite la primera parte (`1.x → 2.0`) |

Los cambios de segunda / primera parte solo se notifican por defecto y no se instalan automáticamente; para permitirlos, cambia explícitamente `scope` en la configuración o define la variable de entorno `NOMEN_UPDATE_SCOPE`. Es el mismo planteamiento que el de WordPress («las versiones de seguridad / menores se instalan automáticamente, las mayores son opt-in»), solo que por defecto es más conservador.

## Prioridad

La fuente de publicación asigna a cada lanzamiento una `priority`:

| Prioridad | Significado | Comportamiento |
| --- | --- | --- |
| `security` | Corrección de seguridad | Se salta la ventana de mantenimiento y se instala de inmediato |
| `critical` | Problema grave | Se salta la ventana de mantenimiento y se instala de inmediato |
| `normal` (predeterminada) | Corrección habitual | Se instala dentro de la ventana de mantenimiento |
| `feature` | Actualización de funcionalidad | Solo se notifica por defecto; solo se instala automáticamente si `min_priority` se define como `feature` |

`min_priority` por defecto es `normal`, así que `feature` no se instala automáticamente.

## Plan propio de cada sitio

Todo se escribe en `config/autoupdate.php`:

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

Si `window` está vacío, ninguna de las dos modalidades restringe el momento de la instalación (por defecto se puede instalar en cualquier momento). `window_mode` por defecto es `allow`; para invertirlo escribe `deny`, por ejemplo `window => '09:00-18:00', window_mode => 'deny'` significa que no se instala durante la jornada laboral.

El tiempo se calcula según la zona horaria de PHP (`date_default_timezone_get()`). `security` / `critical` no están sujetos a la ventana.

El programador invoca `update.check` una vez por hora y es él quien decide si esta vez hay que comprobar de verdad; sin cron configurado no se ejecuta automáticamente, y el panel lo avisa.

## Copia de seguridad: si la copia falla, no hay actualización

Antes de actualizar se hacen dos copias de seguridad; si cualquiera de ellas falla, el proceso se detiene y no se tocan los archivos del sitio:

- **Base de datos**: usa la lógica de `php bin/nomen backup` (SQLite con `VACUUM INTO`, MySQL con `mysqldump`); los archivos quedan en `data/backups/` con permisos `0600`. Un tiempo de espera agotado (300 segundos por defecto) también detiene el proceso.
- **Archivos**: `data/updates/backup-<versión-anterior>-<fecha>.zip`, que incluye al menos:
  - Los archivos de programa que se sobrescribirán / eliminarán;
  - Todo `config/` (incluye `installed.php`, `plugins.php`, `skins.php` y `autoupdate.php`);
  - `.env`, `public/.user.ini` y `public/assets/brand/`;
  - `plugins/`, `skins/` y `templates/`;
  - Avatares / documentos de verificación / iconos de desarrollador (se pueden desactivar con `backup.uploads`);
  - `data/oidc-key.json`, `data/build.json`, etc.
- El paquete de copia se vuelve a abrir para verificar su integridad: el número de entradas y la lista de archivos deben coincidir; si el tamaño supera `backup.max_mb` (512 MB por defecto), se detiene para no llenar el disco.
- Los archivos adicionales propios del sitio se añaden con `backup.extra` y se excluyen con `backup.exclude`.

### Proteger los archivos propios del sitio: `protect`

La actualización solo reconoce dos tipos de archivos: los **archivos de programa** siguen a la versión, y los **archivos privados del sitio** no se tocan nunca. Estos últimos se definen en `src/PackageRules.php` e incluyen `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, los directorios de carga y `public/.user.ini`. La actualización automática y `bin/nomen deploy` usan las mismas reglas.

Además de eso, si has puesto en el sitio cosas que el programa no conoce —plantillas de portada personalizadas `config/home-<slug>.php`, dependencias PHP instaladas a mano, páginas estáticas propias—, **escríbelas en `protect` de `config/autoupdate.php`**:

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Escribir un directorio protege todo el subárbol. Las rutas en `protect` no se sobrescriben ni se eliminan durante la actualización.

`vendor/`, `composer.json`, `composer.lock`, los demás archivos bajo `config/` y `public/assets/brand/` son «se conservan si existen»; solo se añade lo que falta, así que las dependencias instaladas a mano no desaparecen por una actualización. Lo único que sigue a la nueva versión es `config/app.php` (es como se distribuyen el número de versión y las nuevas claves de configuración).

**Estas reglas son para la lógica de instalación de paquetes.** Si omites `bin/nomen deploy` y usas `rsync --delete`, no reconoce `protect` y los archivos privados del sitio se eliminarán igualmente. O usa `bin/nomen deploy`, o genera los parámetros de rsync con `php bin/nomen deploy:exclude`.

**La reversión solo restaura los archivos de programa.** Las migraciones de base de datos son incrementales y no se revierten automáticamente; si una migración falla, se restaura la copia de seguridad de la base de datos anterior a la actualización desde `data/backups/`. Las copias pueden contener hashes de contraseñas y claves; no las pongas en la raíz web ni las compartas. Las copias de seguridad de la base de datos no se limpian automáticamente; limpia `data/backups/` a mano periódicamente.

## Qué hace una actualización

1. Lee `config/autoupdate.php` y la fuente de publicación; compara versión, ámbito y prioridad.
1. Obtiene una política de actualización (`policy_url`, por defecto el sitio oficial) para confirmar si esta versión debe ir firmada y qué claves públicas se aceptan.
1. Descarga el paquete de publicación a `data/updates/` y verifica el SHA-256; si no hay hash disponible, lo rechaza. Si se requiere firma, toma el `.sig` del mismo directorio y verifica la firma; si no pasa, se detiene en este paso.
1. Desempaqueta de forma segura (rechaza `..`, rutas absolutas, barras invertidas, enlaces simbólicos y paquetes demasiado grandes) y comprueba la versión dentro del paquete.
1. Hace la copia de seguridad de archivos y exporta la base de datos; si falla cualquier paso, se detiene aquí.
1. Entra en modo de mantenimiento (los visitantes ven 503); sobrescribe archivos, ejecuta las migraciones del núcleo y de plugins y limpia la caché.
1. Sale del modo de mantenimiento y vuelve a consultar `/api/version` para confirmar que la nueva versión está activa.
1. Éxito: escribe el manifiesto de la actualización, registra el registro de actividad y envía el correo de éxito; fallo: revierte los archivos automáticamente y envía el correo de fallo.

Al sobrescribir se omiten las cosas propias del sitio. La lista completa está en `src/PackageRules.php`; aquí solo se da un esbozo —copiar la lista otra vez en la documentación solo añadiría otro sitio propenso a desincronizarse:

- **Nunca se sobrescriben ni se eliminan**: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, los directorios de avatares / documentos de verificación / iconos de desarrollador
- **Se conservan si existen**: `vendor/`, `composer.json`, `composer.lock`, los demás archivos bajo `config/` excepto `app.php`, `public/assets/brand/`
- **Siguen a la nueva versión**: `config/app.php` y el resto de archivos de programa no mencionados arriba

## Firma del paquete de publicación

Junto al paquete de publicación se puede colocar un `<nombre-del-paquete>.sig` cuyo contenido es una firma Ed25519:

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

La firma cubre el resumen SHA-256 del paquete, no el zip completo. Las claves públicas tienen dos orígenes: la clave pública oficial integrada en el núcleo y `trusted_keys` en `config/autoupdate.php` (claves públicas de 32 bytes en `key_id => base64`).

El núcleo integra dos: `nomen-2026` (principal, huella `9e806c401ddbb82a`) y `nomen-2027` (de reserva, huella `a03b4a1b6818728c`); la huella son los primeros 16 caracteres del SHA-256 de la clave pública. La clave de reserva no se usa normalmente; si la clave principal se filtra, entra en juego la sección siguiente «Cambio de clave / revocación».

- Si no hay ninguna clave pública configurada, se omite la verificación de firma y solo se registra una línea de log —así un origen propio no se queda bloqueado.
- Si hay claves configuradas pero la fuente de actualización no proporciona `.sig`, o la verificación falla, la actualización se detiene y no se tocan los archivos del sitio.
- Para desactivarlo del todo: define `verify_signature` como `false` (o la variable de entorno `NOMEN_UPDATE_VERIFY_SIGNATURE=0`). Al desactivarlo solo se comprueba el SHA-256, lo que equivale a confiar por completo en la fuente de actualización.
- Qué versiones deben ir firmadas y qué claves cuentan también puede ajustarlo la «política de actualización» de la siguiente sección (la política también va firmada; si no se puede cambiar, no se cambia).

El editor firma de dos maneras:

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

Si `build-dist.php` no recibe `NOMEN_SIGNING_KEY`, avisa «sin firmar» y continúa empaquetando; si ese paquete se publica, los sitios con claves configuradas rechazarán la actualización.

La clave privada se toma del archivo indicado por `NOMEN_SIGNING_KEY` (clave privada de 64 bytes en base64); no la pongas en el repositorio ni en CI. Para generar un nuevo par de claves:

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

La clave pública se pone en `trusted_keys` (o se integra en el núcleo), y la privada se guarda en el archivo indicado por `NOMEN_SIGNING_KEY`.

## Política de actualización: qué firmar y qué claves aceptar

Algunas cosas no deberían tener que esperar a que los usuarios actualicen: por ejemplo, relajar una versión a «sin firma requerida», o desactivar de inmediato una clave privada que se ha filtrado. Por eso, antes de actualizar se obtiene una política muy pequeña y **también firmada**:

```
GET https://nomenid.org/api/update-policy
```

Devuelve el propio archivo firmado, con `Cache-Control: public, max-age=1800` y ETag; si el sitio no ha firmado ninguna política, devuelve 404 y el cliente aplica el comportamiento local por defecto. Para cambiar la dirección, modifica `policy_url` en `config/autoupdate.php` (vacío u `off` = no se obtiene).

### Qué contiene la política

`php bin/nomen policy:sign` lee `data/update-policy.source.json` y escribe `data/update-policy.json`:

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| Campo | Función |
| --- | --- |
| `signed_from` | Esta versión y las posteriores deben llevar `.sig`; no se exige a las versiones antiguas inferiores |
| `unsigned` | Excepción: versiones explícitamente permitidas sin firma (por ejemplo, una versión instantánea que no dio tiempo a firmar) |
| `revoked_keys` | `key_id` revocadas; los paquetes y políticas que firmen dejan de aceptarse |
| `add_keys` | Claves públicas nuevas `key_id => base64`; se pueden añadir sin publicar una versión nueva |
| `expires_at` | Fecha de caducidad; si no se escribe, un año por defecto. Tras caducar, se decide según los valores locales por defecto |

La firma cubre el `payload` (un JSON canónico en base64), envuelto en `{"payload": "...", "sig": {...}}`. Para verificar la firma solo se usan **la clave integrada + `trusted_keys`**, no las claves que añada la propia política —la confianza no puede otorgársela a sí misma.

### Cómo lo usa el sitio

- Obtenida, verificada y sin caducar: se decide si esta versión debe ir firmada según `signed_from` / `unsigned`, y las claves se añaden o retiran según `add_keys` / `revoked_keys`.
- Si no se puede obtener, no verifica o ha caducado: se vuelve a los valores locales por defecto (si hay claves configuradas, se exige firma) y se deja una línea en el log. **La verificación no se desactiva porque la interfaz esté caída.**
- Se cachea localmente durante 6 horas (`data/updates/policy.json`); no se conecta al sitio oficial en cada comprobación.

### Cambio de clave / revocación

1. Genera una clave nueva (ver sección anterior), escribe la nueva clave pública en `add_keys` y firma una política nueva con la **clave antigua aún no revocada**.
1. Una vez que los sitios la obtienen, la clave nueva entra en la lista de confianza; el siguiente paquete se puede firmar con ella.
1. Si la clave antigua se filtra, firma otra política con la clave nueva y escribe el `key_id` antiguo en `revoked_keys`. A partir de entonces, los paquetes y políticas firmados con la clave antigua dejan de aceptarse.

El orden no se puede invertir: primero se añade la clave nueva, luego se publica el paquete firmado con ella y por último se revoca la antigua. Al revés, los sitios que aún tienen la política antigua no podrían verificar el paquete nuevo.

### Origen propio

Un espejo propio que use los paquetes oficiales puede verificar con la clave integrada; no hay que cambiar nada. Si empaquetas y publicas todo por tu cuenta, hay dos opciones:

- Firmar tu propia política: apunta `policy_url` a tu sitio, pon tus claves públicas en `trusted_keys` y firma con `php bin/nomen policy:sign`;
- O no obtenerla: define `policy_url` como `off` y se vuelve a la decisión local «si hay claves, se exige firma».

## Registros y estado

Todo está en `data/updates/`:

| Archivo | Contenido |
| --- | --- |
| `state.json` | Última comprobación, versión pendiente de instalar, fallos registrados, avisos de fin de soporte y los últimos 10 resultados |
| `update.log` | Log por líneas JSON de cada paso; al superar 2 MB rota a `.1` |
| `manifest.json` | Archivos que instaló la última actualización automática (para limpiar los antiguos en la siguiente) |
| `backup-*.zip` | Copias de seguridad de archivos; por defecto se conservan las 5 más recientes |
| `update.lock` | Solo permite un proceso de actualización a la vez |

«Ajustes → Registro de actualizaciones» en el panel es una tarjeta aparte: filtra por ERROR / WARNING / INFO (con el recuento en la etiqueta), búsqueda por palabra clave (busca a la vez en el nombre del paso y en el contenido), 100 entradas por página, las nuevas primero; «Download» devuelve el `update.log` original (incluido el `.1` rotado) para poder hacer grep directamente cuando el filtrado de la página no basta. Mientras la actualización está en marcha, el panel se refresca solo y se detiene cuando el log no recibe escrituras durante dos minutos; no se queda girando en vacío.

En CLI, usa `php bin/nomen update status` para ver las 10 últimas entradas.

## Avisos de fin de soporte

La fuente de publicación puede llevar `min_supported` (el mínimo global), `support` (por rama) y `active_until` / `security_until` (fechas límite del soporte de funcionalidad y de seguridad). Si la versión actual está por debajo de `min_supported`, o su rama ha llegado a `eol`, lo avisan tanto la tarjeta de ajustes del panel como «Salud del sitio». Las ramas en periodo de soporte de seguridad se muestran en amarillo en el apartado «Soporte de Nomen» de «Salud del sitio», con su fecha límite; en periodo de soporte de funcionalidad son verdes; si la fuente de actualización no responde, la versión es propia o el administrador ha desactivado la fuente, se muestra «No se puede determinar» sin marcarlo en rojo.

Una rama sin soporte no se empuja directamente a la última versión:

- Si tu rama aún tiene una versión superior (normalmente el último parche) → primero se instala esa; solo tras instalarla, la siguiente comprobación avisa del salto de rama.
- La actualización que salta de rama **jamás se instala automáticamente**; el panel ofrece una ruta sugerida, por ejemplo `1.7.3 → 1.8.5`, y el administrador pulsa «Actualizar ahora» o ejecuta `php bin/nomen update run`.

## Fallos y reintentos

- **Fallo de descarga, hash incorrecto, fallo de desempaquetado o disco lleno**: fallo transitorio; la primera vez no se envía correo y se reintenta automáticamente una hora después; solo tras dos fallos consecutivos se envía el correo de fallo.
- **Fallo de copia de seguridad / copia demasiado grande / fallo de exportación de la base de datos**: se detiene directamente, sin tocar archivos.
- **Fallo al sobrescribir, fallo de migración o el sitio no responde al volver a consultarlo**: descomprime automáticamente la copia para revertir y envía el correo de fallo.
- **Si la reversión también falla**: se envía un correo urgente, el panel conserva el registro del fallo y pausa el reintento automático de esa misma versión.
- Cuando se resuelva, se puede pulsar «Borrar registro de fallos» en el panel o ejecutar `php bin/nomen update reset`.

## Operaciones manuales

Cuando «Ajustes → Actualización automática» del panel detecta una versión nueva, muestra «Actualizar a x.y.z ahora». Pulsarlo solo **pone en cola**; el programador lo ejecuta en el minuto siguiente (tarea del núcleo `update.manual`) y la página sondea el progreso. La instalación manual del administrador se salta el interruptor automático, `scope`, `min_priority` y la ventana de mantenimiento, pero sigue pasando por el preflight, las copias de seguridad de archivos / base de datos y el registro de fallos; si una versión falló la última vez, primero hay que «Borrar registro de fallos». Una petición en cola se descarta si el programador no la recoge en 10 minutos.

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP sin CA / el servidor no alcanza la fuente de actualización

Algunos entornos PHP no traen los certificados CA, así que las peticiones del propio servidor a la fuente de publicación fallan (en `update.log` aparece `更新源不可达`). La opción «Comprobar con el navegador» de «Ajustes → Actualización automática» en el panel permite que el navegador lea directamente la fuente: solo envía un GET y muestra el número de versión en la página. **El resultado queda solo en la memoria de la página, no escribe nada en el sitio ni habilita «Actualizar ahora»** —la instalación sigue requiriendo que el servidor pueda acceder a la fuente de actualización. Para solucionarlo de raíz, arregla la CA de PHP: actualiza `ca-certificates` del sistema o configura `openssl.cafile` / `curl.cainfo` en `php.ini`.

La fuente de publicación (el plugin `official` del sitio oficial) devuelve `Access-Control-Allow-Origin: *` para este GET; las fuentes de terceros también deben permitir el acceso entre orígenes para que el navegador pueda leerlas.

## Formato de la fuente de publicación

Se aceptan ambas formas; el cliente decide qué conjunto de reglas usar según si `support` está presente.

**Entrada única** (formato antiguo, solo tiene una «última versión»):

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**Listado por ramas** (para cuando se mantienen varias ramas a la vez):

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` solo tiene tres valores: `active` (publicación normal), `maintenance` (solo correcciones de seguridad) y `eol` (fin de soporte; puede llevar `last` apuntando a la última versión). Desde 1.18, una rama puede escribir solo `active_until` / `security_until` (`YYYY-MM-DD`) y el cliente calcula la fase según la fecha: pasada la fecha de seguridad es `eol`, pasada la de funcionalidad es `maintenance`, y el mismo día de la fecha límite aún cuenta como soportada. Escribir explícitamente `status: eol` puede terminarla antes; `status` solo se usa cuando no hay fechas. `until` equivale a `security_until` y se deja para los clientes antiguos. Las ramas no listadas se tratan como `eol`.

Cómo elige el cliente:

| Situación actual | Qué instala | ¿Se instala automáticamente? |
| --- | --- | --- |
| Tu rama tiene una versión superior | La más alta de tu rama | Según `scope` (por defecto solo la última parte) |
| Rama `active` / `maintenance` sin versión superior | Nada | — |
| Rama `eol` o no está en `support` | La rama soportada de nivel inmediatamente superior más cercana, con ruta de actualización | **No**, solo avisa |
| Sin tabla `support` (formato antiguo) | La versión global más alta | Según `scope` |

Al publicar, usa `build-dist.php --feed=<releases.json existente>`: fusiona esta entrada en `releases`, conserva `support` y añade `min_supported` a cada lanzamiento. Cuando pasan las fechas no hay que tocar el archivo: el cliente degrada según la fecha; para terminar una rama antes de tiempo, escribe a mano `status: eol`.

Los clientes antiguos (1.9.0 y anteriores) solo toman la entrada de versión más alta al leer la lista; el comportamiento es igual que con el formato de entrada única y no se rompen con el formato nuevo.

## Dos notas de entorno

- **cron también puede ejecutarse como root**: los archivos sobrescritos se devuelven automáticamente al propietario de `public/index.php`; no acaban siendo propiedad de root.
- **Cuando opcache tiene desactivada la validación de marcas de tiempo** (`opcache.validate_timestamps=0`), tras actualizar los archivos, FPM sigue ejecutando el código antiguo; al volver a consultar se verá la versión antigua y se disparará la reversión. O activa la validación de marcas de tiempo (recomendado), o recarga PHP-FPM manualmente después de la actualización.

## Resolución de problemas

- **El panel dice que la comprobación de actualizaciones está desactivada**: `feed` en `config/autoupdate.php` se ha puesto como `'off'`, o la dirección no es una URL http(s). Basta con volver a la dirección oficial (o eliminar la entrada `feed`).
- **Siempre dice «Ya está actualizado» pero oficial ya ha publicado**: comprueba si el feed es alcanzable o ejecuta `update check` para ver el error concreto.
- **El servidor informa «更新源不可达» pero el navegador lo abre**: a PHP le falta la CA; primero arregla la CA. Temporalmente puedes usar «Comprobar con el navegador» del panel para ver la versión, pero solo avisa, no instala.
- **No llegan los correos**: el estado de correo en «Ajustes» del panel indica si está configurado; en `update.log` también hay un paso `email`.
- **El sitio da 503 tras la actualización**: primero mira si `data/maintenance.json` sigue ahí (una actualización normal lo elimina al terminar; caduca solo como máximo a los 15 minutos); luego revisa el log de errores de PHP y `data/updates/update.log`.
- **Para desactivarlo del todo**: apaga el interruptor general en el panel o pon `feed` como `'off'`; la versión ya instalada no se revierte.
