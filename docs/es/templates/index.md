# Referencia de plantillas

Las plantillas principales están en `templates/`; los skins pueden sobrescribir archivos con el mismo nombre (`skins/<slug>/templates/`). La columna de variables solo cuenta los puntos de invocación de `Response::view('<plantilla>', [...])` en el **código principal**: cuando un plugin invoca la misma plantilla pasa sus propias variables, que no se cuentan. Si falta una clave en la lista, la página la muestra como undefined.

| Grupo | Plantilla |
|---|---|
| Inicio de sesión y registro | [login](auth.md) |
| Inicio de sesión y registro | [register](auth.md) |
| Inicio de sesión y registro | [register-verify](auth.md) |
| Inicio de sesión y registro | [activate](auth.md) |
| Inicio de sesión y registro | [2fa-verify](auth.md) |
| Inicio de sesión y registro | [authorize](auth.md) |
| Inicio de sesión y registro | [fast-pass](auth.md) |
| Recuperación de cuenta | [recovery](recovery.md) |
| Recuperación de cuenta | [recovery-family](recovery.md) |
| Recuperación de cuenta | [recovery-secure](recovery.md) |
| Recuperación de cuenta | [recovery-sent](recovery.md) |
| Capas de página | [app-shell](shell.md) |
| Capas de página | [admin-shell](shell.md) |
| Capas de página | [special](shell.md) |
| Página principal | [home](home.md) |
| Página principal | [home-page](home.md) |
| Página principal | [home-custom](home.md) |
| Fragmentos compartidos | [_email_list](partial.md) |
| Fragmentos compartidos | [_lang_picker](partial.md) |
| Fragmentos compartidos | [_mobile_menu](partial.md) |
| Fragmentos compartidos | [_site_sky](partial.md) |
