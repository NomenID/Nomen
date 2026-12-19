<h1>OpenID Connect</h1>

Nomen hem OAuth 2.0 hem de OpenID Connect sunar. Entegre olan tarafın aldığı şey «bu kullanıcı kim» bilgisidir; sitenin başka hiçbir verisi işin içine girmez:

- Sadece kimlik gerekiyor ve `/api/userinfo` öğesini kendin çağırmaya razıysan: OAuth 2.0 yetkilendirme kodu akışını kullan.
- Standart OIDC istemcileri: keşif belgesini oku ve kimliği doğrudan `id_token` içinden al; ayrıca bir arayüz çağrısına gerek yok.

**Anahtar gerekmez**: PHP'de openssl eklentisi olduğu sürece her zaman kullanılabilir; openssl yoksa yalnızca normal OAuth sunulur ve `id_token` üretilmez.

## Önce bir uygulama oluştur

Yönetim panelinin «Uygulamalar» bölümünde oluştur ya da açık platformda (`open-platform` kuruluysa) geliştiricilerin kendilerinin oluşturmasına izin ver. Doldurulacak iki şey var:

| Alan | Açıklama |
| --- | --- |
| Geri çağırma adresi | Yetkilendirme kodunun gittiği yer. **Bayt bayt birebir aynı olmalı**, bir tane fazla eğik çizgi bile olmaz |
| scope | İzin verilen scope'ları işaretle |

Oluşturduktan sonra `client_id` ve `client_secret` alırsın. **secret yalnızca bir kez gösterilir**; kaybedersen sadece sıfırlanabilir. PKCE gerektiren uygulamalar uygulama üzerinde «PKCE'yi zorla» seçeneğini işaretleyebilir (`oauth_clients.pkce_required`).

