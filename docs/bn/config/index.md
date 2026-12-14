# কনফিগ রেফারেন্স

প্রতিটি কনফিগ ফাইলের জন্য একটি পৃষ্ঠা। কনফিগ পড়ার অগ্রাধিকার হলো **`.env` → `config/installed.php` → ফাইলের লিটারেল মান**; টেবিলের «ডিফল্ট মান» বলতে শেষ স্তরটি বোঝায়; «এনভায়রনমেন্ট ভেরিয়েবল» কলামে মান থাকলে বোঝায় `.env` তা ওভাররাইড করতে পারে।

| ফাইল | কনফিগ আইটেম |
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

ডেটা-ধরনের ফাইলগুলো (`countries.php` / `genders.php` / `consent-age-sources.php`) তালিকা কনস্ট্যান্ট, সমন্বয়যোগ্য আইটেম নয় — সরাসরি `config/`-এ দেখুন; `home-nomenid.php` শুধু অফিসিয়াল সাইটের জন্য, রিলিজ প্যাকেজে থাকে না।
