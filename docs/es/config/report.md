# config/report.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — los cambios manuales se sobrescriben.
>
> Fuente: `config/report.php`

Informe saliente. Una vez tras completar la instalación y una vez tras cada actualización se informa del nombre de host del sitio, la versión de Nomen y el tipo de evento (`install` / `upgrade`); las direcciones localhost, privadas y reservadas no se envían. `enabled` está activado cuando se omite y desactivado cuando vale `false`; un `endpoint` vacío también lo desactiva.

1 elemento en total.

## Elementos de configuración

| Clave | Variable de entorno | Valor por defecto | Descripción |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | La dirección que recibe los informes. Vacía o dirección no válida = no se envía; el valor por defecto es `/official-api/install` del sitio oficial. |
