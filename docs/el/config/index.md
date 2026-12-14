# Αναφορά ρυθμίσεων

Μία σελίδα για κάθε αρχείο ρυθμίσεων. Η προτεραιότητα κατά την ανάγνωση των ρυθμίσεων είναι **`.env` → `config/installed.php` → οι κυριολεκτικές τιμές στο αρχείο**· η «προεπιλεγμένη τιμή» στον πίνακα αφορά το τελευταίο επίπεδο· αν η στήλη «Μεταβλητή περιβάλλοντος» έχει τιμή, σημαίνει ότι το `.env` μπορεί να την παρακάμψει.

| Αρχείο | Ρυθμίσεις |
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

Τα αρχεία τύπου δεδομένων (`countries.php` / `genders.php` / `consent-age-sources.php`) είναι σταθερές λιστών, όχι ρυθμιζόμενα στοιχεία — δες τα απευθείας στο `config/`· το `home-nomenid.php` προορίζεται μόνο για τον επίσημο ιστότοπο και δεν περιλαμβάνεται στα πακέτα κυκλοφορίας.
