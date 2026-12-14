<h1>Ganchos</h1>

Los ganchos son puntos de extensión que el núcleo abre por propia iniciativa, y hay dos tipos: `run` es «ha ocurrido algo, avisa», y `filter` es «este valor todavía puedes cambiarlo».

**El núcleo sigue decidiendo si algo «pasa», como la verificación de contraseña, la verificación en dos pasos y la revisión de recuperación**; los plugins no pueden eximir a un usuario de la verificación. Cuando necesites decidir «¿conviene frenar este inicio de sesión?» según el IP, el dispositivo o el nivel de riesgo, usa `auth.login.pre` / `auth.register.pre`: solo pueden permitir, rechazar o exigir una verificación humana adicional; no reciben la contraseña y tampoco pueden saltarse el segundo factor.

## Dos tipos de semántica

|  | Lo que recibe el callback | Lo que devuelve | A quién afecta |
| --- | --- | --- | --- |
| `run` | Parámetros del evento | `null` / `true` continúa, `false` interrumpe | Solo a los callbacks posteriores |
| `filter` | Valor actual + parámetros de contexto | `null` no cambia nada, cualquier otro valor lo reemplaza | Al resultado que obtiene el núcleo |

Los callbacks de `run` **solo pueden devolver `null`, `true` o `false`**. Devolver cualquier otro valor, como un array o una cadena, lanza `UnexpectedValueException` y toda la petición termina en 500: es la trampa más fácil de pisar, y escribir `return $this->log(...)` es exactamente el error.

Los eventos de `run` se pueden interrumpir por defecto (el primer callback que devuelva `false` detiene todos los posteriores). En un evento declarado como `abortable: false`, devolver `false` lanza directamente una `RuntimeException`.

## Registrarlo en el manifiesto

Hay tres formas de escribirlo; la prioridad por defecto es 10 y cuanto menor sea el número, antes se ejecuta:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

También se puede escribir en el código (dentro de `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

Si se puede expresar en el manifiesto, no hace falta escribir código: los registros hechos en el código son más difíciles de encontrar y, al depurar, hay que mirar en dos sitios.

## Quitar o reemplazar callbacks de otros

Los plugins no necesitan modificar el código de los demás: quien cargue después puede quitar lo que otro haya colgado:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` devuelve si realmente se ha quitado. Los nombres antiguos registrados con alias (`Hooks::alias()`) se tienen en cuenta a la vez; no hace falta quitarlos en dos sitios.

Reemplazar el comportamiento del núcleo consiste en colgar tu propia implementación en `Hooks::EARLY` y luego quitar con `remove()` el callback del núcleo. La procedencia de los callbacks del núcleo se marca como `core`, y `php bin/nomen hooks` te muestra quién está en cada evento.

Constantes de prioridad: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). También puedes escribir el número directamente.

## Detectar el contexto dentro del callback

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: número de veces que se ha disparado en la petición actual, incluida la vez que fue interrumpida.
- `Hooks::doing($event)`: si estás dentro de la pila de callbacks de este evento (útil cuando hay disparos anidados).
- `Hooks::current()`: nombre del evento que se está ejecutando; fuera de un callback devuelve `null`.

## all: un gancho que ve todos los eventos

Para depurar, hacer seguimiento o recopilar estadísticas no hace falta colgarse evento por evento:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Se llama antes de que se dispare cada evento y recibe el nombre del evento y el array de argumentos. **El valor de retorno siempre se ignora** y tampoco puede interrumpir: para cambiar valores, cuelga el evento concreto. `all` no vuelve a disparar `all`, así que no hay recursión.

## Cómo se escribe un filter

El primer argumento es el valor actual y los siguientes son el contexto:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

Devolver `null` significa que no cambias nada. Si quieres «que otros cambien primero y yo hago el remate final», pon un `priority` mayor.

**El valor de retorno de `filter` se usa tal cual**, así que al meter cadenas en ganchos como `meta.tags` o `layout.head`, la entrada de usuario que contengan debes escaparla tú mismo: `htmlspecialchars()`.

## Algunos de los más usados

