# कॉन्फ़िग संदर्भ

प्रत्येक कॉन्फ़िग फ़ाइल के लिए एक पेज। कॉन्फ़िग पढ़ने की प्राथमिकता **`.env` → `config/installed.php` → फ़ाइल में शाब्दिक मान** है; तालिका में «डिफ़ॉल्ट मान» आखिरी स्तर को दर्शाता है; «पर्यावरण चर» कॉलम में मान होने का मतलब है कि `.env` उसे अधिलेखित कर सकता है।

| फ़ाइल | आइटम |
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

डेटा-प्रकार की फ़ाइलें (`countries.php` / `genders.php` / `consent-age-sources.php`) सूची स्थिरांक हैं, समायोज्य आइटम नहीं — सीधे `config/` में देखें; `home-nomenid.php` केवल आधिकारिक साइट के लिए है और रिलीज़ पैकेज में नहीं आती।
