# Hooks: Correo y notificaciones

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — las ediciones manuales se sobrescriben.
>
> Fuente: `docs-internal/docmeta/hooks.json` y los puntos de llamada `Hooks::filter` / `Hooks::emit` en el código

## Hooks de este grupo

| Hook | Tipo | Argumentos | Cuándo |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` después de `email.sending` y antes de la comprobación de la marca de supresión y de la entrega; `to` es la dirección actual del destinatario; devolver una cadena no vacía permite redirigir la entrega (p. ej. en un entorno de pruebas, enviar todo a un solo buzón) |
| `email.sending` | filter | payload (to / subject / body), embedded | antes de la entrega SMTP real; el array devuelto lo sustituye |
| `email.sent` | run | to, subject, ok, error | después de que termine la entrega SMTP (se dispara tanto en éxito como en error); SMTP no configurado / vendor ausente también cuenta como `ok=false` |
| `email.template.data` | filter | opts, locale | Antes de que `EmailTemplate::render()` traduzca el texto y monte el HTML; `opts` es title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, y `locale` es el idioma del destinatario. Devolver un array sustituye los datos de la plantilla |
| `notification.created` | run | userId, category, title, body, notificationId | después de almacenar la notificación interna del sitio, antes de enviar el correo |
| `notification.recipient` | filter | to, userId, context | Después de que una notificación del sistema vaya a enviar correo y de que se haya resuelto la dirección del destinatario (incluida la redirección de cuentas de menores al correo del tutor); `context` tiene category / title / email. Devolver una cadena no vacía sustituye la dirección del destinatario |

## Puntos de llamada

### email.recipients

- Tipo: filter
- Argumentos: to, subject
- Cuándo: `Email::sendDetailed()` después de `email.sending` y antes de la comprobación de la marca de supresión y de la entrega; `to` es la dirección actual del destinatario; devolver una cadena no vacía permite redirigir la entrega (p. ej. en un entorno de pruebas, enviar todo a un solo buzón)
- Puntos de llamada:
  - `src/Email.php` (filter)

### email.sending

- Tipo: filter
- Argumentos: payload (to / subject / body), embedded
- Cuándo: antes de la entrega SMTP real; el array devuelto lo sustituye
- Puntos de llamada:
  - `src/Email.php` (filter)

### email.sent

- Tipo: run
- Argumentos: to, subject, ok, error
- Cuándo: después de que termine la entrega SMTP (se dispara tanto en éxito como en error); SMTP no configurado / vendor ausente también cuenta como `ok=false`
- Puntos de llamada:
  - `src/Email.php` (run)

### email.template.data

- Tipo: filter
- Argumentos: opts, locale
- Cuándo: Antes de que `EmailTemplate::render()` traduzca el texto y monte el HTML; `opts` es title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, y `locale` es el idioma del destinatario. Devolver un array sustituye los datos de la plantilla
- Puntos de llamada:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Tipo: run
- Argumentos: userId, category, title, body, notificationId
- Cuándo: después de almacenar la notificación interna del sitio, antes de enviar el correo
- Puntos de llamada:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Tipo: filter
- Argumentos: to, userId, context
- Cuándo: Después de que una notificación del sistema vaya a enviar correo y de que se haya resuelto la dirección del destinatario (incluida la redirección de cuentas de menores al correo del tutor); `context` tiene category / title / email. Devolver una cadena no vacía sustituye la dirección del destinatario
- Puntos de llamada:
  - `src/NotificationHelper.php` (filter)
