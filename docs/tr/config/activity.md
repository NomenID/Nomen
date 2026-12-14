# config/activity.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `config/activity.php`

Son etkinlik takibi ve çevrimiçi listesi: yazma hız sınırlaması, yönetici panelindeki «Çevrimiçi Kullanıcılar» kartının anahtarı ve çevrimiçi belirleme penceresi (saniye). `user_activity` tablosu yalnızca son etkinlik zamanını ve IP'yi saklar; kullanıcı profillerindeki zaman damgasını değiştirmez.

Toplam 3 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Giriş yapmış kullanıcılar için son-etkinlik yazımları arasındaki saniye. 0 = her istek; varsayılan 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Yönetici panosunda «Çevrimiçi Kullanıcılar» kartını gösterir. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Bir kalp atışının çevrimiçi sayıldığı saniye; varsayılan 900 = 15 dakika. |
