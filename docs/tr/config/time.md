# config/time.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `config/time.php`

Zaman ve saat dilimi: sitenin bölgesi (IANA adı veya sabit ofset), kullanıcıların kendi saat dilimini seçmesine izin verilip verilmediği, eski verileri UTC'ye dönüştürürken kullanılan kaynak saat dilimi ve özel kurallar için bir `resolver` geri çağrısı. Veritabanı her zaman UTC saklar.

Toplam 4 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan | Açıklama |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | Yükseltme sırasında eski veriler bu bölge kullanılarak bir kez UTC'ye dönüştürülür. Mevcut bir siteyi yükseltmeden önce bunu eski verilerin gerçekte kullandığı bölgeye ayarlayın; yeni kurulumlar ilgi gerektirmez. Boş = önce `timezone` kullanılır; hâlâ varsayılan UTC ise PHP başlamadan önceki varsayılan bölge yedek olarak kullanılır. MySQL sunucusu bölgesi ile PHP farklıysa bunun açıkça yazılması gerekir. Dönüştürmeden önce veritabanı otomatik olarak yedeklenir ve `app_meta` içinde bir işaret kaydedilir; yalnızca bir kez çalışır. |
| `resolver` | — | null | Özel saat dilimi kuralları: geçerli UTC anını alır ve bir `DateTimeZone` veya bir bölge adı / ofset dizesi döndürür. Tarihsel tarihlere veya olağan dışı DST'ye dayalı mantık için uygundur; null / geçersiz bir değer döndürdüğünde `timezone`'a geri döner. |

