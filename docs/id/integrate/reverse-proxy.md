<h1>Reverse proxy dan CDN</h1>

Menempatkan situs di belakang nginx + Cloudflare adalah cara deployment yang paling umum. Halaman ini membahas "beberapa hal yang wajib dipasangkan" dan "ke mana harus mengecek saat ada yang aneh".

## root menunjuk ke public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root harus berupa `public/`**, bukan root proyek. Root proyek berisi `config/`, `docs/`, `data/`; jika salah menunjuk ke sana, kata sandi dan konfigurasi seluruh situs dapat diunduh.

## Pretty URL

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- Jika `try_files` hilang: hanya beranda yang bisa dibuka, `/login` semuanya 404.
- Jika `$uri/` hilang: alamat bertipe direktori (`/w/`) akan 404.
- 宝塔：Pengaturan Situs → Pretty URL, tempel bagian ini di sana.

Situs yang tidak menggunakan Pretty URL setel `app.pretty_urls` di `config/installed.php` menjadi `false`, dan gunakan `index.php?page=`.

## Dua jalur yang wajib dilewati

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: vhost bawaan banyak panel menyertakan `location ~ .*\.(js|css)?$`, yang mencari di disk lebih dulu daripada PHP `/plugin-assets/xxx/portal.css`; jika tidak ditemukan, hasilnya 404. Gejalanya: "halaman bisa dibuka, tetapi gaya dan skrip plugin semuanya hilang". Pencocokan awalan `^~` lebih diutamakan daripada regex, sehingga pasti masuk ke PHP.

**`/.well-known/`**: dokumen discovery OIDC. Jika tidak dilewati, gejalanya adalah "dokumen discovery 404, tetapi endpoint OAuth lain normal" — pihak yang terintegrasi langsung macet di langkah pertama, dan terlihat seperti tidak mengimplementasikan OIDC.

## IP Asli

Sesi, pembatasan laju (rate limit), dan proteksi login semuanya dihitung berdasarkan IP. Jika di depan ada CDN, PHP hanya melihat IP CDN, artinya seluruh situs berbagi satu bucket pembatasan laju.

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

Setelah selesai, periksa satu entri di log untuk memastikan yang tercatat adalah IP pengunjung. **Jangan percaya segmen pertama dari `X-Forwarded-For`**; itu bisa ditulis bebas oleh klien, Cloudflare menaruh IP asli di `CF-Connecting-IP`.

Jebakan terkait pembatasan laju: `login_ip_hard_limit` adalah 20 kali per menit. Jika CDN tidak meneruskan IP asli, orang-orang sekantor yang login bersamaan saja sudah bisa memicunya.

## Cache

| Konten | Perlu di-cache? |
| --- | --- |
| Halaman HTML | Jangan cache (dinamis, membawa status sesi) |
| `/css/*` `/js/*` `/assets/*` | Cache, ganti versi lewat `?v=` |
| `/plugin-assets/*` | Cache, versinya adalah waktu modifikasi file |
| `/.well-known/*` | Cache singkat (5 menit) saja |
| `/oauth/*` `/api/*` | Jangan pernah cache |

Secara default Cloudflare meng-cache respons yang ekstensinya terlihat seperti aset statis. **Untuk menentukan apakah sebuah alamat di-cache atau kembali ke origin**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` bukan kesalahan; artinya kali ini tidak memakai cache dan langsung ke origin; `DYNAMIC` berarti konten dinamis tidak di-cache.

**404 juga ikut ter-cache** (ketika origin mengembalikan 404 dengan `Cache-Control`). Setelah diperbaiki, jika alamat lama masih 404, lihat dulu `cf-cache-status`. Cara mengatasinya adalah mengganti `?v=` agar URL-nya berubah.

Jika aset statis membawa `Set-Cookie` (beberapa WAF menambahkannya), CF tidak meng-cache. Itu perilaku WAF panel, bukan masalah Nomen.

## HTTPS

- Seluruh situs HTTPS, HTTP dialihkan dengan 301. `base_url` diisi `https://`.
- `webauthn_origin` harus sama dengan yang ada di bilah alamat browser; jika tidak, pendaftaran biometrik akan gagal (`SecurityError`).
- `redirect_uri` OAuth juga harus https (kecuali `localhost`).

## Deployment di subpath

**Tidak disarankan**, tetapi bisa berjalan:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

Anda juga harus mengubah `base_url` di `config/brand.php` agar menyertakan `/nomen`; jika tidak, tautan yang dihasilkan, canonical, dan callback OAuth semuanya akan menunjuk ke jalur root. Banyak tempat yang merangkai jalur absolut, sehingga di subpath mudah ada satu yang terlewat; jika bisa pakai subdomain, pakailah subdomain.

## Izin berkas

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Direktori yang perlu ditulis: `data/`, `public/assets/{avatars,recovery,develops}/`, `public/assets/skins/`. Berkas yang diekstrak dari paket rilis sering kali 666; sebelum go-live, ubah semuanya menjadi 644.

## Blokir umum dari panel

- **`.user.ini` terkunci dengan `chattr +i`**: `rsync --delete` akan melaporkan kesalahan 23; kecualikan berkas itu saat deployment.
- **Aturan berkas sensitif memblokir berdasarkan akhiran**: alamat seperti `/license`, `/w/changelog` bisa kena aturan; halaman punya konten tetapi kode statusnya 404. Izinkan lewat dengan menuliskannya di extension conf situs.
- **Panel menulis ulang vhost**: setelah mengubah pengaturan situs di panel, `grep` sekali untuk memastikan bagian-bagian di atas masih ada.

## Daftar periksa

- [ ] root menunjuk ke `public/`
- [ ] `try_files` menyertakan `$uri/`
- [ ] `/plugin-assets/` dan `/.well-known/` dilewati
- [ ] CDN meneruskan IP asli
- [ ] HTML tidak di-cache; aset statis memakai `?v=`
- [ ] `base_url` / `webauthn_origin` sama dengan alamat sebenarnya
- [ ] Pemilik berkas `www:www`, berkas 644, direktori 755
