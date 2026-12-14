# Şablon: sayfa kabuğu

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin; elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: kod içindeki `Response::view()` çağrı noktaları ve `docs-internal/docmeta/templates.json`

### app-shell

Ön uç Vue uygulamasının kabuğu. Yalnızca bağlama noktasını ve ilk verileri üretir; sayfa içeriğini ön uç yönlendiricisi üstlenir.

- Dosya: `templates/app-shell.php`
- Değişkenler: `appProps`, `title`

### admin-shell

Yönetim Vue uygulamasının kabuğu. Ön uç gibi, bağlama noktası + ilk verilerdir; düzeni skin'in `admin-app.php` dosyası sağlar.

- Dosya: `templates/admin-shell.php`
- Değişkenler: `appProps`

### special

Özel sayfaların kabuğu. Sürüm sayfaları, lisans sayfaları, eklenti sayfaları — `/special/<slug>` altındaki tüm sayfalar bu katmanı kullanır.

- Dosya: `templates/special.php`
- Değişkenler: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: başlığı oluşturmamak için true iletin (Pages eklentisi bunu kullanır)
  - `pageClass`: kapsayıcıya eklenen bir sınıf, örneğin `special-page--docs`
  - `extraCss`: ek stil sayfası adreslerinden oluşan bir dizi
