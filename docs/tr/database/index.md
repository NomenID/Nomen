# Veri yapısı

Tablo yapısı `database/schema.sql` dosyasını esas alır; bu sayfa ondan üretilir. SQLite sürümü `database/schema.sqlite.sql` içindedir; yükseltmeler `database/migrations/` altındaki artımlı betiklerle yapılır (`php bin/nomen upgrade` çalıştırır).

| Grup | Tablo | Açıklama |
|---|---|---|
| Hesaplar ve kimlik | [users](account.md) | Ana hesap tablosu. Her satır bir hesaptır; parola karması, durum, rol ve TOTP anahtarı burada yer alır. |
| Hesaplar ve kimlik | [user_activity](account.md) | Son etkinlik zamanı ve IP. Oturum açılmış istekler `config/activity.php` içindeki hız sınırlama aralığına göre yazılır; yönetici panelindeki çevrimiçi listesi de bu tabloyu okur ve `users.updated_at` değerine dokunmaz. |
| Hesaplar ve kimlik | [user_emails](account.md) | Bir hesaba bağlı e-postalar. Bir hesap birden çok e-postaya sahip olabilir ve biri birincildir; giriş, bildirimler ve kurtarma buradaki doğrulama durumunu kontrol eder. |
| Hesaplar ve kimlik | [pending_registrations](account.md) | Etkinleştirme bekleyen kayıtlar. Kayıt formu doldurulduktan sonra, etkinleştirme bağlantısına tıklanmadan önce burada tutulur; etkinleştirilince veya süresi dolunca temizlenir. |
| Hesaplar ve kimlik | [user_devices](account.md) | Daha önce giriş yapmış cihazlar. `device_id` ile ayırt edilir; IP ve UA kaydedilir ve boş olmayan bir `trusted_at`, site yöneticisinin veya kullanıcının bu cihaza güvendiği anlamına gelir. |
| Hesaplar ve kimlik | [user_biometrics](account.md) | WebAuthn / biyometrik kimlik bilgileri. Genel anahtar burada saklanır, özel anahtar kullanıcının cihazında kalır ve girişte bir imza doğrulaması yapılır. |
| Hesaplar ve kimlik | [user_totp_secrets](account.md) | İki adımlı doğrulamanın (TOTP) sırları ve etkinleştirme durumu. Sırlar kendi tablosunda yer alır; bir satırı silmek, o hesabın iki adımlı doğrulamasını kapatmakla aynıdır. |
| Hesaplar ve kimlik | [user_recovery_codes](account.md) | Yedek kurtarma kodları. Her kod yalnızca bir kez çalışır; kullanımdan sonra zaman damgası işaretlenir ve hepsi tükenince yenileri üretilmelidir. |
| Hesaplar ve kimlik | [user_temp_keys](account.md) | Geçici anahtarlar. Parola yazmanın zor olduğu durumlar için verilen tek kullanımlık kimlik bilgileri; süreleri dolar ve kullanılamaz hale gelirler. |
| Hesaplar ve kimlik | [user_groups](account.md) | Kullanıcıların izin gruplarına üyeliği. Bir kullanıcı aynı anda birden çok grupta olabilir ve yetkiler birleşim olarak alınır; örtük gruplar (`*` / `user`) buraya yazılmaz. |
| Hesaplar ve kimlik | [group_rules](account.md) | Yönetici panelindeki "İzinler" sayfasında yazılan geçersiz kılma kuralları; `config/permissions.php` içindeki varsayılanlardan önceliklidir ve bir satır silinince yapılandırmaya geri dönülür. |
| Hesaplar ve kimlik | [permission_groups](account.md) | Yönetim panelindeki «İzinler» sayfasında oluşturulan özel izin grupları; yerleşik gruplar hâlâ `config/permissions.php` içinde tanımlanır. |
| OAuth ve açık platform | [oauth_clients](oauth.md) | OAuth uygulamaları. `client_id` / `client_secret`, geri çağırma izin listesi, izin verilen kapsamlar ve sahip geliştirici bu tabloda yer alır. |
| OAuth ve açık platform | [oauth_authorization_codes](oauth.md) | Tek kullanımlık yetkilendirme kodları. 10 dakika geçerlidir, bir token ile değiştirildiğinde anında geçersiz olur ve her kod yalnızca bir kez değiştirilebilir. |
| OAuth ve açık platform | [oauth_access_tokens](oauth.md) | Verilmiş erişim belirteçleri. Tablo yalnızca karmaları tutar; düz metin uygulamaya yalnızca verilme anında döner. |
| OAuth ve açık platform | [oauth_refresh_tokens](oauth.md) | Yenileme belirteçleri. Yalnızca karmalar olarak saklanır; bir kez yenilenince eskisi anında geçersiz olur ve yenisi verilir. |
| OAuth ve açık platform | [developers](oauth.md) | Uygulamalar için geliştirici profilleri. Açık platformda bir geliştirici birden çok uygulamaya sahip olabilir ve uygulamalar `developer_id` üzerinden geri işaret eder. |
| OAuth ve açık platform | [user_authorizations](oauth.md) | Bir kullanıcının uygulamalara verdiği yetkilendirme kayıtları. "Zaten yetkilendirildi, yeniden onaylamaya gerek yok" kararını vermek ve kullanıcıların ayarlar sayfasından iptal etmesini sağlamak için kullanılır. |
| OAuth ve açık platform | [user_app_subjects](oauth.md) | Uygulama kapsamlı öznelerin eşlemesi. OIDC `sub` değeri uygulama başına üretilir; böylece aynı kişi farklı uygulamalardan farklı değerler alır. |
| Bot anahtarları | [bot_keys](bot.md) | Ana BotKey tablosu. Yalnızca ham anahtarın SHA-256 karması saklanır; platformlar, kapsamlar, kaynak izin listesi ve son kullanma zamanı burada yer alır. Bir anahtar aynı anda birden çok platformu kapsayabilir. |
| Bot anahtarları | [bot_approvals](bot.md) | Bu sitenin BotKey'leri için onay olayları. Payload ve karma oluşturma anında sabitlenir; onay sonrası yürütülen tam olarak bu kopyadır. |
| Bot anahtarları | [bot_events](bot.md) | BotKey'ler için hafif olay günlüğü. Anahtar çağrılarını, onayları, yürütme sonuçlarını ve kaynak IP'leri kaydeder; ham anahtarlar asla saklanmaz. |
| Üçüncü taraf girişi | [identity_providers](identity.md) | Üçüncü taraf girişi için sağlayıcı yapılandırması. GitHub / Google / Microsoft / CaelLabID önceden yapılandırılmış olarak gelir ve kendi OAuth2 sağlayıcılarınızı ekleyebilirsiniz. |
| Üçüncü taraf girişi | [user_identities](identity.md) | Kullanıcılar ile üçüncü taraf kimlikler arasındaki bağ. Bir hesap birden çok sağlayıcıya bağlanabilir; yalnızca doğrulanmış e-postalar, aynı e-postalı hesaba otomatik olarak birleştirilir. |
| Hesap kurtarma ve aile | [account_recovery_requests](recovery.md) | Hesap kurtarma biletleri. Kullanıcının doldurduğu bilgiler, yüklenen kanıtlar, yöneticinin inceleme sonucu ve tek kullanımlık kurtarma belirteci burada yer alır. |
| Hesap kurtarma ve aile | [family_groups](recovery.md) | Aile grupları. Yalnızca `guardians` isteğe bağlı özelliği etkinleştirildiğinde kullanılır; bir reşit olmayan hesabı bir aile grubuna aittir. |
| Hesap kurtarma ve aile | [family_members](recovery.md) | Aile üyeleri ve vasilik. Kimin kimin vasisi olduğunu, bir davetin kabul edilip edilmediğini ve ilişkinin sona erip ermediğini kaydeder. |
| Site ve içerik | [site_settings](site.md) | Yönetici panelindeki "Ayarlar" sayfasında düzenlenebilen site ayarları. `config/` altındaki aynı adlı varsayılanları geçersiz kılan anahtar-değer depolaması. |
| Site ve içerik | [app_meta](site.md) | Site meta verileri. Kurulu sürümü ve yükseltme durumunu kaydeder; `php bin/nomen upgrade` migrasyonların çalıştırılması gerekip gerekmediğine karar vermek için bunu kullanır. |
| Site ve içerik | [activity_logs](site.md) | Etkinlik günlüğü. Girişler, parola değişiklikleri ve yönetici işlemleri burada kaydedilir; yönetici alanı bunları UNID'ye göre gösterir ve eklentiler `ActivityLog::record` üzerinden yazar. |
| Site ve içerik | [notifications](site.md) | Site içi bildirimler. Yalnızca saklandıktan sonra `notification.created` tetiklenir; e-postanın gönderilip gönderilmeyeceğine kullanıcının kategori bazlı anahtarları karar verir. |
| Site ve içerik | [user_notification_settings](site.md) | Bildirim kategorileri için anahtarlar. Satır yoksa her şey varsayılanları izler; yalnızca kullanıcının değiştirdiği bir kategori için satır saklanır. |
| Site ve içerik | [cache_items](site.md) | Veritabanı önbellek sürücüsünün kullandığı tablo. Redis yapılandırılmadığında önbellek buraya düşer ve anahtar başına son kullanma zamanı ile serileştirilmiş değer saklanır. |
| Site ve içerik | [scheduled_tasks](site.md) | Zamanlanmış görevlerin çalışma durumu. Görev başına bir satır; aralığı, sonraki çalışma zamanını, talep eden kilidi ve son sonucu kaydeder; zaman sütunları Unix zaman damgalarıdır. |
| Site ve içerik | [scheduled_queue](site.md) | Tek kullanımlık görevler için kuyruk. `Schedule::soon()` görev kimliğini, payload'ı ve son tarihi buraya yazar ve bir sonraki heartbeat'ta çalıştırılır; geri çağrımlar `schedule.handlers` içinde kayıtlıdır ve closure'lar asla saklanmaz. |
| Site ve içerik | [scheduled_runs](site.md) | Zamanlayıcının son çalıştırdıkları. Normal ve kuyruktaki görevlerin her biri bir satır alır; `Schedule::recentRuns()` ve `Schedule::running()` bu tabloyu okur ve 7 günden eski satırlar heartbeat tarafından temizlenir. |
| Site ve içerik | [plugin_migrations](site.md) | Eklenti migrasyonlarının yürütme kayıtları. `php bin/nomen plugins migrate` hangilerinin çalıştığını tabloya ve dosya adına göre belirler. |