### `auth.notice` / `homepage.sections`: meter contenido en las páginas

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` se coloca bajo la cabecera de las páginas de inicio de sesión y de registro, y funciona en las dos rutas de renderizado (PHP y Vue); es el sitio más cómodo para «colgar un aviso». `homepage.sections` es un array: devuelve un array de fragmentos HTML que se añaden al final del cuerpo de la página de inicio por defecto.

### `nav.items`: añadir enlaces a la navegación

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

El layout PHP y la carcasa Vue comparten este resultado: lo añades una vez y aparece en ambos lados. `href` debe ser una dirección interna del sitio o una dirección absoluta completa.

### `user.registered` / `user.login.succeeded`: guardar tu propio registro

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

En un callback de `run`, **no tener valor de retorno** equivale a devolver `null`; no escribas expresiones distintas de `return true;`.

### `meta.tags`: añadir etiquetas meta

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Las que empiezan por `og:` se emiten con `property` y el resto con `name`. Los valores se escapan una vez.

### `oauth.authorize.quick`: saltarse la página de confirmación

Es un gancho de estrategia de producto y el primer argumento que recibe es `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

La cadena devuelta se envía a la aplicación integrada como el parámetro `spicallogin`, así que no pongas información del usuario dentro. La lógica de decisión debes escribirla tú mismo con claridad, y devolver `null` por defecto es lo más seguro.

Las aplicaciones ya autorizadas se redirigen directamente (el usuario ya hizo clic en aceptar antes); las que aún no se han autorizado muestran primero una página intermedia (animación de la marca de verificación) y luego se envían automáticamente, la página intermedia no lleva `spicallogin`, para que la aplicación integrada no muestre otro aviso.

### `oauth.authorize.quick.settings`: la entrada de ajustes de la página intermedia

La página intermedia dice «puedes desactivar el inicio de sesión rápido en los ajustes en cualquier momento»; este gancho decide a dónde apunta el enlace:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Solo se dispara cuando `oauth.authorize.quick` ha aprobado el inicio de sesión rápido y hay que renderizar la página intermedia. El núcleo no fija en duro la dirección de la página de ajustes de ningún plugin.

### `oauth.scopes`: el plugin aporta su propio scope

Devuelve la tabla completa de «scope =\> descripción en la página de autorización». El núcleo incluye `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`; el plugin solo tiene que añadir sus propias entradas. La página de autorización, el registro de aplicaciones y el documento de descubrimiento de OIDC lo leen todo junto:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

El scope solo decide «si se puede obtener»; los datos hay que añadirlos tú mismo en `userinfo.claims` (`/api/userinfo`) o en `oidc.claims` (id\_token). Además, la aplicación debe marcar este scope al registrarse; si no, se descartará en la petición de autorización.

## Control de riesgos de inicio de sesión / registro: `auth.login.pre` / `auth.register.pre`

Estos dos son ganchos de «frenar de paso» y devuelven un array:

