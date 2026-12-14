# config/nomencode.php

> Bu sayfa `code-scripts/docgen.php` tarafından oluşturulur; kodu değiştirdikten sonra yeniden oluşturmanız yeterlidir; elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `config/nomencode.php`

NomenCode ayrıştırıcısının ayarları: PHP mi yoksa yerleşik bir daemon / yerel olarak kurulu C çalıştırılabiliri mi kullanılacağı, dosya şablonlarının genişletilip genişletilmeyeceği, HTML beyaz liste anahtarı ve `@redirect` bir durum kodu belirtmediğinde kullanılan varsayılan değer.

Toplam 9 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `engine` | — | php | Ayrıştırıcı: `php` çekirdeğe gömülü uygulamayı kullanır (varsayılan), `c` yerleşik daemon'ı veya `binary` tarafından gösterilen NomenCode çalıştırılabilirini kullanır, `auto` ise ikisinden biri varsa C kullanır. |
| `socket` | — | '' | `nomencode daemon --socket` için Unix soket yolu, örneğin `/run/nomencode/render.sock`. Ayarlanmışsa önce yerleşik süreç kullanılır; tek bir işleme yalnızca bir yerel gidiş-dönüş maliyeti oluşturur; bağlantı kurulamazsa otomatik olarak `binary` ve PHP'ye geri dönülür. |
| `endpoint` | — | '' | Daemon'ın `host:port` değeri, Windows veya başka bir makine için; `socket` önceliklidir. |
| `binary` | — | '' | C ayrıştırıcısının mutlak yolu; daemon yokken alt süreç başlatmak için kullanılır. Boş bırakmak C kullanmamak demektir. BaoTa sunucularında bu dizinin `open_basedir`'a eklenmesi gerekir. |
| `templates` | — | true | `{{Name\|arg}}` ifadesinin `nomencode.template` kancası aracılığıyla genişletilip genişletilmeyeceği. Çekirdek dosyaları kendisi okumaz; şablonları Pages sağlar. |
| `template_depth` | — | 16 | Şablonların en fazla kaç katman iç içe geçebileceği; aşılırsa özgün metin korunur ve günlüğe yazılır. |
| `html` | — | true | Ham HTML ve `::html` bloklarının izinli olup olmadığı. Kapatıldığında her iki yazım da kod olarak görüntülenir ve tüm içerik kaçışlanır. |
| `timeout` | — | 1 | Tek bir C işlemesinin (daemon veya alt süreç) en fazla kaç saniye bekleyebileceği; aşılırsa o işleme PHP'ye geri döner. |
| `redirect_status` | — | 301 | `@redirect` `code=` / `status=` / `permanent` / `temporary` belirtmediğinde kullanılan durum kodu; yalnızca 301 veya 302 olabilir. Pages varsayılan olarak 301 kullanır; komut satırı C sürümüyle uyumlu olmasını istiyorsanız 302 yazın. |
