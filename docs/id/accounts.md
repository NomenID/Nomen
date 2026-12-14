<h1>Akun dan masuk</h1>

Semua titik masuk dan struktur data yang dilalui sebuah akun dari pendaftaran hingga penghapusan. Semua yang perlu diketahui operator ada di sini.

## Alur pendaftaran

```
Isi formulir → simpan ke pending_registrations → kirim email aktivasi → klik tautan → buat baris users → masuk otomatis
```

- Formulir pertama melewati kebijakan email (`config/email-policy.php`); domain cadangan dan TLD cadangan langsung ditolak.
- Usia persetujuan ditentukan oleh `config/consent-age.php`; akun di bawah ambang batas memerlukan wali.
- Sebuah akun bertahan di `pending_registrations` paling lama sesuai waktu kedaluwarsa tabel `pending_registrations`; baris yang kedaluwarsa dibersihkan otomatis.
- **Tautan aktivasi berisi token sekali pakai**; akun hanya dibuat setelah verifikasi lolos.

Halaman aktivasi adalah `/activate`; pengiriman ulang adalah `POST /activate/send`.

## Metode masuk

Lima metode inti; halaman «Metode masuk» di admin dapat menyalakan/mematikan masing-masing satu per satu. Metode tersebut berada di `site_settings` sebagai `login.method_*`:

| Metode | Titik masuk | Ketergantungan |
| --- | --- | --- |
| Kata sandi | `POST /login` | tidak ada |
| Kode email | `POST /login/send-code` → `/login/code` | SMTP + email terverifikasi |
| Kunci sementara | `GET /fast-pass`, `POST /login/temp-key` | pengguna membuatnya sendiri di halaman pengaturannya lebih dulu |
| Biometrik | `/biometric/auth/options` → `verify` | browser mendukung WebAuthn dan pengguna telah mendaftarkan kredensial |
| Pihak ketiga | `/auth/<slug>/redirect` | penyedia dibuat di admin |

Plugin juga dapat mendaftarkan metode masuk baru (hook `login.methods`, misalnya masuk via kode dari endpoint api-code). Metode plugin muncul di «Opsi masuk lainnya» pada halaman masuk dan, seperti metode inti, dapat dijadikan default; plugin yang belum mengonfigurasi titik masuknya tidak akan terdaftar, sehingga tidak ada opsi mati yang tertinggal.

**Metode masuk default**: halaman «Metode masuk» di admin dapat menentukan satu (`login.default` dalam `site_settings`), dan halaman masuk merekomendasikannya lebih dulu. Saat nilainya tidak lagi valid (metode dimatikan, penyedia dihentikan, plugin dimatikan), otomatis jatuh ke «metode inti yang aktif → metode plugin».

**Sisakan setidaknya satu metode yang dapat digunakan**: jika semua dimatikan, menyimpan mengembalikan 422. Masuk pihak ketiga dihitung «dapat digunakan» hanya jika, setidaknya ada satu penyedia yang diaktifkan.

Metode yang dimatikan: tidak ditampilkan di halaman, ditolak langsung oleh titik akhir, tidak ada jalan pintas.

## Sesi

| Skenario | Masa berlaku |
| --- | --- |
| Pengunjung yang belum masuk | 2 jam (`session_lifetime`) |
| Masuk normal | 30 hari bergulir, diperpanjang setiap kunjungan (`login_ttl`) |
| Sejak masuk | paling lama 90 hari (`login_max_ttl`) |
| Mencentang «ini perangkat publik» | cookie sesi browser, hilang saat browser ditutup |

**Tidak ada opsi «Ingat saya»** (sejak 1.4.1). Secara bawaan sesi bertahan lama; hanya perangkat publik yang diturunkan — sehingga semua metode masuk berperilaku sama.

`last_login_at` hanya ditulis di titik masuk yang berhasil (`AuthController::touchLogin()`); «Belum pernah masuk» di admin berarti memang belum pernah ditulis.

## Halaman pengaturan

`/settings` mengarahkan ke `/settings/profile`. Total empat subhalaman, dapat diakses setelah masuk:

| Subhalaman | Isinya |
| --- | --- |
| `/settings/profile` | profil, avatar, informasi akun, keluarga |
| `/settings/security` | email, kata sandi, reset kode verifikasi, verifikasi dua langkah, TOTP, kode pemulihan, biometrik |
| `/settings/access` | ikatan masuk pihak ketiga, perangkat aktif, kunci sementara, semua perangkat |
| `/settings/prefs` | bahasa, tampilan, notifikasi |

