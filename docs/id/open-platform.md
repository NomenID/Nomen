<h1>Platform terbuka</h1>

Pintu layanan mandiri untuk aplikasi pihak ketiga: pengembang mendaftar, membuat aplikasi OAuth, mengubah alamat callback dan scope. **Aplikasi bisa dibuat di panel admin bahkan tanpa memasangnya**;  `OAuthClients` inti tidak bergantung pada plugin.

## Di mana diaktifkan

`config/plugins/open-platform.json`:

```json
{"base_path": "/open"}
```

Bisa diubah dari halaman «Titik akses» di panel admin. Alamat bawaan `/open`.

## Yang bisa dilakukan pengembang

| Alamat | Fungsinya |
| --- | --- |
| `/open` | Beranda portal |
| `/open/dashboard` | Aplikasi saya |
| `/open/apps/create` | Membuat aplikasi |
| `/open/apps/{clientId}` | Detail, ubah konfigurasi, setel ulang secret, hapus |
| `/open/settings` | Profil pengembang |

Admin melihat semua aplikasi di halaman «Aplikasi» panel admin, dan bisa mengaktifkan/menonaktifkan akun pengembang di halaman «Pengembang».

## Setelah dinonaktifkan

Aplikasi tetap ada dan masih bisa memberikan otorisasi; hanya pengembang tidak melihat antarmuka pengelolaan lagi. Alur otorisasi dan token di inti sama sekali tidak terpengaruh.

## Penjelasan rinci

Tabel data, daftar rute, jebakan: lihat [Plugin resmi / Open Platform](plugins/open-platform.nomen). Bagaimana pihak yang terhubung memakai aplikasi ini untuk mendapatkan identitas: lihat [OpenID Connect](oidc.nomen).