| Clave | Descripción |
| --- | --- |
| `decision` | `allow` (permitir), `block` (rechazar), `challenge` (exigir verificación humana), `degraded` (el servicio del que depende no está disponible) |
| `message` | El texto final que se muestra al usuario; si se deja vacío, el núcleo usa su texto de respaldo integrado |
| `payload` | Solo se incluye en las respuestas de error de AJAX, para que el frontend lo procese por su cuenta (por ejemplo, disparar una prueba de trabajo) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` cubre la contraseña, el código de verificación por correo y el inicio de sesión de terceros; `auth.register.pre` cubre la página de registro del núcleo y la primera creación de cuenta de terceros. `context` trae `identifier`, `accounts` (solo `id` / `username` / `email`), `ip` y `user_agent`; **no incluye la contraseña**. Devolver `challenge` hará que este cliente exija un captcha de imagen en el siguiente intento.

Cuando el propio servicio de control de riesgos no esté disponible, debes elegir una estrategia explícita: devolver `allow` (permitir) o `degraded` (rechazar e indicar que el servicio no está disponible). No dejes que las excepciones se escapen fuera del gancho: eso pondría el inicio de sesión de todo el mundo en un 500.

Para registrar los intentos fallidos o informar del resultado del control de riesgos, usa `auth.login.failed` (`message, userId, context`). Para el inicio de sesión correcto usa `user.login.succeeded` y para el registro correcto, `user.registered`.

`auth.page` (`page, context`) se dispara antes de renderizar las páginas de inicio de sesión, registro y clave temporal; sirve para colocar cookies de dispositivo o preajustar el estado del desafío. Solo se ejecuta cuando estas páginas se renderizan de verdad, no en cada petición.

## Interceptar el flujo de contraseña / recuperación: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Estos tres ganchos usan la misma forma de decisión que el control de riesgos de inicio de sesión, pero **no tienen `challenge`**: los flujos de contraseña y recuperación no tienen entrada de verificación humana. `decision` solo puede ser `allow` (permitir), `block` (detener esta operación) o `degraded` (el servicio del que depende no está disponible); `message` es el texto final y `payload` solo se incluye en las respuestas de error de AJAX.

`user.password.change.pre` se dispara antes de escribir el nuevo hash de la contraseña y cubre cuatro entradas, que se distinguen por `context.source`: `settings` (cambio de contraseña en la página de ajustes), `recovery` (cambio de contraseña en el flujo de recuperación), `email_code` (restablecimiento con el código de verificación del correo), `admin` (restablecimiento por el administrador; además trae `admin_id` / `admin_username`). `context.new_password` es la **nueva contraseña en texto plano**, útil para compararla contra contraseñas débiles o bases de datos de fugas; el plugin debe tener cuidado de no escribirla en los registros. Las comprobaciones de longitud, confirmación y contraseña anterior del núcleo ya se han ejecutado antes de este punto; el plugin intercepta los casos de «la validación pasa, pero la política no lo permite».

`recovery.submit.pre` se dispara antes de guardar la apelación de recuperación en la base de datos y de enviar la notificación; `context` trae `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip` y `user_agent`. Si se intercepta, se vuelve a la página de apelación conservando lo ya rellenado y no se genera ningún ticket.

`recovery.review.pre` se dispara antes de que el administrador apruebe, rechace o reenvíe el enlace de recuperación; `context.action` es `approve` / `reject` / `resend`, y además trae `request` (la fila del ticket), `user` (la fila de la cuenta), `admin_id`, `admin_username` y `note`. Sirve para políticas de sitio como «los tickets de alto riesgo deben ser revisados por dos personas».

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## Verificación humana: `auth.human_check`

Si el sitio quiere sustituir el captcha aritmético del núcleo por esquemas como PoW o desafíos de terceros, usa este filter:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: si esta vez hace falta captcha; con `false` la página no muestra el campo de entrada.
- `verified`: el plugin ya ha completado la verificación humana; con `true` el núcleo no vuelve a comprobar el captcha.
- `context.page` es `login` / `register`, y `context.stage` es `render` (al renderizar la página) / `verify` (al enviar).
- El valor por defecto es el comportamiento original del núcleo: el inicio de sesión se decide por la frecuencia del IP y el registro siempre lo exige. Devolver algo que no sea un array, o lanzar una excepción, se trata como el valor por defecto.

## SEO y cabeceras de respuesta

### `meta.robots`: controlar noindex

Devuelve un array de directivas. El layout del panel ya es `noindex, nofollow` por defecto; para las demás páginas se puede decidir según la ruta:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

Las directivas se unen en `<meta name="robots" content="noindex, nofollow">`; un array vacío significa que no se emite esta línea. `meta.tags` también puede cambiar `robots`, pero `meta.robots` es más explícito; cuando se decide por ruta, es mejor usarlo.

### `http.headers`: cabeceras de respuesta como CSP o HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` es `view` / `json` / `redirect`. El array de valores se envía como varias cabeceras del mismo nombre; los saltos de línea del nombre y del valor de la cabecera se eliminan.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): antes de emitir el HTML completo de la página; sirve para inyectar scripts de analítica o cambiar enlaces de forma uniforme.
- `robots.txt` (`body`): devuelve el cuerpo completo; puedes añadir `Disallow`.
- `sitemap.xml` (`xml`): devuelve el XML completo.

## Ciclo de vida de la petición

Estos ganchos no se ocupan de una función concreta; ofrecen las costuras del **propio request**:

