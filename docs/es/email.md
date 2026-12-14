<h1>Correo y notificaciones</h1>

El correo tiene dos usos: **asuntos de la cuenta** (activación, recuperación, código de verificación en dos pasos) y **copias por correo de las notificaciones del sitio**. Si SMTP no está configurado, ambos se omiten en silencio: la función no se rompe, solo el usuario no los recibe.

Cómo configurar SMTP y cómo ajustar SPF/DKIM se explica en [Correo (SMTP)](integrate/smtp.nomen). Esta página trata el mecanismo interno de correo y notificaciones del sitio.

## Plantillas de correo

| Correo | Disparador | Plantilla |
| --- | --- | --- |
| Activación | Tras el registro | Integrada, el botón apunta a `/activate` |
| Confirmación de cambio de correo | El usuario añade o cambia un correo | Integrada |
| Restablecer contraseña | Lo solicita el usuario | Integrada |
| Código de verificación en dos pasos | El inicio de sesión requiere un segundo factor y se eligió el correo | Integrada (texto corto) |
| Solicitud de recuperación aprobada | La aprueba un administrador | Integrada, el botón apunta a un enlace de un solo uso |
| Aviso al administrador de nueva solicitud | Llega una nueva solicitud | Integrada, resumen por ventana |
| Correo de notificación | Tras guardarse la notificación del sitio | Según el contenido de la notificación |

Todos los correos pasan por `EmailTemplate`: cabecera unificada (nombre del sitio, logo), estilo de botones y pie (marca + correo de soporte). **El nombre del sitio, el logo y la dirección se toman de la configuración de marca**; no los fijes en la plantilla.

El prefijo del asunto es `EmailTemplate::subjectPrefix()` y el contenido tiene la forma `[nombre del sitio] asunto`.

## Qué puede controlar el usuario

| Ajuste | Dónde se guarda |
| --- | --- |
| Interruptores de categorías de notificación | `user_notification_settings` |
| Dirección de correo | `user_emails` (el correo principal determina la dirección de recepción) |

Sin registro se aplica el valor por defecto (enviar). El usuario lo cambia en `/settings/notifications`.

## Categorías de notificaciones

Las notificaciones del sitio son de tres categorías (`NotificationHelper::CATEGORY_LABELS`):

| Tipo | Descripción |
| --- | --- |
| Notificaciones importantes del sistema | Relacionadas con la seguridad, **no afectadas por los interruptores del usuario** |
| Notificaciones generales del sistema | Anuncios del sitio |
| Interacciones del sistema | Alguien te menciona, algo tuyo fue procesado, ese tipo de cosas |

Las notificaciones importantes no se pueden desactivar: desactivarlas haría que la gente se pierda mensajes como «tu contraseña ha sido cambiada».

## Limitación del envío

| Escenario | Limitación |
| --- | --- |
| Reenvío del correo de activación | `email_verify_last_sent_at`, solo una vez por dirección en poco tiempo |
| Aviso al administrador de nueva solicitud | `admin_notify_window` (por defecto 86400 segundos = como máximo uno al día) |

Regla de los avisos de solicitudes: al entrar la **primera** solicitud en la ventana se envía de inmediato un resumen; las siguientes dentro de la ventana solo se guardan sin enviar, y cuando se abra la siguiente ventana, se envían todas juntas.

## Direcciones rechazadas

`config/email-policy.php` bloquea los dominios reservados y los TLD reservados (como `example.com`, `.test`, `.invalid`). Los bloqueados responden todos con **el mismo texto**, sin distinguir motivos por dominio.

Para añadir dominios de los que no quieres recibir correo:

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Solución de problemas de correos que no salen

1. ¿Está vacío `smtp.host` en `.env` / `installed.php`?
1. Busca `SMTP` o `mail` en el registro de errores y revisa el resultado de la conexión y los códigos de error.
1. Prueba una vez por separado desde la línea de comandos con `swaks` (el comando está en [SMTP](integrate/smtp.nomen)).
1. ¿El correo cae en spam? Revisa SPF / DKIM / DMARC.

**La página siempre muestra «Enviado»**, haya salido realmente o no: esto evita que se detecte la existencia de un correo mediante el éxito o el fracaso del envío. Por eso solo se puede juzgar por los registros.

## Cambiar las plantillas de correo

Las plantillas principales están en `src/EmailTemplate.php` (estructura) y en los cuerpos de correo de los controladores. Cambia los textos mediante claves `t()`, no edites los strings directamente: el correo también debe seguir el idioma.

```php
$subject = t('Your password was changed');
```

## Escollos

- **`from_email` no coincide con la cuenta SMTP**: el destinatario lo rechaza.
- **Enlaces relativos en el correo**: el usuario abrirá `http://localhost/...`. Construye siempre las direcciones absolutas con `base_url`.
- **Adjuntos grandes**: no metas documentos justificativos en el correo, envía solo el enlace.
- **Información sensible en los correos de notificación**: el correo puede reenviarse; escribe en el texto solo «qué ha pasado», sin detalles.

## Lista de verificación

- [ ] SMTP configurado y se ha recibido un correo en una dirección real
- [ ] El prefijo del asunto muestra el nombre del sitio, no un valor por defecto
- [ ] Los enlaces del correo son direcciones absolutas y se abren
- [ ] Las notificaciones importantes no se han desactivado con los interruptores del usuario
- [ ] Se añadieron los dominios rechazados según la necesidad
- [ ] No hay fallos de autenticación SMTP en el registro de errores
