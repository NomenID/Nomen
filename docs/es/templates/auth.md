# Plantilla: páginas de inicio de sesión y registro

> Esta página la genera `code-scripts/docgen.php`; basta con regenerarla después de modificar el código, cualquier edición manual se sobrescribe.
>
> Fuente: los puntos de llamada a `Response::view()` en el código y `docs-internal/docmeta/templates.json`

### login

Página de inicio de sesión. Cinco métodos alternan en una misma página: contraseña, código de verificación por correo, clave temporal, autenticación biométrica e inicio de sesión con terceros; cuáles se muestran lo decide el interruptor «Método de inicio de sesión» del administrador.

- Archivo: `templates/login.php`
- Variables: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Nota: se monta la isla `LoginApp`, que toma el control de toda la página; sin JavaScript solo se muestra un aviso en inglés, sin un formulario de inicio de sesión en HTML puro.

### register

Página de registro. Cuando el registro con contraseña está desactivado, solo queda el botón de inicio de sesión con terceros; esta decisión está en la propiedad `passwordRegistration` de `RegisterApp`.

- Archivo: `templates/register.php`
- Variables: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Página de aviso «ve al correo y pulsa el enlace de activación» tras completar el registro.

- Archivo: `templates/register-verify.php`
- Variables: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Página de destino del enlace de activación. Los tres resultados — éxito, fallo o ya activado — usan esta misma página y se distinguen mediante variables.

- Archivo: `templates/activate.php`
- Variables: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Página de entrada para la verificación en dos pasos. Tras superar la comprobación de inicio de sesión, la página se detiene aquí; solo se crea una sesión real al introducir el TOTP o el código de recuperación correctos.

- Archivo: `templates/2fa-verify.php`
- Variables: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Página de confirmación de autorización OAuth. Enumera el nombre de la aplicación, los scopes solicitados y la cuenta con sesión iniciada; con `prompt=none` o si ya se ha autorizado, esta página no se renderiza.

- Archivo: `templates/authorize.php`
- Variables: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Nota: sin JavaScript solo se muestra un aviso en inglés y no se renderiza el formulario de autorización.

### fast-pass

Página de clave temporal (Fast Pass). Genera credenciales de un solo uso para situaciones en las que resulta incómodo escribir la contraseña.

- Archivo: `templates/fast-pass.php`
- Variables: `error`, `success`, `redirect_to`
- Nota: se monta la isla `FastPassApp`; sin JavaScript solo se muestra un aviso en inglés, sin un formulario en HTML puro.
