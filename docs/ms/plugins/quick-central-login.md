<h1>Quick Central Login: pihak pertama tanpa pengesahan</h1>

Permintaan kebenaran daripada aplikasi pihak pertama (`developer_id = 1`) mengeluarkan kod secara langsung tanpa memaparkan halaman pengesahan; URL panggil balik membawa penanda `spicallogin`, yang menjadi asas bagi pihak penyepadu untuk memaparkan «Log masuk pantas berjaya».

**Tidak diedarkan bersama pakej keluaran**; klon sendiri jika perlu. Plugin ini pada dasarnya ialah pelaksanaan «log masuk pusat CaelLabID»; memasangnya di tapak lain tidak bermakna.

## Pemasangan

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Memerlukan teras **≥ 1.10.2** (`oauth.authorize.quick` tersedia sejak 1.3.2; `oauth.authorize.quick.settings` yang digunakan sejak plugin 1.1.0 tersedia sejak 1.10.2).

## Apa yang dilakukannya

1. Mencangkuk `oauth.authorize.quick`: menentukan sama ada permintaan ini daripada aplikasi pihak pertama dan pengguna belum mematikan log masuk pantas.
1. Jika ya, memulangkan rentetan penanda dan teras melangkau senarai kebenaran satu demi satu:
  - Aplikasi **sudah diberi kebenaran**: terus mengeluarkan kod, panggil balik membawa `spicallogin=<标记>`;
  - **Belum diberi kebenaran**: memaparkan halaman perantara (animasi tanda semak + hantar automatik), pengguna terus kembali selepas melihatnya, dan panggil balik **tidak membawa** `spicallogin`.
1. Mencangkuk `oauth.authorize.quick.settings`: memberitahu halaman perantara bahawa pintu masuk untuk «mematikan log masuk pantas» ialah `/special/quick-login`.
1. Memberi pengguna halaman suis di `/special/quick-login`.

Keutamaan pengguna disimpan dalam jadual milik plugin itu sendiri `quick_login_prefs`; **tiada rekod = aktif** (aktif secara lalai).

## Apa yang dilihat pengguna

- Aktif dan aplikasi sudah diberi kebenaran: menekan log masuk daripada aplikasi pihak pertama terus membawa anda kembali, halaman tidak berkelip.
- Aktif, penggunaan pertama: anda melihat halaman perantara tanda semak dahulu, lalu automatik kembali ke aplikasi selepas 1.2 saat.
- Mati: halaman pengesahan dipaparkan seperti biasa.
- Pengguna boleh mengubahnya di `/special/quick-login`; halaman perantara juga ada pintu masuk.

## Yang perlu dilakukan pihak penyepadu

Jika panggil balik membawa `spicallogin`, paparkan mesej «Log masuk pantas berjaya» — kerana di laluan ini **halaman kebenaran mungkin tidak pernah dirender langsung**; pengguna kembali tanpa sedar, dan tanpa mesej itu dia akan menyangka ia tidak berkesan.

```php
$quick = isset($_GET['spicallogin']);
```

**Hanya semak sama ada parameter wujud; jangan sekali-kali membandingkan nilainya**: nilai itu ialah penanda produk (`caellab-launch-plan-sister-project-quick-login`) yang boleh berubah dan berbeza antara instans.

## Perangkap

- **`developer_id = 1` ialah pemeriksaan pihak pertama yang dikodkan keras**. Jika aplikasi tapak sendiri bukan id 1, betulkan dahulu `developer_id` dalam panel admin; jika tidak, ia akan sentiasa melalui aliran pengesahan.
- **Teras telah mengeluarkan log masuk pantas terbina dalam** (sejak 1.3.2). Versi teras lama ada kebolehan ini secara terbina; jangan aktifkan bersama-sama dengan plugin.
- **Pergi ke halaman pengesahan ialah lalai yang selamat**. Jangan pasang plugin ini di semua tapak hanya untuk menjadikan aliran «lebih lancar» — prasyaratnya ialah «aplikasi ini milik tapak ini sendiri».
- **Selepas pengguna mematikannya**, `quick_login_prefs` akan mengandungi satu baris `0`; memadam baris itu sama dengan mengaktifkannya semula.

## Senarai semak

- [ ] Teras ≥ 1.3.2
- [ ] `developer_id` aplikasi pihak pertama ialah 1
- [ ] `/special/quick-login` boleh dibuka dan suis disimpan
- [ ] Log masuk daripada aplikasi pihak pertama: tiada halaman pengesahan, panggil balik membawa `spicallogin`
- [ ] Selepas dimatikan, halaman pengesahan muncul semula
