<h1>Dasar keselamatan</h1>

Halaman ini menerangkan "tetapan kilang mana yang berkaitan dengan keselamatan dan tidak boleh diusik". Perkara peringkat penggunaan (nginx, kebenaran, sandaran) ada dalam [Proksi songsang](integrate/reverse-proxy.nomen) dan [Sandaran dan pemulihan](integrate/backup-restore.nomen).

## Hash kata laluan

Algoritma dan parameternya ada dalam `config/passwords.php`, lalai `auto`: jika hos ada Argon2id dan `memory_limit` memuatkannya (PHP perlukan 64 MiB secara lalai), Argon2id digunakan; jika tidak, ia jatuh kepada bcrypt secara automatik.

- Hos beremoeri rendah tidak perlu terus bertukar kepada bcrypt: menurunkan Argon2id kepada parameter minimum OWASP, `'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1`, lebih murah. Perhatian: ini hanya mempengaruhi hash baharu; hash Argon2id sedia ada masih memperuntukkan memori mengikut `memory_cost` sendiri semasa disahkan.
- PHP yang dibina sepenuhnya tanpa Argon2 jatuh kepada bcrypt, dengan baris `[SECURITY] 密码哈希配置已降级` dalam log; kesihatan tapak menandakannya sebagai `recommended`.
- Pada laluan bcrypt, pepper digunakan melalui pra-hash HMAC-SHA-384, mengelakkan pemenggalan 72 bait bcrypt.
- Menukar algoritma / parameter**tidak mengunci pengguna lama**: pengesahan mengikut algoritma hash yang disimpan dalam pangkalan data.
- Hash lama ditulis semula secara automatik apabila log masuk berjaya (`upgrade => 'on_login'`); hash lama tanpa pepper mengikuti laluan yang sama. Menetapkannya kepada `off` hanya menunggu pengguna menukar kata laluan sendiri.
- **Jangan panggil `password_hash` terus dalam pengawal**; gunakan `Nomen\Src\Password` secara seragam, jika tidak ada hash yang terlepas apabila algoritma berubah.

## Pepper

Pepper ditambah selepas teks biasa (Argon2id) atau digunakan sebagai kunci HMAC (bcrypt); ia tidak pernah disimpan dalam pangkalan data.

- Ia berada dalam `APP_PEPPER` pada `.env` (atau `pepper` pada `installed.php`).
- **Jangan sekali-kali mengubahnya selepas ada pengguna**: mengubahnya membuat semua semakan kata laluan gagal dan tidak boleh diundur.
- Apabila tidak ditetapkan, semasa permulaan log menulis `[SECURITY] APP_PEPPER 未配置`.

## CSRF

Setiap borang POST membawa token, dikeluarkan oleh `Csrf::field()` dan disemak oleh `Csrf::verify()`.

- Pengendali POST plugin sendiri mesti memanggil `Csrf::verify()` sendiri; lapisan laluan tidak melakukannya.
- Modul tulis API tapak juga mesti mengesahkan (teras hanya menguatkuasakan kebenaran baca).
- Apabila borang admin menggunakan `data-admin-ajax`, lapisan luar mengambil alih token, tetapi**borang masih perlu `Csrf::field()`**.

## Perlindungan log masuk

| Tetapan | Lalai | Tujuan |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Captcha diperlukan sebaik percubaan log masuk satu IP seminit melebihi nilai ini |
| `login_ip_hard_limit` | 20 | Had keras per IP seminit; melebihi itu, permintaan ditolak terus |
| `login_failed_method_ttl` | 900 | Berapa lama peringatan "kaedah itu baru sahaja gagal" disimpan |
| `two_factor_pending_ttl` | 600 | Tempoh sah sesi pengesahan dua langkah yang menunggu |

Had kadar adalah per**IP**. Dengan CDN di hadapan, IP sebenar mesti diteruskan, jika tidak satu pejabat berkongsi satu baldi had kadar.

## Had kadar API

| Titik akhir | Had |
| --- | --- |
| `POST /oauth/token` | 30 seminit per IP |
| `GET /api/userinfo` | 60 seminit per IP |
| `GET /api/token-info` | 30 seminit per IP |
| `GET /api/version` | 60 seminit per IP |
| `GET /auth/<slug>/redirect` | 120 seminit per IP |

