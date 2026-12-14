# Kancalar: OAuth ve OIDC

> Bu sayfa `code-scripts/docgen.php` tarafından oluşturulur; kodu değiştirdikten sonra yeniden oluşturmanız yeterlidir; elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `docs-internal/docmeta/hooks.json` ve kod içindeki `Hooks::filter` / `Hooks::emit` çağrı noktaları

## Bu gruptaki kancalar

| Kanca | Tür | Parametreler | Zaman |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | Yetkilendirme kodu verildikten sonra; `silent`, bu sefer onay sayfasından geçilmediği anlamına gelir (zaten yetkilendirilmiş, `prompt=none` veya eklenti hızlı yolu onaylamış) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | Yetkilendirme isteğini değerlendirme aşaması; boş olmayan bir dize döndürmek = istek onaysız doğrudan kod alır ve geri çağrıya `spicallogin=<返回值>` eklenir (`null` döndürmek normal onay sürecinden geçer). Zaten yetkilendirilmiş uygulamalar doğrudan yönlendirilir; yetkilendirilmemiş olanlar ara sayfadan geçer (onay işareti animasyonu + otomatik gönderim). Bu bir ürün stratejisi kancasıdır; onayın atlanıp atlanmayacağına eklenti karar verir |
| `oauth.authorize.quick.settings` | filter | '', userId, client | Eklenti hızlı girişi onayladığında ancak uygulama henüz yetkilendirilmemişse ve ara sayfa oluşturulacaksa tetiklenir; «hızlı girişin nerede kapatılacağı» bağlantısı olarak site içi yol döndürün ( / ile başlayan); boş dize döndürmek bağlantının gösterilmemesini sağlar (yalnızca site içi yollar kabul edilir; dış adresler yok sayılır) |
| `oauth.scopes` | filter | scopes | Verilebilir OAuth scope tablosu okunurken (yetkilendirme sayfası, uygulama kaydı, OIDC keşif belgesi); eklenti «scope => açıklama» biçiminde kendi girişlerini ekler ve ilgili veriler `userinfo.claims` / `oidc.claims` içine kendiniz eklenmelidir |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | access token verildikten sonra (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | İptal uç noktası işlemi bitirdikten sonra |
| `oidc.claims` | filter | claims, user, scopes | id_token claims'leri birleştirildikten sonra; `/api/userinfo` bu kancadan geçmez |
| `userinfo.claims` | filter | claims, user, scopes | `/api/userinfo` claims'leri birleştirdikten sonra |

## Tetikleme noktaları

### oauth.authorize.approved

- Tür: run
- Parametreler: userId, clientId, scope, silent
- Zaman: Yetkilendirme kodu verildikten sonra; `silent`, bu sefer onay sayfasından geçilmediği anlamına gelir (zaten yetkilendirilmiş, `prompt=none` veya eklenti hızlı yolu onaylamış)
- Tetikleme noktaları:
  - `controllers/OAuthController.php` (run, 2 yer)

### oauth.authorize.quick

- Tür: filter
- Parametreler: null, userId, client, scopes
- Zaman: Yetkilendirme isteğini değerlendirme aşaması; boş olmayan bir dize döndürmek = istek onaysız doğrudan kod alır ve geri çağrıya `spicallogin=<返回值>` eklenir (`null` döndürmek normal onay sürecinden geçer). Zaten yetkilendirilmiş uygulamalar doğrudan yönlendirilir; yetkilendirilmemiş olanlar ara sayfadan geçer (onay işareti animasyonu + otomatik gönderim). Bu bir ürün stratejisi kancasıdır; onayın atlanıp atlanmayacağına eklenti karar verir
- Tetikleme noktaları:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- Tür: filter
- Parametreler: '', userId, client
- Zaman: Eklenti hızlı girişi onayladığında ancak uygulama henüz yetkilendirilmemişse ve ara sayfa oluşturulacaksa tetiklenir; «hızlı girişin nerede kapatılacağı» bağlantısı olarak site içi yol döndürün ( / ile başlayan); boş dize döndürmek bağlantının gösterilmemesini sağlar (yalnızca site içi yollar kabul edilir; dış adresler yok sayılır)
- Tetikleme noktaları:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- Tür: filter
- Parametreler: scopes
- Zaman: Verilebilir OAuth scope tablosu okunurken (yetkilendirme sayfası, uygulama kaydı, OIDC keşif belgesi); eklenti «scope => açıklama» biçiminde kendi girişlerini ekler ve ilgili veriler `userinfo.claims` / `oidc.claims` içine kendiniz eklenmelidir
- Tetikleme noktaları:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- Tür: run
- Parametreler: userId, clientId, scopes, grantType
- Zaman: access token verildikten sonra (`authorization_code` / `refresh_token`)
- Tetikleme noktaları:
  - `controllers/OAuthController.php` (run, 2 yer)

### oauth.token.revoked

- Tür: run
- Parametreler: tokenTypeHint
- Zaman: İptal uç noktası işlemi bitirdikten sonra
- Tetikleme noktaları:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- Tür: filter
- Parametreler: claims, user, scopes
- Zaman: id_token claims'leri birleştirildikten sonra; `/api/userinfo` bu kancadan geçmez
- Tetikleme noktaları:
  - `src/Oidc.php` (filter)

### userinfo.claims

- Tür: filter
- Parametreler: claims, user, scopes
- Zaman: `/api/userinfo` claims'leri birleştirdikten sonra
- Tetikleme noktaları:
  - `controllers/ApiController.php` (filter)
