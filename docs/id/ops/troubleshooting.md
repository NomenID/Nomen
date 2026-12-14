<h1>Pemecahan Masalah</h1>

Cari berdasarkan gejala. Setiap item memberi tahu «apa yang dicek dulu» dan «cara memastikannya»; jangan langsung restart.

## Situs tidak bisa dibuka

Bedakan dulu **lapisan jaringan** atau **lapisan aplikasi**.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Hasil | Kesimpulan |
| --- | --- |
| TCP semuanya tidak terhubung | Urusan mesin atau jaringan, bukan Nomen |
| TCP terhubung, HTTP tidak merespons | Lapisan aplikasi macet: PHP-FPM penuh, database tidak bisa dihubungi |
| HTTP merespons tetapi 5xx | Lihat log error, lihat «500» di bawah |

**TCP terhubung tetapi autentikasi SSH macet**: mesin mungkin penuh (CPU tidak kebagian, sshd sendiri tidak bisa merespons). Jangan coba lagi; cek tiap satu-dua menit, sekaligus siapkan masuk lewat panel/konsol.

## 500

1. Ada kode 8 digit di halaman (`[3f9a1c7e]`), `grep` kode itu.
1. Di log akan ada tipe eksepsi, file, dan nomor baris.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Penyebab umum:

| Yang terlihat di log | Penyebab |
| --- | --- |
| `SQLSTATE` | Database tidak bisa dihubungi / tidak ada / masalah izin |
| `Class "..." not found` | Prefiks autoload plugin tidak cocok dengan namespace |
| `Undefined variable` / memanggil metode pada `null` | Variabel template kurang (paling sering saat skin melakukan override) |
| `Allowed memory size exhausted` | Memori tidak cukup; cek apakah ada query yang menarik terlalu banyak |

Aktifkan sementara error detail: `APP_DEBUG=1` di `.env`, **langsung kembalikan ke 0 setelah selesai memeriksa**.

## 404

| Gejala | Penyebab |
| --- | --- |
| Hanya beranda yang bisa dibuka, lainnya semua 404 | nginx kurang `try_files` |
| Alamat direktori (`/w/`) 404 | `try_files` kurang `$uri/` |
| Halaman plugin 404 | Plugin belum diaktifkan, atau rute belum didaftarkan (`plugins list` untuk melihat status) |
| `/special/*` 404 | Slug salah ketik, atau plugin tidak dimuat |
| Halaman ada isinya tapi status 404 | Aturan file sensitif panel memblokir berdasarkan ekstensi; lihat aturan blokir nginx |
| Jelas hidup tapi terukur 404 | Diuji dengan `curl -I` (HEAD): rute hanya mendaftarkan GET, jadi HEAD selalu 404. Untuk verifikasi pakai `curl -s -o /dev/null -w '%{http_code}'`; `-I` hanya boleh untuk header cache aset statis |

## Gaya / skrip plugin hilang semua

Gejala: halaman bisa dibuka, tetapi CSS dan JS plugin tidak dimuat (ikon bergeser, interaksi tidak berfungsi).

Penyebab: ada blok regex seperti `location ~ .*\.(js|css)?$` di vhost yang mencari `/plugin-assets/xxx.css` ke disk mendahului PHP, tidak ketemu jadinya 404.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

`^~` pencocokan prefiks menang atas regex. Setelah ditambahkan, `nginx -t` dulu baru `reload`.

## Terus 302 ke /activate

Akun tidak punya email yang terverifikasi sama sekali.

- Daftar sendiri: ambil email aktivasi, atau kirim ulang.
- Ganti email tapi belum verifikasi: baris itu di `user_emails` ber-`verified = 0`.
- Akun anak: konfirmasi orang tua (`consent_at`) juga dihitung lolos; cek `family_members`.

## Terus 302 ke /recovery/secure

Akun sedang dalam «mode pemulihan» (perbaikan keamanan belum selesai).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

Akan lepas setelah alur pemulihan selesai (`status = completed`). Kalau macet, cek apakah token sudah terpakai tapi alurnya belum tuntas.

