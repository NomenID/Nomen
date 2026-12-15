<h1>Resumen de configuración</h1>

La configuración tiene tres capas, de mayor a menor prioridad:

```
.env  →  config/installed.php  →  valores literales en config/*.php
```

Archivos como `config/app.php` leen primero `.env`, luego `installed.php`, y solo usan los valores predeterminados escritos en el archivo si ninguno existe. Lo que cambia la página «Ajustes» del panel de administración se guarda en la tabla `site_settings` de la base de datos, con **mayor** prioridad que las tres capas anteriores (es una anulación en tiempo de ejecución).

## Qué gestiona cada una de las tres ubicaciones

| Ubicación | Quién lo cambia | ¿Entra en git? |
| --- | --- | --- |
| `.env` | operaciones (ops), a mano | no (lo bloquea `.gitignore`) |
| `config/installed.php` | lo genera el instalador, luego se edita a mano | no (se excluye en el despliegue) |
| `config/*.php` | los desarrolladores / administradores del sitio editan los valores predeterminados | sí |
| `config/autoupdate.php` | el administrador configura la fuente de actualizaciones / copias de seguridad / horario | la plantilla sí; la versión modificada por el sitio se conserva al actualizar |
| `config/passwords.php` | algoritmo de hash de contraseñas / parámetros / política de actualización | la plantilla sí; la versión modificada por el sitio se conserva al actualizar |
| «Ajustes» del panel de administración | administrador del sitio | en la base de datos |

**Excluye `config/installed.php` y `.env` al actualizar**; si no, es como reinstalar; los sitios que modificaron `config/autoupdate.php` deberían también excluirlo (la actualización automática no lo sobrescribe por sí sola).

