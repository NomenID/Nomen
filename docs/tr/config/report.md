# config/report.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `config/report.php`

Giden raporlama. Kurulum tamamlandıktan sonra bir kez ve her yükseltmeden sonra bir kez sitenin ana bilgisayar adı, Nomen sürümü ve olay türü (`install` / `upgrade`) raporlanır; localhost, özel ve ayrılmış adresler gönderilmez. `enabled` atlandığında açık, `false` olduğunda kapalıdır; boş bir `endpoint` de onu kapatır.

Toplam 1 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | Raporları alan adres. Boş veya geçersiz adres = gönderilmez; varsayılan, resmi sitenin `/official-api/install` adresidir. |
