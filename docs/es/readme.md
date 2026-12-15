<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

Una galaxia libre de cuentas.

Nomen es un software libre que proporciona el sistema de cuentas para tus sitios web: registro, inicio de sesión y autorización, se encarga de todo. Despliega una instancia y varios de tus sitios pueden compartir las mismas cuentas: los usuarios mantienen una sola identidad y no necesitan volver a registrarse en cada sitio.

Los datos de las cuentas viven en tu propio servidor y nunca pasan por un tercero. El código se publica bajo GPL-3.0-only, así que puedes desplegarlo, modificarlo y redistribuirlo tú mismo.

La pila tecnológica es PHP + MySQL / MariaDB / SQLite.

## Instancias oficiales

- [nomenid.org](https://nomenid.org/): el sitio oficial, con documentación integrada (`/w`), descargas e información de versiones
- [id.caellab.com](https://id.caellab.com/)

Ambas instancias usan el mismo núcleo.

## Cómo funciona

Nomen solo gestiona las cuentas y la identidad; cada sitio conectado se ocupa de sus propios asuntos. Cuando un usuario inicia sesión en el sitio A, se le redirige a Nomen para completar la autenticación y vuelve al sitio A con el resultado; al visitar el sitio B, la identidad con la que ya inició sesión funciona directamente.

Los sitios se conectan a Nomen mediante OAuth 2.0. Un cliente OIDC estándar también puede conectarse directamente leyendo el documento de descubrimiento (`/.well-known/openid-configuration`).

```
            Nomen
        （账号 / 身份）
             │
     ┌───────┼───────┐
   站点 A   站点 B   应用 C
```

Que un sitio use Nomen o comparta cuentas con otros sitios lo decide el administrador de ese sitio.

## Inicio rápido

1. Descarga la versión correspondiente desde [el paquete de publicación](https://dl.caellab.com/file/nomen/) y extráela en el directorio de tu sitio
1. Apunta el Web Root a `public/`
1. Visita el sitio y completa el asistente de instalación

También puedes instalarlo desde la línea de comandos: `php bin/nomen install`.

Cuando la instalación se completa, y de nuevo después de cada actualización, el nombre de host del sitio, la versión y el tipo de evento (instalación / actualización) se reportan una vez a nomenid.org; los sitios instalados en una máquina local o en una red privada no reportan. Si prefieres no reportar, pon `enabled` en `config/report.php` como `false` — antes de instalar o antes de actualizar, cualquiera de las dos sirve.

Nginx necesita una regla de reescritura; consulta [Despliegue](#despliegue) más abajo para el entorno del servidor, las tareas programadas y las actualizaciones. El resto de detalles están en [INSTALL.nomen](INSTALL.nomen).

## Funciones

**Cuentas**

- Un nombre de usuario puede vincularse a hasta 5 direcciones de correo, una de ellas establecida como la preferida
- Seis métodos de inicio de sesión: contraseña, código de verificación por correo, clave temporal, Passkey (WebAuthn), inicio de sesión de terceros e inicio de sesión por código QR
- El inicio de sesión de terceros es compatible con GitHub, Google, Microsoft y CaelLabID, y puede conectarse a cualquier proveedor OAuth 2.0 estándar
- Una sesión iniciada permanece activa 30 días por defecto y se prolonga con cada uso, hasta 90 días como máximo. Cuando se marca «Este dispositivo es público», la sesión solo dura lo que dure la sesión del navegador
- Consulta los dispositivos activos y termina una sesión individual
- Preferencias de avatar, idioma y piel, gestión de correos, cambio de contraseña y eliminación de cuenta

**Seguridad**

- Inicio de sesión sin contraseña con Passkey; la verificación en dos pasos puede usar TOTP, un código de verificación por correo, la contraseña de la cuenta o un proveedor de terceros habilitado, con códigos de recuperación siempre disponibles
- Los métodos de inicio de sesión y los de verificación en dos pasos se pueden activar o desactivar uno por uno en el panel de administración; también puedes fijar un método de inicio de sesión por defecto para el sitio, y los plugins pueden registrar métodos nuevos
- Cuando se pierden las credenciales hay un flujo de solicitud de recuperación: el usuario la envía, un administrador la revisa y, al aprobarla, se envía un enlace de recuperación de un solo uso
- CAPTCHA aritmético, límites de frecuencia en el inicio de sesión y en la API, y cabeceras de seguridad como CSP

**Identidad e interfaces para terceros**

- Flujo de código de autorización OAuth 2.0, con PKCE restringido a S256
- OpenID Connect: `/oidc/jwks.json`, con nonce en el id\_token
- `/api/userinfo` devuelve `sub`, nombre de usuario, nombre para mostrar, avatar y correo según el scope concedido
- Los desarrolladores pueden crear sus propias aplicaciones en la plataforma abierta y configurar URL de callback y scopes
- API de solo lectura del sitio: `/nomen-api`
- Bot keys (opcional): emite claves restringidas para scripts, CI y sitios conectados, autorizadas por plataforma y scope, con listas blancas de sitios y fechas de expiración opcionales, revocables en cualquier momento

**Familia y protección de menores (opcional)**

- Un mecanismo de consentimiento parental que requiere el correo de un padre o tutor
- Los padres pueden restablecer la contraseña del hijo y bloquear temporalmente la cuenta, pero no pueden ver los demás datos personales del hijo
- Se aplican las reglas de edad de consentimiento según el país o la región elegidos al registrarse

**Documentación y búsqueda**

- Páginas de documentación integradas: el texto del cuerpo puede escribirse en Markdown o NomenCode, con tabla de contenidos, barra lateral de árbol de páginas y navegación anterior/siguiente; cada cambio guarda una instantánea con comparación línea por línea. Se pueden importar documentos y el sitemap se genera automáticamente
- La búsqueda dentro del sitio consulta la base de datos por defecto y se puede cambiar a Meilisearch, OpenSearch o Elasticsearch
- Notificaciones dentro del sitio

**Administración y operaciones**

- Un panel de administración de una sola página en Vue: páginas de usuarios, aplicaciones, puntos de conexión, solicitudes de recuperación, permisos, registros, terminal, configuración del sitio y plugins
- Los permisos de administración se asignan por grupo: configura las capacidades de un grupo en la página «Permisos» y marca los grupos en los detalles del usuario, y los menús y las API se aplican juntos
- Las capacidades de instalar actualizaciones, ejecutar tareas programadas, borrar registros, eliminar cualquier cuenta y abrir el terminal no se pueden conceder con el comodín `*`: hay que marcarlas individualmente para un grupo; el grupo `superadmin` las tiene todas, y el administrador creado durante la instalación es miembro de él
- Los administradores con permiso de terminal pueden escribir `sudo` en la página «Terminal» del panel para entrar en Nomen Sudo Mode: abre el enlace de verificación y verifícate con Passkey, TOTP, un código de verificación por correo o una contraseña. `php bin/nomen sudo` en el servidor entra en el mismo conjunto de comandos
- El panel puede crear cuentas, restablecer contraseñas y desactivar la verificación en dos pasos de una cuenta; las cuentas que hayas creado tú en los últimos 3 días se pueden eliminar, y el resto se elimina en Nomen Sudo Mode
- El registro de actividad se divide en cuatro niveles de gravedad, filtrable por nivel, tipo, actor y objetivo, con comparación de valores antes/después y exportación a CSV
- Comprobaciones de salud del sitio: PHP y extensiones, base de datos, permisos de directorio, cron, correo, caché, actualizaciones, disco y más; los plugins pueden añadir sus propias comprobaciones
- Las tarjetas de actividad/noticias del panel principal se pueden reordenar hacia arriba y hacia abajo y se guardan por administrador
- Las tareas programadas solo necesitan una entrada de cron. No configurar cron no afecta al uso normal: las tareas programadas simplemente no se ejecutan a su hora
- Actualizaciones automáticas en el panel: activadas por defecto, y solo las versiones de parche se instalan automáticamente; antes de una actualización se hace copia de seguridad de la base de datos y los archivos, los fallos se revierten automáticamente y los paquetes oficiales verifican la firma
- La caché admite Redis, archivos y base de datos, y degrada automáticamente cuando Redis no está disponible
- El título, los botones y las plantillas de la página principal se pueden editar en el panel, y cualquier página del sitio se puede designar como página principal

**Interfaz y extensiones**

- 25 idiomas de interfaz; el idioma por defecto y si los usuarios pueden cambiar el suyo lo decide el propietario del sitio
- Las pieles son reemplazables: se incluyen dos con el paquete y puedes escribir las tuyas; los usuarios pueden elegir cuál usar en sus ajustes
- Las funciones se amplían mediante plugins
- El nombre del sitio, el icono, los derechos de autor, el pie de página y los enlaces legales son configurables

Algunas funciones están desactivadas por defecto; puedes seleccionarlas durante la instalación o editar `config/installed.php` después de instalarlo.

---

## Despliegue

### Entorno

| Componente | Requisito |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Base de datos | MySQL 8+, MariaDB 10.6+ o SQLite 3.35+ — elige uno |
| Composer | Solo se necesita al desplegar desde el código fuente; el paquete de publicación ya incluye `vendor/` |
| Redis | Opcional, para límites de frecuencia, caché y terminar sesiones en otros dispositivos |
| Node.js | 20.19+ o 22.12+, solo se necesita al trabajar en el frontend |

### Nginx

Se necesita una regla de reescritura:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Sin ella, normalmente solo se abre la página principal. Si el servidor no puede hacer reescrituras, puedes desactivar las «URL cortas» en el asistente de instalación y usar direcciones de la forma `index.php?page=…` en su lugar.

La preparación de la base de datos, los permisos de directorio, el correo, GeoIP y la resolución de problemas están cubiertos en [INSTALL.nomen](INSTALL.nomen).

### Tareas programadas

Nomen funciona sin cron, pero la pregeneración del sitemap de Pages, las tareas programadas de los plugins y las comprobaciones de actualizaciones automáticas dependen de él. Una línea es suficiente:

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

En el panel de BaoTa, añádela en «Tareas programadas → Script de shell» y elige un período de cada minuto.

Sin cron, el sitemap se calcula bajo demanda y las tareas de los plugins se pueden ejecutar manualmente en el panel.

### Actualizaciones

Desde 1.9.1 se recomienda instalar un paquete local con `bin/nomen deploy`: primero hace una simulación (dry-run) y, tras confirmar, hace una copia de seguridad automáticamente, omite los archivos privados del sitio y ejecuta las migraciones.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Sobrescribir manualmente también funciona: asegúrate de conservar esto:

- `config/installed.php`
- `.env`
- `data/`
- El directorio de subidas

Con un despliegue basado en Git, basta con `git pull`. Después de actualizar el código, ejecuta:

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

Un despliegue desde el código fuente necesita además ejecutar `composer install --no-dev` una vez. `upgrade` ejecuta las migraciones de la base de datos del núcleo y de los plugins; los requisitos de copia de seguridad antes de actualizar están en la [documentación de actualizaciones](INSTALL.nomen#actualizaciones).

En los sitios con actualizaciones automáticas activadas, estos pasos los hace el propio panel.

### Soporte de versiones

Desde 1.20, cada versión menor (x.y) tiene un período de soporte fijo, contado desde el día en que se publica x.y.0:

| Etapa | Qué recibe | Duración |
| --- | --- | --- |
| Soporte de funciones | Correcciones, funciones menores, correcciones de seguridad | 1 mes |
| Soporte de seguridad | Solo correcciones de seguridad | Hasta 6 meses después de la publicación |

Las fechas se fijan en el momento de la publicación y solo se pueden retrasar, nunca adelantar. Las versiones menores salen aproximadamente una vez al mes.

El soporte de funciones de 1.11 a 1.17 ha terminado; su soporte de seguridad dura hasta 6 meses después de cada publicación. Las versiones anteriores a 1.11 han llegado por completo al final de su ciclo de vida. Las fechas de cada línea están en [el ciclo de vida de versiones](docs/ops/version-lifecycle.nomen).

Permanecer en una versión que ya no se soporta significa que no recibirás correcciones de seguridad. El elemento «Soporte de Nomen» de «Salud del sitio» en el panel muestra el estado de tu versión actual.

---

## Operaciones

`bin/nomen` es el punto de entrada de la línea de comandos y no depende de un entorno web. La referencia completa está en [docs/cli.nomen](docs/cli.nomen); estos son los comandos habituales:

| Comando | Función |
| --- | --- |
| `install` | Instalación interactiva: crea la base de datos, importa las tablas, crea el administrador, escribe `config/installed.php` |
| `upgrade` | Se ejecuta después de sobrescribir los archivos con una versión nueva: migraciones del núcleo + migraciones de plugins |
| `plugins enable <插件>` | Habilita un plugin: ejecuta las migraciones, ejecuta los callbacks de instalación, escribe `config/plugins.php` |
| `deploy <包.zip> [--dry-run]` | Instala un paquete de publicación local: simulación, copia de seguridad, omite los archivos privados del sitio, ejecuta las migraciones |
| `doctor` | Autocomprobación: extensiones, directorios escribibles, configuración, conexión a la base de datos, migraciones pendientes |
| `backup [目录]` | Copia de seguridad de la base de datos, por defecto en `data/backups/` |
| `restore <文件>` | Restaura desde una copia de seguridad; la base de datos actual se respalda una vez más antes de restaurar |
| `user:passwd <账号>` | Cambia una contraseña directamente y revoca los tokens de ese usuario en el proceso |
| `auth:reset` | Cuando todos los métodos de inicio de sesión están desactivados y no puedes llegar al panel, úsalo para restaurar los valores por defecto |
| `sudo [--as <账号>]` | Entra en la terminal de línea de comandos de Nomen Sudo Mode, con el mismo conjunto de comandos que la terminal del panel |
| `schedule run` / `schedule list` | Ejecuta las tareas pendientes / lista las tareas y su próxima hora de ejecución |
| `hooks [事件]` | Ve quién se suscribe a un hook y qué hooks declara un plugin |
| `update status` / `check` / `run` / `reset` | Actualizaciones automáticas: consulta el estado, busca versiones nuevas, instala ahora, borra los registros de fallos |

También hay `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list` y más; consulta la documentación de la línea de comandos.

Exporta la base de datos con `php bin/nomen backup`, haz la copia de seguridad de los archivos directamente sobre el directorio del sitio, y la caché y los archivos temporales se pueden excluir; el procedimiento completo está en [copia de seguridad y restauración](docs/integrate/backup-restore.nomen).

Las comprobaciones de salud están en la página «Salud del sitio» del panel y también se pueden solicitar en `GET /api/admin/site-health`. Las ubicaciones de los registros y las direcciones de las sondas están en [operaciones diarias](docs/ops/maintenance.nomen) y [registros y monitorización](docs/ops/logs.nomen).

---

## Desarrollo y extensiones

Añade funciones con plugins y cambia la interfaz con pieles: ninguno de los dos requiere tocar el código del núcleo.

### Plugins

Los plugins viven en `plugins/<slug>/` y se describen con `plugin.json`. Después de colocar el directorio, ejecuta `php bin/nomen plugins enable <slug>`; ejecuta las migraciones, los callbacks de instalación y escribe en `config/plugins.php`. `plugins list`, `plugins disable` y `plugins uninstall` funcionan igual.

Los plugins se enganchan al núcleo mediante hooks, y el manifiesto puede declarar permisos, ajustes, recursos estáticos, tareas programadas y callbacks de ciclo de vida; `php bin/nomen hooks` muestra las suscripciones actuales.

El paquete de publicación incluye siete:

| Plugin | Seleccionado por defecto al instalarlo | Función |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Sí | Documentación dentro del sitio |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Sí | Plataforma abierta para desarrolladores |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Sí | Inicio de sesión por código QR: usa la cuenta ya iniciada en tu teléfono para escanear el código QR de tu ordenador |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Sí, excepto con instalación por línea de comandos | Genera los códigos QR de la verificación en dos pasos en local |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | No | Consulta el país y la ubicación por IP (requiere instalar geoip2 y un mmdb tú mismo) |
| [`search`](https://github.com/NomenID/plugin-search) | No | Búsqueda dentro del sitio |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | No | Vinculación de identificadores, inicio de sesión por código a través de una API HTTP |

Hay tres más que no se distribuyen con el paquete y que instalas tú mismo cuando los necesites: `attribution` (registra el origen del registro), `quick-central-login` (inicio de sesión sin confirmación para aplicaciones de primera parte) y `site-notice` (barra de aviso en las páginas de inicio de sesión / registro).

Documentación de desarrollo: [desarrollo de plugins](docs/plugin-dev/index.nomen)

### Pieles

Las pieles viven en `skins/<slug>/` y se describen con `skin.json`; pueden sobrescribir cualquier plantilla, así que se puede cambiar todo el aspecto del sistema de cuentas. Las pieles oficiales se publican por separado, y el paquete de publicación incluye dos:

| Piel | Descripción |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Piel por defecto (incluida) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Incluida, seleccionable en los ajustes justo después de instalarla; el modo claro/oscuro sigue al sistema, con fondo de campo de estrellas |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Piel ligera (requiere instalación manual) |

Documentación de desarrollo: [desarrollo de pieles](docs/skin-dev/index.nomen)

### Frontend y pruebas

El frontend usa Vue 3 + Vite; el código fuente está en `frontend/` y el resultado de la compilación va a `public/assets/dist/`. Desplegar desde un paquete de publicación significa que no necesitas compilarlo tú mismo.

```bash
cd frontend
npm install
npm run build
```

Las pruebas no necesitan dependencias de Composer instaladas y cubren lógica del núcleo como TOTP, UNID, códigos de verificación y OIDC:

```bash
php tests/run.php
```

### Estructura de directorios

| Ruta | Contenido |
| --- | --- |
| `src/` | Clases del núcleo: enrutado, sesiones, base de datos, correo, i18n, caché, registro de actividad |
| `controllers/` `templates/` | Manejo de peticiones y plantillas PHP |
| `frontend/` | Código fuente del frontend Vue + Vite |
| `public/` | Directorio raíz web |
| `bin/nomen` | Herramienta de línea de comandos |
| `database/` | Esquemas de tablas, migraciones, datos semilla |
| `config/` | Configuración de la aplicación, la marca, el correo, la plataforma abierta y otras |
| `locales/` | Los 25 archivos de mensajes del núcleo (los mensajes de plugins y pieles viven en sus propios directorios `i18n/`) |
| `plugins/` `skins/` | Plugins y pieles |
| `docs/` | Documentación incluida |
| `tests/` | Pruebas |
| `code-scripts/` | Scripts de compilación y generación de documentación (no se incluyen en el paquete de publicación) |
| `scripts/` | Scripts de fondo: cola de correos de notificación, relleno del índice de sesiones |

---

## Documentación

- [Documentación dentro del sitio](https://nomenid.org/w): instalación, configuración, desarrollo de extensiones y operaciones
- [docs/README.nomen](docs/README.nomen): índice y orden de lectura de la documentación incluida
- [INSTALL.nomen](INSTALL.nomen): instalación, despliegue y actualizaciones
- [Bot keys](docs/ops/bot-keys.nomen): emite claves restringidas para scripts y sitios externos
- El [registro de cambios](https://nomenid.org/w/changelog) y [GitHub Releases](https://github.com/NomenID/Nomen/releases): qué cambió en cada versión, y las descargas
- [SECURITY.nomen](SECURITY.nomen): informar de vulnerabilidades de seguridad

Los archivos fuente de la documentación están escritos en NomenCode (`README.nomen` y `docs/**/*.nomen`); los archivos `.md` del repositorio se generan con `php code-scripts/docs-build.php`.

## Comentarios y participación

Para preguntas, sugerencias y correcciones de la documentación, abre un Issue directamente o contáctanos a través de [esta página](https://caellab.org/who-we-are/contact/).

Si se trata de un problema de seguridad, lee primero [SECURITY.nomen](SECURITY.nomen) y no lo publiques.

---

## Licencia

| Ámbito | Licencia |
| --- | --- |
| Código, plantillas, configuración y mensajes de idioma (repositorio del núcleo y paquetes de publicación) | [GPL-3.0-only](LICENSE) |
| Documentación y textos de ayuda (`docs/`, `README.md`, `INSTALL.md` y demás) | [CZS v1](LICENSES/CZS-v1.txt) |
| Contenido de las páginas del sitio oficial [nomenid.org](https://nomenid.org/) (salvo que se indique lo contrario) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

El software se licencia bajo GPL-3.0-only: solo la versión 3, sin cláusula «o cualquier versión posterior». La documentación y los textos de ayuda se licencian bajo la CaelLab Zero Subject License, Version 1 (CZS v1), y la documentación integrada del sitio oficial (`/w`) también está bajo esa licencia.

El código, los plugins, las pieles, la documentación y los mensajes de idioma son obra conjunta del NomenID Team y de otros colaboradores. La línea de copyright nombra al titular de los derechos, no a la lista completa de autores.

### Sobre NOTICE

[NOTICE](NOTICE) no es una licencia y no añade condiciones: es solo un conjunto de sugerencias:

- Conserva el aviso de copyright, el aviso de licencia y la atribución de autoría. GPLv3 ya lo exige al distribuir; solo es una sugerencia cuando despliegas para ti mismo.
- Conserva la página de versión `/special/version`, que lista la atribución del programa, PHP, la base de datos, las bibliotecas dependientes, los plugins y las pieles. Las licencias propias de plugins y pieles pueden exigir mostrar avisos, así que es algo que debes comprobar tú mismo.
- Un Nomen sin modificar puede seguir llamándose Nomen; a un fork que cambie el código se le recomienda elegir otro nombre. El nombre y el logo no están cubiertos por la concesión de GPLv3: es una petición, no una licencia de marca.
- En cuanto distribuyes, todos los requisitos de GPLv3 vuelven a aplicarse: proporciona el código fuente, conserva los avisos de copyright y licencia, y marca tus modificaciones. Cambiar el nombre no es distribuir y no te exime de estas obligaciones.

El aviso «Powered by Nomen» de las páginas se puede desactivar en `config/brand.php` — tú decides.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
