<h1>El camino de una petición</h1>

Desde que el visitante hace clic en un enlace hasta que el navegador recibe el HTML, hay en medio una docena fija de pasos. Al depurar «por qué esto no surte efecto aquí» o «por qué me llevaron a otra página», recorrerlos en orden es más rápido que esparcir `var_dump` por todas partes.

## Las etapas

| # | Dónde | Qué ocurre |
| --- | --- | --- |
| 1 | nginx | Los archivos estáticos se envían directamente; `try_files` entrega el resto de las peticiones a `public/index.php` |
| 2 | `public/index.php` | Comprueba si el sitio está instalado; si no, 302 a `/nomen-install/` |
| 3 | Igual que arriba | Carga `src/I18n.php`; el `t()` global se define aquí |
| 4 | Igual que arriba | Emite las cabeceras de seguridad de la respuesta (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | Lee las cookies, restaura la sesión y decide si renovarla según `login_ttl` / `login_max_ttl` |
| 6 | `I18n::init()` | Fija el idioma: `?lang` \> preferencia de la cuenta \> cookie \> navegador \> idioma por defecto del sitio |
| 7 | `Plugins::boot()` | Lee `config/plugins.php`, valida `requires`, registra autoload / hooks / páginas especiales / páginas de administración / puntos de montaje y luego llama al `boot` de cada plugin |
| 8 | `Nav::add()` del núcleo, etc. | Registra la navegación del núcleo y los menús de administración |
| 9 | Las dos compuertas | Correo no verificado → `/activate`; modo de recuperación → `/recovery/secure` |
| 10 | `new Router()` | Las rutas de los plugins se cargan primero y las del núcleo después (ganan las del núcleo con el mismo nombre); las rutas de las páginas de administración de los plugins van antes que las del núcleo |
| 11 | `Router::dispatch()` | Coincidencia exacta → coincidencia con parámetros → 404 si ninguna acierta |
| 12 | Controlador | Consulta la base de datos, verifica CSRF y prepara los datos |
| 13 | `Response::view()` | `Skins::template()` busca una plantilla → la renderiza en `$content` → `Skins::layoutFile()` busca un diseño → emite la salida |
| 14 | `Url::filterHtml()` | Reescribe los enlaces internos en el modo sin URLs amigables y luego entrega al navegador |

## Las dos compuertas (paso 9)

Ambas se ejecutan **antes** del enrutado, así que las páginas de los plugins también están bajo su jurisdicción.

**La compuerta de verificación de correo**: una cuenta que ha iniciado sesión pero no ha verificado ni una sola dirección de entrega recibe un 302 a `/activate`, salvo en las páginas que pertenecen al propio flujo de activación. La lista blanca es `/activate*`, `/logout`, `/settings/emails/verify*`.

Dos excepciones no se bloquean:

- `/nomen-api*`: la API del sitio decide los permisos por token por sí misma; si la redirigieran a la página de activación, ya no podría accederse mediante programación.
- `/.well-known/openid-configuration` y `/oidc/*`: el documento de descubrimiento y las claves públicas de OIDC deben ser accesibles de forma anónima.

**La compuerta del modo de recuperación**: una vez que una cuenta entra en el flujo de recuperación segura, todos los **GET de tipo página** se redirigen a `/recovery/secure`; solo pasan `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout` y `/captcha`.

POST / AJAX no se bloquean — las acciones de recuperación son POST en sí mismas; si se bloquearan, los endpoints dejarían de servir.

Para comprobar estos dos estados tú mismo dentro de un plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## Orden de las rutas

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

Las rutas de los plugins se registran primero, pero el registro posterior del núcleo las sobrescribe con **rutas exactas del mismo nombre**. Así que:

- Los plugins no pueden tapar las entradas del núcleo como `/login` y `/oauth/*` — es intencionado;
- A la inversa, un plugin podría usar una ruta comodín muy amplia para capturar una gran cantidad de direcciones — no lo hagas.

## Renderizado

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: skin actual → skin por defecto → `templates/` del núcleo.
1. Tras `extract($data)`, la plantilla se `require` y se almacena en búfer en `$content`.
1. `Skins::layoutFile('default')`: skin actual → **skin por defecto** (no hay respaldo del núcleo, así que un skin debe incluir los tres diseños).
1. La salida del diseño en búfer pasa entera por `Url::filterHtml()` — solo reescribe los enlaces internos en el modo sin URLs amigables.

`Response::viewPartial()` pasa por los pasos uno y dos, no envuelve ningún diseño y devuelve una cadena directamente. Los plugins lo usan para ensamblar sus propios fragmentos.

## En qué paso se ejecutan los hooks

| Hook | Cuándo |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | En el controlador, alrededor de los cambios de sesión |
| `nav.items` | Cuando el diseño llama a `Nav::items()` |
| `layout.head` / `layout.body.start` / `layout.body.end` | Mientras se renderiza el diseño (llamado por el skin) |
| `footer.links` / `footer.html` | En `Footer::render()` |
| `homepage.sections` / `homepage.links` | Al renderizar la página de inicio |
| `admin.*` | Antes de que `/api/admin/*` devuelva datos |
| `meta.tags` | Después de ensamblar el meta del head |

La lista completa está en [Referencia de hooks](../hooks/index.nomen).

## El orden para depurar

Cuando algo falla, primero localiza el paso:

| Síntoma | Aproximadamente en qué paso |
| --- | --- |
| 302 constante a `/activate` | Paso 9, la compuerta de correo |
| 302 constante a `/recovery/secure` | Paso 9, modo de recuperación |
| 404 pero la dirección es correcta | El paso 11 no hizo coincidir nada (¿ruta del plugin sin registrar? ¿URLs amigables sin configurar?) |
| 500 y la página solo tiene texto plano | Respaldo de `ErrorPage`; revisa el registro de errores |
| Los estilos no se cargan | Paso 1 (nginx interceptó `/plugin-assets/`) o paso 13 (recursos sin registrar) |
| Todos los enlaces internos se volvieron `?page=` | El modo sin URLs amigables está activo; es normal |
