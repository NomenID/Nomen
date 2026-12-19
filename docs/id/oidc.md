<h1>OpenID Connect</h1>

Nomen menyediakan OAuth 2.0 sekaligus OpenID Connect. Yang diterima pihak pengintegrasi adalah «siapa pengguna ini», tanpa data lain apa pun dari situs:

- Hanya butuh identitas dan bersedia memanggil `/api/userinfo` sendiri: gunakan alur kode otorisasi OAuth 2.0.
- Klien OIDC standar: baca dokumen discovery dan ambil identitas langsung dari `id_token`, tanpa memanggil antarmuka lagi.

**Tidak perlu sakelar**: selalu tersedia selama PHP memiliki ekstensi openssl; tanpa openssl hanya OAuth biasa yang disediakan dan tidak ada `id_token` yang diterbitkan.

## Buat aplikasi dulu

Buat di bagian «Aplikasi» panel admin, atau di platform terbuka (dengan `open-platform` terpasang) biarkan pengembang membuatnya sendiri. Dua hal yang perlu diisi:

| Kolom | Keterangan |
| --- | --- |
| URL callback | Ke mana kode otorisasi dikirim. **Harus cocok byte demi byte**, satu garis miring lebih pun tidak boleh |
| scope | Centang scope yang diizinkan |

Setelah dibuat kamu mendapat `client_id` dan `client_secret`. **secret hanya ditampilkan sekali**; jika hilang hanya bisa direset. Aplikasi yang butuh PKCE dapat mencentang «Paksa PKCE» pada aplikasi (`oauth_clients.pkce_required`).

