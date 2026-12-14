# config/csp.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — las ediciones manuales se sobrescriben.
>
> Fuente: `config/csp.php`

Política de seguridad de contenido: por defecto solo informa (Content-Security-Policy-Report-Only); cambia a enforce después de que el administrador del sitio revise los registros de `/csp-report`. enforce bloquea los scripts en línea y los atributos `onclick` sin nonce en skins / complementos.

2 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Predeterminado | Descripción |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL del informe de violaciones. Vacío = sin report-uri. |