Archivos de configuración opcionales (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **usan valores predeterminados integrados si faltan** sin dar error; `config/app.php` (incluida la conexión a la base de datos) y `installed.php` siguen siendo obligatorios.

## Modificaciones locales del sitio: `config/NomenModification.php`

Cuando no quieras escribir un plugin para un cambio pequeño, pon el código en este archivo. Se ejecuta después de cargar los plugins y puede usar `Nomen\Src\Hooks::add()` y `Nomen\Src\Nav::add()` directamente — los hooks y la navegación funcionan igual que en los plugins. Las actualizaciones no lo sobrescriben (como con otros `config/*.php`, se conserva la versión del sitio).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

Los elementos de navegación se registran antes de la navegación del núcleo; los que tienen el mismo nombre que elementos del núcleo los asume el núcleo. Para cambiar el texto / la visibilidad de un elemento de navegación del núcleo, usa el hook `nav.items`. Este archivo se ejecuta temprano en la petición; no le pongas salidas, trabajo pesado ni lógica que dependa del estado de inicio de sesión.

## Dominio externo para recursos subidos

Los avatares, los iconos de aplicaciones e inicio de sesión y los adjuntos de recuperación de cuentas usan por defecto `/assets/...` de este sitio. Si quieres que los navegadores carguen estos archivos desde otro dominio, configúralo en `config/assets.php`:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` solo cambia el dominio y conserva la ruta `/assets/<type>/...`; `types` reemplaza todo el prefijo de un tipo (si no, se usa `base_url`). Nomen solo cambia los enlaces generados; **los archivos siguen en este sitio**: tendrás que replicar, hacer proxy inverso o sincronizar las carpetas correspondientes de `public/assets/` a ese dominio, incluidos los archivos nuevos, o darán 404. Se recomienda HTTPS para el dominio externo: la CSP predeterminada `img-src` solo permite `https:`; un dominio http quedará bloqueado por el navegador al pasar a enforce. Los avatares que ya son enlaces `http(s)://` se mantienen tal cual y no usan el dominio externo. Los plugins pueden reescribir las URL con los hooks `asset.*`; consulta la referencia de hooks.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 caracteres aleatorios>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<contraseña>
# Para SQLite usa esta línea, con driver en sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<contraseña>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**Un `.env` con CRLF está bien** (se recorta al analizarlo), pero no pongas espacios en los valores fuera de las comillas.

## installed.php

Lo que escribe el instalador, más o menos:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 caracteres aleatorios>',
    'secret' => '<aleatorio>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

Unas cuantas claves fáciles de pasar por alto:

| Clave | Descripción |
| --- | --- |
| `app.base_url` | canonical, `redirect_uri` de OAuth y enlaces de correo lo usan todo — **cambiar el dominio exige cambiarlo aquí** |
| `app.pretty_urls` | `false` usa `index.php?page=`; actívalo cuando no haya URLs amigables configuradas |
| `app.features` | las funciones opcionales `guardians` / `country`, desactivadas por defecto |
| `pepper` | participa en el hash de contraseñas; **no lo cambies nunca una vez que existan usuarios** |
| `redis.db` | cuando varios programas comparten un Redis, asigna a cada sitio su propia base |

## config/\*.php

La explicación detallada de cada clave de cada archivo tiene sus propias páginas en [referencia de configuración](config/index.nomen). Aquí solo cómo cambiarlos:

```php
// config/brand.php: editar los valores predeterminados
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

Editar los literales aquí solo afecta al caso «no existe ninguna de las dos primeras capas». Los valores ya fijados en el panel de administración no se sobrescriben retroactivamente.

## Ajustes de administración

Administración → página «Ajustes», se escribe en `site_settings`:

| Clave | Descripción |
| --- | --- |
| `security.login_2fa` | política de verificación en dos pasos de todo el sitio |
| `cache.backend` | backend de caché |
| `api.nomen_api` | interruptor principal de la API del sitio |
| `homepage.*` | modo de la página de inicio, título, botones, enlaces |
| `login.method_*` | interruptores de los cinco métodos de inicio de sesión |
| `security.2fa_method_*` | interruptores de los métodos de verificación en dos pasos (`oauth_<slug>` corresponde a proveedores externos) |

Los cambios de administración surten efecto **inmediatamente** (la siguiente petición lee la base de datos); no hace falta recargar PHP.

## Cuándo surten efecto los cambios

| Qué cambió | Cómo surte efecto |
| --- | --- |
| `.env` / `config/*.php` | siguiente petición. Con opcache activo y verificación de marca de tiempo desactivada, recarga PHP-FPM |
| Ajustes de administración | siguiente petición |
| Frontend `frontend/` | reconstruir (`npm run build`); nada que hacer si se despliega desde un paquete de versión |
| Skin / plugin | siguiente petición |
| nginx | primero `nginx -t`, luego `reload` |

## Verificar que la configuración surtió efecto

```bash
# La versión que realmente corre en este sitio
curl -s https://your-site.example/api/version

# La fuente oficial de versiones (plugin official; solo el sitio oficial la tiene)
curl -s https://nomenid.org/official-api/releases/latest

# La página de versión muestra el nombre del sitio, el skin y el idioma
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

Cuando una mala configuración impide arrancar el sitio, activa `APP_DEBUG=1` temporalmente (**apágalo en cuanto termines de verificar**) para ver exactamente qué archivo y línea.

## Trampas

- **Cambié `config/app.php` pero no surte efecto**: hay una clave con el mismo nombre en `.env` o `installed.php` (prioridad más alta).
- **Cambié el dominio solo en nginx**: `base_url` intacto, así que las llamadas de inicio de sesión y los enlaces de correo apuntan todos al dominio antiguo.
- **`config('app.pepper')` no devuelve nada**: los archivos de configuración se incluyen enteros con `require`; lee las claves con `$config['pepper']`.
- **`installed.php` sobrescrito por un paquete de actualización**: es una reinstalación — la base de datos no conecta y el `pepper` cambió.

## Lista de verificación

- [ ] `.env` y `installed.php` están ambos en las copias de seguridad
- [ ] `base_url` coincide con la dirección real (incluido https)
- [ ] `APP_PEPPER` guardado en un lugar seguro
- [ ] `APP_DEBUG` desactivado en producción
- [ ] Tras cambiar la configuración, verificado con `/api/version`
