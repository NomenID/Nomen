# config/passwords.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; selepas mengubah kod, jana semula sahaja — perubahan manual akan ditimpa.
>
> Sumber: `config/passwords.php`

Pencincangan kata laluan. Secara lalai Argon2id dipilih secara automatik mengikut keupayaan hos; apabila PHP tiada Argon2 atau `memory_limit` tidak mencukupi, bcrypt digunakan secara automatik. Perubahan hanya mempengaruhi cincangan baharu yang ditulis selepas itu; cincangan sedia ada ditulis semula secara automatik pada log masuk pengguna seterusnya mengikut `upgrade`.

Jumlah 3 item.

## Item konfigurasi

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | tatasusunan kosong | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
