<h1>Verifikasi dua langkah</h1>

Dua tingkat: kebijakan situs (admin) dan kebijakan pengguna (halaman pengaturan).**Keduanya berlaku, dan yang lebih ketat yang menang**.

## Kebijakan situs

Admin → "Pengaturan" → "Verifikasi dua langkah saat masuk", tersimpan di `security.login_2fa` dalam `site_settings`:

| Nilai | Perilaku |
| --- | --- |
| `off` (bawaan) | Tidak ada langkah faktor kedua |
| `new_device` | Faktor kedua hanya diminta saat perangkat saat ini bukan perangkat tepercaya |
| `every_login` | Diperlukan setiap kali masuk |

**Konfirmasikan sebelum mengaktifkannya**: situs memiliki SMTP yang dikonfigurasi, pengguna sudah menyiapkan TOTP, atau sudah menghubungkan akun pihak ketiga. Jika tidak, pengguna mungkin tidak punya faktor kedua yang dapat digunakan sama sekali — dalam kasus itu sistem meloloskan mereka (lihat "Degradasi" di bawah), yang membuatnya sia-sia.

## Kebijakan pengguna

Halaman pengaturan menawarkan pilihan "Hanya perangkat baru" atau "Verifikasi setiap kali masuk" (`POST /settings/two-factor/policy`).

Saat memilih "Verifikasi setiap kali masuk", akun harus memiliki setidaknya satu faktor kedua yang dapat digunakan; jika tidak, **backend menolak untuk menyimpannya** — agar Anda tidak terkunci di luar.

Saat kebijakan situs adalah `off`, kebijakan pengguna tidak berlaku.

## Faktor kedua

Melalui Admin → "Metode masuk" → "Metode verifikasi dua langkah", Anda dapat menonaktifkan kategori tertentu untuk seluruh situs; semuanya aktif secara bawaan. Suatu faktor hanya muncul jika akun benar-benar memilikinya. Kode pemulihan tidak terpengaruh oleh sakelar ini dan selalu menjadi cadangan terakhir.

Jenis yang sudah digunakan sebagai faktor pertama tidak akan muncul lagi (jika masuk dengan kata sandi, langkah kedua tidak akan meminta kata sandi; jika masuk dengan GitHub, GitHub tidak akan muncul lagi di langkah kedua).

| Faktor | Kondisi | Lokasi |
| --- | --- | --- |
| Kode email | SMTP tersedia + akun memiliki email terverifikasi | Tidak ada (kode sementara melalui sesi) |
| Aplikasi autentikator (TOTP) | Diaktifkan oleh pengguna di halaman pengaturan | `user_totp_secrets` |
| Kode pemulihan | Pernah dibuat dan masih ada yang belum terpakai | `user_recovery_codes` |
| Kata sandi | Hanya tersedia saat faktor pertama bukan kata sandi | `users.password_hash` |
| Akun pihak ketiga | Penyedia diaktifkan + akun terhubung + tidak dimatikan di admin | `user_identities` |

### Akun pihak ketiga sebagai faktor kedua

Setelah memilih opsi ini, pengguna dialihkan ke otorisasi penyedia; saat kembali, hanya identitas yang **sudah terhubung ke akun saat ini** yang diterima; akun tidak dibuat dan tidak ada yang terhubung otomatis. Kekuatan keamanan penyedia itu sendiri menentukan kekuatan langkah ini.

### Degradasi: meloloskan saat tidak ada faktor yang dapat digunakan

Ini adalah **desain yang disengaja**, bukan bug: jika situs mengaktifkan `every_login` tetapi pengguna tidak memiliki TOTP, tidak ada email, tidak ada kode pemulihan, dan tidak terhubung akun pihak ketiga, memblokir dengan paksa berarti mengunci orang tersebut di luar. Jadi dalam kasus ini langsung diloloskan.

Konsekuensinya: **menyalakan verifikasi dua langkah tingkat situs tidak berarti semua orang terlindungi**. Untuk perlindungan nyata, gunakan TOTP atau paksakan verifikasi email.

## Menyiapkan TOTP

