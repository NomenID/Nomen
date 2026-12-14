# config/assets.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla después de cambiar el código: las ediciones manuales se sobrescriben.
>
> Fuente: `config/assets.php`

Prefijos de URL de los recursos subidos (avatares, iconos de aplicaciones, iconos de inicio de sesión, adjuntos de recuperación de cuentas). Devuelve por defecto rutas relativas al sitio /assets/...; con un dominio externo configurado solo cambian los enlaces que genera Nomen: los archivos siguen en public/assets/ de este sitio y el administrador debe sincronizarlos o ponerlos tras un proxy en ese dominio. Los tipos de `buckets` guardan las subidas nuevas en un subdirectorio hash de dos caracteres (actualmente avatars); los archivos existentes permanecen donde están.

3 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|---|
| `base_url` | — | '' | URL base para todos los tipos de subida, conservando la ruta /assets/<type>/. Ejemplo: https://static.example.com -> https://static.example.com/assets/avatars/a.png Vacío = URL relativas en este sitio. |
| `types` | — | matriz vacía | Prefijos de URL por tipo; reemplaza /assets/<type>/ para ese tipo. Ejemplo: 'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | Tipos de subida guardados en subdirectorios hash de dos caracteres (actualmente avatars). Ejemplo: ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png Vacío = directorios planos /assets/<type>/; los archivos existentes no se mueven. |
