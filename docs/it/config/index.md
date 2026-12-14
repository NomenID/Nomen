# Riferimento configurazione

Una pagina per ogni file di configurazione. La priorità di lettura della configurazione è **`.env` → `config/installed.php` → i valori letterali nel file**; il «valore predefinito» in tabella si riferisce a quell'ultimo livello; se la colonna «Variabile d'ambiente» ha un valore, significa che `.env` può sovrascriverlo.

| File | Elementi |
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

I file di tipo dati (`countries.php` / `genders.php` / `consent-age-sources.php`) sono costanti di elenco, non elementi regolabili — guardali direttamente in `config/`; `home-nomenid.php` è solo per il sito ufficiale e non entra nei pacchetti di rilascio.
