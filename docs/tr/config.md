<h1>Yapılandırmaya Genel Bakış</h1>

Yapılandırma üç katmandan oluşur, en yüksek öncelikten en düşüğe:

```
.env  →  config/installed.php  →  config/*.php içindeki değişmez değerler
```

`config/app.php` gibi dosyalar önce `.env`, sonra `installed.php` okur; ikisi de yoksa dosyada yazılı varsayılan değerleri kullanır. Yönetim panelindeki «Ayarlar» sayfasında değiştirilenler veritabanındaki `site_settings` tablosuna gider ve yukarıdaki üç katmandan **daha yüksek** önceliğe sahiptir (bu, çalışma zamanı geçersiz kılmasıdır).

## Üç yerin her biri neyi yönetir

| Yer | Kim değiştirir | git'e girer mi |
| --- | --- | --- |
| `.env` | operasyon (ops), elle | girmez (`.gitignore` engeller) |
| `config/installed.php` | yükleyici üretir, sonrasında elle değiştirilir | girmez (dağıtımda hariç tutulur) |
| `config/*.php` | geliştiriciler / site sahibi varsayılan değerleri değiştirir | girer |
| `config/autoupdate.php` | site sahibi güncelleme kaynağı / yedekler / zamanlamayı yapılandırır | şablon girer; sitenin değiştirdiği sürüm yükseltmede korunur |
| `config/passwords.php` | parola karma algoritması / parametreler / yükseltme ilkesi | şablon girer; sitenin değiştirdiği sürüm yükseltmede korunur |
| Yönetim panelindeki «Ayarlar» | site sahibi | veritabanına girer |

**Yükseltme sırasında `config/installed.php` ve `.env` dosyalarını hariç tutun**, yoksa yeniden kurulum gibi olur; `config/autoupdate.php` dosyasını değiştiren siteler de onu hariç tutmalıdır (otomatik güncelleme onu kendisi üzerine yazmaz).

