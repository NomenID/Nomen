# config/email.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `config/email.php`

SMTP gönderim yapılandırması. Bloğun tamamı boş bırakılırsa hiçbir e-posta gönderilmez: kayıt aktivasyonu, parola kurtarma ve bildirim e-postaları sessizce atlanır ve işlevlerin kendisi etkilenmez.

Toplam 7 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
