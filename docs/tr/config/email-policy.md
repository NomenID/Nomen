# config/email-policy.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretmeniz yeterli — elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `config/email-policy.php`

E-posta alan adı kara listesi. Kayıt ve e-posta değişikliği burada engellenir; engellenen tüm istekler aynı metni alır, alan adına göre neden ayrımı yapılmaz — ayrım yapmak, karşı tarafa yalnızca bir alan adı kaldığını söylemek olur.

Toplam 11 öğe.

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## Diğer

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `blocked_domains` | — | boş dizi | Add extra blocked domains here; the message stays the same. |
