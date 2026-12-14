# Şablonlar: ortak parçalar (partials)

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin. Elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: kod içindeki `Response::view()` çağrı noktaları ve `docs-internal/docmeta/templates.json`

### _email_list

Hesabın e-posta listesi parçası. Yönetici panelindeki kullanıcı ayrıntılarında işlenir; her e-postanın doğrulama durumunu ve birincil e-posta işaretini gösterir.

- Dosya: `templates/_email_list.php`
- Değişkenler: `emails`, `maxEmails`, `recoveryMode`
- Not: `Response::viewPartial` ile bir dizeye işlenip JSON içine gömülür; ayrı bir sayfa olarak gösterilmez.

### _lang_picker

Dil seçici. JS yokken `/special/lang` adresini gösteren sıradan bağlantılardan oluşur; JS varken betik bunları açılır menüye dönüştürür.

- Dosya: `templates/_lang_picker.php`
- Değişkenler: yok (doğrudan `include` ile dahil edilir ya da işleyen taraf `$props` veya benzeriyle bütün olarak aktarır)
- Not: skin düzeni `require` ile dahil eder; değişkenler düzenin kapsamından gelir.

### _mobile_menu

Mobil çekmece menüsü. Dil girişinin tek yolu `/special/lang` üzerinden; ana sayfa `rt` parametresini taşımaz.

- Dosya: `templates/_mobile_menu.php`
- Değişkenler: yok (doğrudan `include` ile dahil edilir ya da işleyen taraf `$props` veya benzeriyle bütün olarak aktarır)
- Not: skin düzeni `viewPartial` ile işler.

### _site_sky

Yıldızlı gökyüzü arka planı. Varsayılan skin bunu sayfanın en alt katmanı olarak kullanır; yıldızlı gökyüzü olmayan skin'ler bu dosyayı dahil etmez.

- Dosya: `templates/_site_sky.php`
- Değişkenler: yok (doğrudan `include` ile dahil edilir ya da işleyen taraf `$props` veya benzeriyle bütün olarak aktarır)
- Not: skin düzeni `require` ile dahil eder; kendisi değişken almaz.

