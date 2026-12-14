# config/skins.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `config/skins.php`

Skins: sitenin varsayılan olarak hangisini kullandığı ve kullanıcıların hangilerini seçebildiği. Kullanıcının kendi seçimi `users.skin` içinde saklanır; oturum açmamış cihazlar `default` kullanır.

Toplam 2 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `default` | `DEFAULT_SKIN` | nomen-2026 | Sitenin varsayılan skin'i (DEFAULT_SKIN ortam değişkeni kazanır). |
| `enabled` | — | nomen-2027 | Etkinleştirilmiş skinler. O skin'i devre dışı bırakmak için bir girdiyi kaldırın; tümüne izin vermek için anahtarı atlayın. |
