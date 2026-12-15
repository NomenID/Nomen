# Hook'lar: E-posta ve bildirimler

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `docs-internal/docmeta/hooks.json` ve kod içindeki `Hooks::filter` / `Hooks::emit` çağrı noktaları

## Bu gruptaki hook'lar

| Hook | Tür | Bağımsız değişkenler | Ne zaman |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` `email.sending` sonrasında, bastırma işareti denetimi ve teslimattan önce; `to` geçerli alıcı adresidir; boş olmayan bir dize döndürmek teslimatı yönlendirir (ör. test ortamında hepsini tek bir posta kutusuna) |
| `email.sending` | filter | payload (to / subject / body), embedded | gerçek SMTP tesliminden önce; döndürülen dizi onun yerini alır |
| `email.sent` | run | to, subject, ok, error | SMTP teslimi bittikten sonra (başarıda ve hatada tetiklenir); SMTP yapılandırılmamış / vendor eksik de `ok=false` sayılır |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` metni çevirmeden ve HTML'i oluşturmadan önce; `opts` title / subtitle / preheader / badge / blocks / button / footnote / prefs_url içerir, `locale` alıcı dilidir. Bir dizi döndürmek şablon verisini değiştirir |
| `notification.created` | run | userId, category, title, body, notificationId | site içi bildirim saklandıktan sonra, e-posta gönderilmeden önce |
| `notification.recipient` | filter | to, userId, context | Sistem bildirimi e-posta göndermek üzereyken ve alıcı adresi çözümlendikten sonra (reşit olmayan hesapların veli e-postasına yönlendirilmesi dâhil); `context` category / title / email içerir. Boş olmayan bir dize döndürmek alıcı adresini değiştirir |

## Çağrı noktaları

### email.recipients

- Tür: filter
- Bağımsız değişkenler: to, subject
- Ne zaman: `Email::sendDetailed()` `email.sending` sonrasında, bastırma işareti denetimi ve teslimattan önce; `to` geçerli alıcı adresidir; boş olmayan bir dize döndürmek teslimatı yönlendirir (ör. test ortamında hepsini tek bir posta kutusuna)
- Çağrı noktaları:
  - `src/Email.php` (filter)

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

### email.template.data

- Tür: filter
- Bağımsız değişkenler: opts, locale
- Ne zaman: `EmailTemplate::render()` metni çevirmeden ve HTML'i oluşturmadan önce; `opts` title / subtitle / preheader / badge / blocks / button / footnote / prefs_url içerir, `locale` alıcı dilidir. Bir dizi döndürmek şablon verisini değiştirir
- Çağrı noktaları:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Tür: run
- Bağımsız değişkenler: userId, category, title, body, notificationId
- Ne zaman: site içi bildirim saklandıktan sonra, e-posta gönderilmeden önce
- Çağrı noktaları:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Tür: filter
- Bağımsız değişkenler: to, userId, context
- Ne zaman: Sistem bildirimi e-posta göndermek üzereyken ve alıcı adresi çözümlendikten sonra (reşit olmayan hesapların veli e-postasına yönlendirilmesi dâhil); `context` category / title / email içerir. Boş olmayan bir dize döndürmek alıcı adresini değiştirir
- Çağrı noktaları:
  - `src/NotificationHelper.php` (filter)