İsteğe bağlı yapılandırma dosyaları (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **yokken yerleşik varsayılan değerleri kullanır** ve hata vermez; `config/app.php` (veritabanı bağlantısı dahil) ve `installed.php` yine de zorunludur.

## Siteye özel değişiklikler: `config/NomenModification.php`

Küçük bir değişiklik için eklenti yazmak istemiyorsanız kodu bu dosyaya koyun. Eklentiler yüklendikten sonra çalışır ve doğrudan `Nomen\Src\Hooks::add()` ve `Nomen\Src\Nav::add()` kullanabilir — kancalar ve gezinme, eklentilerdekiyle birebir çalışır. Yükseltmeler onu üzerine yazmaz (diğer `config/*.php` dosyaları gibi sitenin sürümü korunur).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

Gezinme öğeleri çekirdek gezinmesinden önce kaydedilir; çekirdek öğeleriyle aynı ada sahip olanları çekirdek devralır. Çekirdek gezinme öğesinin metnini / görünürlüğünü değiştirmek için `nav.items` kancasını kullanın. Bu dosya isteğin erken aşamasında çalışır; içine çıktı, ağır iş veya oturum durumuna bağlı mantık koymayın.

## Yüklenen varlıklar için harici alan adı

Avatar, uygulama ve oturum açma simgeleri ve hesap kurtarma ekleri varsayılan olarak bu sitenin `/assets/...` yolunu kullanır. Tarayıcıların bu dosyaları başka bir alan adından yüklemesini istiyorsanız `config/assets.php` içinde yapılandırın:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` yalnızca alan adını değiştirir ve `/assets/<type>/...` yolunu korur; `types` tek bir tür için tüm öneki değiştirir (aksi halde `base_url` kullanılır). Nomen yalnızca üretilen bağlantıları değiştirir; **dosyalar yine bu sitede kalır**: `public/assets/` altındaki ilgili klasörleri kendiniz o alan adına aynalamanız, ters vekil yapmanız veya eşitlemeniz gerekir; yeni yüklemeler dahil, aksi halde 404 döner. Harici alan adı için HTTPS önerilir: varsayılan CSP `img-src` yalnızca `https:` izin verir; enforce moduna geçildiğinde http alan adı tarayıcıda engellenir. Zaten `http(s)://` bağlantısı olan avatar olduğu gibi kalır ve harici alan adını kullanmaz. Eklentiler URL'leri `asset.*` kancalarıyla değiştirebilir; kanca başvurusuna bakın.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 rastgele karakter>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<şifre>
# SQLite için bu satırı kullanın, driver'ı sqlite yapın
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<şifre>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` dosyasının CRLF olması sorun değildir** (çözümlerken kırpılır), ancak değerlere tırnak dışında boşluk koymayın.

## installed.php

Yükleyicinin yazdığı şey, kabaca:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 rastgele karakter>',
    'secret' => '<rastgele>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

Gözden kaçması kolay birkaç anahtar:

| Anahtar | Açıklama |
| --- | --- |
| `app.base_url` | canonical, OAuth `redirect_uri` ve e-posta bağlantılarının tümü bunu kullanır — **alan adı değişince burası da değiştirilmeli** |
| `app.pretty_urls` | `false` değeri `index.php?page=` kullanır; güzel URL'ler yapılandırılmadıysa bunu açın |
| `app.features` | isteğe bağlı `guardians` / `country` özellikleri, varsayılan olarak kapalı |
| `pepper` | parola karmalama işlemine katılır; **kullanıcılar var olduktan sonra asla değiştirmeyin** |
| `redis.db` | aynı Redis'te birden çok program çalışırken her siteye ayrı db verin |

## config/\*.php

Her dosyanın her anahtarının ayrıntılı açıklaması [yapılandırma başvurusu](config/index.nomen) içinde kendi sayfalarındadır. Burada yalnızca nasıl değiştirileceği:

```php
// config/brand.php: varsayılan değerleri değiştirin
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

Buradaki değişmez değerleri değiştirmek yalnızca «ilk iki katmanın da bulunmadığı» durumu etkiler. Yönetim panelinde zaten ayarlanmış değerler geriye dönük olarak üzerine yazılmaz.

## Yönetici ayarları

Yönetim paneli ← «Ayarlar» sayfası, `site_settings` içine yazılır:

| Anahtar | Açıklama |
| --- | --- |
| `security.login_2fa` | site genelinde iki adımlı doğrulama ilkesi |
| `cache.backend` | önbellek arka ucu |
| `api.nomen_api` | site API'sinin ana anahtarı |
| `homepage.*` | ana sayfa modu, başlık, düğmeler, bağlantılar |
| `login.method_*` | beş oturum açma yönteminin anahtarları |
| `security.2fa_method_*` | iki adımlı doğrulama yöntemlerinin anahtarları (`oauth_<slug>` üçüncü taraf sağlayıcılara karşılık gelir) |

Yönetici değişiklikleri **anında** geçerli olur (sonraki istek veritabanını okur); PHP yeniden yüklemeye gerek yoktur.

## Değişiklikler ne zaman geçerli olur

| Ne değişti | Nasıl geçerli olur |
| --- | --- |
| `.env` / `config/*.php` | sonraki istek. opcache açık ve zaman damgası denetimi kapalıysa PHP-FPM'i yeniden yükleyin |
| Yönetici ayarları | sonraki istek |
| Ön uç `frontend/` | yeniden derleyin (`npm run build`); sürüm paketinden dağıtıldıysa bir şey gerekmez |
| Tema / eklenti | sonraki istek |
| nginx | önce `nginx -t`, sonra `reload` |

## Yapılandırmanın geçerli olduğunu doğrulama

```bash
# Bu sitede gerçekten çalışan sürüm
curl -s https://your-site.example/api/version

# Resmi sürüm kaynağı (official eklentisi; yalnızca resmi sitede var)
curl -s https://nomenid.org/official-api/releases/latest

# Sürüm sayfası site adını, temayı ve dili gösterir
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

Yanlış yapılandırma sitenin başlamasını engelliyorsa `APP_DEBUG=1` değerini geçici olarak açın (**doğrulama biter bitmez kapatın**) ve hangi dosyanın hangi satırı olduğunu tam olarak görün.

## Tuzaklar

- **`config/app.php` değiştirildi ama etki etmedi**: `.env` veya `installed.php` içinde aynı adlı anahtar var (önceliği daha yüksek).
- **Alan adı yalnızca nginx'te değiştirildi**: `base_url` değişmedi, bu yüzden oturum açma geri çağırmaları ve e-posta bağlantıları eski alan adını gösteriyor.
- **`config('app.pepper')` bir şey döndürmüyor**: yapılandırma dosyaları bütün olarak `require` edilir; anahtarları `$config['pepper']` ile okuyun.
- **`installed.php` bir yükseltme paketi tarafından üzerine yazıldı**: bu yeniden kurulumdur — veritabanı bağlanamaz ve `pepper` değişmiştir.

## Kontrol listesi

- [ ] `.env` ve `installed.php` ikisi de yedeklerde
- [ ] `base_url` gerçek adresle uyumlu (https dahil)
- [ ] `APP_PEPPER` güvenli bir yerde saklanıyor
- [ ] Canlıda `APP_DEBUG` kapalı
- [ ] Yapılandırma değişikliklerinden sonra `/api/version` ile doğrulandı