| Gancho | Tipo | Parámetros | Uso |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | Antes de la coincidencia de rutas; devolver `false` significa que ya has emitido la respuesta y no se sigue buscando |
| `route.not_found` | run | `method, path` | Cuando ninguna ruta coincide, antes del 404 unificado; devolver `false` significa que lo has gestionado |
| `api.request` | filter | `params` | Después de fusionar los parámetros de `/nomen-api` y antes de la validación; permite cambiar los parámetros |
| `api.response` | filter | `data` | Antes de codificar la respuesta normal de `/nomen-api` |

`request.before` sirve para páginas de mantenimiento, bloqueo por IP o redirecciones de todo el sitio; `route.not_found` sirve para enlaces permanentes personalizados o redirecciones de direcciones antiguas. Cuando ambos devuelven `false`, **debes enviar tú mismo la respuesta** (vale `Response::redirect()` / `Response::view()` / `echo`); si no, el visitante verá un 200 en blanco.

## Avisos de cambios en la cuenta

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`), `user.deleted` (`userId, username, email`) se disparan cuando la acción correspondiente se ha completado correctamente. `source` es `settings` / `recovery` / `email_code`; úsalo cuando necesites distinguir el origen del cambio de contraseña. El gancho del avatar da el nombre del archivo, sin el prefijo `/assets/avatars/`. Estos ganchos se ejecutan después de la escritura en la base de datos; el de borrado de cuenta, antes del borrado.

## Ganchos propios del plugin

Un plugin también puede abrir sus propios ganchos para que otros plugins se enganchen. Primero se declaran en `plugin.json`:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

Si el valor es una cadena, es una descripción; si es un objeto, puede llevar `type` (`run` / `filter`), `args` y `since`.

Reglas:

- El nombre del gancho debe empezar por el slug del plugin seguido de un punto (`bookmarks.`); el núcleo registra en el log los nombres que no cumplan la regla y los salta.
- La declaración solo registra; el disparo real sigue siendo llamar a `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- También se puede registrar con código dentro de `boot`; el efecto es el mismo:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Los demás plugins lo suscriben como un gancho normal, ya sea en la sección `hooks` del manifiesto o en `boot`.
- `php bin/nomen hooks` lista el catálogo de ganchos del núcleo (tipo, parámetros), los oyentes en **tiempo de ejecución**, qué ganchos declara cada plugin y cuáles están en desuso; `php bin/nomen hooks bookmarks.saved` muestra el tipo, los parámetros y los oyentes de un solo gancho. El catálogo del núcleo lo proporciona `src/HookCatalog.php`, docgen lo genera a partir de `hooks.json` y CI comprueba que no esté obsoleto.

### Renombrar y marcar en desuso: `Hooks::alias()`

Cuando haya que cambiar el nombre de un gancho, no borres directamente el nombre antiguo: los plugins antiguos fallarían en silencio. Añade un alias:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Funciona en ambos sentidos: al disparar el nombre nuevo, los oyentes antiguos siguen ejecutándose, y al disparar el antiguo, también los nuevos; la primera vez que se usa el nombre antiguo se escribe un aviso de desuso en `error_log`. **Los parámetros deben seguir siendo compatibles**: el alias solo cambia el nombre, no el orden ni el significado de los parámetros.

## Todos los ganchos

La lista completa agrupada por dominio (tipo, parámetros, momento, archivo que lo dispara) está en [la referencia de ganchos](../hooks/index.nomen). Esa lista se genera automáticamente: si se elimina un gancho en el código y la documentación no se actualiza, CI dará error.

## Depuración

Primero confirma que el plugin está cargado:

```bash
php bin/nomen plugins list
```

Después mira si el gancho se ha registrado. La forma más rápida es escribir temporalmente en la primera línea de tu callback:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` escribe en el registro de errores del servidor y no aparece en la página. Acuérdate de borrarlo al terminar de depurar.

Si un gancho no tiene efecto en las páginas renderizadas por Vue, primero distingue qué ruta de renderizado es: `auth.notice` recorre ambas, mientras que la tanda de `admin.*` solo afecta a los datos que devuelve `/api/admin/*`; la caché de la página o el estado del frontend pueden hacerte creer que no ha surtido efecto.
