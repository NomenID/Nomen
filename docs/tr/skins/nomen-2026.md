<h1>nomen-2026 (varsayılan tema)</h1>

Yıldızlı gökyüzü arka planı + kart tarzı kimlik doğrulama sayfaları. Varsayılan temadır; yeni kurulan bir site bununla birlikte gelir.

## İçindekiler

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：页头导航、星野背景、页脚、移动端抽屉
│   ├── app.php            应用区：只出挂载点 + Vite 入口
│   └── admin-app.php      后台：同上，换 admin 入口
├── partials/footer.php
├── templates/landing.php  落地页模板（覆盖核心同名模板）
└── i18n/
```

## Özellikler

- **Yıldızlı gökyüzü arka planı**: `require Skins::template('_site_sky')` çekirdeğin parçasını içe aktarır ve sayfanın en alt katmanına yerleştirir. İstemezseniz `_site_sky` öğesini boş bir dosyayla geçersiz kılın — bu aynı zamanda "bir tema ortak parçaları geçersiz kılabilir" örneğidir.
- **Açık/koyu**: `data-theme`, `<html>` etiketine takılır; `style.css` içinde iki değişken seti vardır. İlk ekrandaki satır içi bir betik titremeyi önler.
- **Kart tarzı kimlik doğrulama sayfaları**: giriş / kayıt / iki adımlı doğrulama hepsi ortalanmış kartlardır; stiller çekirdek CSS'ten gelir, tema yalnızca yerleşimden sorumludur.
- **Mobil çekmece**: `_mobile_menu` parçası, giriş yaptıktan sonra bildirim rozetiyle birlikte.

## Kullanıcı ne görür

- Ana sayfa: başlık + alt başlık + iki düğme + içerik blokları (bloklar `homepage.sections` kancasından gelir).
- Üst bilgi: logo, gezinme (`Nav::items()`), dil seçici (değiştirme izin verildiğinde), tema anahtarı, bildirim simgesi.
- Alt bilgi: telif satırı (`[metin](bağlantı)` destekler), politika bağlantıları, `Powered by Nomen`.

## Özelleştirme önerileri

| Değiştirmek istediğiniz | Nerede |
| --- | --- |
| Renkler | CSS değişkenlerini iki yerde geçersiz kılın: `:root` ve `[data-theme="light"]` |
| Ana sayfa metinleri / düğmeleri | Yönetim "Ana Sayfa", temaya dokunmaya gerek yok |
| Yıldızlı gökyüzünü kaldırma | `_site_sky` şablonunu geçersiz kılın |
| Alt bilgi | `config/footer.example.php` dosyasını `config/footer.php` olarak kopyalayın |
| Üst bilgi gezinme öğeleri | `nav.items` kancası, yerleşimi değiştirmeyin |

## Tuzaklar

- **`landing.php` ile `home.php` karıştırmayın**: birincisi bu temanın kendi açılış şablonudur, ikincisi çekirdeğin varsayılan ana sayfasıdır. Yönetim ana sayfayı "varsayılan moda" aldığında `home.php` kullanılır.
- **`app.php` / `admin-app.php` içine PHP başlığı eklemeyin**: Vue bileşenleri kendi gezintisini çizer; eklerseniz iki katman üst üste biner.
- **CSS değiştirdikten sonra `?v=` değerini değiştirmeyi unutmayın**: `style.css` sürüm numarası yerleşime sabit yazılmıştır; dosyayı değiştirip sürümü değiştirmezseniz tarayıcı ve CDN eski sürümü sunmaya devam eder.

## Kaynak kod

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026)（Apache-2.0）
