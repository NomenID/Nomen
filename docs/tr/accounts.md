<h1>Hesaplar ve giriş</h1>

Bir hesabın kaydından kapatılmasına kadar geçen tüm giriş noktaları ve veri yapıları. Operatörün bilmesi gereken her şey burada.

## Kayıt süreci

```
填表 → 存 pending_registrations → 发激活邮件 → 点链接 → 建 users 行 → 自动登录
```

- Form önce e-posta ilkesinden geçer (`config/email-policy.php`); ayrılmış alan adları ve ayrılmış TLD'ler doğrudan reddedilir.
- Rıza yaşı `config/consent-age.php` üzerinden belirlenir; eşiğin altındaki hesaplar için bir veli gerekir.
- Hesap, `pending_registrations` içinde en fazla `pending_registrations` değerinin süre sonu kadar kalabilir; süresi dolunca otomatik temizlenir.
- **Etkinleştirme bağlantısı tek kullanımlık bir belirteç içerir**; hesap yalnızca doğrulama geçtikten sonra oluşturulur.

Etkinleştirme sayfası `/activate`; yeniden gönderme ise `POST /activate/send`.

## Giriş yöntemleri

Beş temel yöntem vardır; admin panelindeki "Giriş yöntemleri" sayfası her birini tek tek açıp kapatabilir. Değerler `site_settings` içindeki `login.method_*` alanında tutulur:

| Yöntem | Giriş noktası | Bağımlılık |
| --- | --- | --- |
| Parola | `POST /login` | Yok |
| E-posta doğrulama kodu | `POST /login/send-code` → `/login/code` | SMTP + doğrulanmış e-posta |
| Geçici anahtar | `GET /fast-pass`, `POST /login/temp-key` | Kullanıcının kendi ayarlar sayfasında üretmesi gerekir |
| Biyometrik doğrulama | `/biometric/auth/options` → `verify` | Tarayıcı WebAuthn'i destekler ve kullanıcı kimlik bilgilerini kaydetmiştir |
| Üçüncü taraf | `/auth/<slug>/redirect` | Admin panelinde bir sağlayıcı oluşturulmuş |

