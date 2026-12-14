<h1>Güvenlik politikası</h1>

Bu sayfa, «fabrika ayarlarındaki hangi öğeler güvenlikle ilgili — onlara dokunmayın» konusunu ele alır. Dağıtım düzeyindeki konular (nginx, izinler, yedekleme) şurada: [ters vekil (reverse proxy)](integrate/reverse-proxy.nomen) ve [yedekleme ve geri yükleme](integrate/backup-restore.nomen)

## Parola karması

Algoritma ve parametreler `config/passwords.php` içinde, varsayılan `auto`: ana makinede Argon2id varsa ve `memory_limit` yetiyorsa (PHP varsayılan olarak 64 MiB ister) Argon2id kullanılır, aksi halde otomatik olarak bcrypt'e geçilir.

- Düşük belleğe sahip ana makinelerde hemen bcrypt'e geçmek gerekmez: Argon2id'i OWASP'ın minimum parametrelerine indirmek `'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1` daha kârlıdır. Dikkat: bu yalnızca yeni karmaları etkiler; mevcut Argon2id karmaları doğrulanırken bellek yine kendi `memory_cost` değerine göre ayrılır.
- Argon2 derlenmemiş bir PHP, bcrypt'e düşer ve günlükte `[SECURITY] 密码哈希配置已降级` satırı görünür; site sağlığı bunu `recommended` olarak işaretler.
- bcrypt yolunda pepper, HMAC-SHA-384 ön karmasından geçer ve bcrypt'in 72 baytlık kesme sınırına takılmaz.
- Algoritmayı / parametreleri değiştirmek** eski kullanıcıların girişini engellemez**: doğrulama, veritabanındaki karmanın kendi algoritmasına göre yürür.
- Eski karmalar başarılı girişte otomatik olarak yeniden yazılır (`upgrade => 'on_login'`); pepper'sız eski karmalar da aynı yoldan gider. `off` yapılırsa geriye sadece kullanıcının kendi parolasını değiştirmesini beklemek kalır.
- **Denetleyicilerde `password_hash` doğrudan çağırmayın**, her şey `Nomen\Src\Password` üzerinden yürüsün; yoksa algoritma değişince aradan kaçanlar olur.

## Pepper

Pepper, düz metnin sonuna eklenir (Argon2id) ya da HMAC anahtarı olarak kullanılır (bcrypt); veritabanına kaydedilmez.

- `.env` içindeki `APP_PEPPER` (ya da `installed.php` içindeki `pepper`) olarak bulunur.
- **Kullanıcılar olduktan sonra asla değiştirmeyin**: değiştirirseniz hiçbir parola doğrulanamaz ve geri alınamaz.
- Yapılandırılmamışsa, başlangıçta günlüğe `[SECURITY] APP_PEPPER 未配置` yazılır.

## CSRF

Tüm POST formları bir token taşır; `Csrf::field()` üretir, `Csrf::verify()` doğrular.

- Eklentilerin kendi POST işleme fonksiyonları `Csrf::verify()` çağırmalıdır; yönlendirme katmanı bunu yapmaz.
- Sitenin API yazma modülleri de kendileri doğrulamalıdır (çekirdek yalnızca okuma izniyle ilgilenir).
- Yönetim panelindeki formlar `data-admin-ajax` kullandığında token'ı dış katman devralır, ama** formda yine de `Csrf::field()` bulunmalıdır**.

## Giriş koruması

| Yapılandırma | Varsayılan | Etkisi |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Tek IP'nin dakikadaki giriş denemeleri bu değeri aşarsa CAPTCHA istenir |
| `login_ip_hard_limit` | 20 | Tek IP başına dakikada sert üst sınır; aşılınca doğrudan reddedilir |
| `login_failed_method_ttl` | 900 | «Bu yöntem az önce işe yaramadı» hatırlatmasının ne kadar süre tutulduğu |
| `two_factor_pending_ttl` | 600 | İkinci doğrulamayı bekleyen oturumun geçerlilik süresi |

Sınırlama **IP** bazında hesaplanır. Önünde CDN varsa gerçek IP iletilmelidir; yoksa tüm ofis aynı sınırlama kovasını paylaşır.

## API sınırlaması

| Uç nokta | Sınır |
| --- | --- |
| `POST /oauth/token` | dakikada 30 / IP |
| `GET /api/userinfo` | dakikada 60 / IP |
| `GET /api/token-info` | dakikada 30 / IP |
| `GET /api/version` | dakikada 60 / IP |
| `GET /auth/<slug>/redirect` | dakikada 120 / IP |

Aşılınca 429 döner ve `Retry-After` gönderilir.

## Oturumlar

| Öğe | Değer |
| --- | --- |
| Giriş yapmamış ziyaretçi | `session_lifetime` (2 saat) |
| Giriş sonrası kayan süre | `login_ttl` (30 gün, her ziyarette yenilenir) |
| Giriş sonrası sert üst sınır | `login_max_ttl` (90 gün, giriş anından itibaren sayılır) |
| Ortak cihaz | tarayıcı oturum çerezi; tarayıcı kapanınca geçersiz olur |

PHP'nin `gc_maxlifetime` değeri 90 güne çıkarılır (PHP'de yalnızca genel olarak ayarlanabilir), bu yüzden anonim oturumların sunucu tarafı verileri de 90 gün kalır.

## Token'lar

- access / refresh token'lar** yalnızca karma olarak saklanır**; düz metin yalnızca verildiği anda döner.
- Yetkilendirme kodu 10 dakika, access 1 saat, refresh 180 gün.
- Bir refresh, eski token'ı hemen geçersiz kılar (rotasyon).
- `sub` her uygulama için üretilir; uygulamalar arasında hesap geçişi yapılamaz.

## Yanıt başlıkları

`public/index.php` içinde genel olarak ayarlanır:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS nginx tarafından tek elden eklenir, kodda tekrarlanmaz. **CSP'yi satır içi betikleri yasaklayacak kadar sıkılaştırmayın** — düzende yanıp sönmeyi (flash) önleyen satır içi betikler var, yoksa ekran beyaz kalır.

## Yükleme

- Avatar 135×135, 2 MB üst sınır, `public/assets/avatars/` altına düşer.
- Kanıt belgeleri `public/assets/recovery/` altına düşer; tek dosya 1 MB, en fazla 5 dosya.
- Eklenti statik kaynakları yalnızca beyaz listedeki türler (css/js/görsel/yazı tipi/json) için sunulur; yol `assets/` dışına çıkamaz.
- **Yükleme dizini PHP çalıştıramamalı**: `public/assets/*` altındaki `.php` dosyaları nginx tarafından reddedilmelidir.

## Hata ayıklama anahtarı

`.env` içindeki `APP_DEBUG`: açıkken 500 sayfaları özel durum türünü, dosya satır numarasını ve çağrı yığınını gösterir.

**Canlıda her zaman kapalıdır.** Teslim etmeden önce kontrol edin:

```bash
grep -i '^APP_DEBUG' .env
```

## Eklentiler ve skin'ler

Eklentiler tam yetkili PHP olarak çalışır; skin şablonları da doğrudan `require` edilir. **Üçüncü taraf bir eklenti kurmak, sitenin kod yetkisini ona devretmek demektir**; yalnızca güvendiğiniz şeyleri kurun. Çekirdeğin önemli değişmezleri (parola, ikinci koruma, kurtarma incelemesi)** sonucu değiştirilebilen kancalara (hook) dönüştürülmez**.

## Parola politikası

Zorunlu karmaşıklık kuralları (uzunluk, karakter türleri) yoktur — bu tür kuralların gerçek faydası düşüktür, üstelik `Password1!` gibi parolaları teşvik eder. Gerçekten işe yarayanlar:

- Argon2id (ana makine desteklemiyorsa bcrypt) + pepper;
- Giriş sınırlaması + CAPTCHA;
- İsteğe bağlı iki adımlı doğrulama;
- Hesap kurtarma akışının elle incelemeden geçmesi.

Kendi kurallarınızı eklemek için doğrulamayı `handleRegister` içine koyun; karma işlemi her zaman `Nomen\Src\Password` üzerinden yürüsün, denetleyicilerde `password_hash` doğrudan çağırmayın.

## Kendi kendine kontrol listesi

- [ ] `APP_PEPPER` rastgele üretildi, yedeklendi ve hiç değiştirilmedi
- [ ] `APP_DEBUG` canlıda kapalı
- [ ] CDN gerçek IP'yi iletiyor (sınırlama ancak o zaman anlamlı)
- [ ] Yükleme dizini PHP çalıştırmıyor
- [ ] Kurulu eklentiler / skin'ler güvenilir kaynaklardan
- [ ] İki adımlı doğrulama gerektiği gibi açık ve SMTP kullanılabilir
- [ ] Yedek dosyaları web root içinde değil
