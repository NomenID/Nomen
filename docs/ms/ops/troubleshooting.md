<h1>Penyelesaian Masalah</h1>

Cari mengikut gejala. Setiap butiran memberi «apa yang perlu disemak dahulu» dan «cara mengesahkannya»; jangan terus restart.

## Situs tidak boleh dibuka

Bezakan dahulu **lapisan rangkaian** atau **lapisan aplikasi**.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Hasil | Keputusan |
| --- | --- |
| TCP semua tidak bersambung | Hal mesin atau rangkaian, bukan Nomen |
| TCP bersambung, HTTP tiada respons | Lapisan aplikasi tersumbat: PHP-FPM penuh, pangkalan data tidak dapat dihubungi |
| HTTP berrespons tetapi 5xx | Lihat log ralat, lihat «500» di bawah |

**TCP bersambung tetapi pengesahan SSH tersekat**: mesin mungkin penuh (CPU tidak dapat diambil, sshd sendiri tidak boleh berrespons). Jangan cuba lagi; semak sekali setiap satu-dua minit, sambil bersedia masuk melalui panel/konsol.

## 500

1. Ada kod 8 digit pada halaman (`[3f9a1c7e]`), `grep` kod itu.
1. Dalam log akan ada jenis pengecualian, fail, dan nombor baris.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Punca biasa:

| Yang dilihat dalam log | Punca |
| --- | --- |
| `SQLSTATE` | Pangkalan data tidak dapat dihubungi / tidak wujud / isu kebenaran |
| `Class "..." not found` | Prefiks autoload plugin tidak sepadan dengan namespace |
| `Undefined variable` / memanggil kaedah pada `null` | Pemboleh ubah templat kurang (paling kerap bila skin membuat override) |
| `Allowed memory size exhausted` | Memori tidak cukup; semak sama ada ada query yang menarik terlalu banyak |

Hidupkan sementara ralat terperinci: `APP_DEBUG=1` dalam `.env`, **terus kembalikan ke 0 selepas selesai semak**.

## 404

| Gejala | Punca |
| --- | --- |
| Hanya laman utama boleh dibuka, yang lain semua 404 | nginx kurang `try_files` |
| Alamat direktori (`/w/`) 404 | `try_files` kurang `$uri/` |
| Halaman plugin 404 | Plugin belum diaktifkan, atau laluan belum didaftarkan (`plugins list` untuk lihat status) |
| `/special/*` 404 | Slug tersalah eja, atau plugin tidak dimuat |
| Halaman ada kandungan tetapi status 404 | Peraturan fail sensitif panel menyekat mengikut ekstensi; lihat peraturan sekat nginx |
| Jelas hidup tetapi terukur 404 | Diuji dengan `curl -I` (HEAD): laluan hanya mendaftar GET, jadi HEAD sentiasa 404. Untuk pengesahan guna `curl -s -o /dev/null -w '%{http_code}'`; `-I` hanya boleh untuk header cache aset statik |

## Gaya / skrip plugin hilang semua

Gejala: halaman boleh dibuka, tetapi CSS dan JS plugin tidak dimuat (ikon tersesar, interaksi tidak berfungsi).

Punca: ada blok regex seperti `location ~ .*\.(js|css)?$` dalam vhost yang mencari `/plugin-assets/xxx.css` pada cakera mendahului PHP, tidak jumpa maka 404.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

`^~` padanan prefiks menang atas regex. Selepas ditambah, `nginx -t` dahulu baru `reload`.

## Sentiasa 302 ke /activate

Akaun tiada e-mel yang disahkan langsung.

- Daftar sendiri: ambil e-mel pengaktifan, atau hantar semula.
- Tukar e-mel tetapi belum sahkan: baris itu dalam `user_emails` ber-`verified = 0`.
- Akaun kanak-kanak: pengesahan ibu bapa (`consent_at`) juga dikira lulus; semak `family_members`.

## Sentiasa 302 ke /recovery/secure

Akaun dalam «mod pemulihan» (pembaikan keselamatan belum selesai).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

