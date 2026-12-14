<h1>Open Platform: geliştirici portalı</h1>

Üçüncü taraf uygulamalara kendi başına bir giriş kapısı: geliştirici kaydı, OAuth uygulaması oluşturma, kendi uygulamalarını görme, geri çağırma adresini ve scope'u değiştirme. Bu eklenti açık olmasa bile yönetici yine de paneldeki «Uygulamalar» bölümünde uygulama oluşturabilir — çekirdekteki `OAuthClients` eklentiye bağımlı değildir.

## Kurulum

Paketle birlikte gelir ve varsayılan olarak etkindir. İstemiyorsanız `enabled` listesinden çıkarın; `/open` anında kaybolur, mevcut uygulamalar normal şekilde yetkilendirmeye devam eder.

## Yapılandırma

`config/plugins/open-platform.json`:

```json
{
    "base_path": "/open"
}
```

Bu değer yönetim panelindeki «Bağlantı Noktaları» sayfasından değiştirilebilir.

## Açılan adresler

| Adres | Kim | Ne yapar |
| --- | --- | --- |
| `GET /open` | Herkese açık | Portalın ana sayfası, neler yapılabileceğini tanıtır |
| `GET /open/dashboard` | Giriş yapanlar | Uygulamalarımın listesi |
| `GET /open/settings` | Giriş yapanlar | Geliştirici profili |
| `POST /open/register` | Giriş yapanlar | Geliştirici olarak kaydolma |
| `POST /open/profile` | Giriş yapanlar | Geliştirici profilini değiştirme |
| `GET/POST /open/apps/create` | Giriş yapanlar | Yeni uygulama oluşturma |
| `GET /open/apps/{clientId}` | Giriş yapanlar | Uygulama ayrıntıları |
| `POST /open/apps/{clientId}/update` | Giriş yapanlar | Geri çağırma adresini, scope'u ve adı değiştirme |
| `POST /open/apps/{clientId}/reset-secret` | Giriş yapanlar | secret'i sıfırlama (eskisi anında geçersiz olur) |
| `POST /open/apps/{clientId}/delete` | Giriş yapanlar | Uygulamayı silme |

Yönetim panelinde ayrıca «Geliştiriciler» sayfası vardır (`/admin/developers`); yönetici tüm geliştiricileri görebilir ve istediği hesabı etkinleştirip devre dışı bırakabilir.

## Veriler

| Tablo | Ne saklar |
| --- | --- |
| `developers` | Geliştirici profili: sahip hesap, ad, simge, API token karması, durum |
| `oauth_clients` | Uygulamaların kendisi (çekirdek tablosu); `developer_id` geliştiriciye geri işaret eder |

Geliştirici yalnızca `developer_id` kendine ait olan uygulamaları görebilir. **Bu sahiplik kontrolü eklentide yapılır**, çekirdek bununla ilgilenmez.

## Çekirdekle iş bölümü

| İş | Kim yapar |
| --- | --- |
| Uygulama oluşturma / değiştirme / silme | Eklenti (yönetim panelinden de yapılabilir) |
| Yetkilendirme sayfası, kod verme, token ile değişim | Çekirdek `OAuthController` |
| Kullanıcının yetkilendirme kayıtları | Çekirdek `user_authorizations` |
| Uygulama listesindeki «Geliştirici» sütunu | Eklenti `admin.apps.list` kancasıyla ekler |

Yani eklenti devre dışı bırakıldığında uygulamalar kalır ve yetkilendirme vermeye devam eder; sadece geliştiriciler yönetim arayüzünü göremez.

## Dikkat edilmesi gerekenler

- **secret yalnızca bir kez gösterilir**. Sıfırlamadan sonra eski secret anında geçersiz olur ve entegrasyon tarafı bağlantısını kaybeder — sıfırlamadan önce kullanıcıyı uyarın.
- **Geri çağırma adresi birebir aynı olmalı**. Portalde değiştirdikten sonra entegrasyon tarafına da aynı anda güncellemesini bildirin, aksi halde `invalid_grant` alırsınız.
- **Geliştirici ≠ yönetici**. Geliştirici uygulama oluşturabilir ama yönetim paneline giremez; yönetici herhangi bir uygulamanın yapılandırmasını değiştirebilir.
- **Uygulamayı silmek verilmiş token'ları geçersiz kılmaz**. Uygulama silinse de kullanıcıların elindeki access\_token süresi dolana kadar kullanılabilir.

## Kontrol listesi

- [ ] `base_path` başka yollarla çakışmıyor
- [ ] Portalın ana sayfası açılabiliyor
- [ ] Sıradan bir hesapla «geliştirici kaydı → uygulama oluşturma → secret alma» adımları tamamlanıyor
- [ ] Yeni uygulamanın yetkilendirme sayfası normal şekilde onaylanabiliyor
