<h1>Bir tema yazmak</h1>

Tema, sitenin nasıl görüneceğini belirler; rotalara ve verilere dokunmaz. Bir tema, içinde `skin.json` bulunan `skins/<slug>/` dizinidir.

Bu yazı iskeletle başlıyor. Sonraki yazılar sırasıyla düzenleri, şablon geçersiz kılmayı, statik kaynakları ve sürüm yayınlamayı anlatıyor.

## 1. İskeleti almak

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

İskelette üç düzen de hazır; alt bilgi parçası ve iki dil dosyası da var:

```
example/
├── skin.json
├── layouts/
│   ├── default.php     普通页面（首页、登录、文档、特殊页）
│   ├── app.php         登录后的应用区（Vue 单页外壳）
│   └── admin-app.php   后台（Vue 单页外壳）
├── partials/footer.php
├── i18n/               25 份词条
└── LICENSE
```

Etkinleştirme:

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

Yeni sitelerin varsayılan görünümü olması için `default` değerini de `example` yapın. Kullanıcının kişisel seçimi `users.skin` içinde saklanır; giriş yapmamış ziyaretçiler `default` kullanır.

## 2. Üç düzen de zorunlu

| Düzen | Kim kullanır |
| --- | --- |
| `default` | Doğrudan işlenen tüm sayfalar: ana sayfa, giriş, kayıt, belgeler, özel sayfalar ve eklenti sayfaları |
| `app` | Giriş yaptıktan sonraki uygulama alanı (kontrol paneli, ayarlar, mesajlar); içerik, Vue tek sayfa uygulamasının bağlanma noktasıdır |
| `admin-app` | Yönetim paneli, o da bir Vue tek sayfa uygulaması |

**Eksik bir düzen çekirdeğe geri dönmez** (çekirdekte düzen yoktur), yalnızca **varsayılan temanın** aynı adlı düzenine döner. Bu tema varsayılan temanın kendisiyse o sayfa doğrudan 500 döner. Bu yüzden üçünü de yazın; `app` / `admin-app` iskeletten kopyalanmış olsa bile.

## 3. Tema nelere dokunabilir

| Yapılabilir | Yapılamaz |
| --- | --- |
| Düzenleri, renkleri ve tipografiyi değiştirmek | Rotaları ve POST işleme mantığını değiştirmek |
| Çekirdekteki herhangi bir şablonu geçersiz kılmak | CSRF'yi atlatmak |
| Eklenti şablonlarını geçersiz kılarak eklentilerin site görünümüne uymasını sağlamak | Bir eklentinin kesin kurulu olduğunu varsaymak |
| Kendi CSS / JS'nizi eklemek | İş verilerini şablona gömmek |

Tema şablonları doğrudan `require` edilen PHP'dir — **site kodu yetkisi düzeyindedir**. Üçüncü taraf bir tema kurmak, üçüncü taraf bir eklenti kurmak kadar dikkat ister.

## 4. İlk değişiklik

`layouts/default.php` içindeki `<header>` bölümünü değiştirin, etkiyi hemen görürsünüz; kaydedip yenilemek yeterli, önbellek temizlemeye gerek yok.

Renkleri CSS değişkenleri üzerinden yönetin, renk renk değiştirmeyin:

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

Değişken adları çekirdekteki `public/css/style.css` dosyasına göredir (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary` vb.; tam liste [Statik kaynaklar](assets.nomen) içindedir). **Çekirdek CSS dosyalarını değiştirmeyin** — onlar tüm temaların ortak kullanımındadır.

## 5. Doğrulama

- Şu sayfaların her birini bir kez açın: ana sayfa, `/login`, `/register`, `/w/*` (yalnızca Pages kuruluysa) ve `/special/version`.
- Giriş yaptıktan sonra `/dashboard` ve `/settings` sayfalarına girin — bunlar `app` düzenini kullanır.
- `/admin` sayfasına girin — `admin-app` düzenini kullanır.
- Siteyi bir kez telefonda açın; gezinme ve tablolar en kolay orada bozulur.
- Bir kez Arapçaya geçin ve RTL'de yanlış yansıma olup olmadığına bakın.

## 6. Başlamadan önce şu üç yazıyı okuyun

| Ne görmek istiyorsun | Nereye |
| --- | --- |
| Bir düzende hangi hook'ların çağrılması gerektiği ve hangi değişkenlerin olduğu | [Düzenler](layouts.nomen) |
| Şablon geçersiz kılmada arama sırası | [Şablon geçersiz kılma](templates.nomen) |
| CSS / JS'in nereye konacağı ve kaynak adreslerinin nasıl üretildiği | [Statik kaynaklar](assets.nomen) |
| Sürüm yayınlama ve etkinleştirme kuralları | [Sürüm yayınlama](release.nomen) |