Eklentiler de yeni giriş yöntemleri kaydedebilir (`login.methods` hook'u; örneğin api-code eklentisinin API üzerinden kod göndererek girişi). Eklenti yöntemleri giriş sayfasındaki "Diğer giriş seçenekleri" bölümünde görünür ve temel yöntemler gibi varsayılan yapılabilir; eklentinin giriş noktası yapılandırılmamışsa kayıt olmaz, böylece tıklanamayan bir seçenek kalmaz.

**Varsayılan giriş yöntemi**: admin panelindeki "Giriş yöntemleri" sayfasında belirlenebilir (`site_settings` içindeki `login.default`) ve giriş sayfası onu öncelikle önerir. Değer geçersizleştiğinde (yöntem kapatılmış, sağlayıcı devre dışı, eklenti devre dışı) "açık temel yöntemler → eklenti yöntemleri" sırasıyla otomatik yedeğe geçilir.

**En az bir kullanılabilir yöntem kalmalı**: kullanılabilir yöntem kalmayana kadar kapatılırsa kaydetme 422 döner. Üçüncü taraf girişinin "kullanılabilir" sayılması için en az bir etkin sağlayıcı olmalıdır.

Kapatılmış yöntemler: sayfada görünmez, API doğrudan reddeder; yolu yoktur.

## Oturumlar

| Durum | Geçerlilik süresi |
| --- | --- |
| Giriş yapmamış ziyaretçi | 2 saat (`session_lifetime`) |
| Normal giriş | Her ziyarette yenilenen 30 gün (`login_ttl`) |
| Girişten itibaren | En fazla 90 gün (`login_max_ttl`) |
| "Bu herkese açık bir cihaz" işaretli | Tarayıcı oturum çerezi; tarayıcı kapanınca geçersiz olur |

**"Beni hatırla" seçeneği yok** (1.4.1'den itibaren). Varsayılan zaten uzun süreli oturumdur; oturum yalnızca herkese açık cihazlarda düşürülür — böylece tüm giriş yöntemleri aynı şekilde davranır.

`last_login_at` yalnızca başarılı giriş noktalarına yazılır (`AuthController::touchLogin()`); admin panelinde görünen "hiç giriş yapmadı" ifadesi, yazılmadığı anlamına gelir.

## Ayarlar sayfası

`/settings`, `/settings/profile` adresine yönlendirir; toplam dört alt sayfa vardır ve giriş yaptıktan sonra erişilebilir:

| Alt sayfa | İçerik |
| --- | --- |
| `/settings/profile` | Profil, avatar, hesap bilgileri, aile |
| `/settings/security` | E-posta, parola, kodla sıfırlama, iki adımlı doğrulama, TOTP, kurtarma kodları, biyometrik doğrulama |
| `/settings/access` | Üçüncü taraf giriş bağlamaları, etkin cihazlar, geçici anahtarlar, tüm cihazlar |
| `/settings/prefs` | Dil, görünüm, bildirimler |

Eski `/settings#sec-xxx` adresleri ilgili alt sayfaların çapa noktalarına eşlenir; OAuth bağlamasından dönüş `/settings/access#sec-identities` adresine düşer.

API'ler eskisi gibi, işleve göre gruplandırılmıştır:

| İşlev | Adres |
| --- | --- |
| Profil (görünen ad, kısa tanıtım) | `POST /settings/profile` |
| Avatar | `POST /settings/avatar` |
| Parola | `POST /settings/password` (eski parola yerine doğrulama kodu gönderilebilir) |
| E-posta yönetimi | `/settings/emails/{add,primary,remove,resend,verify}` |
| Cihazlar | `POST /settings/devices/revoke`, `revoke-all` |
| Biyometrik doğrulama | `/settings/biometrics`, `/delete` |
| Geçici anahtarlar | `/settings/temp-keys`, `/generate`, `/delete` |
| İki adımlı doğrulama | `/settings/two-factor/policy`, `/2fa/*` |
| Bildirim anahtarı | `POST /settings/notifications` |
| Dil | `POST /settings/locale` |
| Skin | `POST /settings/skin` |
| Üçüncü taraf bağlamaları | `POST /settings/identities/unlink` |

## Birden çok e-posta

Bir hesaba birden çok e-posta bağlanabilir; bunlardan biri birincildir:

- Birincil e-posta, giriş ve bildirimlerin varsayılan adresini belirler.
- `users.email` **eski bir alandır**; gerçek veri `user_emails` içindedir.
- Birincil e-postayı değiştirmek için yeni adresin doğrulanması gerekir; değişiklik ancak doğrulamadan sonra yapılır.
- E-posta değişikliği iki adımdır: `pending_email` yeni adresi geçici olarak saklar; doğrulamadan sonra `user_emails` içine yazılır.

**"Doğrulanmış e-posta var mı" diye bakarken iki tarafa da bakılmalı**: `users.email_verified` yalnızca birincil e-postayı kapsar; çocuk hesaplarında hiç olmayabilir.

## Cihazlar

Giriş yapılmış cihazlar `user_devices` içinde tutulur: `device_id`, ad, IP, UA, ilk/son görünme zamanı ve güvenilir olup olmadığı.

- Kullanıcı, ayarlar sayfasından tek bir cihazı veya tüm cihazları iptal edebilir.
- `trusted_at` dolu olması, cihazın güvenilmiş olduğu anlamına gelir — iki adımlı doğrulama ilkesi `new_device` olduğunda güvenilir cihazlar ikinci faktör gerektirmez.

## Hesabı kapatma

`POST /activate/delete-account`: hesabı siler ve oturumları temizler. **İlişkili veriler tablo tablo ayrı işlenir**:

- E-postalar, cihazlar, iki adımlı doğrulama, kurtarma kodları, geçici anahtarlar: birlikte silinir.
- Etkinlik günlüğü ve bildirimler: saklanır (denetim için), ama artık belirli bir kişiyle ilişkilendirilmez.
- Üçüncü taraf bağlamaları: silinir.
- Eklentinin kendi tabloları: eklenti kendisi işler (çekirdek bilmez).

"Tam temizlik" isteyen siteler, sildikten sonra eklenti tablolarındaki `user_id` referanslarını da temizlemelidir.

## Sorun giderme

| Belirti | Neden |
| --- | --- |
| Girişten hemen sonra `/activate` adresine yönlendirilir | Doğrulanmış hiçbir e-posta yok |
| Parola doğru ama giriş başarısız | Pepper değişmiş (veritabanı ile `installed.php` aynı set değil) |
| Doğrulama kodu gelmiyor | SMTP yapılandırılmamış veya e-posta ilke tarafından engellenmiş |
| Aynı tarayıcı cihaz listesinde birden fazla kez görünür | `device_id` çerezde saklanır; çerez temizlendiğinde yeni bir cihazdır |
| Admin paneli "hiç giriş yapmadı" gösteriyor | Hesap hiç `touchLogin()` yolundan geçmemiş (kayıttan hemen sonra giriş ve etkinleştirme bağlantısına tıklama yolları da yazar) |

## Kontrol listesi

- [ ] En az bir giriş yöntemi açık
- [ ] SMTP kullanılabilir (e-posta doğrulama kodu ve etkinleştirme ona bağlı)
- [ ] Doğrulanmamış e-postalı hesaplar etkinleştirme sayfasında tutulur (hemen kullanılamaz)
- [ ] Herkese açık cihazların oturumları uzun süre tutulmaz
- [ ] Kapatma akışı iki adımlı doğrulamayı ve kurtarma kodlarını temizler
