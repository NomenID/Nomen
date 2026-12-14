# config/passwords.php

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretmeniz yeterli — elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `config/passwords.php`

Parola karmalama. Varsayılan olarak Argon2id, ana makinenin kapasitesine göre otomatik seçilir; PHP'de Argon2 yoksa veya `memory_limit` yetmiyorsa otomatik olarak bcrypt kullanılır. Değişiklik yalnızca ondan sonra yazılan yeni karmaları etkiler; mevcut karmalar, kullanıcının bir sonraki girişinde `upgrade` uyarınca otomatik yeniden yazılır.

Toplam 3 öğe.

## Yapılandırma öğeleri

| Anahtar | Ortam değişkeni | Varsayılan değer | Açıklama |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | boş dizi | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
