<h1>Open Platform: Portal Pengembang</h1>

Pintu masuk layanan mandiri untuk aplikasi pihak ketiga: daftar sebagai pengembang, buat aplikasi OAuth, lihat aplikasi Anda, ubah URL callback dan scope. Tanpa mengaktifkan plugin ini pun, admin tetap bisa membuat aplikasi di halaman «Aplikasi» pada panel admin — inti `OAuthClients` tidak bergantung pada plugin.

## Pemasangan

Sudah termasuk dalam paket dan aktif secara bawaan. Jika tidak menginginkannya, hapus dari `enabled` — `/open` langsung hilang, dan aplikasi yang ada tetap bisa melakukan otorisasi seperti biasa.

## Konfigurasi

`config/plugins/open-platform.json`:

```json
{
    "base_path": "/open"
}
```

Bisa diubah dari halaman «Titik akses» di panel admin.

## Alamat apa saja yang dibuka

| Alamat | Untuk siapa | Fungsinya |
| --- | --- | --- |
| `GET /open` | Publik | Halaman depan portal, memperkenalkan apa saja yang bisa dilakukan |
| `GET /open/dashboard` | Sudah masuk | Daftar aplikasi saya |
| `GET /open/settings` | Sudah masuk | Profil pengembang |
| `POST /open/register` | Sudah masuk | Mendaftar sebagai pengembang |
| `POST /open/profile` | Sudah masuk | Mengubah profil pengembang |
| `GET/POST /open/apps/create` | Sudah masuk | Membuat aplikasi baru |
| `GET /open/apps/{clientId}` | Sudah masuk | Detail aplikasi |
| `POST /open/apps/{clientId}/update` | Sudah masuk | Mengubah URL callback, scope, dan nama |
| `POST /open/apps/{clientId}/reset-secret` | Sudah masuk | Mengatur ulang secret (yang lama langsung tidak berlaku) |
| `POST /open/apps/{clientId}/delete` | Sudah masuk | Menghapus aplikasi |

Di panel admin juga ada halaman «Pengembang» (`/admin/developers`), tempat admin bisa melihat semua pengembang dan mengaktifkan atau menonaktifkan akun mana pun.

## Data

| Tabel | Menyimpan apa |
| --- | --- |
| `developers` | Profil pengembang: akun pemilik, nama, ikon, hash token API, status |
| `oauth_clients` | Aplikasi itu sendiri (tabel inti); `developer_id` menunjuk ke pengembang |

Pengembang hanya bisa melihat aplikasi yang `developer_id`-nya milik mereka. **Pemeriksaan kepemilikan ini ada di dalam plugin**, inti tidak ikut campur.

## Pembagian kerja dengan inti

| Urusan | Siapa yang mengerjakan |
| --- | --- |
| Membuat / mengubah / menghapus aplikasi | Plugin (bisa juga dari panel admin) |
| Halaman otorisasi, menerbitkan kode, menukar dengan token | Inti `OAuthController` |
| Catatan otorisasi pengguna | Inti `user_authorizations` |
| Kolom «Pengembang» pada daftar aplikasi | Plugin menambahkannya lewat hook `admin.apps.list` |

Jadi setelah plugin dinonaktifkan, aplikasi tetap ada dan tetap bisa diotorisasi; hanya pengembang yang tidak lagi melihat antarmuka pengelolaannya.

## Jebakan

- **secret hanya ditampilkan sekali**. Setelah diatur ulang, secret lama langsung tidak berlaku dan pihak yang terhubung akan putus — ingatkan pengguna sebelum mengatur ulang.
- **URL callback harus cocok byte demi byte**. Setelah diubah di portal, beri tahu pihak yang terhubung untuk ikut mengubahnya; jika tidak, `invalid_grant`.
- **Pengembang ≠ admin**. Pengembang bisa membuat aplikasi, tetapi tidak bisa masuk ke panel admin; admin bisa mengubah konfigurasi aplikasi mana pun.
- **Menghapus aplikasi tidak mencabut token yang sudah diterbitkan**. Setelah aplikasi dihapus, access\_token yang sudah diperoleh pengguna tetap berlaku sampai kedaluwarsa.

## Daftar periksa

- [ ] `base_path` tidak bentrok dengan rute lain
- [ ] Halaman depan portal bisa dibuka
- [ ] Dengan akun biasa, jalani «Mendaftar sebagai pengembang → Membuat aplikasi → Mendapatkan secret»
- [ ] Halaman otorisasi aplikasi baru mengonfirmasi dengan normal
