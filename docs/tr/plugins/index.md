<h1>Resmi Eklentiler</h1>

Sürüm paketiyle birlikte altı tane gelir: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` ve `api-code`. Diğer iki (`quick-central-login` ve `site-notice`) pakette yoktur; gerektiğinde kendiniz kurun.

Her eklenti **ayrı bir depodur, Apache-2.0** ve çekirdekten bağımsız kendi sürüm ritmine sahiptir. Etkinleştirme hepsi için aynı şekilde çalışır: dizini `plugins/` içine koyun ve adı `config/plugins.php` içindeki `enabled` listesine ekleyin.

| Eklenti | Varsayılan etkin | Ne yapar | Ek gereksinimler |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Evet | Sitede dokümantasyon: site içinde Markdown sayfaları yazmak | Yok |
| [open-platform](open-platform.nomen) | Evet | Geliştirici portalı: başkalarının kendi başına OAuth uygulamaları oluşturmasını sağlamak | Yok |
| [geoip](geoip.nomen) | Evet | IP'ye göre ülke / konum sorgulamak | **geoip2 ve mmdb dosyasını kendiniz kurmalısınız** |
| [totp-qr](totp-qr.nomen) | Evet | Tarayıcıda iki adımlı doğrulama QR kodunu çizmek | Yok |
| [search](search.nomen) | **Hayır** | Sitede arama | İsteğe bağlı harici motor |
| [api-code](../api-code.nomen) | **Hayır** | Tanımlayıcı bağlama + HTTP uç noktasıyla kod tabanlı oturum açma | Kod gönderebilen bir HTTP uç noktası |
| [quick-central-login](quick-central-login.nomen) | Pakette yok | Birinci taraf uygulamalar için onaysız oturum açma | Çekirdek ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | Pakette yok | Oturum açma sayfasındaki bildirim çubuğu | Çekirdek ≥ 1.5.0 |

## Pakette olmayan birini kurma

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Sonra `enabled` listesine ekleyin ve çalıştırın:

```bash
php bin/nomen plugins list      # «etkin» olduğunu doğrulayın, «etkin ama yükleme başarısız» değil
```

## Genel sorun gidermenin üç adımı

1. `php bin/nomen plugins list` — yüklendi mi ve hangi koşul onu atladı (sürüm / PHP uzantısı).
1. `error_log` dosyasına bakın; eklenti yükleme hatası nedenle bir satır yazar.
1. Eklentinin sayfalarına bakın: manifestindeki `mounts` yolları ve `specialPages` slug'ları.

Atlanmanın en yaygın nedeni `requires.Nomen` koşulunun karşılanmamasıdır. Çekirdek yükseltmesinden sonra bir eklenti aniden «yanıt vermezse», önce bunu kontrol edin.
