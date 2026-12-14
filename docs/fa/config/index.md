# مرجع تنظیمات

برای هر فایل تنظیمات یک صفحه. اولویت خواندن تنظیمات **`.env` → `config/installed.php` → مقدارهای مستقیم در فایل** است؛ «مقدار پیشفرض» در جدول به همان سطح آخر اشاره دارد؛ اگر ستون «متغیر محیطی» مقداری داشته باشد، یعنی `.env` میتواند آن را بازنویسی کند.

| فایل | موارد |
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

فایلهای نوع داده (`countries.php` / `genders.php` / `consent-age-sources.php`) ثابتهای فهرستی هستند، نه مورد قابل تنظیم — مستقیم در `config/` ببینید؛ `home-nomenid.php` فقط مخصوص سایت رسمی است و در بستههای انتشار نمیآید.
