# Référence de configuration

Une page par fichier de configuration. La priorité de lecture de la configuration est **`.env` → `config/installed.php` → les littéraux du fichier** ; la « valeur par défaut » du tableau renvoie à ce dernier niveau ; si la colonne « Variable d'environnement » a une valeur, cela signifie que `.env` peut la remplacer.

| Fichier | Éléments |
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

Les fichiers de type données (`countries.php` / `genders.php` / `consent-age-sources.php`) sont des constantes de liste, pas des éléments réglables — regardez directement dans `config/` ; `home-nomenid.php` est réservé au site officiel et n'entre pas dans les paquets de publication.