Melebihi had mengembalikan 429 dengan `Retry-After`.

## Sesi

| Item | Nilai |
| --- | --- |
| Pelawat yang belum log masuk | `session_lifetime` (2 jam) |
| Tempoh sah gelongsor selepas log masuk | `login_ttl` (30 hari, diperbaharui setiap lawatan) |
| Had keras selepas log masuk | `login_max_ttl` (90 hari, dikira dari saat log masuk) |
| Peranti awam | Kuki sesi penyemak imbas, tidak sah apabila penyemak imbas ditutup |

`gc_maxlifetime` PHP dinaikkan kepada 90 hari (PHP hanya boleh menetapkannya secara global), jadi data sisi pelayan untuk sesi tanpa nama juga disimpan 90 hari.

## Token

- Token access / refresh**hanya disimpan sebagai hash**; teks biasa hanya dikembalikan pada satu-satunya saat penerbitan.
- Kod kebenaran 10 minit, access 1 jam, refresh 180 hari.
- Satu refresh serta-merta membatalkan token lama (putaran).
- `sub` dijana per aplikasi; akaun tidak boleh disilangkan antara aplikasi.

## Header respons

Ditetapkan secara global dalam `public/index.php`:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS ditambah secara seragam oleh nginx dan tidak diulang dalam kod. **Jangan ketatkan CSP sehingga mengharamkan skrip sebaris** — susun atur ada skrip sebaris yang menghalang kelipan, dan menghalangnya menyebabkan skrin putih.

## Muat naik

- Avatar: 135×135, had 2MB, jatuh dalam `public/assets/avatars/`.
- Dokumen sokongan jatuh dalam `public/assets/recovery/`, 1MB setiap satu, maksimum 5.
- Aset statik plugin hanya melayan jenis dalam senarai putih (css/js/imej/font/json) dan laluan tidak boleh keluar daripada `assets/`.
- **Direktori muat naik tidak boleh melaksanakan PHP**: `.php` di bawah `public/assets/*` hendaklah ditolak pelaksanaannya oleh nginx.

## Suis nyahpepijat

`APP_DEBUG` dalam `.env`: apabila dihidupkan, halaman 500 termasuk jenis pengecualian, baris fail dan jejak tindanan.

**Pastikan ia dimatikan di pengeluaran. Sentiasa.** Semak sebelum penyerahan:

```bash
grep -i '^APP_DEBUG' .env
```

## Plugin dan skin

Plugin berjalan dengan PHP keistimewaan penuh, dan templat skin di-`require` terus. **Memasang ekstensi pihak ketiga bermakna menyerahkan keistimewaan peringkat kod tapak kepadanya**, hanya pasang yang anda percayai. Invarian teras (kata laluan, pengesahan dua langkah, semakan pemulihan)**tidak didedahkan sebagai hook yang boleh mengubah hasil**.

## Dasar kata laluan

Tiada peraturan kerumitan yang dikuatkuasakan (panjang, kelas aksara) — peraturan sedemikian memberi sedikit manfaat sebenar dan melahirkan `Password1!`. Yang benar-benar penting:

- Argon2id (bcrypt apabila hos tidak menyokongnya) + pepper;
- Had kadar log masuk + captcha;
- Pengesahan dua langkah pilihan;
- Aliran pemulihan akaun memerlukan semakan manual.

Untuk menambah peraturan sendiri, tambah pengesahan dalam `handleRegister`; hashing melalui `Nomen\Src\Password` secara seragam, jangan panggil `password_hash` terus dalam pengawal.

## Senarai semakan kendiri

- [ ] `APP_PEPPER` rawak, telah disandarkan dan tidak pernah diubah
- [ ] `APP_DEBUG` dimatikan di pengeluaran
- [ ] CDN meneruskan IP sebenar (supaya had kadar bermakna)
- [ ] Direktori muat naik tidak melaksanakan PHP
- [ ] Hanya plugin / skin yang dipercayai dipasang
- [ ] Pengesahan dua langkah diaktifkan mengikut keperluan dan SMTP berfungsi
- [ ] Fail sandaran tiada dalam web root
