<h1>Temalar</h1>

Tema sitenin görünümünü belirler; yönlendirmeye veya verilere dokunmaz. Bir tema, `skins/<slug>/` dizini artı bir `skin.json` dosyasıdır.

## Etkinleştirme ve seçim

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: oturum açmamış ziyaretçilerin gördüğü; `DEFAULT_SKIN` ortam değişkeni önceliklidir.
- `enabled`: kullanıcıların ayarlar sayfasında seçebildikleri. Anahtarın tamamı yazılmazsa kısıtlama yok demektir.
- `default` var olmayan bir temayı gösteriyorsa listedeki ilk kullanılabilir temaya otomatik düşer.
- Kullanıcının seçimi kazanır: hesap ayarları → `nomen_skin` çerezi → site varsayılanı.

## Üç düzenin tümü bulunmalı

| Düzen | Nerede kullanılır |
| --- | --- |
| `default` | Doğrudan işlenen tüm sayfalar |
| `app` | Oturum açtıktan sonraki uygulama alanı (Vue kabuğu) |
| `admin-app` | Yönetim alanı (Vue kabuğu) |

**Çekirdeğin düzen yedeği yoktur**: eksik bir düzen yalnızca varsayılan temanın aynı adlı düzenine düşer; bu tema zaten varsayılan temanın kendisiyse, o sayfa doğrudan 500 verir.

## Resmi temalar

| Tema | Konum | Kurulum |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.md) | Varsayılan: yıldızlı gökyüzü arka planı, kart tarzı kimlik doğrulama sayfaları | Paketle birlikte |
| [nomen-ssr](skins/nomen-ssr.md) | Hafif: yıldız haritası yok, metin önce, dar sütun | Elle kurulum |

2026-11-25'ten itibaren `nomen-ssr` artık sürüm paketiyle dağıtılmıyor; gerekirse `skins/nomen-ssr/` konumuna elle clone'layın.

İkisi de çekirdeğin `public/css/style.css` dosyasını kullanır; temaların kendi stil sayfası yoktur — renkler CSS değişkenleriyle değiştirilir.

## Kendi temanızı yazmak

İskeletten başlayın: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Konu | Dokümantasyon |
| --- | --- |
| Dizin, kurulum, ilk değişiklikler | [Tema yazmak](skin-dev/index.md) |
| Düzenlerin sorumlulukları ve gerekli çağrılar | [Düzenler](skin-dev/layouts.md) |
| Şablonları geçersiz kılarken arama sırası | [Şablon geçersiz kılmaları](skin-dev/templates.md) |
| CSS değişkenleri, açık/koyu, RTL, `?v=` | [Statik kaynaklar](skin-dev/assets.md) |
| Yayımlama ve etkinleştirme kuralları | [Tema yayımlamak](skin-dev/release.md) |
