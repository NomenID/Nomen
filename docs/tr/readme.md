<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

Özgür hesap galaksisi

Nomen, web siteleriniz için hesap sistemi sağlayan özgür bir yazılımdır: kayıt, oturum açma ve yetkilendirme — hepsini o halleder. Tek bir örnek (instance) kurarsınız; birden fazla siteniz aynı hesap kümesini paylaşır ve kullanıcılar tek bir kimlikle yetinir, her sitede yeniden kaydolmak zorunda kalmaz.

Hesap verileri kendi sunucunuzda saklanır ve üçüncü bir taraftan geçmez. Kod GPL-3.0-only lisansıyla yayımlanır; kendiniz kurabilir, değiştirebilir ve yeniden dağıtabilirsiniz.

Teknoloji yığını PHP + MySQL / MariaDB / SQLite'dir.

## Resmi örnekler

- [nomenid.org](https://nomenid.org/): resmi site; site içi belgeleri (`/w`), indirmeleri ve sürüm bilgilerini içerir
- [id.caellab.com](https://id.caellab.com/)

Her iki örnek de aynı çekirdeği kullanır.

## Nasıl çalışır

Nomen yalnızca hesaplarla ve kimlikle ilgilenir; bağlanan siteler kendi işlerini kendileri yönetir. Bir kullanıcı A sitesinde oturum açmak istediğinde Nomen'e yönlendirilir, kimlik doğrulamasını tamamlar ve sonuçla birlikte A sitesine geri döner; B sitesine gittiğinde zaten oturum açılmış kimlik doğrudan kullanılabilir.

Siteler Nomen'e OAuth 2.0 üzerinden bağlanır. Standart bir OIDC istemcisi, bulgu belgesini (`/.well-known/openid-configuration`) okuyarak da doğrudan bağlanabilir.

```
            Nomen
        （账号 / 身份）
             │
     ┌───────┼───────┐
   站点 A   站点 B   应用 C
```

Bir sitenin Nomen'i kullanıp kullanmayacağına ve diğer sitelerle hesap paylaşıp paylaşmayacağına o sitenin kendi yöneticisi karar verir.

## Hızlı başlangıç

1. Eşleşen sürümü [sürüm paketinden](https://dl.caellab.com/file/nomen/) indirin ve site dizinine açın
1. Web Kökünü `public/` klasörüne yönlendirin
1. Siteyi ziyaret edin ve kurulum sihirbazını tamamlayın

Komut satırından da kurabilirsiniz: `php bin/nomen install`.

Kurulum tamamlandığında ve her yükseltme sonrasında, sitenin ana bilgisayar adı, sürüm numarası ve olay türü (kurulum / yükseltme) nomenid.org'a bir kez raporlanır; yerel makinede veya özel ağda kurulan siteler rapor göndermez. Raporlamak istemiyorsanız `config/report.php` içindeki `enabled` değerini `false` yapın — kurulumdan önce veya yükseltmeden önce, ikisi de olur.

Nginx'e yeniden yazma kuralı eklenmelidir; sunucu ortamı, zamanlanmış görevler ve yükseltmeler için aşağıdaki [Dağıtım](#部署) bölümüne bakın, diğer ayrıntılar [INSTALL.nomen](INSTALL.nomen) içindedir.

## Özellikler

**Hesaplar**

- Bir kullanıcı adına en fazla 5 e-posta adresi bağlanabilir ve bunlardan biri tercih edilen adres olarak ayarlanır
- Altı oturum açma yöntemi: parola, e-posta doğrulama kodu, geçici anahtar, Passkey (WebAuthn), üçüncü taraf oturum açma ve QR kodla oturum açma
- Üçüncü taraf oturum açma GitHub, Google, Microsoft ve CaelLabID'i destekler; ayrıca herhangi bir standart OAuth 2.0 sağlayıcısına da bağlanabilir
- Oturum açma durumu varsayılan olarak 30 gün kalır, her kullanımda uzar ve en fazla 90 gün olur. "Bu herkese açık bir cihazdır" seçeneği işaretlenirse oturum yalnızca tarayıcı oturumu boyunca geçerli olur
- Etkin cihazlar görüntülenebilir ve tek bir oturum ayrı ayrı sonlandırılabilir
- Avatar, dil ve tema tercihi, e-posta yönetimi, parola değiştirme ve hesap silme

**Güvenlik**

- Passkey ile parolasız oturum açma; iki adımlı doğrulama TOTP, e-posta doğrulama kodu, hesap parolası veya etkin bir üçüncü taraf sağlayıcıyı kullanabilir ve kurtarma kodları her zaman kullanılabilir
- Oturum açma yöntemleri ve iki adımlı doğrulama yöntemleri yönetim panelinde tek tek açılıp kapatılabilir; site için varsayılan oturum açma yöntemi de belirlenebilir ve eklentiler yeni yöntemler kaydedebilir
- Kimlik bilgileri unutulduğunda bir itiraz süreci işler: kullanıcı başvuru yapar, yönetici inceler ve onay sonrasında tek kullanımlık bir kurtarma bağlantısı gönderilir
- Aritmetik CAPTCHA, oturum açma ve API hız sınırlaması ile CSP gibi güvenlik yanıt başlıkları

**Dış taraflara kimlik ve API sunma**

- PKCE'nin yalnızca S256'yı kabul ettiği OAuth 2.0 yetkilendirme kodu akışı
- OpenID Connect: `/oidc/jwks.json`, id\_token içinde nonce ile
- `/api/userinfo` verilen scope'a göre `sub`, kullanıcı adı, görünen ad, avatar ve e-postayı döndürür
- Geliştiriciler açık platformda kendi uygulamalarını oluşturabilir ve geri çağrı adresleri ile scope'ları yapılandırabilir
- Salt okunur site API'si: `/nomen-api`
- Bot anahtarları (isteğe bağlı): betiklere, CI'ya ve bağlı sitelere platform ve scope'a göre yetkilendirilen kısıtlı anahtarlar verir; site beyaz listeleri ve geçerlilik süreleri belirlenebilir, istediğiniz zaman iptal edilebilir

**Aile ve küçüklerin korunması (isteğe bağlı)**

- Ebeveyn e-posta adresi gerektiren bir ebeveyn onayı mekanizması
- Ebeveynler çocuğun parolasını sıfırlayabilir ve hesabı geçici olarak kilitleyebilir, ancak çocuğun diğer kişisel verilerini göremez
- Kayıt sırasında seçilen ülke veya bölgeye göre yerel rıza yaşı kuralları uygulanır

**Belgeler ve arama**

- Yerleşik belge sayfaları: gövde metni Markdown veya NomenCode ile yazılabilir; içindekiler tablosu, sayfa ağacı kenar çubuğu ve önceki/sonraki gezinme içerir; her değişiklik satır satır karşılaştırılabilen bir anlık görüntü (snapshot) bırakır. Belge içe aktarılabilir ve otomatik olarak sitemap oluşturulur
- Site içi arama varsayılan olarak veritabanını sorgular; Meilisearch, OpenSearch veya Elasticsearch'e de geçilebilir
- Site içi bildirimler

**Yönetim ve işletme**

- Vue tek sayfa yönetim paneli: kullanıcı, uygulama, uç nokta, kurtarma talebi, izin, günlük, terminal, site ayarları ve eklenti sayfaları
- Yönetici izinleri gruba göre atanır: "İzinler" sayfasında gruba yetenekler yapılandırın ve kullanıcı ayrıntılarında grupları işaretleyin; menüler ve API'ler birlikte etkin olur
- Güncelleme kurma, zamanlanmış görevleri çalıştırma, günlükleri temizleme, herhangi bir hesabı silme ve terminali açma yetenekleri `*` joker karakteriyle verilemez — gruba tek tek işaretlenmeleri gerekir; `superadmin` grubu hepsine sahiptir ve kurulum sırasında oluşturulan yönetici bu grubun üyesidir
- Terminal izni olan yöneticiler, yönetim panelindeki "Terminal" sayfasında `sudo` yazarak Nomen Sudo Mode'a girebilir: doğrulama bağlantısını açın ve Passkey, TOTP, e-posta doğrulama kodu veya parola ile doğrulayın. Sunucuda `php bin/nomen sudo` aynı komut kümesine girer
- Yönetim paneli hesap oluşturabilir, parola sıfırlayabilir ve bir hesabın iki adımlı doğrulamasını kapatabilir; kendiniz oluşturduğunuz ve 3 günü dolmamış hesaplar silinebilir, diğerleri Nomen Sudo Mode içinde silinir
- Etkinlik günlüğü önem derecesine göre dört seviyeye ayrılır; seviye, tür, işlemi yapan ve hedefe göre filtrelenebilir; alanların önce/sonra karşılaştırması görülebilir ve CSV olarak dışa aktarılabilir
- Site sağlığı kontrolleri: PHP ve eklentiler, veritabanı, dizin izinleri, cron, e-posta, önbellek, güncellemeler, disk ve daha fazlası; eklentiler kendi kontrollerini ekleyebilir
- Genel bakış sayfasındaki etkinlik/haber kartları yukarı ve aşağı sıralanabilir ve yönetici başına kaydedilir
- Zamanlanmış görevler yalnızca tek bir cron satırı gerektirir. Cron yapılandırmamak kullanımı etkilemez — zamanlanmış görevler yalnızca zamanında çalışmaz
- Yönetim panelinde otomatik güncelleme: varsayılan olarak açıktır ve yalnızca yama sürümleri otomatik kurulur; güncellemeden önce veritabanı ve dosyalar yedeklenir, başarısızlıkta otomatik geri alma yapılır ve resmi sürüm paketleri imza doğrulamasından geçer
- Önbellek Redis, dosya ve veritabanını destekler; Redis'e bağlanılamadığında otomatik olarak daha alt düzeye geçer
- Ana sayfanın başlığı, düğmeleri ve şablonları yönetim panelinde düzenlenebilir; ayrıca herhangi bir site içi sayfa doğrudan ana sayfa olarak belirlenebilir

**Arayüz ve eklentiler**

- 25 arayüz dili; varsayılan dil ve kullanıcıların dil değiştirip değiştiremeyeceğine site sahibi karar verir
- Temalar değiştirilebilir — paketle birlikte iki tema gelir ve kendiniz de yazabilirsiniz; kullanıcılar ayarlarından hangisini kullanacaklarını seçebilir
- Özellikler eklentilerle genişletilir
- Site adı, simge, telif hakkı, sayfa alt bilgisi ve yasal bağlantıların hepsi yapılandırılabilir

Bazı özellikler varsayılan olarak kapalıdır; kurulum sırasında seçebilir veya kurulumdan sonra `config/installed.php` dosyasını düzenleyebilirsiniz.

---

## Dağıtım

### Ortam

| Bileşen | Gereksinim |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Veritabanı | MySQL 8+, MariaDB 10.6+ veya SQLite 3.35+ — birini seçin |
| Composer | Yalnızca kaynaktan dağıtımda gerekir; sürüm paketi `vendor/` klasörünü zaten içerir |
| Redis | İsteğe bağlı; hız sınırlama, önbellek ve diğer cihazlardaki oturumları sonlandırma için |
| Node.js | 20.19+ veya 22.12+; yalnızca ön uçla çalışırken gerekir |

### Nginx

Bir yeniden yazma kuralı gerekir:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Bu kural olmadan genellikle yalnızca ana sayfa açılır. Sunucu yeniden yazmayı desteklemiyorsa kurulum sihirbazında "kısa adresleri" kapatıp `index.php?page=…` biçimindeki adresleri kullanabilirsiniz.

Veritabanı hazırlığı, dizin izinleri, e-posta, GeoIP ve sorun giderme [INSTALL.nomen](INSTALL.nomen) içinde ele alınır.

### Zamanlanmış görevler

Cron olmadan da çalışır, ancak Pages'ın sitemap önceden üretimi, eklenti zamanlanmış görevleri ve otomatik güncelleme kontrolleri buna bağlıdır. Tek bir satır yeterlidir:

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

BaoTa panelinde "Zamanlanmış görevler → Shell betiği" altına ekleyin ve dönemi her dakika olarak seçin.

Cron yoksa sitemap istek anında hesaplanır ve eklenti görevleri yönetim panelinden elle çalıştırılabilir.

### Yükseltmeler

1.9.1'den itibaren yerel bir paketi `bin/nomen deploy` ile kurmanız önerilir: önce kuru çalıştırma yapar, onay sonrasında otomatik olarak yedek alır, siteye özel dosyaları atlar ve migrasyonları çalıştırır.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Elle üzerine yazma da çalışır — şunları koruduğunuzdan emin olun:

- `config/installed.php`
- `.env`
- `data/`
- Yükleme dizini

Git tabanlı dağıtımda sadece `git pull` yeterlidir. Kodu güncelledikten sonra şunları çalıştırın:

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

Kaynaktan dağıtımda ayrıca `composer install --no-dev` bir kez çalıştırılmalıdır. `upgrade` çekirdeğin ve eklentilerin veritabanı migrasyonlarını yürütür; yükseltme öncesi yedek gereksinimleri [yükseltme belgeleri](INSTALL.nomen#升级) içindedir.

Otomatik güncelleme açık olan sitelerde bu adımları yönetim paneli kendisi tamamlar.

### Sürüm desteği

1.20'den itibaren her ara sürümün (x.y) sabit bir destek süresi vardır ve x.y.0'ın yayımlandığı günden itibaren sayılır:

| Aşama | Neleri alır | Süre |
| --- | --- | --- |
| Özellik desteği | Düzeltmeler, küçük özellikler, güvenlik düzeltmeleri | 1 ay |
| Güvenlik desteği | Yalnızca güvenlik düzeltmeleri | Yayımdan 6 ay sonrasına kadar |

Tarihler yayım sırasında belirlenir; yalnızca ertelenebilir, asla öne alınamaz. Ara sürümler yaklaşık ayda bir gelir.

1.11 ile 1.17 arasındaki sürümlerin özellik desteği sona ermiştir; güvenlik destekleri her sürümün yayımından 6 ay sonrasına kadar sürer. 1.11'den önceki sürümlerin desteği tamamen sona ermiştir. Her hattın tarihleri [sürüm yaşam döngüsü](docs/ops/version-lifecycle.nomen) içindedir.

Artık desteklenmeyen bir sürümde kalmak, güvenlik düzeltmeleri alamayacağınız anlamına gelir. Yönetim panelindeki "Site sağlığı" bölümündeki "Nomen desteği" öğesi, geçerli sürümün durumunu gösterir.

---

## İşletme

`bin/nomen` komut satırı giriş noktasıdır ve bir web ortamına bağlı değildir. Tam başvuru [docs/cli.nomen](docs/cli.nomen) içindedir; aşağıda sık kullanılan komutlar yer alır:

| Komut | Amaç |
| --- | --- |
| `install` | Etkileşimli kurulum: veritabanını oluşturur, tabloları içe aktarır, yöneticiyi oluşturur, `config/installed.php` dosyasını yazar |
| `upgrade` | Dosyaları yeni sürümle üzerine yazdıktan sonra çalıştırın: çekirdek migrasyonları + eklenti migrasyonları |
| `plugins enable <插件>` | Bir eklentiyi etkinleştirin: migrasyonları çalıştırır, kurulum geri çağrımlarını yürütür, `config/plugins.php` dosyasını yazar |
| `deploy <包.zip> [--dry-run]` | Yerel bir sürüm paketi kurun: kuru çalıştırma, yedekleme, siteye özel dosyaları atlama, migrasyonları çalıştırma |
| `doctor` | Kendi kendine kontrol: eklentiler, yazılabilir dizinler, yapılandırma, veritabanı bağlantısı, bekleyen migrasyonlar |
| `backup [目录]` | Veritabanını yedekler; varsayılan olarak `data/backups/` içine alır |
| `restore <文件>` | Bir yedekten geri yükler; geri yüklemeden önce mevcut veritabanını bir kez daha yedekler |
| `user:passwd <账号>` | Parolayı doğrudan değiştirir ve aynı anda o kullanıcının token'larını iptal eder |
| `auth:reset` | Tüm oturum açma yöntemleri kapatılıp yönetim paneline girilemediğinde varsayılanları geri yüklemek için kullanın |
| `sudo [--as <账号>]` | Nomen Sudo Mode'un komut satırı terminaline girer; yönetim paneli terminaliyle aynı komut kümesini kullanır |
| `schedule run` / `schedule list` | Zamanı gelen görevleri çalıştırır / görevleri ve bir sonraki çalışma zamanlarını listeler |
| `hooks [事件]` | Bir hook'a kimin abone olduğunu ve bir eklentinin hangi hook'ları bildirdiğini görür |
| `update status` / `check` / `run` / `reset` | Otomatik güncelleme: durumu kontrol eder, yeni sürümü kontrol eder, hemen kurar, başarısızlık kayıtlarını temizler |

Ayrıca `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list` ve daha fazlası vardır; komut satırı belgelerine bakın.

Veritabanını `php bin/nomen backup` ile dışa aktarın; dosyalar için site dizinini doğrudan yedekleyin, önbellek ve geçici dosyalar hariç tutulabilir; tam prosedür [yedekleme ve geri yükleme](docs/integrate/backup-restore.nomen) içindedir.

Sağlık kontrolleri yönetim panelindeki "Site sağlığı" sayfasındadır ve ayrıca `GET /api/admin/site-health` ile istenebilir. Günlük konumları ve izleme (probe) adresleri [günlük bakım](docs/ops/maintenance.nomen) ve [günlükler ve izleme](docs/ops/logs.nomen) içindedir.

---

## Geliştirme ve eklentiler

Özellik eklemek için eklenti, arayüzü değiştirmek için tema yazarsınız; ikisi de çekirdek koda dokunmayı gerektirmez.

### Eklentiler

Eklentiler `plugins/<slug>/` klasöründe yaşar ve `plugin.json` ile tanımlanır. Klasörü yerleştirdikten sonra `php bin/nomen plugins enable <slug>` komutunu çalıştırın; migrasyonları çalıştırır, kurulum geri çağrımlarını yürütür ve `config/plugins.php` dosyasına yazar. `plugins list`, `plugins disable` ve `plugins uninstall` de aynı şekilde çalışır.

Eklentiler hook'lar aracılığıyla çekirdeğe bağlanır; manifest izinleri, ayarları, statik kaynakları, zamanlanmış görevleri ve yaşam döngüsü geri çağrımlarını bildirebilir; `php bin/nomen hooks` mevcut abonelik ilişkilerini gösterir.

Sürüm paketi yedi eklentiyle gelir:

| Eklenti | Kurulumda varsayılan seçili | Amaç |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Evet | Site içi belgeler |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Evet | Geliştirici açık platformu |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Evet | QR kodla oturum açma: telefonda oturumu açık olan hesabı kullanarak bilgisayardaki QR kodu taratın |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Evet, komut satırı kurulumu hariç | İki adımlı doğrulama QR kodlarını yerel olarak üretir |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | Hayır | IP'ye göre ülke ve konum arar (geoip2 ve bir mmdb dosyasını kendiniz kurmanız gerekir) |
| [`search`](https://github.com/NomenID/plugin-search) | Hayır | Site içi arama |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | Hayır | Tanımlayıcı bağlama; bir HTTP API üzerinden kodla oturum açma |

Paketle dağıtılmayan üç eklenti daha vardır ve gerektiğinde kendiniz kurarsınız: `attribution` (kayıt kaynağını kaydeder), `quick-central-login` (birinci taraf uygulamalar için onay gerektirmeyen oturum açma) ve `site-notice` (oturum açma / kayıt sayfalarındaki bilgi şeridi).

Geliştirme belgeleri: [eklenti geliştirme](docs/plugin-dev/index.nomen)

### Temalar

Temalar `skins/<slug>/` klasöründe yaşar ve `skin.json` ile tanımlanır; herhangi bir şablonu geçersiz kılabilir, böylece hesap sisteminin tüm görünümü değiştirilebilir. Resmi temalar ayrı yayımlanır ve sürüm paketi iki tema içerir:

| Tema | Açıklama |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Varsayılan tema (paketle birlikte gelir) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Paketle birlikte gelir; kurulumdan hemen sonra ayarlardan seçilebilir; açık / koyu mod sistemi takip eder, yıldızlı arka plana sahiptir |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Hafif tema (elle kurulum gerektirir) |

Geliştirme belgeleri: [tema geliştirme](docs/skin-dev/index.nomen)

### Ön uç ve testler

Ön uç Vue 3 + Vite kullanır; kaynak `frontend/` içindedir ve derleme çıktısı `public/assets/dist/` konumuna gider. Sürüm paketinden dağıtım yapıyorsanız kendiniz derlemeniz gerekmez.

```bash
cd frontend
npm install
npm run build
```

Testler Composer bağımlılıklarının kurulu olmasını gerektirmez ve TOTP, UNID, doğrulama kodları ve OIDC gibi temel mantığı kapsar:

```bash
php tests/run.php
```

### Dizin yapısı

| Yol | İçerik |
| --- | --- |
| `src/` | Çekirdek sınıflar: yönlendirme, oturumlar, veritabanı, e-posta, i18n, önbellek, etkinlik günlüğü |
| `controllers/` `templates/` | İstek işleme ve PHP şablonları |
| `frontend/` | Vue + Vite ön uç kaynağı |
| `public/` | Web kök dizini |
| `bin/nomen` | Komut satırı aracı |
| `database/` | Tablo şemaları, migrasyonlar, seed verileri |
| `config/` | Uygulama, marka, e-posta, açık platform ve diğer yapılandırmalar |
| `locales/` | Çekirdeğin 25 dildeki metin dosyaları (eklenti ve tema metinleri kendi `i18n/` klasörlerinde yaşar) |
| `plugins/` `skins/` | Eklentiler ve temalar |
| `docs/` | Paketle birlikte gelen belgeler |
| `tests/` | Testler |
| `code-scripts/` | Derleme ve belge üretim betikleri (sürüm paketine dahil edilmez) |
| `scripts/` | Arka plan betikleri: bildirim e-posta kuyruğu, oturum dizini geriye dönük doldurma |

---

## Belgeler

- [Site içi belgeler](https://nomenid.org/w): kurulum, yapılandırma, eklenti geliştirme ve işletme
- [docs/README.nomen](docs/README.nomen): paketle gelen belgelerin dizini ve okuma sırası
- [INSTALL.nomen](INSTALL.nomen): kurulum, dağıtım ve yükseltmeler
- [Bot anahtarları](docs/ops/bot-keys.nomen): betiklere ve dış sitelere kısıtlı anahtarlar verir
- [Değişiklik günlüğü](https://nomenid.org/w/changelog) ve [GitHub Releases](https://github.com/NomenID/Nomen/releases): her sürümde neyin değiştiği ve indirmeler
- [SECURITY.nomen](SECURITY.nomen): güvenlik açıklarını bildirme

Belge kaynak dosyaları NomenCode ile yazılır (`README.nomen` ve `docs/**/*.nomen`); depodaki `.md` dosyaları `php code-scripts/docs-build.php` tarafından üretilir.

## Geri bildirim ve katılım

Sorunlar, öneriler ve belge düzeltmeleri için doğrudan bir Issue açabilir veya [bu sayfa](https://caellab.org/who-we-are/contact/) üzerinden bize ulaşabilirsiniz.

Güvenlikle ilgili bir sorunsa önce [SECURITY.nomen](SECURITY.nomen) dosyasını okuyun ve herkese açık paylaşmayın.

---

## Lisans

| Kapsam | Lisans |
| --- | --- |
| Kod, şablonlar, yapılandırma ve dil metinleri (çekirdek deposu ve sürüm paketleri) | [GPL-3.0-only](LICENSE) |
| Belgeler ve yardım metinleri (`docs/`, `README.md`, `INSTALL.md` vb.) | [CZS v1](LICENSES/CZS-v1.txt) |
| Resmi site [nomenid.org](https://nomenid.org/) sayfa içerikleri (aksi belirtilmedikçe) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

Yazılım GPL-3.0-only ile lisanslanmıştır — yalnızca 3. sürüm, "veya daha yeni herhangi bir sürüm" maddesi olmadan. Belgeler ve yardım metinleri CaelLab Zero Subject License, Sürüm 1 (CZS v1) ile lisanslanmıştır ve resmi sitenin site içi belgeleri (`/w`) de bu lisans kapsamındadır.

Kod, eklentiler, temalar, belgeler ve dil metinleri NomenID Team ile diğer katkıda bulunanların ortak çalışmasıdır. Telif satırı telif hakkı sahibini belirtir; tam yazar listesi değildir.

### NOTICE hakkında

[NOTICE](NOTICE) bir lisans değildir ve hiçbir koşul eklemez — yalnızca bir dizi öneridir:

- Telif bildirimini, lisans bildirimini ve yazar atıflarını koruyun. Dağıtımda GPLv3 bunu zaten gerektirir; kendiniz için kurulumda ise yalnızca bir öneridir.
- `/special/version` sürüm sayfasını koruyun; bu sayfa programın, PHP'nin, veritabanının, bağımlılık kitaplıklarının, eklentilerin ve temaların atıflarını listeler. Eklenti ve temaların kendi lisansları bildirim göstermeyi gerektirebilir; bunu kendiniz kontrol etmeniz gerekir.
- Değiştirilmemiş bir Nomen, Nomen adını kullanmaya devam edebilir; kodu değiştiren bir fork'a farklı bir ad seçmesi önerilir. Ad ve logo, GPLv3'ün verdiği hakların kapsamında değildir — bu bir ricadır, ticari marka lisansı değildir.
- Dağıttığınız anda GPLv3'ün tüm gereksinimleri yeniden geçerli olur: kaynak kodu sağlayın, telif ve lisans bildirimlerini koruyun ve değişikliklerinizi işaretleyin. Ad değiştirmek dağıtım sayılmaz ve bu yükümlülüklerden sizi kurtarmaz.

Sayfalardaki "Powered by Nomen" ibaresi `config/brand.php` içinde kapatılabilir — size kalmış.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
