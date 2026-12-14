# Şablonlar: Ana sayfa

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: kod içindeki `Response::view()` çağrı noktaları ve `docs-internal/docmeta/templates.json`

### home

Varsayılan ana sayfa. Saf PHP çıktısı; başlık, alt başlık ve düğmeler site ayarlarından okunur ve gövde bölümleri `homepage.sections` kancası tarafından belirlenir.

- Dosya: `templates/home.php`
- Değişkenler: `home`, `brand`, `urls`, `links`

### home-page

Ana sayfa bir Pages sayfasına işaret ettiğinde kullanılan sarmalayıcı. Sayfa gövdesini ek düzen olmadan site kabuğuna yerleştirir.

- Dosya: `templates/home-page.php`
- Değişkenler: `page`, `html`

### home-custom

Özel ana sayfa şablonları için sarmalayıcı. `config/home-*.php` tarafından döndürülen HTML doğrudan gömülür; resmî site bunu `home-nomenid.php`'yi bağlamak için kullanır.

- Dosya: `templates/home-custom.php`
- Değişkenler: `body`
