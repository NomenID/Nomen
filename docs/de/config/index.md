# Konfigurationsreferenz

Jede Konfigurationsdatei hat eine eigene Seite. Die Reihenfolge beim Lesen der Konfiguration ist **`.env` → `config/installed.php` → die Literale in der Datei**; der „Standardwert" in der Tabelle meint die letzte Stufe; hat die Spalte „Umgebungsvariable" einen Wert, kann `.env` sie überschreiben.

| Datei | Einträge |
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

Datendateien (`countries.php` / `genders.php` / `consent-age-sources.php`) sind Listen-Konstanten, keine einstellbaren Einträge — schau direkt in `config/` nach; `home-nomenid.php` ist nur für die offizielle Website und kommt nicht in die Release-Pakete.
