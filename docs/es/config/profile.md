# config/profile.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla después de cambiar el código: las ediciones manuales se sobrescriben.
>
> Fuente: `config/profile.php`

Ámbito de edición de los campos del perfil: si los usuarios normales pueden cambiar su género / fecha de nacimiento. Los administradores no están limitados; en una familia, los padres gestionan estos dos campos para los hijos.

2 elementos en total.

## editable

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|---|
| `editable.gender` | — | true | Si los usuarios normales pueden cambiar su propio género. Los administradores lo omiten; los padres gestionan los hijos en una familia. |
| `editable.birth_date` | — | true | Si los usuarios normales pueden cambiar su propia fecha de nacimiento. Los administradores lo omiten; los padres gestionan los hijos en una familia. |
