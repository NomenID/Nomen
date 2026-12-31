# config/csp.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — las ediciones manuales se sobrescriben.
>
> Fuente: `config/csp.php`

Política de seguridad de contenido: por defecto solo informa (Content-Security-Policy-Report-Only); cambia a enforce después de que el administrador del sitio revise los registros de `/csp-report`. enforce bloquea los scripts en línea y los atributos `onclick` sin nonce en skins / complementos.

4 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Predeterminado | Descripción |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL del informe de violaciones. Vacío = sin report-uri. |
| `script_src` | — | array vacío | Fuentes adicionales añadidas a `script-src`, p. ej. `['https://verify.example.com']`. Vacío = solo este sitio y scripts en línea con el nonce de la solicitud. |
| `connect_src` | — | array vacío | Fuentes adicionales añadidas a `connect-src`, p. ej. `['https://api.example.com']`. Vacío = solo solicitudes del mismo origen. |
