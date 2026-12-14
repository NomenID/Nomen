# config/brand.php

> Bu sayfa `code-scripts/docgen.php` tarafından oluşturulur; kodu değiştirdikten sonra yeniden oluşturun — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `config/brand.php`

Markayla ilgili yedek değerler: site adı, URL adresi, destek e-postası, simge, alt bilgi telif satırı, yasal bağlantılar. Kurulum sihirbazı ve yönetim panelindeki "Ayarlar", `installed.php` ve veritabanına yazar; buradaki değişmezler yalnızca başlangıç değerleridir. Yönetim panelinde değiştirilen değerler buraya geri yazılmaz.

Toplam 18 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Site simgesi: başlıkta, favicon'da ve alt bilgide kullanılır. Boş = pakete dahil Nomen simgesi. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Sosyal medya önizleme görseli (og:image). Birçok platform SVG'yi kabul etmediğinden bu, site simgesinden ayrıdır. Varsayılan, pakete dahil 1200x630 kapak görselidir; kendi görselinizi ayarlayın veya og:image'ı kullanmamak için boş bırakın. |
| `loading_logo` | — | false | Site simgesini ilk çizimdeki yükleme işareti olarak kullanın. Varsayılan false: site simgesi değiştirildikten sonra yükleme animasyonu tanınır kalsın diye her zaman pakete dahil Nomen işareti kullanılır. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Alt bilgi telif satırı, site sahibi tarafından doldurulur. Boş = gizli. Bağlantılar [text](https://example.com) biçiminde kullanılır. |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Kamuya açık politika sayfaları ve geliştirici yönergeleri; boş değerler ilgili bağlantıları gizler. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | boş dizi | Site politikaları, en fazla üç tane. role, privacy / terms / other değerlerini alır ve öğenin kayıt onay kutusu ile politika bağlantılarında nasıl kullanılacağını belirler; label, privacy / terms için boş olabilir (sözlük anahtarları kullanılır) ancak other için zorunludur; boş bir url öğeyi gizler. Yönetim ayarları sayfası kullanıldıktan sonra veritabanı kazanır; bunlar yalnızca varsayılanlardır. |
| `additional_terms` | — | boş dizi | Ek şartlar: istediğiniz sayıda öğe; üç politika yuvasını kullanmadan ayrı bir grup olarak işlenir. Her öğe: ['label' => ..., 'url' => ...] |
| `legal_links` | — | boş dizi | Kimlik doğrulama sayfalarındaki (giriş / geçici anahtar) yasal bağlantılar; her biri ['label' => ..., 'url' => ...] biçimindedir. Etiketler yazıldığı gibi gösterilir; 'Privacy Policy' gibi sözlük anahtarları çevrilir. Boş = sırasıyla privacy_url / terms_url / developer_guidelines_url kullanılır. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Giriş ve kurtarma sayfalarında kullanılan destek ekibi adı; boş = "Support team". |
| `footer_links` | — | boş dizi | Alt bilgi bağlantıları, gerektikçe ekleyin: ['label' => 'Privacy', 'url' => '/privacy'] Pages eklentisi etkinleştirildiğinde Brand::footerLinks() ayrıca bir docs girişi ekler. |
| `powered_by` | — | true | Alt bilgi atfı. İsteğe bağlı: kapatmak hiçbir lisansa etki etmez (NOTICE bilgilendiricidir). Etkinleştirildiğinde /special/version bağlantısına gider; JS olmadan href doğrudan sürüm sayfasını gösterir. |
