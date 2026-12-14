<h1>nomen-ssr（hafif tema）</h1>

Yıldız haritası yok、kart istifleme yok，metin öncelikli、dar sütunla okunur。Ana sayfa ve belgelerin tümü doğrudan PHP ile üretilir。

> **2026-11-25'ten itibaren sürüm paketiyle birlikte dağıtılmamaktadır。** Gerektiğinde elle kurun： `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`， ardından `nomen-ssr` öğesini `config/skins.php` dosyasının `enabled` alanına ekleyin。 Site eski bir paketten yükseltildiyse，yükseltme paketteki eski kopyayı siler；yine de kullanmak istiyorsanız önce kurun ve `config/autoupdate.php` dosyasının `protect` alanına `skins/nomen-ssr` ekleyin。

## İçindekiler

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：极简页头、窄栏正文、朴素页脚
│   ├── app.php            应用区（仍然要 Vue 外壳）
│   └── admin-app.php      后台
├── partials/footer.php
├── templates/home.php     覆盖核心首页，改成文字优先的版式
└── i18n/
```

## Özellikler

- **`templates/home.php`** çekirdek varsayılan ana sayfasını değiştirir：başlık、kısa bir açıklama、birkaç bağlantı，özellik kartları ve buton grupları yoktur。
- **Yıldız arka planı yok**：`_site_sky` dosyası `require` edilmez，sayfa zemin rengi doğrudan `--color-bg` olur。
- **Dar sütun**：`max-width` daraltılır，satır yüksekliği artırılır，uzun metinler için uygundur。
- **Yine de çekirdek CSS kullanılır**：ayrı bir stil sayfası yazılmaz，bu temaya geçmek yalnızca düzeni ve ana sayfa tasarımını değiştirir。

## Ne zaman tercih edilmeli

- Site ağırlıklı olarak belge yazıyor（Pages eklentisiyle birlikte），ziyaretçiler okumak için geliyor。
- Sunucu zayıf、daha az şey yüklenmek isteniyor（düzeninde gereksiz süsleme yok）。
- Koyu yıldızlı gökyüzü görünümü sevilmiyor。

## Varsayılan temadan farkları

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Yıldızlı arka plan | Var | Yok |
| Ana sayfa | Çekirdek varsayılan ana sayfa（başlık + buton + bloklar） | Metin öncelikli tasarımla değiştirilir |
| Kimlik doğrulama sayfası | Ortalanmış kart | Çekirdek stille aynı，dar sütun |
| Alt bilgi | Telif + bağlantılar + Powered by | Aynı üçü，daha sade |
| Ön uç çıktıları | Her ikisi de gerekli | **Her ikisi de gerekli**（uygulama alanı ve yönetim paneli Vue'dur，bu kısım atlanamaz） |

**Bu「JS'siz」bir tema değildir**：`/dashboard`、`/settings`、`/admin` sayfaları hâlâ Vue tek sayfa uygulamalarıdır。Bu temanın kaldırdığı ilk ekran süslemeleridir， ön uç çerçevesi değil。

## Tuzaklar

- **`home.php` değiştirilmiştir**：yönetici yönetim panelinde ana sayfayı「Pages sayfası」veya「özel şablon」olarak ayarlarsa，bu değişiklik geçerli olmaz。
- **Dar sütun + geniş tablo**：belgelerdeki büyük tablolar yatay olarak taşar，Pages stili bunu zaten ele alıyor，kendi şablonunuzu yazarken `overflow-x: auto` kullanmaya dikkat edin。
- **`app.php` dosyasını silmeyin**：bazıları「SSR temasının Vue'a ihtiyacı yok」diye düşünüp onu silmiş，sonuçta `/dashboard` doğrudan 500 hatası vermiş。

## Kaynak kod

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr)（Apache-2.0）
