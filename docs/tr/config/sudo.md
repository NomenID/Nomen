# config/sudo.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretmeniz yeterli — elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `config/sudo.php`

sudo modu: oturumun boşta kalma süresi, doğrulama denemeleri hız sınırı ve klasik uyarının kaç kez gösterileceği. Web terminali doğrulama bağlantısıyla yeniden doğrular (TOTP veya parola); CLI hâlâ parola kabul eder.

Toplam 4 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `ttl` | — | 900 | sudo oturumunun boşta kalınca kaç saniye sonra sona ereceği, varsayılan 900 = 15 dakika. Her sudo komutu pencereyi ileri iter; arayüzde geri sayım gösterilmez. |
| `max_attempts` | — | 5 | `window` saniye içinde izin verilen başarısız parola / doğrulama kodu denemesi sayısı, varsayılan 5. |
| `window` | — | 600 | Hız sınırı penceresi (saniye), varsayılan 600. |
| `lecture` | — | until_success | Klasik sudo uyarısının kaç kez gösterileceği: `until_success` ilk başarılı doğrulamaya kadar her seferinde gösterir (varsayılan), `once` yalnızca her hesabın sudo'yu ilk çalıştırdığında, `always` her seferinde, `off` hiç göstermez. |
