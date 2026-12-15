# Hook'lar: Oturum açma ve hesaplar

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemelerin üzerine yazılır.
>
> Kaynak: `docs-internal/docmeta/hooks.json` ve kod içindeki `Hooks::filter` / `Hooks::emit` çağrı noktaları

## Bu gruptaki hook'lar

| Hook | Tür | Bağımsız değişkenler | Zaman |
|---|---|---|---|
| `auth.human_check` | filter | check, context | oturum açma / kayıt sayfaları işlenirken ve gönderilirken insan doğrulaması; `check`, `required` (CAPTCHA gerekli mi) / `verified` (zaten geçildi mi) değeridir, `context` içinde page (login / register), stage (render / verify), identifier, ip, user_agent bulunur. Eklentiler temel aritmetik CAPTCHA'yı PoW gibi düzeneklerle değiştirebilir: `verified=true` olduğunda CAPTCHA artık gerekmez ve `required=false` olduğunda giriş alanı bile gösterilmez |
| `auth.login.accounts` | filter | accounts, identifier | Giriş aday hesapları çözdükten sonra ve parola / doğrulama kodu / geçici anahtar denetiminden önce; `accounts` yalnızca genel alanları taşır (id / username / display_name / email / avatar / status / role / e-posta doğrulama ve 2FA durumu / locale / skin / as_primary, password_hash bilinçli olarak verilmez). Eklentiler adayları id'ye göre silebilir veya yeniden sıralayabilir; bilinmeyen ve yinelenen id'ler yok sayılır, çekirdek özgün satırlardan geri doldurur |
| `auth.login.addresses` | filter | options, userId, context | Kullanıcı adıyla girişte kullanıcının birden fazla bağlı e-posta arasından alıcı adresini seçmesi gerektiğinde; `options` yalnızca id / maskelenmiş adres / is_primary içerir, `context` is_ajax taşır. Bir dizi döndürmek aday listesini değiştirir |
| `auth.login.candidates` | filter | options, accounts, context | E-posta birden fazla hesapla eşleştiğinde ve «Hesap seçin» adayları gösterilirken; `options`, ön uca gönderilen id / username / display_name / avatar / as_primary değerleridir; `accounts` ham adaylardır (hash içermez); `context` identifier / is_ajax taşır. Bir dizi döndürmek aday listesini değiştirir |
| `auth.login.failed` | run | message, userId, context | oturum açma başarısızlığının birleşik çıkışı (etkinlik günlüğü kaydı yazıldıktan sonra); `context`, method, identifier, ip, is_ajax taşır ve bir risk taraması denemeyi reddettiğinde ayrıca decision içerir |
| `auth.login.pre` | filter | screen, context | kimlik bilgileri doğrulanmadan / oturum kurulmadan önceki kimlik bilgisine dayalı oturum açma giriş noktaları (parola, e-posta kodu, üçüncü taraf oturum açma). `screen`, `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload` değeridir, `context` içinde method, identifier, accounts (yalnızca id / username / email), ip, user_agent, is_ajax bulunur. `challenge`, bir sonraki denemenin görsel CAPTCHA gerektirmesini sağlar; eklentiler parolayı asla görmez ve kullanıcıyı doğrulama olmadan geçiremez |
| `auth.notice` | filter | html | oturum açma / kayıt sayfasının başlığının altında; dönüş değeri olduğu gibi çıktılanır ve hem PHP hem Vue işleme yollarında geçerlidir |
| `auth.page` | run | page, context | oturum açma / kayıt / geçici anahtar sayfası işlenmeden önce; `page`, `login` / `register` / `fast-pass` değeridir, eklentiler bu adımda cihaz çerezleri ayarlayabilir veya meydan okuma durumunu önceden belirleyebilir |
| `auth.register.pre` | filter | screen, context | temel kayıt sayfası ve üçüncü taraf hesap oluşturma veritabanına yazmadan önce; `screen`'in biçimi `auth.login.pre` ile aynıdır, `context` içinde username, email, ip, user_agent, data bulunur |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | avatar değiştirilip veritabanına yazıldıktan sonra; iki dosya adından hiçbiri `/assets/avatars/` önekini taşımaz |
| `user.delete.pre` | filter | screen, context | Hesap silme etkinlik günlüğünü yazmadan ve verileri silmeden önce (yönetim panelinden silme, sudo `user delete` ve etkinleştirilmemiş hesabın kendi kendine silinmesi buradan geçer); `screen` parola / kurtarma güvenlik kancasıyla aynı biçimdedir (allow / block / degraded; block durumunda message başarısızlık nedenidir) ve `context` user_id, username, email, actor_id, actor_username, source (admin / self) içerir. block silmeyi durdurur |
| `user.deleted` | run | userId, username, email | doğrulanmamış bir hesap veritabanından silinmeden önce; silinmeden önce alınan anlık görüntüyü alır |
| `user.email.changed` | run | userId, oldEmail, newEmail | birincil e-posta değişimi başarılı olduktan sonra |
| `user.login.succeeded` | run | userId, username | oturum kurulduktan sonra |
| `user.logout` | run | userId, username | oturum temizlenmeden önce |
| `user.password.change.pre` | filter | screen, context | yeni parola karması yazılmadan önce (ayarlar sayfasından değişiklik, kurtarma akışında değişiklik, e-posta koduyla sıfırlama, yönetici sıfırlaması). `screen`, `decision` (`allow` / `block` / `degraded`) / `message` / `payload` değeridir; `context` içinde user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (düz metin olarak yeni parola), ip, user_agent bulunur ve yönetici sıfırlamasında ayrıca admin_id / admin_username. block yazmayı durdurur ve başarısızlık yanıtı döndürür |
| `user.password.changed` | run | userId, source | yeni parola karması yazıldıktan sonra; `source`, `settings` (ayarlar sayfasından değişiklik) / `recovery` (kurtarma akışı) / `email_code` (e-posta koduyla sıfırlama) değeridir |
| `user.profile.changed` | run | userId, profile, before | profil (görünen ad / bio) kaydedildikten sonra; `profile` yeni değer, `before` eski değerdir |
| `user.registered` | run | userId, username, email (null olabilir) | başarılı kayıt ve e-posta kaydının senkronizasyonundan sonra |

