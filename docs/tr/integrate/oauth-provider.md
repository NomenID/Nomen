<h1>Harici kimlik sağlayıcılarını bağlama</h1>

Yerleşik GitHub / Google / Microsoft / CaelLabID dışında herhangi bir standart OAuth2 sağlayıcısını da bağlayabilirsiniz. Yapılandırma, yönetim panelindeki 「Oturum açma yöntemleri」bölümünden değiştirilir, kodda değil.

## Yönetim panelinde oluşturma

Yönetim paneli →「Oturum açma yöntemleri」→ Yeni sağlayıcı. Alanlar:

| Alan | Açıklama |
| --- | --- |
| slug | URL'de kullanılır. `/auth/<slug>/redirect` |
| Ad | Butondaki metin; İngilizce orijinal ifadeyi yazın (`t()` içinden geçer) |
| Tür | Şu an yalnızca `oauth2` |
| Yetkilendirme URL'si | Tarayıcının yönlendirildiği yer |
| Token URL'si | Token'ın değiştirildiği yer |
| Kullanıcı bilgisi URL'si | Profilin alındığı yer |
| E-posta listesi URL'si | İsteğe bağlı; birden çok e-posta alırken kullanılır |
| scopes | Boşlukla ayrılır, ör. `read:user user:email` |
| Alan eşleme | Karşı tarafın JSON'ında hangi anahtar benzersiz ID / e-posta / görünen ad / avatar |
| token kimlik doğrulama yöntemi | `post` (varsayılan) veya `basic` |

**Geri çağırma (callback) URL'si site içinde sabit bir biçimdedir**; yönetim sayfasında gerçek zamanlı görüntülenir ve kopyalama düğmesi bulunur:

```
https://siteniz/auth/<slug>/callback
```

Bunu diğer tarafın uygulamasının yönetim paneline girin. **Bayt bayt** aynı olmalıdır; http/https ve sondaki eğik çizgi dahil.

## Ön ayarlar

Dört sağlayıcının adresleri ve alan eşlemeleri `config/identity-providers.php` içinde ön ayarlıdır; yönetim panelinde yeni bir tane oluştururken otomatik doldurulur. Bu dosyayı düzenlemek yalnızca **oluşturma sırasındaki** başlangıç değerlerini etkiler; yönetim panelinde daha önce oluşturulmuş olanlar veritabanına göredir.

| Ön ayar | Alan eşleme notları |
| --- | --- |
| GitHub | `subject_field: id`; e-posta `emails_url` üzerinden ayrıca alınmalıdır |
| Google | `email_verified` alanı vardır |
| Microsoft | ID olarak `id` değil, `sub` kullanır |
| CaelLabID | `avatar` site içinde göreli (relative) bir yoldur; önek eklenmelidir |

## Alan eşlemenin gerçek anlamı

Karşı tarafın döndürdüğü JSON şuna benzer (örnek):

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

Eşleme şöyle doldurulur:

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` **benzersiz ID**'dir ve istikrarlı, değişmez olmalıdır. E-postayı ID olarak kullanmak yanlıştır—e-postalar değişir.
- `email_verified_field` alanını boş bırakmak, karşı tarafın döndürdüğü e-postaya**güvenmek** anlamına gelir. Karşı tarafta doğrulama işareti varsa (ör. `email_verified: true`) doldurun; aksi hâlde doğrulanmamış bir e-posta da mevcut hesaba otomatik birleştirilebilir ve bu da kimlik taklidi için bir kapı açar.
- Alan **noktalı bir yol** ise iç içe okunur (`user.email` gibi); ayrıntılar için yönetim sayfasındaki ipuçlarına bakın.

## Yalnızca doğrulanmış e-postalar birleştirilir

Bağlanan tarafın e-postası**doğrulanmışsa** ve sitedeki bir hesabın doğrulanmış e-postasıyla eşleşiyorsa o hesaba birleştirilir; aksi hâlde yeni bir hesap oluşturulur.

Bu kural, e-postanın siteler arası kimlik olarak kullanılıp kullanılamayacağını belirler:

- Doğrulanmış → aynı kişi, birleştir.
- Doğrulanmamış → başkası tarafından kaydedilmiş olabilir; ayrı hesap oluştur, birleştirme.

## Bağlantı kaldırma ve çakışmalar

Kullanıcılar üçüncü taraf kimliğin bağlantısını「Ayarlar」bölümünden kaldırabilir. Bağlantı kaldırılsa da hesap kalır; yalnızca o giriş noktasından artık oturum açılamaz.

Bir hesap birden çok sağlayıcıya bağlanabilir. İki kimlik aynı e-postayı gösteriyorsa ancak bunlardan biri hiç doğrulanmamışsa, her biri kendi hesabını alır—bu beklenen davranıştır.

## Özel sağlayıcılarda dikkat edilecekler

- **PKCE**: karşı taraf PKCE (`S256`) istiyorsa, yönetim panelinde oluştururken işaretleyin; Nomen verifier'ı kendisi üretir ve doğrular.
- **token kimlik doğrulama yöntemi**: GitHub `post` kullanır; bazı hizmetler yalnızca `Authorization: Basic` kabul eder. Yanlış doldurulursa `invalid_client` alırsınız.
- **scope ayırıcısı**: çoğu boşluktur. Az sayıda hizmet virgül ister; onlar için özel bir uygulama gerekir.
- **Kullanıcı bilgisi URL'si token gerektirir**: Nomen otomatik olarak `Authorization: Bearer <token>` gönderir.
- **Dönen şey JSON değil**: bazı hizmetler form biçiminde döner veya belirli bir `Accept` başlığı ister; onlar için ayrı bir uyarlayıcı (adapter) yazılmalıdır.

## Sorun giderme

Oturum açma akışı takıldığında önce tarayıcının hangi alan adında durduğuna bakın:

| Durduğu yer | Açıklama |
| --- | --- |
| Karşı tarafın alan adı | Karşı tarafın meselesi: hesap oturum açmamış, uygulama yetkilendirilmemiş, geri çağırma URL'si kaydedilmemiş |
| Sitenizin `/auth/<slug>/callback` adresi ama 500 | Alan eşleme veya token değişimi hatalı; hata günlüğüne bakın |
| Sitenizin `/login` adresine geri dönüldü, oturum açılamadı | Callback içindeki `state` eşleşmiyor veya kullanıcı oluşturma mantığı reddetti (e-posta bir politikayla engellendi) |

Günlükte karşı tarafın döndürdüğü durum kodu ve hata gövdesi olur; **token içermez**.

## Kontrol listesi

- [ ] Geri çağırma URL'si karşı tarafın yönetim paneline bayt bayt girildi
- [ ] `subject_field` istikrarlı, değişmez bir alan kullanıyor
- [ ] `email_verified_field` dolduruldu (karşı taraf sağlıyorsa)
- [ ] scopes e-postayı istiyor (yoksa email alınamaz)
- [ ] Bu sağlayıcı yönetim panelinde etkin durumda
- [ ] Karşı taraf üzerinden yeni bir hesapla bir kez oturum açıldı; hem hesap oluşturma hem oturum açma çalışıyor
