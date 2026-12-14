# Configuratiereferentie

Eén pagina per configuratiebestand. De prioriteit bij het lezen van de configuratie is **`.env` → `config/installed.php` → de letterlijke waarden in het bestand**; de «standaardwaarde» in de tabel verwijst naar dat laatste niveau; als de kolom «Omgevingsvariabele» een waarde heeft, betekent dat `.env` deze kan overschrijven.

| Bestand | Items |
|---|---|
| [activity.php](activity.md) | 3 |
| [app.php](app.md) | 59 |
| [assets.php](assets.md) | 3 |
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

Databestanden (`countries.php` / `genders.php` / `consent-age-sources.php`) zijn lijstconstanten, geen instelbare items — bekijk ze rechtstreeks in `config/`; `home-nomenid.php` is alleen voor de officiële site en zit niet in de releasepakketten.
