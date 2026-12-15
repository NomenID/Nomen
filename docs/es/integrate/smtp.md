<h1>Correo electrónico (SMTP)</h1>

El sitio funciona sin SMTP configurado; simplemente no envía correos: la activación del registro, la recuperación de contraseña y los correos de notificación se omiten en silencio y no aparece ningún error en la página. **Así que, si no recibes el correo tras registrarte, lo primero es comprobar si SMTP está configurado.**

## Configuración

`config/email.php` (o las variables `SMTP_*` de `.env`, o la sección `smtp` que el instalador escribe en `config/installed.php`):

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

Prioridad: `.env` → `installed.php` → los literales de aquí. Si `host` está vacío, no se envía correo.

Combinaciones habituales:

| Puerto | encryption | Descripción |
| --- | --- | --- |
| 587 | `tls` | Puerto estándar de envío; primero en claro y luego STARTTLS. **Recomendado** |
| 465 | `ssl` | TLS desde el principio; habitual en proveedores antiguos |
| 25 | vacío | Entrega entre servidores; muchos proveedores de nube bloquean el 25 de salida |

`from_email` debe coincidir con el dominio de `host`; si no, el destinatario lo rechazará. `from_name` es el nombre visible; déjalo vacío para usar el nombre del sitio.

## Los tres registros DNS del dominio remitente

Configurar SMTP solo significa «poder enviar»; que llegue a la bandeja de entrada depende de estas tres cosas:

| Registro | Función |
| --- | --- |
| SPF | Declara qué servidores pueden enviar correo en tu nombre. `v=spf1 include:... ~all` |
| DKIM | Firma los correos para demostrar que no han sido alterados. El proveedor te da un TXT; solo tienes que añadirlo |
| DMARC | Indica al destinatario qué hacer cuando SPF/DKIM fallan. `v=DMARC1; p=none; rua=mailto:...` |

Empieza con `p=none`, obsérvalo un tiempo y recoge los informes, y luego aprieta hasta `quarantine` / `reject`. **Si omites SPF y envías igualmente, Gmail prácticamente lo manda directo a la carpeta de spam.**

## Política de correo

`config/email-policy.php` bloquea las direcciones claramente inventadas:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- Los dominios reservados y las terminaciones reservadas provienen de RFC 2606 / 6761 / 7686; en el DNS jamás llegan correos a ellas.
- `blocked_domains` es para que el administrador del sitio añada los dominios que no le gustan.
- Las direcciones bloqueadas reciben todas **el mismo mensaje** (`EmailPolicy::REJECT_MESSAGE`); el motivo no se distingue por dominio — explicarlo por separado equivaldría a decirle al remitente que «solo le falta un dominio».

## Límite de los correos de notificación

El aviso de «nuevo ticket» al administrador se agrupa según `admin_notify_window`: cuando entra el primer ticket dentro de la ventana se envía un correo; los demás solo se guardan y se envían juntos en la siguiente ventana. Por defecto 86400 segundos (como máximo uno al día).

Los interruptores de categoría de notificaciones del lado del usuario están en `user_notification_settings`; sin registro se aplica el valor por defecto (enviar).

## Pruebas

La forma más rápida es recorrer el flujo de «olvidé mi contraseña»:

1. Pon una dirección que **sí pueda recibir correos**.
1. Mira si la página indica éxito (indique o no el envío, la página siempre indica éxito — para evitar sondear si la dirección existe).
1. Ve al buzón a recibirlo; si no llega, revisa el registro de errores.

En el registro quedan el resultado de la conexión SMTP y los códigos de error. Habituales:

| Error | Causa |
| --- | --- |
| `Connection refused` | host / port mal, o el tráfico saliente está bloqueado |
| `Authentication failed` | Usuario o contraseña incorrectos, o hace falta un «código de autorización» en lugar de la contraseña de inicio de sesión |
| `Sender address rejected` | El dominio de `from_email` no está permitido para esta cuenta SMTP |
| `Certificate verify failed` | Se conectó con `ssl` a un servicio que no lo soporta, o la hora del servidor es incorrecta |

Verificación rápida por línea de comandos (sin pasar por Nomen):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## Lo que no hay que hacer

- **No pongas el correo del usuario en `from_email`.** Se tomará como suplantación y caerá directo al spam.
- **No reenvíes el mismo correo con frecuencia.** Los correos de activación tienen un límite (`email_verify_last_sent_at`); saltárselo solo te busca un bloqueo por límite.
- **No incluyas en el cuerpo del correo privacidad aparte del token.** Los correos se reenvían y se archivan.
- **No guardes la contraseña SMTP en el repositorio.** `config/email.php` se distribuye con el paquete; la contraseña va en `.env` o `installed.php`.

## Lista de comprobación

- [ ] `host` no está vacío
- [ ] Puerto y encryption concuerdan (587+tls / 465+ssl)
- [ ] El dominio de `from_email` coincide con la cuenta SMTP
- [ ] SPF / DKIM / DMARC están configurados
- [ ] Se ha recibido una vez con un buzón real
- [ ] No hay fallos de autenticación en el registro de errores
