<h1>Proksi songsang dan CDN</h1>

Meletakkan tapak di belakang nginx + Cloudflare ialah cara penggunaan yang paling biasa. Halaman ini membincangkan "beberapa bahagian yang wajib dipadankan" dan "tempat untuk disemak apabila berlaku perkara pelik".

## root menunjuk ke public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root mesti `public/`**, bukan akar projek. Akar projek mengandungi `config/`, `docs/`, `data/`; jika tersilap menunjuk ke sana, kata laluan dan konfigurasi seluruh tapak boleh dimuat turun.

## Pretty URL

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- Tanpa `try_files`: hanya halaman utama yang boleh dibuka, `/login` semuanya 404.
- Tanpa `$uri/`: alamat jenis direktori (`/w/`) akan jadi 404.
- 宝塔：Tetapan Situs → Pretty URL, tampal bahagian ini.

Tapak yang tidak menggunakan Pretty URL tetapkan `app.pretty_urls` dalam `config/installed.php` kepada `false` dan gunakan `index.php?page=`.

## Dua laluan yang mesti dibenarkan lalu

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: vhost bawaan kebanyakan panel mengandungi `location ~ .*\.(js|css)?$`, yang akan mencari di cakera dahulu sebelum PHP `/plugin-assets/xxx/portal.css`; jika tidak dijumpai, 404. Simptomnya: "halaman boleh dibuka, tetapi gaya dan skrip plugin semuanya hilang". Padanan awalan `^~` diutamakan berbanding regex, jadi ia pasti masuk ke PHP.

**`/.well-known/`**: dokumen discovery OIDC. Jika tidak dilepaskan, simptomnya ialah "dokumen discovery 404, endpoint OAuth lain normal" — pihak yang berintegrasi tersekat pada langkah pertama, dan nampak seperti tidak melaksanakan OIDC.

## IP Sebenar

Sesi, had kadar, dan perlindungan log masuk semuanya dikira berdasarkan IP. Apabila ada CDN di hadapan, PHP hanya melihat IP CDN, bermakna seluruh tapak berkongsi satu baldi had kadar.

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

Selepas siap, semak satu entri dalam log untuk pastikan yang dicatat ialah IP pelawat. **Jangan percaya segmen pertama `X-Forwarded-For`**; itu boleh ditulis sesuka hati oleh klien, Cloudflare meletakkan IP sebenar dalam `CF-Connecting-IP`.

Perangkap berkaitan had kadar: `login_ip_hard_limit` ialah 20 kali seminit. Apabila CDN tidak menghantar IP sebenar, orang sepejabat yang log masuk serentak pun boleh mencetuskannya.

## Cache

| Kandungan | Patut dicache? |
| --- | --- |
| Halaman HTML | Jangan cache (dinamik, membawa keadaan sesi) |
| `/css/*` `/js/*` `/assets/*` | Cache, tukar versi guna `?v=` |
| `/plugin-assets/*` | Cache, versinya masa ubah suai fail |
| `/.well-known/*` | Cache pendek (5 minit) sudah memadai |
| `/oauth/*` `/api/*` | Jangan sekali-kali cache |

Cloudflare secara lalai cache respons yang sambungannya kelihatan seperti aset statik. **Untuk menentukan sama ada sesuatu alamat dicache atau kembali ke origin**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` bukan ralat; maksudnya kali ini tidak melalui cache dan terus ke origin; `DYNAMIC` bermaksud kandungan dinamik tidak dicache.

**404 juga dicache**(apabila origin membalas 404 dengan `Cache-Control`). Selepas dibaiki, jika alamat lama masih 404, semak dahulu `cf-cache-status`. Cara mengatasinya ialah menukar `?v=` supaya URL berubah.

Apabila aset statik membawa `Set-Cookie` (sesetengah WAF menambahkannya), CF tidak akan cache. Itu tingkah laku WAF panel, bukan masalah Nomen.

## HTTPS

- Seluruh tapak HTTPS, HTTP dialihkan dengan 301. `base_url` diisi `https://`.
- `webauthn_origin` mesti sama dengan bar alamat pelayar; jika tidak, pendaftaran biometrik akan gagal (`SecurityError`).
- `redirect_uri` OAuth juga mesti https (kecuali `localhost`).

## Penerapan di subpath

**Tidak disyorkan**, tetapi boleh berjalan:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

Anda juga perlu mengubah `base_url` dalam `config/brand.php` supaya mengandungi `/nomen`; jika tidak, pautan yang dijana, canonical, dan panggilan balik OAuth semuanya akan menunjuk ke laluan akar. Banyak tempat menggabungkan laluan mutlak, jadi di bawah subpath mudah terlepas satu; jika boleh guna subdomain, gunakan subdomain.

## Kebenaran Fail

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Direktori yang perlu ditulis: `data/`, `public/assets/{avatars,recovery,develops}/`, `public/assets/skins/`. Fail yang diekstrak daripada pakej keluaran selalunya 666; sebelum dilancarkan, tukar semuanya kepada 644.

## Sekatan biasa daripada panel

- **`.user.ini` dikunci dengan `chattr +i`**: `rsync --delete` akan melaporkan ralat nombor 23; kecualikannya semasa penerapan.
- **Peraturan fail sensitif menyekat berdasarkan hujung**: alamat seperti `/license`, `/w/changelog` mungkin terkena peraturan; halaman ada kandungan tetapi kod status 404. Kebenaran lalu ditulis dalam extension conf tapak.
- **Panel menulis semula vhost**: selepas menukar tetapan tapak dalam panel, `grep` sekali untuk pastikan bahagian-bahagian di atas masih ada.

## Senarai semak

- [ ] root menunjuk ke `public/`
- [ ] `try_files` mengandungi `$uri/`
- [ ] `/plugin-assets/` dan `/.well-known/` dilepaskan
- [ ] CDN menghantar IP sebenar
- [ ] HTML tidak dicache, aset statik guna `?v=`
- [ ] `base_url` / `webauthn_origin` sama dengan alamat sebenar
- [ ] Pemilik fail `www:www`, fail 644, direktori 755
