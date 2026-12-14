<h1>Open Platform: Portal Pembangun</h1>

Pintu masuk layan diri untuk aplikasi pihak ketiga: daftar sebagai pembangun, cipta aplikasi OAuth, lihat aplikasi anda, ubah URL panggil balik dan skop. Walaupun tanpa mengaktifkan pemalam ini, pentadbir masih boleh mencipta aplikasi di halaman «Aplikasi» dalam panel pentadbir — teras `OAuthClients` tidak bergantung pada pemalam.

## Pemasangan

Disertakan dalam pakej dan aktif secara lalai. Jika tidak mahu, keluarkannya daripada `enabled` — `/open` terus hilang, dan aplikasi sedia ada tetap boleh membuat kebenaran seperti biasa.

## Konfigurasi

`config/plugins/open-platform.json`:

```json
{
    "base_path": "/open"
}
```

Boleh diubah daripada halaman «Titik akses» dalam panel pentadbir.

## Alamat yang dibukanya

| Alamat | Untuk siapa | Fungsinya |
| --- | --- | --- |
| `GET /open` | Awam | Laman utama portal, memperkenalkan apa yang boleh dilakukan |
| `GET /open/dashboard` | Log masuk | Senarai aplikasi saya |
| `GET /open/settings` | Log masuk | Profil pembangun |
| `POST /open/register` | Log masuk | Mendaftar sebagai pembangun |
| `POST /open/profile` | Log masuk | Mengubah profil pembangun |
| `GET/POST /open/apps/create` | Log masuk | Mencipta aplikasi baharu |
| `GET /open/apps/{clientId}` | Log masuk | Butiran aplikasi |
| `POST /open/apps/{clientId}/update` | Log masuk | Mengubah URL panggil balik, skop dan nama |
| `POST /open/apps/{clientId}/reset-secret` | Log masuk | Menetapkan semula secret (yang lama terus tidak sah) |
| `POST /open/apps/{clientId}/delete` | Log masuk | Memadam aplikasi |

Dalam panel pentadbir juga ada halaman «Pembangun» (`/admin/developers`), tempat pentadbir boleh melihat semua pembangun serta mengaktifkan atau menyahaktifkan mana-mana akaun.

## Data

| Jadual | Menyimpan apa |
| --- | --- |
| `developers` | Profil pembangun: akaun pemilik, nama, ikon, hash token API, status |
| `oauth_clients` | Aplikasi itu sendiri (jadual teras); `developer_id` menunjuk kepada pembangun |

Pembangun hanya boleh melihat aplikasi yang `developer_id`-nya milik mereka. **Semakan pemilikan ini berlaku dalam pemalam**, teras tidak campur tangan.

## Pembahagian tugas dengan teras

| Urusan | Siapa yang buat |
| --- | --- |
| Mencipta / mengubah / memadam aplikasi | Pemalam (boleh juga dari panel pentadbir) |
| Halaman kebenaran, mengeluarkan kod, menukar dengan token | Teras `OAuthController` |
| Rekod kebenaran pengguna | Teras `user_authorizations` |
| Lajur «Pembangun» dalam senarai aplikasi | Pemalam menambahkannya melalui cangkuk `admin.apps.list` |

Jadi selepas menyahaktifkan pemalam, aplikasi tetap wujud dan boleh memberi kebenaran; cuma pembangun sendiri tidak lagi melihat antara muka pengurusan.

## Perangkap

- **secret hanya dipaparkan sekali**. Selepas ditetapkan semula, secret lama terus tidak sah dan pihak yang bersambung akan terputus — ingatkan pengguna sebelum menetapkan semula.
- **URL panggil balik mesti padan bait demi bait**. Selepas diubah di portal, maklumkan pihak yang bersambung supaya mengubahnya juga; jika tidak, `invalid_grant`.
- **Pembangun ≠ pentadbir**. Pembangun boleh mencipta aplikasi tetapi tidak boleh masuk ke panel pentadbir; pentadbir boleh mengubah konfigurasi mana-mana aplikasi.
- **Memadam aplikasi tidak menarik balik token yang telah dikeluarkan**. Walaupun aplikasi dipadam, access\_token yang telah diperoleh pengguna kekal berguna sehingga tamat tempoh.

## Senarai semak

- [ ] `base_path` tidak bertembung dengan laluan lain
- [ ] Laman utama portal boleh dibuka
- [ ] Dengan akaun biasa, jalani «Mendaftar sebagai pembangun → Mencipta aplikasi → Mendapatkan secret»
- [ ] Halaman kebenaran aplikasi baharu mengesahkan dengan normal