Akan terbuka setelah alur pemulihan selesai (`status = completed`). Jika tersekat, semak sama ada token sudah digunakan tetapi alurnya belum tuntas.

## Tidak boleh log masuk

| Gejala | Punca |
| --- | --- |
| Kata laluan betul tetapi dibilang salah | pepper berubah (pangkalan data dan `installed.php` bukan satu pasangan) |
| Kata laluan betul tetapi berulang ke halaman log masuk | cookie dibersihkan, `session_name` berubah, lintas domain |
| Kod pengesahan dua langkah betul tetapi dipantulkan semula | `two_factor_pending_ttl` terlalu pendek, atau storan sesi tidak boleh ditulis |
| Admin tidak boleh masuk panel | `users.role` bukan `admin`; `php bin/nomen user:promote <nama pengguna>` |
| Lima cara semuanya mati | `php bin/nomen auth:reset` |

## E-mel tidak sampai

1. Semak `smtp.host` kosong atau tidak (kosong = tidak hantar, dan**halaman tetap memaparkan berjaya**).
1. Cari `SMTP` dalam log ralat.
1. Cuba sendiri melalui baris arahan: `swaks ...` (lihat [SMTP](../integrate/smtp.nomen)).
1. Folder spam penerima: periksa SPF / DKIM / DMARC.

## Kandungan sudah diubah tetapi halaman masih yang lama

Telusuri mengikut urutan ini:

1. **Lapisan PHP**: opcache menyala dan semakan timestamp mati → reload PHP-FPM.
1. **Cache**: `data/cache/` atau Redis (halaman versi 60 saat, semakan kemas kini 30 minit).
1. **CDN**: `curl -skI -A 'Mozilla/5.0' <url>` untuk lihat `cf-cache-status`. `HIT` bermaksud cache; tambah `?v=1` yang tidak berguna untuk mengesahkan dengan memintasnya.
1. **Pelayar**: muat semula paksa (Ctrl+F5).

Aset statik (CSS/JS) yang diubah perlu tukar `?v=`, jika tidak pelayar dan CDN tidak akan mengambil yang baharu.

## Muat naik gagal

| Gejala | Punca |
| --- | --- |
| Memaparkan berjaya tetapi fail tidak berubah | `public/assets/...` tidak boleh ditulis (pemiliknya bukan `www`) |
| 413 | `client_max_body_size` nginx terlalu kecil |
| Hanya avatar yang gagal | Kurang GD / fileinfo; muat naik auto turun menjadi «isi pautan» |
| Muat naik dokumen sokongan gagal | Had: 1MB sekeping, maksimum 5 keping |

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
| `full avg300` bagi `pressure/memory` | \< 5 | \> 10 |
| `full avg300` bagi `pressure/io` | \< 10 | \> 20 |
| `si` / `so` swap | 0 | Berterusan bukan 0 |

**Jangan menilai memori daripada lajur used `free` atau jumlah RSS**: halaman kongsi dikira berulang. Untuk penggunaan sebenar, kumpulkan `Pss` daripada `/proc/*/smaps_rollup`.

## Cakera penuh

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Klasifikasikan dahulu baru padam: sampah sekali guna (log lama, sandaran lama), cache yang bertumbuh (log, fail sementara), data sebenar. **Jangan lakukan pengesahan penuh pada fail bersaiz GB**, pada cakera lambat ia akan sangat lambat.

Putaran log yang tidak dikonfigurasikan ialah punca paling biasa «cakera semakin penuh».

## Urutan asas penelusuran

1. **Hanya baca**: log, kod status, `df`/`free`/`uptime`.
1. **Pengesahan**: boleh direproduksi atau tidak, berlaku untuk semua orang atau tidak.
1. **Perubahan minimum**: cuba reload dahulu, baru pertimbangkan restart.
1. **Rancangan rollback**: fikirkan cara berundur sebelum bertindak.

«Pada hemat aku ini nak tumbang» bukan alasan untuk bertindak sendiri — untuk menghentikan perkhidmatan, mengubah konfigurasi, atau memindahkan data, terangkan dahulu apa yang diubah, kenapa, dan bagaimana mengembalikannya.