Halaman pengaturan → "Verifikasi dua langkah" → "Aplikasi autentikator":

1. Server menghasilkan kunci rahasia dan tautan `otpauth://` (`/2fa/totp/setup`).
1. Halaman menampilkan kode QR (digambar di browser jika plugin `totp-qr` terpasang) dan kunci rahasia untuk entri manual.
1. Pengguna memasukkan kode 6 digit; setelah `/2fa/totp/verify` memverifikasinya dan menetapkan `verified = 1`, TOTP resmi diaktifkan.
1. Menonaktifkan (`/2fa/totp/disable`) juga memerlukan konfirmasi identitas.

Hanya satu catatan yang disimpan per akun. Kunci rahasia ada di `user_totp_secrets`; **menghapus baris itu sama dengan menonaktifkan verifikasi dua langkah**.

## Kode pemulihan

```bash
# 生成（需要密码确认）
curl -X POST https://你的站点/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- 8 kode sekaligus, masing-masing 12 digit, **hanya ditampilkan sekali**.
- Membuat kumpulan baru akan menghapus kumpulan lama.
- Setiap kode hanya bisa dipakai sekali; setelah dipakai, `used_at` ditulis.
- Baik membuat maupun menghapus memerlukan memasukkan kata sandi; dalam mode pemulihan akun, hal ini dilewati (kata sandi lama justru adalah masalahnya).

Kode pemulihan **hanyalah faktor kedua untuk masuk**, bukan pemulihan akun. Jika akun benar-benar tidak bisa diakses, gunakan [Pemulihan akun](recovery.nomen).

## Sesi tertunda

Saat faktor pertama lolos dan faktor kedua diperlukan, sesi `2fa_pending` ditulis, berlaku selama `two_factor_pending_ttl` (bawaan 600 detik). Waktu habis atau berpindah browser sama-sama mengharuskan masuk ulang.

Sesi ini juga membawa snapshot akun: mengklik "tidak dapat memverifikasi" di halaman verifikasi dua langkah akan membawanya ke proses banding, sehingga pengguna tidak perlu mengisi nama pengguna dan email sekali lagi.

## Rangkaian lengkap saat masuk

```
POST /login
  ├─ 密码正确、站点策略 off        → 建会话，完成
  ├─ 需要第二因素
  │    ├─ 有 TOTP        → /2fa/verify（输码）
  │    ├─ 有邮箱         → /2fa/verify（发码）
  │    ├─ 有第三方账号   → 跳提供方确认后回来完成
  │    ├─ 有恢复码       → /2fa/verify（输恢复码）
  │    └─ 一个都没有     → 放行
  └─ 密码错误            → 记一次失败，超阈值要验证码
```

## Jebakan

- **Situs mengaktifkan `every_login` tetapi tidak ada yang menyiapkan TOTP**: sama saja tidak aktif.
- **Admin menonaktifkan salah satu kategori dan akun tidak memiliki faktor lain yang dapat digunakan**: akan memakai jalur degradasi di atas.
- **SMTP mati dan jalur kode email terputus**: pengguna hanya punya TOTP, kode pemulihan, atau akun pihak ketiga yang sudah terhubung.
- **Kode pemulihan ditampilkan sekali saja**: jika pengguna tidak menyimpannya, satu-satunya cara adalah membuat ulang, dan membuat ulang memerlukan masuk — terkunci total.
- **`two_factor_pending_ttl` terlalu singkat**: jika pengguna agak lambat memasukkan kode, waktunya habis dan gejalanya adalah "kode sudah benar tetapi malah kembali ke halaman masuk".

## Daftar periksa

- [ ] Sebelum mengaktifkan kebijakan situs, pastikan SMTP berfungsi atau ada pengguna yang menyiapkan TOTP
- [ ] Setidaknya satu akun administrator menyiapkan TOTP dan menyimpan kode pemulihannya
- [ ] Halaman `/2fa/verify` menampilkan kode QR dengan benar
- [ ] Kode pemulihan disimpan segera setelah dibuat (hanya ditampilkan sekali)
- [ ] Menonaktifkan verifikasi dua langkah memerlukan konfirmasi identitas
