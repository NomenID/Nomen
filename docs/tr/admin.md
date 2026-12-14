<h1>Yönetim paneli</h1>

`/admin` yönetim panelinin girişidir. Arayüz Vue ile yazılmış tek sayfalık bir uygulama, veriler `/api/admin/*` üzerinden geçer; ama **eklenti sayfaları hâlâ sunucu tarafında HTML olarak üretilir**, ve kabuk (shell) bunları panelin içine yerleştirir.

## Kenar çubuğu

| Menü | Adres | Ne işe yarar |
| --- | --- | --- |
| Genel bakış | `/admin` | istatistikler, sürüm, son etkinlik, eklenti durumu |
| İzinler | `/admin/permissions` | grup × yetenek ızgarası, üç durumlu değiştirme: izin ver / reddet / varsayılan |
| Ana sayfa | `/admin/homepage` | ana sayfa modu, başlık, butonlar, alttaki bağlantılar |
| Kullanıcılar | `/admin/users` | liste, arama, etkinleştirme/devre dışı bırakma, rol değiştirme, grup atama, ayrıntı görme |
| Uygulamalar | `/admin/apps` | OAuth uygulamaları: oluştur, düzenle, secret sıfırla, sil |
| Giriş yöntemleri | `/admin/identities` | beş yöntemin anahtarları, varsayılan giriş yöntemi, iki adımlı doğrulama yöntemi, üçüncü taraf sağlayıcı yönetimi |
| Bağlama noktaları | `/admin/mounts` | eklentilerin kapladığı herkese açık adresler, yol değiştirilebilir |
| Kurtarma talepleri | `/admin/recovery` | itiraz incelemesi |
| Etkinlik günlüğü | `/admin/logs` | giriş ve işlem kayıtları, CSV dışa aktarılabilir |
| Ayarlar | `/admin/settings` | iki adımlı doğrulama politikası, önbellek arka ucu ve temizleme, site API anahtarı |
| Eklenti sayfaları | `/admin/<slug>` | eklentilerin kaydettiği sayfalar, "İçerik" gibi grupların altında |

Eklenti sayfaları `adminPages` veya `Admin::page()` ile kaydedilir; menü metnini ve grubu eklenti verir.

Menü yalnızca ilgili yetenek varsa görünür (örneğin `users.manage` yoksa "Kullanıcılar" görünmez), ama asıl engelleme API'de: her `/api/admin/*` kendi `can:<能力>` middleware'ine sahip. Ayrıntı için [İzin modeli](internals/permissions.nomen).

## İzin sayfası

Grup ve yetenek ızgarası. Satırlar gruplar, sütunlar yetenekler (çekirdektekiler içeride; eklentilerin kaydettikleri otomatik görünür).

- Hücre üç durumda döner: varsayılan → izin ver → reddet → varsayılan. **Reddet her zaman izin ver'in üstüne geçer**, birden çok grup aynı anda olsa bile.
- "Varsayılan" `config/permissions.php` dosyasından gelir; tıklayarak kurallar `group_rules` tablosuna yazılır; noktalı hücreler veritabanı kuralıyla ezilmiştir.
- Örtük gruplar (`*` / `user`) yalnızca gösterilir: atanamaz, kuralları değiştirilemez.
- `administrator` grubunu "hiçbir şeye izin yok" yapmak da kaydedilir — site sahibinin özgürlüğüdür; sonrasında ancak `php bin/nomen group:assign <账号> administrator` komutuyla geri kurtarılır.

## Kullanıcı sayfası

