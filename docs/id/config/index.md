# Referensi konfigurasi

Satu halaman per berkas konfigurasi. Prioritas pembacaan konfigurasi adalah **`.env` → `config/installed.php` → nilai literal dalam berkas**; «nilai default» dalam tabel mengacu pada tingkat terakhir itu; jika kolom «Variabel lingkungan» bernilai, berarti `.env` bisa menimpanya.

| Berkas | Item |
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

Berkas bertipe data (`countries.php` / `genders.php` / `consent-age-sources.php`) adalah konstanta daftar, bukan item yang bisa diatur — lihat langsung di `config/`; `home-nomenid.php` khusus untuk situs resmi dan tidak masuk paket rilis.
