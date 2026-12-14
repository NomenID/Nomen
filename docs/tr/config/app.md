# config/app.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretmeniz yeterli — elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `config/app.php`

Çerçevenin ana yapılandırması: sürüm numarası, güvenlik parametreleri, oturum süreleri, hız sınırı eşikleri, isteğe bağlı özellik anahtarları, veritabanı ve Redis bağlantıları. Anahtarların çoğu `.env` veya yükleyicinin ürettiği `config/installed.php` ile geçersiz kılınabilir; tablodaki «varsayılan değer», ikisi de ayarlanmadığında kullanılan yedek değerdir.

Toplam 59 öğe.

## Basics

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `name` | — | ← brand.name | `config/brand.php` içindeki `name` değerinden alınır |
| `version` | — | 1.17.3 | Sürüm numarası; tüm depoda tek yer. Sürüm çıkarırken burada değiştirin; paketleme betiği paket adını buradan alır |
| `base_url` | — | ← brand.base_url | `config/brand.php` içindeki `base_url` değerinden alınır |

## Security

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | UYARI: pepper her parola karmasının bir parçasıdır. Canlıya alındıktan sonra asla değiştirilmemelidir; değiştirilirse mevcut parolaların hiçbiri doğrulanamaz ve geri dönüş imkânı yoktur. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Şu anda kullanılmıyor; gelecekteki kullanım için saklanıyor. |
| `csrf_enabled` | — | true | CSRF belirteci doğrulansın mı. Normalde kapatmayın; kapatılırsa hiçbir formun siteler arası koruması kalmaz |

## Session

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `session_lifetime` | — | 7200 | Oturumu kapalı ziyaretçiler için çerez süresi: 2 saat |
| `session_name` | — | ← brand.session_name | `config/brand.php` içindeki `session_name` değerinden alınır |
| `login_ttl` | — | 2592000 | Oturum açtıktan sonra varsayılan süre: 30 gün hareketsizlikten sonra yeniden oturum açın; her ziyaret bunu uzatır. |
| `login_max_ttl` | — | 7776000 | Oturum açma anından itibaren katı üst sınır: 90 gün, sonra yeni oturum açmak gerekir. |
| `login_captcha_threshold` | — | 5 | Oturum açma koruması: IP başına dakikadaki oturum açma denemesi sayısının üzerinde captcha istenir |
| `login_ip_hard_limit` | — | 20 | IP başına dakikadaki oturum açma denemelerinin katı sınırı; bunun üzerinde reddet |
| `two_factor_pending_ttl` | — | 600 | Bekleyen ikinci faktör oturumunun süresi (saniye) |
| `login_failed_method_ttl` | — | 900 | Oturum açma sayfası «bu yöntem zaten denendi» bilgisini ne kadar hatırlar (saniye); sonrasında ipucu düşer ki ertesi gün dönmek kafa karıştırmasın. |
| `support_email` | — | ← brand.support_email | Kullanıcılara gösterilen genel iletişim adresi; buraya kişisel yönetici posta kutusu koymayın. |
| `admin_notify_email` | — | ← brand.admin_notify_email | «Yeni bilet» yönetici bildirimlerinin alıcısı: yöneticinin kendi posta kutusu, support_email'den ayrı. Bildirimler aşağıdaki admin_notify_window'a göre toplanır; her bilet için bir e-posta değil. |
| `recovery_ctx_ttl` | — | 7200 | İtiraz sayfasında hesap kurtarmanın hesap bağlamı süresi (saniye) |
| `recovery_submit_limit` | — | 5 | IP başına itiraz gönderimi |
| `recovery_submit_window` | — | 3600 | Yukarıdaki sınır için pencere (saniye) |
| `recovery_token_ttl` | — | 604800 | Kurtarma oturum açma bağlantısının süresi (saniye) |
| `recovery_attach_max_bytes` | — | 1048576 | Görsel başına kanıt sınırı (1 MB; daha büyük dosyalar reddedilir) |
| `recovery_attach_max_count` | — | 5 | İtiraz başına maksimum görsel sayısı |
| `recovery_attach_tmp_ttl` | — | 7200 | Gönderilmemiş hazırlanan görseller ne kadar tutulur (saniye) |
| `recovery_upload_limit` | — | 40 | IP başına saatte yükleme sayısı |
| `recovery_upload_window` | — | 3600 | Yukarıdaki yükleme sayısı sınırının istatistik penceresi (saniye) |
| `admin_notify_window` | — | 86400 | «Yeni bilet» yönetici bildirimleri için kısma penceresi (saniye). Bir pencere site genelinde paylaşılır: penceredeki ilk bilet hemen bir özet e-postası gönderir; aynı penceredeki sonraki biletler e-posta gönderilmeden saklanır ve bir sonraki pencereye dahil edilir. 86400 = günde en fazla bir e-posta (istenen varsayılan); daha hızlı bildirim için düşürün. |