CaelLabID adalah salah satu instansinya, platform terbukanya di [https://id.caellab.com/open](https://id.caellab.com/open); instans Nomen lain mengganti domain pada contoh dengan domainnya sendiri.

## Scope dan risiko

Halaman otorisasi disusun berdasarkan tingkat risiko: scope berisiko rendah dicentang secara default, yang sedang dan tinggi tidak, dan pengguna harus mencentangnya sendiri; jika risiko sedang atau tinggi dicentang, muncul konfirmasi lagi sebelum dikirim.

| scope | Risiko | Yang diberikan |
| --- | --- | --- |
| `openid` | rendah | Selalu diberikan, hanya `sub` |
| `profile` | rendah | Nama pengguna, nama tampilan, avatar |
| `email` | sedang | Email terverifikasi |
| `gender` | sedang | Jenis kelamin |
| `birthdate` | sedang | Tanggal lahir, `YYYY-MM-DD` |
| `country` | sedang | Negara / wilayah (`ISO 3166-1 alpha-2`) |
| `bot.keys` | tinggi | Menerbitkan kunci Bot atas nama pengguna; kunci dapat menulis atas nama pengguna |

Tingkat diubah di `scope_risks` dalam `config/app.php`, hanya `low` / `medium` / `high` yang diterima; scope yang ditambahkan plugin dihitung `high` jika tidak menyatakan risiko. Jika setelah diubah daftar scope di dokumen discovery tidak ikut terbaru, kekurangannya di sini.

Di situs dengan `quick-central-login` terpasang, aplikasi pihak pertama melewati konfirmasi sepenuhnya — itu dirancang atas dasar «aplikasi ini milik situs itu sendiri»; satu-satunya petunjuk untuk pengguna tinggal `spicallogin` di callback.

## Titik akhir

| Alamat | Kegunaan |
| --- | --- |
| `/.well-known/openid-configuration` | Dokumen discovery: titik akhir, scope, algoritme tanda tangan; klien standar biasanya hanya membaca ini |
| `/oidc/jwks.json` | Kunci publik tanda tangan `id_token` (RS256), dengan `kid` |
| `/oauth/authorize` | Halaman otorisasi (dipakai bersama OAuth dan OIDC) |
| `/oauth/token` | Menukar kode otorisasi dengan token, menyegarkan token |
| `/api/userinfo` | Membaca informasi pengguna (Bearer) |
| `/api/token-info` | Memeriksa apakah token valid |
| `/oauth/revoke` | Mencabut token |

`issuer` di dokumen discovery diambil dari `base_url`; pihak pengintegrasi memvalidasi `iss` berdasarkan itu.

**nginx harus membiarkan `/.well-known/` lewat**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Gejala kekurangannya: «dokumen discovery memberi 404, titik akhir lain normal» — mudah disangka OIDC tidak diimplementasikan.

## Alur kode otorisasi

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

Setelah pengguna mengonfirmasi, diarahkan kembali:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state` harus divalidasi**, kalau tidak itu CSRF.
- **`spicallogin` hanya penanda «login cepat»**; jangan bandingkan nilainya (berbeda antar situs), anggap saja petunjuk saat melihatnya.
- `code` berlaku **10 menit** dan langsung tidak berlaku setelah satu kali pemakaian.

Menukar dengan token:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

Kamu juga bisa menaruh `client_id` / `client_secret` di formulir; keduanya didukung. Respons:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## Token

| Jenis | Masa berlaku |
| --- | --- |
| Kode otorisasi | 10 menit |
| access\_token | 1 jam |
| refresh\_token | 180 hari; **sekali disegarkan, yang lama langsung tidak berlaku** |

Token hanya disimpan sebagai hash; setelah diterbitkan, situs sendiri pun tidak bisa mendapat teks aslinya. Pencabutan lewat `POST /oauth/revoke` (`token` + opsional `token_type_hint=access_token|refresh_token`), selalu mengembalikan 200. Autentikasi klien: `client_id` + `client_secret` (klien rahasia) atau hanya `client_id` (klien publik), juga dengan Basic.

Saat disegarkan, masa berlaku `refresh_token` baru dihitung lagi 180 hari.

## id\_token

`id_token` adalah JWT bertanda tangan RS256, `kid`-nya cocok dengan JWKS.

| claim | Kapan ada | Keterangan |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | selalu | `aud` adalah client\_id; `exp` mengikuti `access_token_ttl` |
| `nonce` | saat permintaan otorisasi membawa `nonce` | Ditulis ulang apa adanya; klien membandingkannya sendiri |
| `preferred_username` / `name` / `picture` | saat scope memuat `profile` | `picture` adalah alamat absolut |
| `email` / `email_verified` | saat scope memuat `email` |  |
| `gender` | saat scope memuat `gender` | Nilai ditentukan `config/genders.php` |
| `birthdate` | saat scope memuat `birthdate` | `YYYY-MM-DD`; jika tidak diisi, claim ini tidak muncul |
| `country` | saat scope memuat `country` | `ISO 3166-1 alpha-2` |

**`sub` bersifat per aplikasi**: orang yang sama mendapat `sub` berbeda di aplikasi berbeda, dan itu nilai yang sama dengan yang dikembalikan `/api/userinfo`. Menghubungkan antar aplikasi butuh cara lain.

Saat token disegarkan, `id_token` juga diterbitkan ulang, tetapi `nonce` tidak ditulis lagi (spesifikasi hanya mewajibkannya pada langkah kode otorisasi).

## Kunci tanda tangan

RSA 2048 dibuat saat pertama kali dipakai dan disimpan di `data/oidc-key.json` (0600, tidak masuk repositori, tidak masuk paket rilis).

- **Menghapus file ini sama dengan mengganti kunci**: pihak pengintegrasi yang meng-cache JWKS harus mengambilnya lagi, dan setiap id\_token yang sudah diterbitkan gagal validasi.
- Berbagi kunci antar beberapa mesin mengharuskan berbagi `data/`.
- Tanpa openssl, `jwks.json` mengembalikan daftar kosong dan `/oauth/token` tidak menerbitkan `id_token`; sisanya berjalan normal.

## Memvalidasi id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**Jangan cuma membaca payload tanpa memverifikasi tanda tangan**: `id_token` adalah JWT, payload-nya base64 — siapa pun bisa mengubahnya.

## Informasi pengguna

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

Kolom diberikan sesuai scope: `openid` memberi `sub`; `profile` memberi `username` / `display_name` / `avatar`; `email` memberi `email` / `email_verified`; `gender` memberi `gender`; `birthdate` memberi `birthdate` (`YYYY-MM-DD`). Jika dua yang terakhir tidak diisi, `null` dikembalikan, dan pihak pengintegrasi bisa membersihkan nilai lama berdasarkan itu. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` bisa berupa path relatif situs**; tambahkan alamat situs di depannya sebelum dipakai.
- **`sub` bersifat per aplikasi**; jangan dipakai mengenali orang yang sama antar aplikasi.

|  | id\_token | userinfo |
| --- | --- | --- |
| Bentuk | Token bertanda tangan sekali pakai | Harus dipanggil dengan Bearer setiap kali |
| `picture` | Alamat absolut | `avatar` path relatif situs |
| Penyesuaian claim | Hook `oidc.claims` | Hook `userinfo.claims` |

Kedua hook tidak saling terhubung: `oidc.claims` hanya memengaruhi id\_token.

## Batas laju

| Titik akhir | Batas (per IP peminta) |
| --- | --- |
| `/oauth/token` | 30 per menit |
| `/api/userinfo` | 60 per menit |
| `/api/token-info` | 30 per menit |

Melebihi batas mengembalikan 429, header respons membawa `Retry-After`. **Untuk panggilan antar server, jangan tukar token per pengguna**; cache access\_token sampai kedaluwarsa.

## Kesalahan

Format seragam:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Penyebab umum |
| --- | --- |
| `invalid_client` | client\_id / secret salah, atau metode autentikasi keliru |
| `invalid_grant` | Kode kedaluwarsa, sudah dipakai, atau redirect\_uri tidak cocok |
| `invalid_request` | Parameter kurang, atau `response_type` salah |
| `invalid_scope` | Meminta scope yang tidak dicentang |
| `rate_limited` | Batas laju terpicu |

`redirect_uri` yang tidak cocok adalah yang paling umum. Saat men-debug, cetak kedua alamat dan bandingkan karakter demi karakter, perhatikan garis miring akhir, http/https, dan nomor port.

## Pengujian

Tanpa akun asli sebagian besar bisa diverifikasi:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

Jika strukturnya benar dan `kid` cocok dengan kunci publik, rantai tanda tangan berfungsi. Login sungguhan tetap memerlukan persetujuan pengguna atas otorisasi (mungkin ditambah verifikasi dua langkah).

## Jebakan

- **Proxy balik hanya membiarkan `/oauth/*` lewat**: dokumen discovery 404.
- **Cloudflare meng-cache `/.well-known/*`**: setelah rotasi kunci, pihak pengintegrasi masih mendapat yang lama. Beri path ini cache pendek.
- **`iss` dan `base_url` tidak cocok**: domain berubah tapi `base_url` tidak, jadi validasi `iss` semua pihak pengintegrasi gagal.
- **Izin file kunci privat**: `data/oidc-key.json` harus 0600 dan pemiliknya `www`.
- **Garis miring ekstra di `redirect_uri`**: menukar kode otorisasi dengan token langsung gagal dengan `invalid_grant`.

## Daftar periksa

- [ ] Dokumen discovery mengembalikan 200 dan `issuer` adalah alamat yang benar
- [ ] `jwks.json` memiliki `kid`
- [ ] nginx membiarkan `/.well-known/` lewat
- [ ] `data/oidc-key.json` ada di cadangan
- [ ] `state` divalidasi
- [ ] Tanda tangan diverifikasi dan `iss` / `aud` / `exp` / `nonce` divalidasi
- [ ] `sub` dipakai sebagai kunci utama pengguna, bukan email
- [ ] `refresh_token` disimpan dan «yang lama tidak berlaku» ditangani
- [ ] Token di-cache sampai kedaluwarsa, tidak ditukar di setiap permintaan
