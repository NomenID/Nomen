# Hook'lar: E-posta ve bildirimler

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `docs-internal/docmeta/hooks.json` ve kod içindeki `Hooks::filter` / `Hooks::emit` çağrı noktaları

## Bu gruptaki hook'lar

| Hook | Tür | Bağımsız değişkenler | Ne zaman |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | gerçek SMTP tesliminden önce; döndürülen dizi onun yerini alır |
| `email.sent` | run | to, subject, ok, error | SMTP teslimi bittikten sonra (başarıda ve hatada tetiklenir); SMTP yapılandırılmamış / vendor eksik de `ok=false` sayılır |
| `notification.created` | run | userId, category, title, body, notificationId | site içi bildirim saklandıktan sonra, e-posta gönderilmeden önce |

## Çağrı noktaları

### email.sending

- Tür: filter
- Bağımsız değişkenler: payload (to / subject / body), embedded
- Ne zaman: gerçek SMTP tesliminden önce; döndürülen dizi onun yerini alır
- Çağrı noktaları:
  - `src/Email.php` (filter)

### email.sent

- Tür: run
- Bağımsız değişkenler: to, subject, ok, error
- Ne zaman: SMTP teslimi bittikten sonra (başarıda ve hatada tetiklenir); SMTP yapılandırılmamış / vendor eksik de `ok=false` sayılır
- Çağrı noktaları:
  - `src/Email.php` (run)

### notification.created

- Tür: run
- Bağımsız değişkenler: userId, category, title, body, notificationId
- Ne zaman: site içi bildirim saklandıktan sonra, e-posta gönderilmeden önce
- Çağrı noktaları:
  - `src/NotificationHelper.php` (run)

