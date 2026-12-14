<h1>Proxy inverso y CDN</h1>

Estar detrás de nginx + Cloudflare es el despliegue más común. Esta página cubre «los puntos que deben ir pareados» y «dónde mirar cuando algo raro pasa».

## root apunta a public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root debe apuntar a `public/`**, no a la raíz del proyecto. En la raíz del proyecto están `config/`, `docs/` y `data/`; si se apunta mal, se pueden descargar las contraseñas y la configuración de todo el sitio.

## URLs amigables

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- Sin `try_files`: solo funciona la portada y todo `/login` da 404.
- Sin `$uri/`: las direcciones tipo directorio (`/w/`) dan 404.
- Panel BT: Configuración del sitio → URLs amigables, pega este bloque.

Los sitios que no usan URLs amigables ponen `app.pretty_urls` en `config/installed.php` en `false` y usan `index.php?page=` en su lugar.

## Dos rutas que deben dejarse pasar

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: muchos paneles traen en su vhost un `location ~ .*\.(js|css)?$` que se adelanta a PHP y busca en disco `/plugin-assets/xxx/portal.css`; si no lo encuentra, responde 404. El síntoma es «la página abre, pero todos los estilos y scripts de los plugins faltan».

El prefijo `^~` gana a la expresión regular y garantiza que llegue a PHP.

**`/.well-known/`**: el documento de descubrimiento de OIDC. Si no se deja pasar, el síntoma es «el documento de descubrimiento da 404 y todos los demás endpoints OAuth funcionan»: el integrador se queda atascado en el primer paso y parece que OIDC no está implementado.

## IP real

Las sesiones, los límites de velocidad y la protección de inicio de sesión se calculan por IP. Con un CDN delante, PHP solo ve la IP del CDN, así que todo el sitio comparte un mismo cubo de límite de velocidad.

```nginx
set_real_ip_from 173.245.48.0/20;   # Rangos de Cloudflare; complétalos según la lista oficial
real_ip_header CF-Connecting-IP;
```

Tras configurar, revisa una entrada al azar en los logs para confirmar que se registra la IP del visitante. **No te fíes del primer segmento de `X-Forwarded-For`**: el cliente puede escribir lo que quiera ahí; Cloudflare pone la IP real en `CF-Connecting-IP`.

Una trampa de los límites: `login_ip_hard_limit` es 20 por minuto. Cuando el CDN no transmite la IP real, una oficina entera iniciando sesión a la vez puede dispararlo.

## Caché

| Contenido | ¿Cachear o no? |
| --- | --- |
| Páginas HTML | No cachear (dinámicas, llevan estado de sesión) |
| `/css/*` `/js/*` `/assets/*` | Cachear, versionado con `?v=` |
| `/plugin-assets/*` | Cachear; la versión es la fecha de modificación del archivo |
| `/.well-known/*` | Basta un caché corto (5 minutos) |
| `/oauth/*` `/api/*` | Nunca cachear |

Por defecto Cloudflare cachea las respuestas cuya extensión parece un recurso estático. **Para saber si una dirección se sirve desde caché o va al origen**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# mira cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` no es un error: significa que esta petición no pasó por caché y fue al origen; `DYNAMIC` es contenido dinámico que no se cachea.

**Los 404 también se cachean** (cuando el 404 del origen lleva `Cache-Control`). Si una dirección antigua sigue dando 404 tras arreglarla, mira primero `cf-cache-status`. La forma de evitarlo es cambiar el `?v=` para que la URL cambie.

Cuando un recurso estático lleva `Set-Cookie` (algunas WAF lo añaden), CF no lo cachea. Es comportamiento de la WAF del panel, no un problema de Nomen.

## HTTPS

- HTTPS en todo el sitio, con HTTP redirigido por 301. Pon `base_url` como `https://`.
- `webauthn_origin` debe coincidir con la barra de direcciones del navegador; si no, el registro biométrico falla (`SecurityError`).
- La `redirect_uri` de OAuth también debe ser https (excepto `localhost`).

## Despliegue en subruta

**No recomendado**, pero funciona:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

Además hay que cambiar `base_url` en `config/brand.php` para que incluya `/nomen`; si no, los enlaces generados, los canónicos y los callbacks de OAuth apuntarán todos a la raíz. Muchos sitios construyen rutas absolutas y bajo una subruta es fácil que se escape una; usa un subdominio siempre que puedas.

## Permisos de archivos

```bash
chown -R www:www /www/wwwroot/<sitio>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Directorios que deben ser escribibles: `data/`, `public/assets/{avatars,recovery,develops}/` y `public/assets/skins/`.

Los archivos extraídos del paquete de la versión suelen ser 666; cámbialos todos a 644 antes de publicar.

## Intercepciones habituales del panel

- **`.user.ini` está bloqueado con `chattr +i`**: `rsync --delete` reporta entonces el error 23; exclúyelo al desplegar.
- **Las reglas de archivos sensibles bloquean por terminación**: direcciones como `/license` o `/w/changelog` pueden caer bajo esas reglas — la página tiene contenido pero el código de estado es 404. El permiso se pone en la extension conf del sitio.
- **El panel reescribe el vhost**: después de cambiar ajustes del sitio en el panel, vuelve a `grep` para ver si los bloques de arriba siguen ahí.

## Lista de verificación

- [ ] root apunta a `public/`
- [ ] `try_files` incluye `$uri/`
- [ ] `/plugin-assets/` y `/.well-known/` están permitidos
- [ ] el CDN transmite la IP real
- [ ] HTML sin caché; los recursos estáticos llevan `?v=`
- [ ] `base_url` / `webauthn_origin` coinciden con la dirección real
- [ ] los archivos pertenecen a `www:www`; archivos 644, directorios 755
