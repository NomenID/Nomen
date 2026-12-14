<h1>Resmî görünümler</h1>

Hepsi Apache-2.0 lisanslı bağımsız depolardır. `nomen-2026` paketle birlikte gelir; `nomen-ssr` 2026-11-25 tarihinden itibaren manuel kuruluma geçmiştir:

| Görünüm | Rol | Kurulum |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Varsayılan görünüm: yıldızlı arka plan, kart tarzı kimlik doğrulama sayfaları | Paketle birlikte gelir |
| [nomen-ssr](nomen-ssr.nomen) | Hafif: yıldızlı arka plan yok, saf PHP çıktısı, dar sütunlu okuma | Manuel kurulum |

`nomen-ssr` kurulumu: `skins/nomen-ssr/` içine clone edin, ardından `nomen-ssr` öğesini `config/skins.php` içindeki `enabled` değerine ekleyin.

## Etkinleştirme ve değiştirme

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: oturum açmamış ziyaretçilerin gördüğü görünüm; `DEFAULT_SKIN` ortam değişkeni önceliklidir.
- `enabled`: kullanıcıların ayarlar sayfasında seçebildikleri görünümler. Anahtarın tamamını yazmamak kısıtlama olmadığı anlamına gelir.
- `default` mevcut olmayan bir görünümü gösterdiğinde, otomatik olarak listedeki ilk kullanılabilir görünüme düşer.

Kullanıcının seçimi site varsayılanından önceliklidir: hesap ayarları → cookie `nomen_skin` → site varsayılanı. Yani varsayılan görünümü değiştirmek **mevcut kullanıcıları etkilemez**.

## Ortak yapı

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

Tüm stiller çekirdeğin `public/css/style.css` dosyasını yeniden kullanır; görünümün kendisi CSS dosyası taşımaz — renk değişimi CSS değişkenleriyle yapılır, stil sayfalarını ezerek değil.

## Kendi görünümünüzü yazma

Bkz. [Görünüm yazma](../skin-dev/index.nomen) ve iskelet deposu [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
