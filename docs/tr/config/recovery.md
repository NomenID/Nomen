# config/recovery.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `config/recovery.php`

Toplam 3 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan | Açıklama |
|---|---|---|---|
| `require_reset` | — | true | Kurtarma sonrasında bir parola değişikliği ya da yeni eklenmiş ve doğrulanmış bir e-posta gerektirir. false devre dışı bırakır. |
| `extra_methods` | — | off | Ek oturum açma yöntemleri gereksinimi; yukarıya bakın. |
| `min_methods` | — | 3 | require altındaki asgari oturum açma yöntemi sayısı (parola / e-posta / kurtarma kodları / kimlik doğrulayıcı). |
