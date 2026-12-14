# config/identity-providers.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretmeniz yeterlidir, elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `config/identity-providers.php`

Üçüncü taraf oturum açma ön ayarları. Yönetim panelindeki「Oturum açma yöntemleri」bölümünde her alan ayrı ayrı geçersiz kılınabilir; bu tablo yalnızca yeni bir sağlayıcı oluştururken kullanılan başlangıç değerleridir. Alan adları, her sağlayıcının userinfo'sunun döndürdüğü JSON anahtarlarına karşılık gelir.

Toplam 56 öğe.

## github

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | Düğmedeki simgenin adresi; boş bırakılırsa ilk harfe geri düşülür |
| `github.name` | — | GitHub | Görünen ad |
| `github.type` | — | oauth2 | Protokol türü; şu anda yalnızca `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | Yetkilendirme sayfasının adresi; tarayıcının gittiği yer |
| `github.token_url` | — | https://github.com/login/oauth/access_token | Token değişimi için adres |
| `github.userinfo_url` | — | https://api.github.com/user | Kullanıcı bilgilerini almak için adres |
| `github.emails_url` | — | https://api.github.com/user/emails | E-posta listesini almak için adres; boş bırakılırsa sorgulanmaz |
| `github.scopes` | — | read:user user:email | İstenen scope'lar; boşlukla ayrılır |
| `github.subject_field` | — | id | Kullanıcı bilgilerinde benzersiz kimlik (ID) olarak kullanılan alan |
| `github.email_field` | — | email | E-posta alanı |
| `github.name_field` | — | name | Takma ad alanı |
| `github.avatar_field` | — | avatar_url | Avatar alanı |
| `github.email_verified_field` | — | '' | 「E-postanın doğrulanıp doğrulanmadığını」belirten alan; boş bırakılırsa sağlayıcının döndürdüğü e-postaya güvenilir |
| `github.token_auth` | — | post | Token değişirken kimlik bilgileri nereye konur: `post` formda, `basic` Authorization başlığında |

## google

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | Düğmedeki simgenin adresi; boş bırakılırsa ilk harfe geri düşülür |
| `google.name` | — | Google | Görünen ad |
| `google.type` | — | oidc | Protokol türü; şu anda yalnızca `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | Yetkilendirme sayfasının adresi; tarayıcının gittiği yer |
| `google.token_url` | — | https://oauth2.googleapis.com/token | Token değişimi için adres |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | Kullanıcı bilgilerini almak için adres |
| `google.emails_url` | — | '' | E-posta listesini almak için adres; boş bırakılırsa sorgulanmaz |
| `google.scopes` | — | openid profile email | İstenen scope'lar; boşlukla ayrılır |
| `google.subject_field` | — | sub | Kullanıcı bilgilerinde benzersiz kimlik (ID) olarak kullanılan alan |
| `google.email_field` | — | email | E-posta alanı |
| `google.name_field` | — | name | Takma ad alanı |
| `google.avatar_field` | — | picture | Avatar alanı |
| `google.email_verified_field` | — | email_verified | 「E-postanın doğrulanıp doğrulanmadığını」belirten alan; boş bırakılırsa sağlayıcının döndürdüğü e-postaya güvenilir |
| `google.token_auth` | — | post | Token değişirken kimlik bilgileri nereye konur: `post` formda, `basic` Authorization başlığında |

## microsoft

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | Düğmedeki simgenin adresi; boş bırakılırsa ilk harfe geri düşülür |
| `microsoft.name` | — | Microsoft | Görünen ad |
| `microsoft.type` | — | oidc | Protokol türü; şu anda yalnızca `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | Yetkilendirme sayfasının adresi; tarayıcının gittiği yer |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | Token değişimi için adres |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | Kullanıcı bilgilerini almak için adres |
| `microsoft.emails_url` | — | '' | E-posta listesini almak için adres; boş bırakılırsa sorgulanmaz |
| `microsoft.scopes` | — | openid profile email | İstenen scope'lar; boşlukla ayrılır |
| `microsoft.subject_field` | — | sub | Kullanıcı bilgilerinde benzersiz kimlik (ID) olarak kullanılan alan |
| `microsoft.email_field` | — | email | E-posta alanı |
| `microsoft.name_field` | — | name | Takma ad alanı |
| `microsoft.avatar_field` | — | picture | Avatar alanı |
| `microsoft.email_verified_field` | — | '' | 「E-postanın doğrulanıp doğrulanmadığını」belirten alan; boş bırakılırsa sağlayıcının döndürdüğü e-postaya güvenilir |
| `microsoft.token_auth` | — | post | Token değişirken kimlik bilgileri nereye konur: `post` formda, `basic` Authorization başlığında |

## caellabid

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | Düğmedeki simgenin adresi; boş bırakılırsa ilk harfe geri düşülür |
| `caellabid.name` | — | CaelLabID | Görünen ad |
| `caellabid.type` | — | oidc | Protokol türü; şu anda yalnızca `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | Yetkilendirme sayfasının adresi; tarayıcının gittiği yer |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | Token değişimi için adres |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | Kullanıcı bilgilerini almak için adres |
| `caellabid.emails_url` | — | '' | E-posta listesini almak için adres; boş bırakılırsa sorgulanmaz |
| `caellabid.scopes` | — | openid profile | İstenen scope'lar; boşlukla ayrılır |
| `caellabid.subject_field` | — | sub | Kullanıcı bilgilerinde benzersiz kimlik (ID) olarak kullanılan alan |
| `caellabid.email_field` | — | email | E-posta alanı |
| `caellabid.name_field` | — | display_name | Takma ad alanı |
| `caellabid.avatar_field` | — | avatar | Avatar alanı |
| `caellabid.email_verified_field` | — | '' | 「E-postanın doğrulanıp doğrulanmadığını」belirten alan; boş bırakılırsa sağlayıcının döndürdüğü e-postaya güvenilir |
| `caellabid.token_auth` | — | post | Token değişirken kimlik bilgileri nereye konur: `post` formda, `basic` Authorization başlığında |
