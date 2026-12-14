<h1>Eklentiler</h1>

Bir eklenti, `plugins/<slug>/` dizini artı bir `plugin.json` dosyasıdır. Eklenti kurmak çekirdek kodunu değiştirmez: dizin `plugins/` içine konur, adı da `config/plugins.php` dosyasındaki `enabled` alanına yazılır.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## Üç durum

| Durum | Anlamı |
| --- | --- |
| Etkin | Normal yüklenir |
| Etkin değil | `plugins/` içinde var ama `enabled` içinde yok |
| Etkin ama yüklenemedi | `enabled` içinde var ama atlandı; nedeni bir üst satırda (sürüm karşılanmıyor / PHP eklentisi eksik / sınıf çağrılamıyor) |

Yükleme hatası **sitede hata verdirmez**, yalnızca `error_log` içine bir satır yazar. Eklenti "birdenbire tepki vermezse" önce bu duruma bakın.

## Paketle gelenler ve bağımsızlar

- Paketle gelen altı tane: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code` (`search` ve `api-code` kurulduktan sonra varsayılan olarak kapalıdır).
- Paketle gelmeyenler: `quick-central-login`, `site-notice` — kendiniz clone edin.
- Her biri ayrı bir depodur, Apache-2.0, çekirdek sürüm ritmiyle ilgisi yoktur.

Liste şurada: [Resmî eklentiler](plugins/index.nomen).

## Çekirdek genel kalır

Nomen çekirdeği yalnızca tüm sitelerin kullandığı şeyleri içerir. Bir siteye özgü akışlar, sayfalar, giriş yöntemleri ve doğrulama bileşenleri, çekirdeği değiştirmek yerine eklenti yapılmalıdır — aksi halde o site her güncellemede bir çatal (fork) bakımı yapmak zorunda kalır. Birinci taraf siteler de aynı kurala uyar: çekirdek yukarı akış bir bağımlılıktır, site özelleştirmesi `plugins/` içinde durur. Giriş / kayıt / iki aşamalı doğrulama sayfalarının ön uç genişletme noktaları için bkz. [Ön uç yuvaları](plugin-dev/ui-slots.nomen).

## Yapılandırma dosyaları nerede

Eklenti yapılandırması `config/plugins/<slug>.json` içindedir, eklenti dizininde değil. Eklentiyi güncellemek site yöneticisinin ayarlarını ezmez.

```json
{"base_path": "/w"}
```

Okurken varsayılan değerlerle birleştirilir; dosya yoksa varsayılan değerler kullanılır. Yönetim panelinde "bağlama noktası" yolunu değiştirdiğinizde yazılan dosya budur.

## Kendiniz yazmak

İskeletten başlayın: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Konu | Belge |
| --- | --- |
| Dizin, manifest, ilk değişiklik | [Eklenti yazmak](plugin-dev/index.nomen) |
| Manifestin her alanı | [Manifest alanları](plugin-dev/manifest.nomen) |
| Kancalar | [Kancalar](plugin-dev/hooks.nomen) |
| Sayfalar ve rotalar | [Sayfalar ve rotalar](plugin-dev/pages-and-routes.nomen) |
| Yönetim paneli sayfaları | [Yönetim paneli sayfaları](plugin-dev/admin-pages.nomen) |
| Şablonlar ve kaynaklar | [Şablonlar ve kaynaklar](plugin-dev/templates-and-assets.nomen) |
| Tablo oluşturma ve komutlar | [Geçişler ve komutlar](plugin-dev/migrations.nomen) |
| Site API'si | [Site API'si](plugin-dev/api.nomen) |
| Çok dillilik | [Çok dillilik](plugin-dev/i18n.nomen) |
| Sürüm yayınlama | [Eklenti yayınlamak](plugin-dev/release.nomen) |

Kancaların tam listesi [Kanca başvurusu](hooks/index.nomen) içindedir (bu belge üretilir; kodda bir kanca silinip belge güncellenmezse CI hata verir).

## Yapılmaması gerekenler

- **Çekirdek tablolarında ALTER yapmayın**. Çekirdek tablo yapısı bir eklenti API'si değildir; güncellemelerde değişir.
- **`vendor/` dizinini eklenti dizinine koymayın**. Bağımlılıkları proje köküne kurun.
- **Anahtarları ve belirteçleri etkinlik günlüğüne veya bildirim metnine yazmayın**.
- **Eklentiler tam yetkili PHP ile çalışır**. Yalnızca güvendiğiniz eklentileri kurun.
