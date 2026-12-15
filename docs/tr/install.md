<h1>Kurulum</h1>

İki kurulum yöntemi vardır: web sihirbazı (önerilen) ve komut satırı. Kurulumdan sonra yapılması gereken birkaç şey vardır; bunlar atlanırsa sorunlar kalır.

## Ortam gereksinimleri

| Öğe | Gereksinim | Kontrol komutu |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Eklentiler (extension) | `openssl`, `mbstring`, `pdo_mysql` veya `pdo_sqlite` | `php -m` |
| İsteğe bağlı eklentiler | `gd`, `fileinfo`, `curl`, `redis` | Yukarıdakiyle aynı |
| Veritabanı | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Web sunucusu | nginx (Apache de olur; örnekler nginx içindir) | — |

İsteğe bağlı bir eklenti eksikse işlevsellik hata vermeden **düşer**: `gd` yoksa avatar yükleme yerine bağlantı (link) girilir, `fileinfo` yoksa dosya uzantısına göre karar verilir, `redis` yoksa oturumlar ve önbellek dosyalara geri döner. `php bin/nomen doctor` mevcut yetenekleri listeler.

Argon2 de isteğe bağlıdır: PHP, Argon2 olmadan derlendiyse parolalar otomatik olarak bcrypt'e geçer ve günlükte `[SECURITY] 密码哈希配置已降级` satırı görünür. Belleği kısıtlı sunucularda `config/passwords.php` içindeki `memory_cost` değerini 19456'ya (19 MiB) düşürüp Argon2id kullanmaya devam edebilirsiniz.

## 1. Dosyaları yerleştirme

```bash
cd /www/wwwroot
unzip nomen-<版本>.zip -d nomenid
```

**web root, proje kökü değil `public/` dizinini göstermelidir.** Yanlış gösterilirse `config/` ve `data/` tamamen indirilebilir hâle gelir.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

`try_files` yoksa yalnızca ana sayfa açılır; `/plugin-assets/` yoksa eklenti stilleri tamamen kaybolur; `/.well-known/` yoksa OIDC keşif belgesi 404 verir.

## 2. İzinler

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

Sürüm paketinden çıkan dosyalar genelde 666 olur; **mutlaka 644'e çevrilmelidir**, aksi hâlde panel ve betikler bunları değiştiremez ve dosyalar çalıştırılabilir olarak da işlenebilir.

## 3. Kurulum sihirbazını çalıştırma

Tarayıcıda sitenin kökünü açın; `/nomen-install/` adresine 302 yönlendirmesi yapılır. Adımlar:

1. **Ortam denetimi**: eklentiler, dizin yazma izinleri, PHP sürümü. Önce kırmızı işaretli olanları düzeltin.
1. **Veritabanı**: ana bilgisayar (host), veritabanı adı, kullanıcı ve parola girin. **Bu veritabanının kendi özel hesabını kullanın, root kullanmayın**.
1. **Site bilgileri**: site adı, adres (`https://` ile başlayan, sonunda eğik çizgi olmayan), varsayılan dil ve dil değiştirmeye izin verilip verilmediği. Bu adımda ayrıca "kısa adresler" anahtarı vardır — sunucuda sahte statik (pseudo-static) yapılandırılmadıysa kapatın.
1. **Yönetici**: kullanıcı adı, e-posta, parola.
1. **Eklentiler**: etkinleştirmek istediğiniz eklentileri işaretleyin.
1. **E-posta**: SMTP. Boş bırakılabilir; sonradan panelde doldurulur.
1. **Onay**: bir kez daha kontrol edin ve kur'a tıklayın.

Kurulumdan sonra `public/nomen-install/` dizinini silin veya yeniden adlandırın (isteğe bağlı, ancak herkese açık sitelerde silmek önerilir).

## 4. Kurulumdan sonra yapılması zorunlu

### 1. Pepper'ı ayarlayın

```env
APP_PEPPER=<64 位随机字符串>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**Kullanıcılar olduktan sonra pepper asla değiştirilmemelidir**: tüm parola özetlerinde (hash) yer alır; değiştirilirse kimse giriş yapamaz ve geri alınamaz. Kurulum sihirbazı bir tane üretir, ancak **başka bir programdan taşınan eski sitelerde ayarı kontrol edin**. Ayarlanmamışsa hata günlüğünde `[SECURITY] APP_PEPPER 未配置` görünür.

### 2. Hata ayıklamayı kapatın

```env
APP_DEBUG=0
```

### 3. SMTP yapılandırın

Yapılandırmadan da çalışır, yalnızca e-posta göndermez (kayıt aktivasyonu, parola kurtarma ve bildirimler sessizce atlanır).

### 4. Her şeyi kontrol edin

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://你的站点/api/version
```

