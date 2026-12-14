# Şablon: oturum açma ve kayıt sayfası

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretmeniz yeterlidir, elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: kod içindeki `Response::view()` çağrı noktaları ve `docs-internal/docmeta/templates.json`

### login

Oturum açma sayfası. Parola, e-posta doğrulama kodu, geçici anahtar, biyometrik doğrulama ve üçüncü taraf oturum açma olmak üzere beş yöntem tek sayfada değişir; hangilerinin gösterileceğini yöneticinin «Oturum açma yöntemi» anahtarı belirler.

- Dosya: `templates/login.php`
- Değişkenler: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Not: `LoginApp` adası bağlanır ve sayfanın tamamını devralır; JavaScript yokken yalnızca İngilizce bir ileti gösterilir, saf HTML oturum açma formu sunulmaz.

### register

Kayıt sayfası. Parola kaydı kapatıldığında geriye yalnızca üçüncü taraf oturum açma düğmesi kalır; bu karar `RegisterApp` sınıfının `passwordRegistration` özelliğindedir.

- Dosya: `templates/register.php`
- Değişkenler: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Kayıt tamamlandıktan sonra «e-postana gidip etkinleştirme bağlantısına tıkla» uyarısının sayfası.

- Dosya: `templates/register-verify.php`
- Değişkenler: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Etkinleştirme bağlantısının varış sayfası. Başarılı, başarısız veya zaten etkinleştirilmiş — üç sonuç da bu sayfayı kullanır ve değişkenlerle ayrılır.

- Dosya: `templates/activate.php`
- Değişkenler: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

İki adımlı doğrulamanın giriş sayfası. Oturum açma kontrolünü geçtikten sonra burada durulur; yalnızca doğru TOTP veya kurtarma kodu girilirse gerçekten oturum oluşturulur.

- Dosya: `templates/2fa-verify.php`
- Değişkenler: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

OAuth yetkilendirme onay sayfası. Uygulama adını, istenen kapsamları ve o anda oturum açmış hesabı listeler; `prompt=none` veya yetkilendirme zaten verilmişse bu sayfa oluşturulmaz.

- Dosya: `templates/authorize.php`
- Değişkenler: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Not: JavaScript yokken yalnızca İngilizce bir ileti gösterilir ve yetkilendirme formu oluşturulmaz.

### fast-pass

Geçici anahtar (Fast Pass) sayfası. Parola yazmanın elverişsiz olduğu durumlar için tek kullanımlık kimlik bilgileri üretir.

- Dosya: `templates/fast-pass.php`
- Değişkenler: `error`, `success`, `redirect_to`
- Not: `FastPassApp` adası bağlanır; JavaScript yokken yalnızca İngilizce bir ileti gösterilir, saf HTML formu sunulmaz.
