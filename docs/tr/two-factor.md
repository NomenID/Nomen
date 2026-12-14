<h1>İki adımlı doğrulama</h1>

İki düzey vardır: site ilkesi (yönetim alanı) ve kullanıcı ilkesi (Ayarlar sayfası).**İkisi de geçerlidir; daha katı olan uygulanır**.

## Site ilkesi

Yönetim alanı → "Ayarlar" → "Girişte iki adımlı doğrulama", `site_settings` içindeki `security.login_2fa` alanında saklanır:

| Değer | Davranış |
| --- | --- |
| `off` (varsayılan) | İkinci adım doğrulaması yapılmaz |
| `new_device` | İkinci faktör yalnızca geçerli cihaz güvenilen bir cihaz değilse istenir |
| `every_login` | Her girişte istenir |

**Açmadan önce kontrol edin**: sitenin SMTP'si yapılandırılmış, kullanıcılar TOTP kurmuş ya da üçüncü taraf hesap bağlamış olmalı. Aksi halde kullanıcıların kullanılabilir bir ikinci faktörü hiç olmayabilir — bu durumda sistem onları geçirir (aşağıdaki "Gevşetme" bölümüne bakın), yani açmanın bir anlamı olmaz.

## Kullanıcı ilkesi

Ayarlar sayfası "Yalnızca yeni cihazlar" veya "Her girişte doğrula" seçeneğini sunar (`POST /settings/two-factor/policy`).

"Her girişte doğrula" seçildiğinde hesabın en az bir kullanılabilir ikinci faktörü olmalıdır; aksi halde**arka uç kaydetmeyi reddeder** — böylece kendinizi dışarıda bırakamazsınız.

Site ilkesi `off` iken kullanıcı ilkesi geçerli olmaz.

## İkinci faktörler

Yönetim alanı → "Giriş yöntemleri" → "İki adımlı doğrulama yöntemi" ile bir tür site genelinde kapatılabilir; varsayılan olarak hepsi açıktır. Bir faktör yalnızca hesapta gerçekten varsa görünür. Kurtarma kodları bu anahtarlardan etkilenmez ve her zaman son çare olarak kalır.

İlk faktör olarak kullanılmış bir tür yeniden görünmez (parolayla girişte ikinci adımda parola istenmez; GitHub ile girişte GitHub bir daha önerilmez).

| Faktör | Koşul | Nerede saklanır |
| --- | --- | --- |
| E-posta kodu | SMTP kullanılabilir + hesabın doğrulanmış bir e-postası var | Yok (geçici kodlar oturum üzerinden gider) |
| Doğrulayıcı uygulama (TOTP) | Kullanıcı tarafından Ayarlar sayfasında etkinleştirilir | `user_totp_secrets` |
| Kurtarma kodları | Oluşturulmuş ve kullanılmamış kodları var | `user_recovery_codes` |
| Parola | Yalnızca ilk faktör parola değilse kullanılabilir | `users.password_hash` |
| Üçüncü taraf hesap | Sağlayıcı etkin + hesap bağlı + yönetim alanında kapatılmamış | `user_identities` |

### Üçüncü taraf hesabın ikinci faktör olarak kullanımı

Kullanıcı bu seçeneği seçtikten sonra sağlayıcının yetkilendirmesine geçer; geri döndüğünde yalnızca**geçerli hesaba bağlı** kimlikler kabul edilir; hesap oluşturulmaz ve otomatik bağlama yapılmaz. Bu adımın gücünü sağlayıcının kendi güvenlik düzeyi belirler.

### Gevşetme: kullanılabilir hiçbir faktör yoksa geçişe izin verilir

Bu**bilinçli bir tasarım**, hata değil: site `every_login` açık ama kullanıcının ne TOTP'si ne e-postası ne kurtarma kodları ne de bağlı üçüncü taraf hesabı varsa, engellemek kişiyi kilitler. Bu yüzden bu durumda doğrudan geçirilir.

Bedeli şudur: **site düzeyinde iki adımlı doğrulamayı açmak herkesin korunduğu anlamına gelmez**. Gerçek koruma için TOTP kullanın veya e-posta doğrulamasını zorunlu kılın.

## TOTP kurulumu

