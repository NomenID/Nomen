<h1>Quick Central Login: pihak pertama tanpa konfirmasi</h1>

Permintaan otorisasi dari aplikasi pihak pertama (`developer_id = 1`) langsung mengeluarkan kode tanpa menampilkan halaman konfirmasi; URL callback membawa penanda `spicallogin`, yang menjadi dasar bagi pihak pengintegrasi untuk menampilkan «Login cepat berhasil».

**Tidak didistribusikan bersama paket rilis**; klon sendiri jika diperlukan. Plugin ini pada dasarnya adalah implementasi dari «login terpusat CaelLabID»; memasangnya di situs lain tidak ada gunanya.

## Pemasangan

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Membutuhkan inti **≥ 1.10.2** (`oauth.authorize.quick` tersedia sejak 1.3.2; `oauth.authorize.quick.settings` yang dipakai plugin sejak 1.1.0 tersedia sejak 1.10.2).

## Yang dilakukannya

1. Memasang hook pada `oauth.authorize.quick`: menentukan apakah permintaan ini berasal dari aplikasi pihak pertama dan pengguna belum mematikan login cepat.
1. Jika ya, mengembalikan string penanda dan inti melewati daftar izin satu per satu:
  - Aplikasi **sudah diotorisasi**: langsung mengeluarkan kode, callback membawa `spicallogin=<标记>`;
  - **Belum diotorisasi**: menampilkan halaman perantara (animasi centang + kirim otomatis), pengguna langsung kembali setelah melihatnya, dan callback **tidak membawa** `spicallogin`.
1. Memasang hook pada `oauth.authorize.quick.settings`: memberi tahu halaman perantara bahwa pintu masuk untuk «mematikan login cepat» adalah `/special/quick-login`.
1. Memberi pengguna halaman sakelar di `/special/quick-login`.

Preferensi pengguna disimpan di tabel milik plugin itu sendiri `quick_login_prefs`; **tidak ada catatan = aktif** (aktif secara bawaan).

## Yang dilihat pengguna

- Aktif dan aplikasi sudah diotorisasi: menekan login dari aplikasi pihak pertama langsung mengembalikan Anda, halaman tidak berkedip.
- Aktif, penggunaan pertama: Anda melihat halaman perantara centang dulu, lalu otomatis kembali ke aplikasi setelah 1,2 detik.
- Mati: halaman konfirmasi tampil seperti biasa.
- Pengguna dapat mengubahnya di `/special/quick-login`; halaman perantara juga punya pintu masuk.

## Yang harus dilakukan pihak pengintegrasi

Jika callback membawa `spicallogin`, tampilkan pesan «Login cepat berhasil» — karena di jalur ini **halaman otorisasi mungkin tidak pernah dirender sama sekali**; pengguna kembali tanpa menyadarinya, dan tanpa pesan tersebut dia akan mengira tidak berfungsi.

```php
$quick = isset($_GET['spicallogin']);
```

**Hanya periksa apakah parameter ada; jangan pernah membandingkan nilainya**: nilainya adalah penanda produk (`caellab-launch-plan-sister-project-quick-login`) yang dapat berubah dan berbeda antar-instans.

## Jebakan

- **`developer_id = 1` adalah pemeriksaan pihak pertama yang di-hardcode**. Jika aplikasi milik situs sendiri bukan id 1, perbaiki dulu `developer_id`-nya di panel admin; jika tidak, aplikasi akan selalu melewati alur konfirmasi.
- **Inti menghapus login cepat bawaan** (sejak 1.3.2). Versi inti lama punya kemampuan ini secara bawaan; jangan aktifkan bersamaan dengan plugin.
- **Menuju halaman konfirmasi adalah bawaan yang aman**. Jangan memasang plugin ini di semua situs hanya agar alurnya «lebih mulus» — prasyaratnya adalah «aplikasi ini milik situs ini sendiri».
- **Setelah pengguna mematikannya**, `quick_login_prefs` akan berisi satu baris `0`; menghapus baris itu sama dengan mengaktifkannya kembali.

## Daftar periksa

- [ ] Inti ≥ 1.3.2
- [ ] `developer_id` aplikasi pihak pertama adalah 1
- [ ] `/special/quick-login` dapat dibuka dan sakelar tersimpan
- [ ] Login dari aplikasi pihak pertama: tanpa halaman konfirmasi, callback membawa `spicallogin`
- [ ] Setelah dimatikan, halaman konfirmasi muncul lagi
