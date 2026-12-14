# Referencia de configuración

Una página por archivo de configuración. La prioridad al leer la configuración es **`.env` → `config/installed.php` → los valores literales del archivo**; el «valor predeterminado» de la tabla se refiere a ese último nivel; si la columna «Variable de entorno» tiene un valor, significa que `.env` puede sobrescribirlo.

| Archivo | Elementos |
|---|---|
| [activity.php](activity.md) | 3 |
| [app.php](app.md) | 59 |
| [assets.php](assets.md) | 2 |
| [autoupdate.php](autoupdate.md) | 25 |
| [brand.php](brand.md) | 18 |
| [consent-age.php](consent-age.md) | 46 |
| [csp.php](csp.md) | 2 |
| [email-policy.php](email-policy.md) | 11 |
| [email.php](email.md) | 7 |
| [identity-providers.php](identity-providers.md) | 56 |
| [nomencode.php](nomencode.md) | 9 |
| [passwords.php](passwords.md) | 3 |
| [permissions.php](permissions.md) | 17 |
| [plugins.php](plugins.md) | 1 |
| [profile.php](profile.md) | 2 |
| [recovery.php](recovery.md) | 3 |
| [report.php](report.md) | 1 |
| [skins.php](skins.md) | 2 |
| [sudo.php](sudo.md) | 4 |
| [time.php](time.md) | 4 |

Los archivos de tipo datos (`countries.php` / `genders.php` / `consent-age-sources.php`) son constantes de lista, no elementos ajustables — míralos directamente en `config/`; `home-nomenid.php` es solo para el sitio oficial y no va en los paquetes de publicación.