Ayarlar sayfası → "İki adımlı doğrulama" → "Doğrulayıcı uygulama":

1. Sunucu bir gizli anahtar ve bir `otpauth://` bağlantısı üretir (`/2fa/totp/setup`).
1. Sayfa, bir QR kodu (`totp-qr` eklentisi kuruluysa tarayıcıda çizilir) ve elle girilecek gizli anahtarı gösterir.
1. Kullanıcı 6 haneli kodu girer; `/2fa/totp/verify` doğrulayıp `verified = 1` yaptıktan sonra TOTP resmen etkinleşir.
1. Kapatma (`/2fa/totp/disable`) da kimlik doğrulaması gerektirir.

Hesap başına yalnızca bir kayıt tutulur. Gizli anahtar `user_totp_secrets` içindedir;**o satırı silmek iki adımlı doğrulamayı kapatmak demektir**.

## Kurtarma kodları

```bash
# 生成（需要密码确认）
curl -X POST https://你的站点/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- Bir seferde 8 tane, her biri 12 haneli,**yalnızca bir kez gösterilir**.
- Yeni bir grup oluşturmak eskisini siler.
- Her kod bir kez kullanılabilir; kullanıldığında `used_at` yazılır.
- Hem oluşturma hem silme parola girmeyi gerektirir; hesap kurtarma modunda atlanır (eski parola tam da sorunun kendisidir).

Kurtarma kodları**yalnızca giriş için ikinci faktördür**, hesap kurtarma değildir. Hesaba hiç giremiyorsanız [Hesap kurtarma](recovery.nomen) bölümünü kullanın.

## Bekleyen oturumlar

İlk faktör geçtiğinde ancak ikinci faktör gerektiğinde bir `2fa_pending` oturumu yazılır; geçerlilik süresi `two_factor_pending_ttl` (varsayılan 600 saniye). Zaman aşımı veya tarayıcı değişikliği yeniden giriş yapmayı gerektirir.

Bu oturum ayrıca bir hesap anlık görüntüsü taşır: iki adımlı doğrulama sayfasında "doğrulayamıyorum"a tıklamak onu itiraz sürecine taşır; kullanıcının kullanıcı adını ve e-postayı yeniden doldurması gerekmez.

## Giriş akışının tamamı

```
POST /login
  ├─ 密码正确、站点策略 off        → 建会话，完成
  ├─ 需要第二因素
  │    ├─ 有 TOTP        → /2fa/verify（输码）
  │    ├─ 有邮箱         → /2fa/verify（发码）
  │    ├─ 有第三方账号   → 跳提供方确认后回来完成
  │    ├─ 有恢复码       → /2fa/verify（输恢复码）
  │    └─ 一个都没有     → 放行
  └─ 密码错误            → 记一次失败，超阈值要验证码
```

## Tuzaklar

- **Site `every_login` açık ama kimse TOTP kurmamış**: hiç açılmamış gibidir.
- **Yönetim alanı bir türü kapatmış ve hesabın başka kullanılabilir faktörü yok**: yukarıdaki gevşetme geçişine düşer.
- **SMTP çökmüş ve e-posta kodu yolu kesilmiş**: kullanıcılara yalnızca TOTP, kurtarma kodları veya bağlı üçüncü taraf hesabı kalır.
- **Kurtarma kodları bir kez gösterilir**: kullanıcı kaydetmediyse yalnızca yeniden oluşturabilir, yeniden oluşturmak da giriş gerektirir — kilitlenme kesindir.
- **`two_factor_pending_ttl` çok kısa**: kodu biraz yavaş giren kullanıcının süresi dolar; belirti "kod doğru girildi ama giriş sayfasına geri atıldı" olur.

## Kontrol listesi

- [ ] Site ilkesini açmadan önce SMTP'nin çalıştığını veya bir kullanıcının TOTP kurduğunu doğrulayın
- [ ] En az bir yönetici hesabı TOTP kurmuş ve kurtarma kodlarını kaydetmiş
- [ ] `/2fa/verify` sayfası QR kodunu düzgün gösteriyor
- [ ] Kurtarma kodları oluşturulduktan hemen sonra kaydedilir (yalnızca bir kez gösterilir)
- [ ] İki adımlı doğrulamayı kapatmak kimlik doğrulaması gerektirir
