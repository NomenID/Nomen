# Plantillas: Páginas de recuperación de cuenta

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — las ediciones manuales se sobrescriben.
>
> Fuente: puntos de llamada `Response::view()` en el código y `docs-internal/docmeta/templates.json`

### recovery

La entrada para solicitudes de recuperación. Rellena la información de la cuenta, los datos de contacto y las pruebas; al enviar se genera un ticket.

- Archivo: `templates/recovery.php`
- Variables: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

La página de recuperación relacionada con grupos familiares. Se usa en la vía del tutor, separada de la solicitud normal.

- Archivo: `templates/recovery-family.php`
- Variables: `username`, `maskedGuardian`, `error`

### recovery-secure

La página de configuración y visualización de credenciales de recuperación. Los códigos de recuperación y los nuevos enlaces de verificación en dos pasos se completan aquí; el código QR de `TotpSection` lo dibuja localmente el plugin totp-qr.

- Archivo: `templates/recovery-secure.php`
- Variables: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

La página de aviso tras enviar la solicitud correctamente. No revela si existe un ticket, para evitar que se use para sondear cuentas.

- Archivo: `templates/recovery-sent.php`
- Variables: `title`, `contact`

