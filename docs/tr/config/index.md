# Yapılandırma başvurusu

Her yapılandırma dosyası için bir sayfa. Yapılandırma okunurken öncelik **`.env` → `config/installed.php` → dosyadaki sabit değerler** şeklindedir; tablodaki «varsayılan değer» son seviyeyi ifade eder; «Ortam değişkeni» sütununda değer varsa, `.env`'in onu geçersiz kılabileceği anlamına gelir.

| Dosya | Öğeler |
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

Veri türündeki dosyalar (`countries.php` / `genders.php` / `consent-age-sources.php`) liste sabitleridir, ayarlanabilir öğe değildir — doğrudan `config/` içinde bakın; `home-nomenid.php` yalnızca resmi site içindir ve yayın paketlerine girmez.