## OAuth

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | Yetkilendirme kodu süresi: 10 dakika |
| `access_token_ttl` | — | 3600 | Erişim belirteci süresi: 1 saat |
| `refresh_token_ttl` | — | 15552000 | Yenileme belirteci süresi: 180 gün |
| `token_hash_algorithm` | — | sha512 | Belirteç karma algoritması (eski SHA-256 satırlarını doğrulanabilir tutar) |

## features

İsteğe bağlı özellikler: hepsi varsayılan olarak kapalıdır, siteler yalnızca ihtiyaç duyduklarını etkinleştirir. guardians — aile ve küçükler denetimi (ebeveyn onayı, ebeveyn e-postası, aile sayfası); country — kayıt sırasında ülke / bölge sormak (IP ön doldurmayla). Yükleyicinin «Uzantılar» adımı bunları etkinleştirebilir; sonrasında config/installed.php içindeki features bölümünü düzenleyin veya ortam değişkenlerini kullanın.

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `features.guardians` | — | kapalı (FEATURE_* veya `installed.php` ile açın) | Aile ve küçükler denetimi: ebeveyn onayı, ebeveyn e-postası, aile sayfası |
| `features.country` | — | kapalı (FEATURE_* veya `installed.php` ile açın) | Kayıt sırasında ülke / bölge doldurma (IP ön doldurmayla) |
| `features.botkeys` | — | kapalı (FEATURE_* veya `installed.php` ile açın) | — |

## Diğer

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Oturum kapatıldığında ve tarayıcı dili hiçbir şeyle eşleşmediğinde yedek dil; yükleyicinin «Site» adımı bunu ayarlar. |
| `language_allow_switch` | — | true | Kapalıyken site her zaman varsayılan dili kullanır: dil seçici, ?lang= ve hesap başına tercih çalışmayı durdurur. |

## Database

Sürücü mysql / mariadb / sqlite'tır; SQLite path kullanır, proje köküne göre; diğer alanlar yok sayılır.

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`; `sqlite` yazıldığında yalnızca `path` dikkate alınır |
| `db.host` | `DB_HOST` | 127.0.0.1 | MySQL ana makine adı veya IP |
| `db.port` | `DB_PORT` | 3306 | MySQL bağlantı noktası |
| `db.name` | `DB_NAME` | nomen | Veritabanı adı |
| `db.user` | `DB_USER` | nomen | Veritabanı hesabı. Her veritabanı kendi özel hesabını kullanır; root kullanmayın |
| `db.pass` | `DB_PASS` | '' | Veritabanı parolası |
| `db.path` | `DB_PATH` | database/nomen.sqlite | SQLite dosya yolu; göreli yollar proje kökünden hesaplanır |

## Redis

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Redis ana makine adı veya IP |
| `redis.port` | `REDIS_PORT` | 6379 | Redis bağlantı noktası |
| `redis.db` | `REDIS_DB` | 0 | Redis veritabanı numarası; örnek başka programlarla paylaşılıyorsa öteleyin |
| `redis.password` | `REDIS_PASSWORD` | '' | Redis parolası; parola ayarlanmadıysa boş bırakın |

## Cache

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | Dosya önbellek dizini sınırı; en eski girdiler önce atılır. 0 = sınırsız. |

## OAuth scopes

Kullanılabilir OAuth kapsamları

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `scopes.openid` | — | Temel profil | Yalnızca `sub` verir, kimlik tanımlayıcısı |
| `scopes.profile` | — | kullanıcı adı, görünen ad, avatar | Görünen ad ve avatar |
| `scopes.email` | — | Doğrulanmış e-posta | Doğrulanmış e-posta |
| `scopes.gender` | — | Cinsiyet | — |
| `scopes.birthdate` | — | Doğum tarihi | — |
| `scopes.bot.keys` | — | Sizin için bot anahtarları oluşturma ve yönetme | — |

## scope_risks

Yetkilendirme sayfasının risk düzeyleri (low / medium / high). Yazılmayanlar çekirdek varsayılanlarını kullanır (bkz. OAuthClients): kimlik türü düşük, iletişim ve profil türü orta, kullanıcı adına işlem yapabilen yüksek. Eklentilerin eklediği kapsamlar varsayılan olarak high'dır.

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## Diğer

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | WebAuthn RP ID'si; tarayıcı adres çubuğundaki siteyle eşleşmelidir |
| `webauthn_rp_name` | — | ← brand.name | WebAuthn penceresinde gösterilen site adı |