CaelLabID bu örneklerden biridir; açık platformu [https://id.caellab.com/open](https://id.caellab.com/open) adresindedir; diğer Nomen örnekleri örneklerdeki alan adını kendilerininkiyle değiştirir.

## scope'lar ve riskler

Yetkilendirme sayfası risk düzeyine göre düzenlenir: düşük riskli olanlar varsayılan olarak işaretlidir, orta ve yüksek riskli olanlar değildir ve kullanıcının kendisi işaretlemesi gerekir; orta veya yüksek risk işaretlenirse gönderimden önce bir kez daha onay çıkar.

| scope | Risk | Ne verir |
| --- | --- | --- |
| `openid` | düşük | Her zaman verilir, yalnızca `sub` |
| `profile` | düşük | Kullanıcı adı, görünen ad, avatar |
| `email` | orta | Doğrulanmış e-posta |
| `gender` | orta | Cinsiyet |
| `birthdate` | orta | Doğum tarihi, `YYYY-MM-DD` |
| `country` | orta | Ülke / Bölge (`ISO 3166-1 alpha-2`) |
| `bot.keys` | yüksek | Kullanıcı adına Bot anahtarı üretir; anahtarlar kullanıcı adına yazabilir |

Düzeyler `config/app.php` içindeki `scope_risks` bölümünde değiştirilir ve yalnızca `low` / `medium` / `high` kabul eder; eklentilerin eklediği scope'lar risk bildirmezse `high` sayılır. Değişiklik sonrası keşif belgesindeki scope listesi güncellenmiyorsa eksik olan yer burasıdır.

`quick-central-login` kurulu sitelerde birinci taraf uygulamalar onayı tamamen atlar — bu, «bu uygulama sitenin kendisine ait» ilkesine göre tasarlanmıştır; kullanıcı tarafında kalan tek ipucu geri çağırmadaki `spicallogin` öğesidir.

## Uç noktalar

| Adres | Amaç |
| --- | --- |
| `/.well-known/openid-configuration` | Keşif belgesi: uç noktalar, scope'lar, imza algoritmaları; standart istemciler genellikle yalnızca bunu okur |
| `/oidc/jwks.json` | `id_token` için imza açık anahtarları (RS256), `kid` ile |
| `/oauth/authorize` | Yetkilendirme sayfası (OAuth ve OIDC tarafından ortak kullanılır) |
| `/oauth/token` | Yetkilendirme kodunu token ile değiştirmek, token yenilemek |
| `/api/userinfo` | Kullanıcı bilgilerini okumak (Bearer) |
| `/api/token-info` | Token'ın geçerli olup olmadığını kontrol etmek |
| `/oauth/revoke` | Token'ı iptal etmek |

Keşif belgesinin `issuer` değeri `base_url` içinden alınır; entegre olan taraf `iss` doğrulamasını buna göre yapar.

**nginx `/.well-known/` yolunu geçirmek zorunda**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Eksikliğin belirtisi: «keşif belgesi 404 veriyor, diğer uç noktalar çalışıyor» — OIDC'nin uygulanmadığı sanılması çok kolaydır.

## Yetkilendirme kodu akışı

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

Kullanıcı onayladıktan sonra geri yönlendirilir:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state` mutlaka doğrulanmalı**, yoksa CSRF olur.
- **`spicallogin` yalnızca bir «hızlı giriş» işaretidir**; değerini karşılaştırma (siteler arasında farklıdır), gördüğünde ipucu olarak kabul et.
- `code` **10 dakika** geçerli olup bir kez kullanıldıktan sonra hemen geçersizleşir.

Token ile değiştirme:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

`client_id` / `client_secret` değerlerini forma da koyabilirsin; iki yöntem de desteklenir. Yanıt:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## Token'lar

| Tür | Geçerlilik |
| --- | --- |
| Yetkilendirme kodu | 10 dakika |
| access\_token | 1 saat |
| refresh\_token | 180 gün; **bir kez yenilenince eskisi hemen geçersiz olur** |

Token'lar yalnızca hash olarak saklanır; üretildikten sonra sitenin kendisi bile düz metni elde edemez. İptal `POST /oauth/revoke` ile yapılır (`token` + isteğe bağlı `token_type_hint=access_token|refresh_token`) ve her zaman 200 döner. İstemci kimlik doğrulaması: `client_id` + `client_secret` (gizli istemciler) veya yalnızca `client_id` (genel istemciler), Basic ile de.

Yenilemede yeni `refresh_token`'ın geçerliliği tekrar 180 günden sayılır.

## id\_token

`id_token`, RS256 ile imzalanmış bir JWT'dir; `kid` değeri JWKS ile eşleşir.

| claim | Ne zaman var | Açıklama |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | her zaman | `aud` client\_id'dir; `exp` `access_token_ttl` değerini izler |
| `nonce` | yetkilendirme isteği bir `nonce` taşıyorsa | Aynen geri yazılır; karşılaştırmayı istemci kendisi yapar |
| `preferred_username` / `name` / `picture` | scope `profile` içeriyorsa | `picture` mutlak bir adrestir |
| `email` / `email_verified` | scope `email` içeriyorsa |  |
| `gender` | scope `gender` içeriyorsa | Değerleri `config/genders.php` belirler |
| `birthdate` | scope `birthdate` içeriyorsa | `YYYY-MM-DD`; doldurulmazsa bu claim çıkmaz |
| `country` | scope `country` içeriyorsa | `ISO 3166-1 alpha-2` |

**`sub` uygulama düzeyindedir**: aynı kişi farklı uygulamalarda farklı `sub` alır ve bu, `/api/userinfo` öğesinin döndürdüğü değerle aynıdır. Uygulamalar arasında ilişkilendirmek için başka araçlar gerekir.

Token yenilenirken `id_token` de yeniden üretilir, ancak `nonce` geri yazılmaz (spesifikasyon onu yalnızca yetkilendirme kodu adımında ister).

## İmza anahtarları

İlk kullanımda bir RSA 2048 üretilir ve `data/oidc-key.json` içinde saklanır (0600, depoya da sürüm paketine de girmez).

- **Bu dosyayı silmek anahtarı değiştirmek demektir**: JWKS'yi önbelleğe almış entegre taraflar tekrar çekmek zorundadır ve önceden üretilmiş her id\_token doğrulamada başarısız olur.
- Anahtarı birden çok makinede paylaşmak `data/` paylaşımını gerektirir.
- openssl yoksa `jwks.json` boş liste döner ve `/oauth/token` `id_token` üretmez; gerisi normal çalışır.

## id\_token doğrulama

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**Sadece payload'ı okuyup imzayı doğrulamamak olmaz**: `id_token` bir JWT'dir, payload base64'tür — herkes değiştirebilir.

## Kullanıcı bilgileri

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

Alanlar scope'a göre verilir: `openid` `sub` verir; `profile` `username` / `display_name` / `avatar` verir; `email` `email` / `email_verified` verir; `gender` `gender` verir; `birthdate` `birthdate` (`YYYY-MM-DD`) verir. Son ikisi doldurulmazsa `null` döner ve entegre olan taraf buna göre eski değerleri temizleyebilir. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` site içi göreli yol olabilir**; kullanmadan önce önüne site adresini ekle.
- **`sub` uygulama düzeyindedir**; uygulamalar arasında aynı kişiyi tanımak için kullanma.

|  | id\_token | userinfo |
| --- | --- | --- |
| Biçim | Tek kullanımlık imzalı token | Her seferinde Bearer ile çağrılması gerekir |
| `picture` | Mutlak adres | `avatar` site içi göreli yoldur |
| claim özelleştirme | `oidc.claims` kancası | `userinfo.claims` kancası |

İki kanca birbiriyle bağlantılı değildir: `oidc.claims` yalnızca id\_token'ı etkiler.

## Hız sınırı

| Uç nokta | Sınır (istek yapan IP başına) |
| --- | --- |
| `/oauth/token` | dakikada 30 |
| `/api/userinfo` | dakikada 60 |
| `/api/token-info` | dakikada 30 |

Aşınca 429 döner, yanıt başlığında `Retry-After` olur. **Sunucular arası çağrılarda her kullanıcı için token değiştirme**; access\_token'ı süresi dolana kadar önbellekle.

## Hatalar

Tek biçim:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Yaygın nedenler |
| --- | --- |
| `invalid_client` | client\_id / secret yanlış ya da kimlik doğrulama yöntemi hatalı |
| `invalid_grant` | Kod süresi dolmuş, kullanılmış ya da redirect\_uri eşleşmiyor |
| `invalid_request` | Parametre eksik ya da `response_type` hatalı |
| `invalid_scope` | İşaretlenmemiş bir scope talep edildi |
| `rate_limited` | Hız sınırı tetiklendi |

`redirect_uri` eşleşmemesi en yaygın türdür. Hata ayıklarken iki adresi de yazdırıp karakter karakter karşılaştır; sondaki eğik çizgiye, http/https'e ve port numarasına dikkat et.

## Test

Gerçek hesap olmadan büyük kısmı doğrulanabilir:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

Yapı doğruysa ve `kid` açık anahtarla eşleşiyorsa imza zinciri çalışıyor demektir. Gerçek bir giriş yine de kullanıcının yetkilendirmeyi onaylamasını gerektirir (belki iki adımlı doğrulama da eklenir).

## Tuzaklar

- **Ters vekil yalnızca `/oauth/*` yolunu geçiriyor**: keşif belgesi 404 verir.
- **Cloudflare `/.well-known/*` yolunu önbelleğe almış**: anahtar döndürüldükten sonra entegre taraf hâlâ eskisini alır. Bu yola kısa önbellek ver.
- **`iss` ile `base_url` uyuşmuyor**: alan adı değişti ama `base_url` değişmedi, bu yüzden tüm entegre tarafların `iss` doğrulaması başarısız olur.
- **Özel anahtar dosyasının izinleri**: `data/oidc-key.json` 0600 olmalı ve sahibi `www` olmalı.
- **`redirect_uri` içinde bir fazla eğik çizgi**: yetkilendirme kodunu token ile değiştirmek hemen `invalid_grant` ile başarısız olur.

## Kontrol listesi

- [ ] Keşif belgesi 200 döndürüyor ve `issuer` doğru adres
- [ ] `jwks.json` içinde `kid` var
- [ ] nginx `/.well-known/` yolunu geçiriyor
- [ ] `data/oidc-key.json` yedeklerde
- [ ] `state` doğrulandı
- [ ] İmza doğrulandı ve `iss` / `aud` / `exp` / `nonce` kontrol edildi
- [ ] `sub` kullanıcının birincil anahtarı olarak kullanılıyor, e-posta değil
- [ ] `refresh_token` saklanıyor ve «eskisi geçersiz» durumu ele alınıyor
- [ ] Token'lar süre dolana kadar önbellekleniyor, her istekte değiştirilmiyor
