# مرجع الإعدادات

صفحة لكل ملف إعدادات. أولوية قراءة الإعدادات هي **`.env` ← `config/installed.php` ← القيم الحرفية في الملف**؛ «القيمة الافتراضية» في الجدول تعني المستوى الأخير؛ وإذا كان لعمود «متغير البيئة» قيمة، فذلك يعني أن `.env` يمكنه تغطيتها.

| الملف | عدد الإعدادات |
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

الملفات من نوع البيانات (`countries.php` / `genders.php` / `consent-age-sources.php`) هي ثوابت قوائم وليست بنودًا قابلة للضبط، اطّلع عليها مباشرة في `config/`؛ أما `home-nomenid.php` فهو مخصص للموقع الرسمي فقط ولا يُضمَّن في حزم الإصدار.
