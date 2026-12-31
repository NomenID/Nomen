# config/csp.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `config/csp.php`

İçerik güvenliği ilkesi: varsayılan olarak yalnızca raporlar (Content-Security-Policy-Report-Only); site yöneticisi `/csp-report` günlüklerini inceledikten sonra enforce'a geçin. enforce, skin / eklentilerde nonce içermeyen satır içi betikleri ve `onclick` özniteliklerini engeller.

Toplam 4 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan | Açıklama |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | İhlal raporu URL'si. Boş = report-uri yok. |
| `script_src` | — | boş dizi | `script-src` için ek kaynaklar, ör. `['https://verify.example.com']`. Boş = yalnızca bu site ve istek nonce'lu satır içi betikler. |
| `connect_src` | — | boş dizi | `connect-src` için ek kaynaklar, ör. `['https://api.example.com']`. Boş = yalnızca aynı köken istekleri. |
