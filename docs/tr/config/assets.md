# config/assets.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `config/assets.php`

Yüklenen varlıklar için URL önekleri (avatar, uygulama simgeleri, oturum açma simgeleri, hesap kurtarma ekleri). Varsayılan olarak siteye göreli /assets/... yolları döndürür; harici alan adı yapılandırıldığında yalnızca Nomen'in ürettiği bağlantılar değişir — dosyalar bu sitedeki public/assets/ içinde kalır ve site sahibi bunları kendi o alan adına eşitlemeli veya oraya vekil olarak yönlendirmelidir.

Toplam 2 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `base_url` | — | '' | Tüm yükleme türleri için, /assets/<type>/ yolunu koruyan temel URL. Örnek: https://static.example.com -> https://static.example.com/assets/avatars/a.png Boş = bu sitede göreli URL'ler. |
| `types` | — | boş dizi | Tür başına URL önekleri; o tür için /assets/<type>/ yerine geçer. Örnek: 'avatars' => 'https://avatars.example.com/u' |
