# config/csp.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `config/csp.php`

İçerik güvenliği ilkesi: varsayılan olarak yalnızca raporlar (Content-Security-Policy-Report-Only); site yöneticisi `/csp-report` günlüklerini inceledikten sonra enforce'a geçin. enforce, skin / eklentilerde nonce içermeyen satır içi betikleri ve `onclick` özniteliklerini engeller.

Toplam 2 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan | Açıklama |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | İhlal raporu URL'si. Boş = report-uri yok. |
