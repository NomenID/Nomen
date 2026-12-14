# Hooks: Correo y notificaciones

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — las ediciones manuales se sobrescriben.
>
> Fuente: `docs-internal/docmeta/hooks.json` y los puntos de llamada `Hooks::filter` / `Hooks::emit` en el código

## Hooks de este grupo

| Hook | Tipo | Argumentos | Cuándo |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | antes de la entrega SMTP real; el array devuelto lo sustituye |
| `email.sent` | run | to, subject, ok, error | después de que termine la entrega SMTP (se dispara tanto en éxito como en error); SMTP no configurado / vendor ausente también cuenta como `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | después de almacenar la notificación interna del sitio, antes de enviar el correo |

## Puntos de llamada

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

### notification.created

- Tipo: run
- Argumentos: userId, category, title, body, notificationId
- Cuándo: después de almacenar la notificación interna del sitio, antes de enviar el correo
- Puntos de llamada:
  - `src/NotificationHelper.php` (run)

