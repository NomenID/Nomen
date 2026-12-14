<h1>Pemulihan Akun</h1>

Jalan terakhir setelah kata sandi, email, dan verifikasi dua langkah semuanya hilang. **Ini adalah proses peninjauan manual, bukan reset otomatis** — ini desain yang disengaja, reset otomatis sama saja membuka pintu bagi social engineering.

## Alur

```
用户填申诉  →  工单 pending  →  管理员审核
                                 ├─ 驳回 → rejected（用户看到统一回复，不透露原因）
                                 └─ 通过 → approved，发一次性恢复链接（7 天）
                                            ↓
                                     用户点链接 → 强制安全修复
                                            ↓
                                     completed（新密码 + 新二验）
```

## Sisi pengguna

Masuk: `/recovery`.

1. Isi informasi akun (nama pengguna, kemungkinan email, tanggal lahir/jenis kelamin yang diisi saat pendaftaran, dll.).
1. Tinggalkan informasi kontak.
1. Unggah materi bukti (opsional, maksimal 5 gambar, masing-masing 1MB).
1. Kirim.

Setelah dikirim, menuju ke `/recovery/sent`; **pesan yang sama ditampilkan baik tiket benar-benar ada maupun tidak** — untuk mencegah pengintaian akun.

Endpoint terkait:

| Jalur | Fungsi |
| --- | --- |
| `POST /recovery` | Mengirim pengajuan banding |
| `POST /recovery/upload` | Mengunggah materi bukti (penyimpanan sementara) |
| `GET /recovery/ticket` | Mengecek status tiket sendiri |
| `GET /recovery/secure` | Halaman perbaikan keamanan yang dimasuki lewat tautan sekali pakai |
| `POST /recovery/secure/finish` | Mengirim kata sandi baru / verifikasi dua langkah baru dan mengakhiri mode pemulihan |

## Sisi admin

Halaman «Pemulihan» di backend mendaftar tiket, dan bisa dilihat:

- Informasi yang diisi pengguna, serta **hasil perbandingan dengan database** (apakah tanggal lahir/jenis kelamin cocok: `birth_date_match` / `gender_match`).
- Materi bukti yang diunggah.
- Faktor apa saja yang masih bisa digunakan akun ini (ada kata sandi? ada email terverifikasi? ada TOTP?) — dasar menilai kredibilitas.

Tindakan peninjauan berjalan melalui sesuatu seperti `POST /admin/recovery/{unid}/{approve,reject}`; tiket ditandai dengan UNID dan id auto-increment tidak pernah dibuka.

Setelah disetujui, sistem mengirim email berisi tautan sekali pakai; tautan membawa hash token dan **langsung tidak berlaku setelah satu kali digunakan**.

## Mode pemulihan

Setelah pengguna membuka tautan, akun masuk ke «mode pemulihan»:

- Semua **halaman GET** kecuali yang diperlukan untuk perbaikan diarahkan dengan 302 ke `/recovery/secure`.
- POST / AJAX tidak diblokir (tindakan perbaikan itu sendiri adalah POST).
- Daftar yang diizinkan: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`.

Mendeteksi status ini di dalam plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在强制修复，插件自己的接口要不要拒？
}
```

Setelah perbaikan selesai menjadi `completed` dan mode pemulihan dicabut.

## Data

`account_recovery_requests`:

| Kolom | Keterangan |
| --- | --- |
| `unid` | Nomor eksternal, dipakai URL backend |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | Hasil perbandingan antara isian pengguna dan database |
| `recovery_token_hash` | Hash token pada tautan sekali pakai |
| `recovery_token_expires_at` | 7 hari |
| `recovery_token_used_at` | Waktu digunakan |
| `admin_note` / `reviewed_by` / `reviewed_at` | Catatan peninjauan |

File materi bukti jatuh ke `public/assets/recovery/`; **hanya bisa diakses admin**, jangan ditaruh di direktori publik.

## Pembatasan laju

| Item | Default |
| --- | --- |
| Pengajuan banding per IP | 5 kali / jam |
| Unggahan per IP | 40 kali / jam |
| Pembersihan gambar sementara | Dihapus jika tidak dikirim dalam 2 jam |
| Tautan sekali pakai | 7 hari |

Semuanya ada di `recovery_*` dalam `config/app.php`.

## Jebakan

- **Direktori materi bukti harus bisa ditulis tetapi tidak bisa dieksekusi**: `public/assets/recovery/` tidak menerima `.php`.
- **Jangan sertakan detail tiket di email**: email bisa diteruskan. Kirim hanya tautannya.
- **Klien email melakukan prefetch pada tautan sekali pakai**: sebagian email korporat melakukan prefetch tautan sehingga token terpakai. Solusinya: tautan diarahkan dulu ke halaman konfirmasi, dan token baru benar-benar dikonsumsi saat tombol diklik.
- **Peninjauan sebaiknya dilakukan dua orang**: risiko social engineering dengan satu peninjau tinggi; situs kecil mungkin bisa menerimanya, tetapi ketahui trade-off ini.
- **Sesi lama tidak dibersihkan setelah pemulihan**: pengguna mungkin masih masuk di browser lain; bersihkan sesi lain saat alur pemulihan selesai.

## Daftar periksa

- [ ] Halaman banding bisa dikirim dan materi bukti bisa diunggah
- [ ] Tiket terlihat di backend dan hasil perbandingan benar
- [ ] Setelah disetujui email diterima dan tautan hanya bekerja sekali
- [ ] Di mode pemulihan, halaman biasa memang diblokir
- [ ] Mode pemulihan dicabut setelah perbaikan selesai
- [ ] Direktori materi bukti tidak publik