## Tidak bisa masuk

| Gejala | Penyebab |
| --- | --- |
| Password benar tapi dibilang salah | pepper berubah (database dan `installed.php` bukan satu pasangan) |
| Password benar tapi bolak-balik ke halaman login | cookie dibersihkan, `session_name` berubah, lintas domain |
| Kode verifikasi dua langkah benar tapi dipantulkan lagi | `two_factor_pending_ttl` terlalu pendek, atau penyimpanan sesi tidak bisa ditulis |
| Admin tidak bisa masuk panel | `users.role` bukan `admin`; `php bin/nomen user:promote <nama pengguna>` |
| Lima cara semuanya mati | `php bin/nomen auth:reset` |

## Email tidak sampai

1. Cek `smtp.host` kosong atau tidak (kosong = tidak mengirim, dan**halaman tetap menampilkan sukses**).
1. Cari `SMTP` di log error.
1. Coba sendiri lewat baris perintah: `swaks ...` (lihat [SMTP](../integrate/smtp.nomen)).
1. Folder spam penerima: periksa SPF / DKIM / DMARC.

## Konten sudah diubah tapi halaman masih yang lama

Telusuri dengan urutan ini:

1. **Lapisan PHP**: opcache menyala dan pengecekan timestamp mati → reload PHP-FPM.
1. **Cache**: `data/cache/` atau Redis (halaman versi 60 detik, cek pembaruan 30 menit).
1. **CDN**: `curl -skI -A 'Mozilla/5.0' <url>` untuk lihat `cf-cache-status`. `HIT` berarti cache; tambahkan `?v=1` yang tidak berguna untuk memverifikasi dengan memutarnya.
1. **Browser**: muat ulang paksa (Ctrl+F5).

Aset statis (CSS/JS) yang diubah harus ganti `?v=`, kalau tidak browser dan CDN tidak akan mengambil yang baru.

## Upload gagal

| Gejala | Penyebab |
| --- | --- |
| Menampilkan sukses tapi file tidak berubah | `public/assets/...` tidak bisa ditulis (pemiliknya bukan `www`) |
| 413 | `client_max_body_size` nginx terlalu kecil |
| Hanya avatar yang gagal | Kurang GD / fileinfo; upload otomatis turun jadi «isi tautan» |
| Upload dokumen pendukung gagal | Batas: 1MB per gambar, maksimal 5 gambar |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## Mendadak sangat lambat

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| Metrik | Normal | Waspada |
| --- | --- | --- |
| `full avg300` dari `pressure/memory` | \< 5 | \> 10 |
| `full avg300` dari `pressure/io` | \< 10 | \> 20 |
| `si` / `so` swap | 0 | Terus non-0 |

**Jangan menilai memori dari kolom used `free` atau total RSS**: halaman bersama dihitung berulang. Untuk pemakaian nyata, jumlahkan `Pss` dari `/proc/*/smaps_rollup`.

## Disk penuh

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Klasifikasikan dulu baru hapus: sampah sekali pakai (log lama, backup lama), cache yang bertumbuh (log, file sementara), data asli. **Jangan melakukan verifikasi penuh pada file berukuran GB**, di disk lambat akan sangat lambat.

Rotasi log yang tidak dikonfigurasi adalah penyebab paling umum «disk makin lama makin penuh».

## Urutan dasar penelusuran

1. **Hanya baca**: log, kode status, `df`/`free`/`uptime`.
1. **Konfirmasi**: bisa direproduksi tidak, berlaku untuk semua orang tidak.
1. **Perubahan minimal**: coba reload dulu, baru pertimbangkan restart.
1. **Rencana rollback**: pikirkan cara mundur sebelum bertindak.

«Menurutku ini mau tumbang» bukan alasan untuk bertindak sendiri — mau menghentikan layanan, mengubah konfigurasi, atau memindahkan data, jelaskan dulu apa yang diubah, kenapa, dan bagaimana mengembalikannya.
