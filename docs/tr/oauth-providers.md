<h1>Üçüncü taraf oturum açma</h1>

Kullanıcılar GitHub, Google, Microsoft, CaelLabID veya OAuth2 / OIDC uyumlu herhangi bir sağlayıcıyla oturum açabilir. Sağlayıcılar `identity_providers` veritabanında saklanır; `config/identity-providers.php` yalnızca "yeni kayıt için ön ayar"dır.

## Yeni bir tane oluştur

Yönetim → "Oturum açma yöntemleri" → Yeni ekle:

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

Alanların anlamları için bkz. [harici kimlik sağlayıcısını bağlama](integrate/oauth-provider.nomen).

**Callback adresi sabittir**: `https://你的站点/auth/<slug>/callback`; yönetim formunda kopyalama düğmesiyle birlikte gerçek zamanlı olarak gösterilir. Sağlayıcının yönetim paneline girilirken bayt bayt aynı olmalıdır.

## Protokol ayrıntıları

- Yetkilendirme kodu akışı; `state` CSRF'ye karşı korur, **PKCE S256** (sağlayıcı destekliyorsa etkinleştirilir).
- İstekçi IP'sine göre hız sınırı: `/auth/<slug>/redirect` dakikada 120 kez.
- `type` değeri `oauth2` veya `oidc` olur; `oidc` uç noktaları discovery belgesinden alır (sağlayıcıda varsa).
- `token_auth` değeri `post` veya `basic` olur; token değişiminde kimlik bilgilerinin nereye konacağını belirler.

## Hesap bağlama kuralları

| Durum | Davranış |
| --- | --- |
| Sağlayıcı **doğrulanmış** bir e-posta döndürür ve sitede bu e-postayla bir hesap zaten var | Otomatik olarak o hesaba bağla |
| E-posta doğrulanmamış / e-posta verilmemiş | Yeni bir hesap oluştur (kullanıcı adı çakışırsa otomatik son ek eklenir) |
| Aynı harici hesap tekrar oturum açar | Mevcut bağlantıyı kullan |

**`email_verified_field` alanını boş bırakmak, sağlayıcının döndürdüğü e-postaya güvenmek anlamına gelir**. Bu bir güvenlik takasıdır: boş bırakıldığında doğrulanmamış bir e-posta yine de mevcut bir hesapla birleştirilebilir, bu da kimlik taklidine yol açabilir. Sağlayıcı doğrulama işareti veriyorsa mutlaka doldurulmalıdır.

## Ön ayarlar

| Tanımlayıcı | Tür | Varsayılan scope | Notlar |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | Kullanıcı bilgilerinde e-posta boş olabilir; bu durumda ek olarak `/user/emails` sorgulanır |
| `google` | oidc | `openid profile email` | `email_verified` kontrol eder |
| `microsoft` | oidc | `openid profile email` | ID olarak `id` yerine `sub` kullanır |
| `caellabid` | oidc | `openid profile` | `avatar` site içi göreli bir yoldur; e-posta scope'u varsayılan olarak açık değildir |

## Oturum açma yöntemleri ana anahtarıyla ilişkisi

- "Oturum açma yöntemleri" sayfasındaki "Üçüncü taraf oturum açma" **ana anahtar**dır; kapatıldığında tüm `/auth/*` 404 döndürür.
- Tek bir sağlayıcının "Etkinleştir"i yalnızca düğmenin görünüp görünmeyeceğini ve yetkilendirmenin başlatılıp başlatılamayacağını kontrol eder.
- Ana anahtar kapalıyken kullanılabilirlik kontrolü, üçüncü tarafı kullanılabilir bir yöntem olarak saymaz.

## Sorun giderme

| Belirti | Neden |
| --- | --- |
| 400 `invalid_client` | client\_id / secret hatalı veya `token_auth` yanlış doldurulmuş |
| Callback sayfasında 500 | Alan eşlemesi hatalı veya token değişimi başarısız; loglara bakın |
| Oturum açtıktan sonra mevcut hesapla birleşmedi | Sağlayıcının e-postası doğrulanmamış |
| Düğme görünmüyor | Sağlayıcı etkin değil veya ana anahtar kapalı |
| Sürekli oturum açma sayfasına geri dönüyor | `state` eşleşmiyor (çerez silindi mi? çapraz alan adı mı?) |

## Kontrol listesi

- [ ] Callback adresi sağlayıcının yönetim paneline bayt bayt girildi
- [ ] `subject_field` kararlı bir alan
- [ ] `email_verified_field` dolduruldu (sağlayıcı sunuyorsa)
- [ ] Scope'ta e-posta istendi
- [ ] Yeni bir hesapla bir kez tam oturum açıldı