`/settings#sec-xxx` lama dipetakan ke jangkar subhalaman yang bersangkutan; ikatan OAuth kembali ke `/settings/access#sec-identities`.

Titik akhirnya masih sama, dikelompokkan berdasarkan fungsi:

| Fungsi | Alamat |
| --- | --- |
| Profil (nama tampilan, bio) | `POST /settings/profile` |
| Avatar | `POST /settings/avatar` |
| Kata sandi | `POST /settings/password` (kode verifikasi dapat dikirim sebagai pengganti kata sandi lama) |
| Manajemen email | `/settings/emails/{add,primary,remove,resend,verify}` |
| Perangkat | `POST /settings/devices/revoke`, `revoke-all` |
| Biometrik | `/settings/biometrics`, `/delete` |
| Kunci sementara | `/settings/temp-keys`, `/generate`, `/delete` |
| Verifikasi dua langkah | `/settings/two-factor/policy`, `/2fa/*` |
| Sakelar notifikasi | `POST /settings/notifications` |
| Bahasa | `POST /settings/locale` |
| Skin | `POST /settings/skin` |
| Ikatan pihak ketiga | `POST /settings/identities/unlink` |

## Banyak email

Satu akun dapat menampung beberapa email, salah satunya utama:

- Email utama menentukan alamat bawaan untuk masuk dan notifikasi.
- `users.email` adalah **kolom lama**; data aslinya ada di `user_emails`.
- Mengganti email utama perlu memverifikasi alamat baru; peralihan hanya terjadi setelah verifikasi.
- Mengganti email terjadi dalam dua langkah: `pending_email` menyimpan sementara alamat baru, lalu ditulis ke `user_emails` setelah verifikasi.

**Menilai «apakah ada email terverifikasi» harus melihat dua-duanya**: `users.email_verified` hanya mencakup email utama — akun anak mungkin tidak punya sama sekali.

## Perangkat

Perangkat yang pernah masuk dicatat di `user_devices`: `device_id`, nama, IP, UA, waktu pertama/kali terakhir terlihat, dan apakah dipercaya.

- Pengguna dapat mencabut satu perangkat atau semuanya dari halaman pengaturan.
- `trusted_at` yang tidak kosong berarti perangkat pernah dipercaya — saat kebijakan verifikasi dua langkah adalah `new_device`, perangkat tepercaya tidak diminta faktor kedua.

## Menghapus akun

`POST /activate/delete-account`: menghapus akun dan membersihkan sesi. **Data terkait ditangani per tabel**:

- Email, perangkat, verifikasi dua langkah, kode pemulihan, kunci sementara: dihapus bersama.
- Log aktivitas, notifikasi: dipertahankan (untuk kebutuhan audit), tetapi tidak lagi dikaitkan ke orang tertentu.
- Ikatan pihak ketiga: dihapus.
- Tabel milik plugin sendiri: ditangani oleh plugin (inti tidak tahu).

Situs yang ingin «benar-benar bersih» juga perlu membersihkan referensi `user_id` di tabel plugin setelah menghapus.

## Pemecahan masalah

| Gejala | Penyebab |
| --- | --- |
| Langsung terlempar ke `/activate` setelah masuk | tidak ada email terverifikasi sama sekali |
| Kata sandi benar tapi masuk gagal | pepper berubah (basis data dan `installed.php` bukan satu set) |
| Kode verifikasi tidak diterima | SMTP belum dikonfigurasi, atau email diblokir kebijakan |
| Browser yang sama muncul beberapa kali di daftar perangkat | `device_id` ada di cookie; menghapus cookie menjadikannya perangkat baru |
| Admin menampilkan «Belum pernah masuk» | akun itu belum pernah melalui `touchLogin()` (jalur yang langsung masuk setelah pendaftaran dan yang mengikuti tautan aktivasi tetap menuliskannya) |

## Daftar periksa

- [ ] Setidaknya satu metode masuk aktif
- [ ] SMTP berfungsi (kode email dan aktivasi sama-sama bergantung padanya)
- [ ] Akun tanpa email terverifikasi dihentikan di halaman aktivasi (tidak langsung bisa dipakai)
- [ ] Sesi perangkat publik tidak menetap lama
- [ ] Alur penghapusan membersihkan verifikasi dua langkah dan kode pemulihan
