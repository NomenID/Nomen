# Şablonlar: Hesap kurtarma sayfaları

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: kod içindeki `Response::view()` çağrı noktaları ve `docs-internal/docmeta/templates.json`

### recovery

Kurtarma taleplerinin giriş noktası. Hesap bilgilerini, iletişim bilgilerini ve destekleyici belgeleri doldurun; gönderildiğinde bir bilet oluşturulur.

- Dosya: `templates/recovery.php`
- Değişkenler: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

Aile gruplarıyla ilgili kurtarma sayfası. Veli yolundan gidilirken kullanılır ve normal talepten ayrıdır.

- Dosya: `templates/recovery-family.php`
- Değişkenler: `username`, `maskedGuardian`, `error`

### recovery-secure

Kurtarma kimlik bilgilerinin ayarlandığı ve gösterildiği sayfa. Kurtarma kodları ve yeni iki adımlı doğrulama bağları burada tamamlanır; `TotpSection` öğesinin QR kodu totp-qr eklentisi tarafından yerel olarak çizilir.

- Dosya: `templates/recovery-secure.php`
- Değişkenler: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

Talebin başarıyla gönderilmesinden sonraki bilgi sayfası. Bir biletin var olup olmadığını açığa vurmaz; böylece hesap keşfetmek için kullanılamaz.

- Dosya: `templates/recovery-sent.php`
- Değişkenler: `title`, `contact`