- Liste UNID gösterir — **otomatik artan id'ler arayüzde görünmez**.
- Kullanıcı adı / e-posta / UNID ile aranabilir.
- "Yeni kullanıcı" hesabı doğrudan oluşturur: kullanıcı adı, e-posta, görünen ad, parola (boş bırakılırsa otomatik üretilir); ülke / bölge, doğum tarihi ve cinsiyet isteğe bağlı. Yöneticinin oluşturduğu hesaplar etkinleştirilmiş sayılır, doğrulama e-postası gerekmez.
- E-posta boş bırakılırsa `用户名@0user.nomenid.org` yedek adres olarak kullanılır (OAuth'un email alanı boş kalamaz), ve bu adres otomatik olarak "asla gönderme" kabul edilir.
- Hesap oluştururken "bu e-postayı etkinleştirilmiş say, ama bu adrese asla gönderme" işaretlenebilir. İşaretlenince `users.email_send_disabled = 1` olur, ve **bu adrese sitede hiçbir e-posta teslim edilmez** (`Email::sendDetailed()` hepsini yakalar); var olmayan test adresleri için uygundur. Kullanıcı kendisi yeni bir e-posta ayarlayıp doğrularsa işaret otomatik kalkar; yönetici de ayrıntı sayfasından elle açıp kapatabilir.
- Satır işlemleri: devre dışı bırak / etkinleştir, yönetici yap / yöneticilikten al. Bu iki işlem `admin.user.status_changed` ve `admin.user.role_changed` hook'larını tetikler.
- Ayrıntı sayfası: profil, e-posta listesi, cihazlar, iki adımlı doğrulama durumu, üçüncü taraf bağlantıları, **izin grupları** (işaretleyip kaydetmek `admin.user.groups_changed` tetikler), son etkinlik.
- Ayrıntı sayfasında **parola sıfırlanabilir**: yeni parola yazın ya da otomatik üretim için boş bırakın; "yeni parolayı hesabın e-postasına gönder" işaretlenebilir. Adres "asla gönderme" işaretliyse, ya da hesabın kullanılabilir bir adresi yoksa gönderilmez — arayüz nedeni açıklar. Sıfırlama, o hesabın tüm OAuth token'larını ve diğer oturumlarını geçersiz kılar.
- Ayrıntı sayfasındaki **iki adımlı doğrulama** açılır menüsünde "asla etkinleştirme" seçilebilir (`users.two_factor_disabled = 1`). Bu seçenek site politikasının üstüne geçer; e-postası yedek adres olan ve kod alamayan hesaplar için uygundur; kullanıcı ayarlarından politikayı kendisi değiştirirse bu üstünlük kalkar.
- **Hesabı sil** yalnızca ayrıntı sayfasında görünür ve yalnızca oluşturulduktan sonraki 7 gün içindeki normal hesaplar için (kendinizi silemezsiniz, diğer yöneticiler de silinemez). Silmeden önce kullanıcı adı, e-posta, ülke, doğum tarihi ve cinsiyet etkinlik günlüğüne yazılır (`admin.user_delete`); sonra yabancı anahtarı olmayan runtime tabloları hesap kapatma akışına göre temizlenir; `user.deleted` hook'u her zamanki gibi tetiklenir.
- CSV dışa aktarımındaki sütun adları "编号 / 操作者编号 / 目标编号"; değerlerin hepsi UNID'dir.

## Uygulama sayfası

Uygulama oluşturmak için gerekli: ad, geri çağırma adresleri (birden çok, her satıra biri), scopes ve PKCE'nin zorunlu olup olmadığı.

- `client_secret` **yalnızca bir kez gösterilir**; sonrasında sadece sıfırlanabilir.
- Secret sıfırlamak eski secret'ı anında geçersiz kılar.
- Uygulamayı silmek **verilmiş token'ları geçersiz kılmaz** (token'lar doğal olarak sona erer).

## Etkinlik günlüğü

Girişleri, parola değişikliklerini, yönetim paneli işlemlerini ve iki adımlı doğrulama değişikliklerini kaydeder. Eyleme, kategoriye ve zamana göre filtrelenebilir.

**İçine hassas değerler yazmayın**: parola, token veya secret olmaz — günlük dışa aktarılır ve yedeklenir. `ActivityLog` içinde bir alan kara listesi var; eklentiler de günlük yazarken bunlardan kaçınmalı.

## Ayarlar sayfası

| Bölüm | Ne değiştirilebilir |
| --- | --- |
| Girişte iki adımlı doğrulama | `off` / `new_device` / `every_login` |
| Önbellek | `auto` / `redis` / `file` / `db` ve "önbelleği temizle" (yalnızca bu sitenin ön eki) |
| Site API | ana anahtar |
| Ana sayfa | mod, başlık, alt başlık, butonlar, bağlantılar |
| Giriş yöntemleri | beş yöntemin anahtarları, varsayılan giriş yöntemi, iki adımlı doğrulama yöntemi |

Değişiklikler anında geçerli olur (`site_settings` içine kaydedilir; sonraki istek veritabanından okur).

## Kurtarma talepleri

İnceleme sayfasında kullanıcının doldurduğu bilgiler, kanıtlar, veritabanıyla karşılaştırma sonucu ve hesapta mevcut kullanılabilir faktörler görünür. Onaydan sonra tek kullanımlık bir bağlantı gönderilir.

Ayrıntılar için [Hesap kurtarma](recovery.nomen).

## Kör noktalar

- **Yönetim paneli otomatik artan id göstermez**: sorun çözerken UNID kullanın, veritabanında id ile karşılaştırmayın.
- **Eklenti sayfalarının stili**: `a-*` sınıflarını kullanın, kendinize ayrı bir set yazmayın (panel temasıyla çakışır).
- **Panel mobil uyumlu değil**: telefonda zor bela kullanılır; gerçek işler masaüstündedir.
- **Panelin dilleri**: arayüz sabit Çince'dir (`tIn('zh-hans', ...)`). Bu bilinçli bir tasarım, eksik çeviri değil.
- **Panelin önbelleği**: `/api/admin/*` önbelleklenmez, veriler her zaman günceldir.

## Kontrol listesi

- [ ] En az iki yönetici hesabı (biri kilitlenirse diğeri durur)
- [ ] Kurtarma taleplerinin net bir inceleme süreci var (kim inceler, ne kadar hızlı)
- [ ] Etkinlik günlüğünün saklama politikası var (sınırsız büyümesin)
- [ ] Eklenti sayfaları panelde düzgün görünüyor
