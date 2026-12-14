<h1>Açık platform</h1>

Üçüncü taraf uygulamalar için self-servis bir giriş: geliştiriciler kayıt olur, OAuth uygulaması oluşturur, geri çağırma adresini ve kapsamları değiştirir. **Bu eklenti kurulu olmasa bile yönetim panelinde uygulama oluşturulabilir**;  çekirdekteki `OAuthClients` eklentilere bağımlı değildir.

## Nerede etkinleşir

`config/plugins/open-platform.json`:

```json
{"base_path": "/open"}
```

Yönetim panelindeki «Erişim noktası» sayfasından değiştirilebilir. Varsayılan adres `/open`.

## Geliştiriciler neler yapabilir

| Adres | İşlevi |
| --- | --- |
| `/open` | Portal ana sayfası |
| `/open/dashboard` | Uygulamalarım |
| `/open/apps/create` | Uygulama oluştur |
| `/open/apps/{clientId}` | Ayrıntılar, ayarları değiştir, secret'ı sıfırla, sil |
| `/open/settings` | Geliştirici profili |

Yöneticiler yönetim panelindeki «Uygulamalar» sayfasında tüm uygulamaları görür ve «Geliştiriciler» sayfasında geliştirici hesaplarını etkinleştirip devre dışı bırakabilir.

## Devre dışı bıraktıktan sonra

Uygulamalar kalır ve yetkilendirme yapmaya devam edebilir; yalnızca geliştiriciler yönetim arayüzünü göremez. Çekirdeğin yetkilendirme ve token akışları hiç etkilenmez.

## Ayrıntılar

Veri tabloları, rota listesi, tuzaklar: bkz. [Resmi eklenti / Open Platform](plugins/open-platform.nomen). Bağlanan taraflar bu uygulamalarla kimliği nasıl alır: bkz. [OpenID Connect](oidc.nomen).