## Çağrı noktaları

### auth.human_check

- Tür: filter
- Bağımsız değişkenler: check, context
- Zaman: oturum açma / kayıt sayfaları işlenirken ve gönderilirken insan doğrulaması; `check`, `required` (CAPTCHA gerekli mi) / `verified` (zaten geçildi mi) değeridir, `context` içinde page (login / register), stage (render / verify), identifier, ip, user_agent bulunur. Eklentiler temel aritmetik CAPTCHA'yı PoW gibi düzeneklerle değiştirebilir: `verified=true` olduğunda CAPTCHA artık gerekmez ve `required=false` olduğunda giriş alanı bile gösterilmez
- Çağrı noktaları:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Tür: filter
- Bağımsız değişkenler: accounts, identifier
- Zaman: Giriş aday hesapları çözdükten sonra ve parola / doğrulama kodu / geçici anahtar denetiminden önce; `accounts` yalnızca genel alanları taşır (id / username / display_name / email / avatar / status / role / e-posta doğrulama ve 2FA durumu / locale / skin / as_primary, password_hash bilinçli olarak verilmez). Eklentiler adayları id'ye göre silebilir veya yeniden sıralayabilir; bilinmeyen ve yinelenen id'ler yok sayılır, çekirdek özgün satırlardan geri doldurur
- Çağrı noktaları:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Tür: filter
- Bağımsız değişkenler: options, userId, context
- Zaman: Kullanıcı adıyla girişte kullanıcının birden fazla bağlı e-posta arasından alıcı adresini seçmesi gerektiğinde; `options` yalnızca id / maskelenmiş adres / is_primary içerir, `context` is_ajax taşır. Bir dizi döndürmek aday listesini değiştirir
- Çağrı noktaları:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Tür: filter
- Bağımsız değişkenler: options, accounts, context
- Zaman: E-posta birden fazla hesapla eşleştiğinde ve «Hesap seçin» adayları gösterilirken; `options`, ön uca gönderilen id / username / display_name / avatar / as_primary değerleridir; `accounts` ham adaylardır (hash içermez); `context` identifier / is_ajax taşır. Bir dizi döndürmek aday listesini değiştirir
- Çağrı noktaları:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Tür: run
- Bağımsız değişkenler: message, userId, context
- Zaman: oturum açma başarısızlığının birleşik çıkışı (etkinlik günlüğü kaydı yazıldıktan sonra); `context`, method, identifier, ip, is_ajax taşır ve bir risk taraması denemeyi reddettiğinde ayrıca decision içerir
- Çağrı noktaları:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Tür: filter
- Bağımsız değişkenler: screen, context
- Zaman: kimlik bilgileri doğrulanmadan / oturum kurulmadan önceki kimlik bilgisine dayalı oturum açma giriş noktaları (parola, e-posta kodu, üçüncü taraf oturum açma). `screen`, `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload` değeridir, `context` içinde method, identifier, accounts (yalnızca id / username / email), ip, user_agent, is_ajax bulunur. `challenge`, bir sonraki denemenin görsel CAPTCHA gerektirmesini sağlar; eklentiler parolayı asla görmez ve kullanıcıyı doğrulama olmadan geçiremez
- Çağrı noktaları:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Tür: filter
- Bağımsız değişkenler: html
- Zaman: oturum açma / kayıt sayfasının başlığının altında; dönüş değeri olduğu gibi çıktılanır ve hem PHP hem Vue işleme yollarında geçerlidir
- Çağrı noktaları:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Tür: run
- Bağımsız değişkenler: page, context
- Zaman: oturum açma / kayıt / geçici anahtar sayfası işlenmeden önce; `page`, `login` / `register` / `fast-pass` değeridir, eklentiler bu adımda cihaz çerezleri ayarlayabilir veya meydan okuma durumunu önceden belirleyebilir
- Çağrı noktaları:
  - `controllers/AuthController.php` (run, 3 nokta)