`doctor` veritabanı bağlantısını, dizin izinlerini, pepper'ı ve isteğe bağlı eklentileri bildirir.

GeoIP ve arama gibi eklentiler ek bağımlılıklar gerektirir (geoip2 / mmdb, harici arama motoru); kurulu olmasalar da çalışır, yalnızca işlevleri boşta kalır; kurulum yöntemi [Resmî eklentiler](plugins/index.nomen) sayfasındadır.

## 5. Komut satırıyla kurulum

Web sihirbazını kullanmak istemiyorsanız:

```bash
php bin/nomen install
```

Aynı soruları etkileşimli olarak sorar. Betikli dağıtım için uygundur; kurulumdan sonra yukarıdaki dört şey aynen geçerlidir.

## 6. Yükseltme

1.9.1'den itibaren `bin/nomen deploy` önerilir; otomatik güncellemeyle aynı kuralları kullanır: önce prova (dry-run), onay sonrası otomatik yedekleme, siteye özel dosyaları atlama ve geçişleri (migration) çalıştırma.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Elle üzerine yazılacaksa:

```bash
# 1. 备份
mysqldump --single-transaction -u<用户> -p <库> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. 替换文件，排除这些
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini（被 chattr +i 锁着）
#    config/autoupdate.php（改过更新源 / 备份 / 计划的话）
#
#    plugins.php 和 skins.php 里的 enabled 列表是站点配置，不是发行包模板——
#    被包覆盖会把你启用的插件 / 皮肤重置回默认。

# 3. 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. 验证
curl -s https://你的站点/api/version
```

Site ayrıca kendi başına [otomatik güncelleme](ops/auto-update.nomen) yapabilir; önce veritabanını ve dosyaları yedekler, sonra üzerine yazar, geçiş yapar ve geri döner.

Yükseltme ayrıntıları ve "ne yıkıcı değişiklik sayılır" için [Uyumluluk ve yükseltme](internals/compatibility.nomen) bölümüne bakın.

## 7. Yerelde çalıştırma

nginx yapılandırmadan da çalıştırabilirsiniz; PHP'nin yerleşik sunucusu yeterlidir:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php`, nginx'in `try_files` yapısını taklit eder:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// PHP 内置服务器对带扩展名的地址会把 SCRIPT_NAME 设成请求路径本身，
// 真实 nginx 下是 /index.php。不修正的话 /plugin-assets/*.css、/sitemap.xml 会 404。
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Sorun giderme

| Belirti | Neden |
| --- | --- |
| Tüm sayfalar 404, yalnızca ana sayfa açılıyor | `try_files` eksik |
| Dizin adresleri (`/w/`) 404 | `try_files` içinde `$uri/` eksik |
| Eklenti stilleri tamamen kayboldu, sayfalar açılıyor | vhost'ta PHP'den önce yakalayan bir `location ~ .*\.(js\|css)?$` var; `^~ /plugin-assets/` ekleyin |
| 500 ve günlükte `[nomen] [xxxxxxxx]` var | Bu numarayla hata günlüğünü grep'leyin |
| Sürekli `/nomen-install/` adresine 302 | `config/installed.php` üretilmemiş; kurulum tamamlanmamış |
| Kimse giriş yapamıyor | Pepper değişmiş ya da veritabanı ile `installed.php` aynı set değil |
| Çince karakterler soru işaretine dönüşüyor | Veritabanı bağlantısı utf8mb4 kullanmıyor |

## Kontrol listesi

- [ ] root, `public/` dizinini gösteriyor
- [ ] `try_files` içinde `$uri/` var; `/plugin-assets/` ve `/.well-known/` geçiriliyor
- [ ] Dosya sahibi `www:www`, 644; yazılabilir dizinler 775
- [ ] `APP_PEPPER` rastgele bir değer ve güvenli bir yerde saklanıyor
- [ ] `APP_DEBUG` kapalı
- [ ] SMTP yapılandırılmış (ya da açıkça e-posta göndermeme kararı alınmış)
- [ ] `/api/version` yanıt veriyor
- [ ] Yedekleme betiği bağlanmış
