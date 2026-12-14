# config/passwords.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; setelah mengubah kode, buat ulang saja — perubahan manual akan tertimpa.
>
> Sumber: `config/passwords.php`

Hashing kata sandi. Secara default Argon2id dipilih otomatis sesuai kemampuan host; saat PHP tidak punya Argon2 atau `memory_limit` tidak muat, bcrypt digunakan otomatis. Perubahan hanya memengaruhi hash baru yang ditulis setelahnya; hash yang ada ditulis ulang otomatis pada login berikutnya sesuai `upgrade`.

Total 3 item.

## Item konfigurasi

| Kunci | Variabel lingkungan | Nilai default | Keterangan |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | larik kosong | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