### auth.register.pre

- Tür: filter
- Bağımsız değişkenler: screen, context
- Zaman: temel kayıt sayfası ve üçüncü taraf hesap oluşturma veritabanına yazmadan önce; `screen`'in biçimi `auth.login.pre` ile aynıdır, `context` içinde username, email, ip, user_agent, data bulunur
- Çağrı noktaları:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Tür: run
- Bağımsız değişkenler: userId, oldAvatar, newAvatar
- Zaman: avatar değiştirilip veritabanına yazıldıktan sonra; iki dosya adından hiçbiri `/assets/avatars/` önekini taşımaz
- Çağrı noktaları:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Tür: filter
- Bağımsız değişkenler: screen, context
- Zaman: Hesap silme etkinlik günlüğünü yazmadan ve verileri silmeden önce (yönetim panelinden silme, sudo `user delete` ve etkinleştirilmemiş hesabın kendi kendine silinmesi buradan geçer); `screen` parola / kurtarma güvenlik kancasıyla aynı biçimdedir (allow / block / degraded; block durumunda message başarısızlık nedenidir) ve `context` user_id, username, email, actor_id, actor_username, source (admin / self) içerir. block silmeyi durdurur
- Çağrı noktaları:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Tür: run
- Bağımsız değişkenler: userId, username, email
- Zaman: doğrulanmamış bir hesap veritabanından silinmeden önce; silinmeden önce alınan anlık görüntüyü alır
- Çağrı noktaları:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Tür: run
- Bağımsız değişkenler: userId, oldEmail, newEmail
- Zaman: birincil e-posta değişimi başarılı olduktan sonra
- Çağrı noktaları:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Tür: run
- Bağımsız değişkenler: userId, username
- Zaman: oturum kurulduktan sonra
- Çağrı noktaları:
  - `controllers/AuthController.php` (run)

### user.logout

- Tür: run
- Bağımsız değişkenler: userId, username
- Zaman: oturum temizlenmeden önce
- Çağrı noktaları:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Tür: filter
- Bağımsız değişkenler: screen, context
- Zaman: yeni parola karması yazılmadan önce (ayarlar sayfasından değişiklik, kurtarma akışında değişiklik, e-posta koduyla sıfırlama, yönetici sıfırlaması). `screen`, `decision` (`allow` / `block` / `degraded`) / `message` / `payload` değeridir; `context` içinde user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (düz metin olarak yeni parola), ip, user_agent bulunur ve yönetici sıfırlamasında ayrıca admin_id / admin_username. block yazmayı durdurur ve başarısızlık yanıtı döndürür
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 nokta)

### user.password.changed

- Tür: run
- Bağımsız değişkenler: userId, source
- Zaman: yeni parola karması yazıldıktan sonra; `source`, `settings` (ayarlar sayfasından değişiklik) / `recovery` (kurtarma akışı) / `email_code` (e-posta koduyla sıfırlama) değeridir
- Çağrı noktaları:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 nokta)

### user.profile.changed

- Tür: run
- Bağımsız değişkenler: userId, profile, before
- Zaman: profil (görünen ad / bio) kaydedildikten sonra; `profile` yeni değer, `before` eski değerdir
- Çağrı noktaları:
  - `controllers/DashboardController.php` (run)

### user.registered

- Tür: run
- Bağımsız değişkenler: userId, username, email (null olabilir)
- Zaman: başarılı kayıt ve e-posta kaydının senkronizasyonundan sonra
- Çağrı noktaları:
  - `controllers/AuthController.php` (run, 2 nokta)
  - `controllers/IdentityController.php` (run)
