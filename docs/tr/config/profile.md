# config/profile.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `config/profile.php`

Profil alanlarının düzenleme kapsamı: normal kullanıcıların kendi cinsiyetini / doğum tarihini değiştirip değiştiremeyeceği. Yöneticiler kısıtlanmaz; bir ailede ebeveynler bu iki alanı çocuklar için yönetir.

Toplam 2 öğe.

## editable

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|---|
| `editable.gender` | — | true | Normal kullanıcıların kendi cinsiyetini değiştirip değiştiremeyeceği. Yöneticiler bundan muaftır; ebeveynler ailede çocukları yönetir. |
| `editable.birth_date` | — | true | Normal kullanıcıların kendi doğum tarihini değiştirip değiştiremeyeceği. Yöneticiler bundan muaftır; ebeveynler ailede çocukları yönetir. |
