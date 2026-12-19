<h1>OpenID Connect</h1>

Nomen menyediakan kedua-dua OAuth 2.0 dan OpenID Connect. Yang diterima pihak penyepadu ialah "siapa pengguna ini", tanpa melibatkan data lain tapak:

- Hanya perlukan identiti dan bersedia memanggil `/api/userinfo` sendiri: gunakan aliran kod kebenaran OAuth 2.0.
- Klien OIDC piawai: baca dokumen penemuan dan ambil identiti terus daripada `id_token`, tanpa memanggil antara muka sekali lagi.

**Tiada suis diperlukan**: ia sentiasa tersedia jika PHP ada sambungan openssl; tanpa openssl hanya OAuth biasa disediakan dan tiada `id_token` diterbitkan.

## Cipta aplikasi dahulu

Cipta dalam bahagian "Aplikasi" panel pentadbir, atau pada platform terbuka (dengan `open-platform` dipasang) biarkan pembangun mencipta sendiri. Dua perkara perlu diisi:

| Medan | Keterangan |
| --- | --- |
| Alamat panggil balik | Ke mana kod kebenaran dihantar. **Mesti padan bait demi bait**, satu garis miring lebih pun tidak boleh |
| scope | Tandakan scope yang dibenarkan |

Selepas dicipta anda mendapat `client_id` dan `client_secret`. **secret hanya dipaparkan sekali**; jika hilang, hanya boleh set semula. Aplikasi yang memerlukan PKCE boleh menandakan "Paksa PKCE" pada aplikasi (`oauth_clients.pkce_required`).

CaelLabID ialah salah satu contohnya, platform terbukanya di [https://id.caellab.com/open](https://id.caellab.com/open); contoh Nomen lain menggantikan domain dalam contoh dengan domain sendiri.

## scope dan risiko

Halaman kebenaran disusun mengikut tahap risiko: scope berisiko rendah ditandakan secara lalai, yang sederhana dan tinggi tidak, dan pengguna perlu menandakannya sendiri; jika risiko sederhana atau tinggi ditandakan, satu pengesahan lagi muncul sebelum dihantar.

| scope | Risiko | Apa yang diberi |
| --- | --- | --- |
| `openid` | rendah | Sentiasa diberi, hanya `sub` |
| `profile` | rendah | Nama pengguna, nama paparan, avatar |
| `email` | sederhana | E-mel yang disahkan |
| `gender` | sederhana | Jantina |
| `birthdate` | sederhana | Tarikh lahir, `YYYY-MM-DD` |
| `country` | sederhana | Negara / wilayah (`ISO 3166-1 alpha-2`) |
| `bot.keys` | tinggi | Menerbitkan kunci Bot bagi pihak pengguna; kunci boleh menulis bagi pihaknya |

Tahap diubah dalam `scope_risks` di `config/app.php`, hanya `low` / `medium` / `high` diterima; scope yang ditambah plugin dikira `high` jika tidak mengisytiharkan risiko. Jika selepas perubahan senarai scope dalam dokumen penemuan tidak turut dikemas kini, kekurangannya di sini.

Di tapak dengan `quick-central-login` dipasang, aplikasi pihak pertama melangkau pengesahan sepenuhnya — itu direka atas dasar "aplikasi ini milik tapak itu sendiri"; satu-satunya petunjuk untuk pengguna tinggal `spicallogin` dalam panggil balik.

## Titik akhir

| Alamat | Kegunaan |
| --- | --- |
| `/.well-known/openid-configuration` | Dokumen penemuan: titik akhir, scope, algoritma tandatangan; klien piawai biasanya membaca ini sahaja |
| `/oidc/jwks.json` | Kunci awam tandatangan `id_token` (RS256), dengan `kid` |
| `/oauth/authorize` | Halaman kebenaran (dikongsi antara OAuth dan OIDC) |
| `/oauth/token` | Menukar kod kebenaran dengan token, memperbaharui token |
| `/api/userinfo` | Membaca maklumat pengguna (Bearer) |
| `/api/token-info` | Memeriksa sama ada token sah |
| `/oauth/revoke` | Membatalkan token |

`issuer` dalam dokumen penemuan diambil daripada `base_url`; pihak penyepadu mengesahkan `iss` berdasarkan itu.

**nginx mesti membenarkan `/.well-known/` melalui**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Simptom kekurangannya: "dokumen penemuan memberi 404, titik akhir lain normal" — mudah disilap sebagai OIDC tidak dilaksanakan.

## Aliran kod kebenaran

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

Selepas pengguna mengesahkan, dihalakan semula:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state` mesti disahkan**, jika tidak ia CSRF.
- **`spicallogin` hanyalah tanda "log masuk pantas"**; jangan bandingkan nilainya (berbeza antara tapak), anggap sebagai petunjuk apabila melihatnya.
- `code` sah selama **10 minit** dan terbatal serta-merta selepas satu penggunaan.

Menukar dengan token:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

Anda juga boleh meletakkan `client_id` / `client_secret` dalam borang; kedua-duanya disokong. Respons:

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

| Jenis | Tempoh sah |
| --- | --- |
| Kod kebenaran | 10 minit |
| access\_token | 1 jam |
| refresh\_token | 180 hari; **sekali diperbaharui, yang lama terus terbatal** |

Token hanya disimpan sebagai hash; selepas diterbitkan, tapak sendiri pun tidak dapat mendapatkan teks asal. Pembatalan menggunakan `POST /oauth/revoke` (`token` + pilihan `token_type_hint=access_token|refresh_token`), sentiasa membalas 200. Pengesahan klien: `client_id` + `client_secret` (klien rahsia) atau hanya `client_id` (klien awam), juga dengan Basic.

Apabila diperbaharui, tempoh sah `refresh_token` baharu dikira semula dari 180 hari.

## id\_token

`id_token` ialah JWT ditandatangani RS256, `kid`-nya sepadan dengan JWKS.

| claim | Bila wujud | Keterangan |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | sentiasa | `aud` ialah client\_id; `exp` mengikut `access_token_ttl` |
| `nonce` | apabila permintaan kebenaran membawa `nonce` | Ditulis semula seperti asal; klien membandingkannya sendiri |
| `preferred_username` / `name` / `picture` | apabila scope mengandungi `profile` | `picture` ialah alamat mutlak |
| `email` / `email_verified` | apabila scope mengandungi `email` |  |
| `gender` | apabila scope mengandungi `gender` | Nilai ditentukan oleh `config/genders.php` |
| `birthdate` | apabila scope mengandungi `birthdate` | `YYYY-MM-DD`; jika tidak diisi, claim ini tidak keluar |
| `country` | apabila scope mengandungi `country` | `ISO 3166-1 alpha-2` |

**`sub` adalah pada peringkat aplikasi**: orang yang sama mendapat `sub` berbeza dalam aplikasi berbeza, dan ia nilai yang sama yang dikembalikan `/api/userinfo`. Untuk mengaitkan merentas aplikasi perlu cara lain.

Apabila token diperbaharui, `id_token` turut diterbitkan semula, tetapi `nonce` tidak ditulis lagi (spesifikasi hanya memintanya pada langkah kod kebenaran).

## Kunci tandatangan

RSA 2048 dijana pada penggunaan pertama dan disimpan dalam `data/oidc-key.json` (0600, tidak masuk repositori, tidak masuk pakej keluaran).

- **Memadam fail ini sama dengan menukar kunci**: pihak penyepadu yang menyimpan cache JWKS perlu mengambilnya semula, dan setiap id\_token yang telah diterbitkan gagal pengesahan.
- Berkongsi kunci merentas beberapa mesin memerlukan perkongsian `data/`.
- Tanpa openssl, `jwks.json` mengembalikan senarai kosong dan `/oauth/token` tidak menerbitkan `id_token`; selebihnya berjalan normal.

## Mengesahkan id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**Jangan hanya membaca payload tanpa mengesahkan tandatangan**: `id_token` ialah JWT, payloadnya base64 — sesiapa pun boleh mengubahnya.

## Maklumat pengguna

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

Medan diberi mengikut scope: `openid` memberi `sub`; `profile` memberi `username` / `display_name` / `avatar`; `email` memberi `email` / `email_verified`; `gender` memberi `gender`; `birthdate` memberi `birthdate` (`YYYY-MM-DD`). Jika dua yang terakhir tidak diisi, `null` dikembalikan dan pihak penyepadu boleh membersihkan nilai lama berdasarkan itu. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` mungkin laluan relatif dalam tapak**; tambahkan alamat tapak di hadapannya sebelum digunakan.
- **`sub` adalah pada peringkat aplikasi**; jangan gunakannya untuk mengenal pasti orang yang sama merentas aplikasi.

|  | id\_token | userinfo |
| --- | --- | --- |
| Bentuk | Token bertandatangan sekali guna | Perlu dipanggil dengan Bearer setiap kali |
| `picture` | Alamat mutlak | `avatar` ialah laluan relatif dalam tapak |
| Penyesuaian claim | Hook `oidc.claims` | Hook `userinfo.claims` |

Dua hook tidak berkaitan: `oidc.claims` hanya mempengaruhi id\_token.

## Had kadar

| Titik akhir | Had (setiap IP peminta) |
| --- | --- |
| `/oauth/token` | 30 kali / minit |
| `/api/userinfo` | 60 kali / minit |
| `/api/token-info` | 30 kali / minit |

Melebihi had membalas 429, dengan pengepala respons `Retry-After`. **Untuk panggilan antara pelayan, jangan tukar token untuk setiap pengguna**; cache access\_token sehingga tamat tempoh.

## Ralat

Format seragam:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Punca biasa |
| --- | --- |
| `invalid_client` | client\_id / secret salah, atau kaedah pengesahan tidak betul |
| `invalid_grant` | Kod tamat, telah digunakan, atau redirect\_uri tidak sepadan |
| `invalid_request` | Parameter kurang, atau `response_type` salah |
| `invalid_scope` | Meminta scope yang tidak ditandakan |
| `rate_limited` | Had kadar tercetus |

`redirect_uri` tidak sepadan ialah kes paling biasa. Semasa menyahpepijat, cetak kedua-dua alamat dan bandingkan aksara demi aksara, beri perhatian kepada garis miring akhir, http/https dan nombor port.

## Ujian

Tanpa akaun sebenar sebahagian besar boleh disahkan:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

Jika struktur betul dan `kid` sepadan dengan kunci awam, rantaian tandatangan berfungsi. Log masuk sebenar masih memerlukan pengguna meluluskan kebenaran (mungkin juga pengesahan dua langkah).

## Perangkap

- **Proksi songsang hanya membenarkan `/oauth/*`**: dokumen penemuan memberi 404.
- **Cloudflare menyimpan cache `/.well-known/*`**: selepas penggiliran kunci, pihak penyepadu masih mendapat yang lama. Beri laluan ini cache pendek.
- **`iss` dan `base_url` tidak sepadan**: domain ditukar tetapi `base_url` tidak, jadi pengesahan `iss` semua pihak penyepadu gagal.
- **Kebenaran fail kunci persendirian**: `data/oidc-key.json` mesti 0600 dan pemiliknya `www`.
- **Satu garis miring lebih dalam `redirect_uri`**: menukar kod kebenaran dengan token terus gagal dengan `invalid_grant`.

## Senarai semak

- [ ] Dokumen penemuan membalas 200 dan `issuer` ialah alamat yang betul
- [ ] `jwks.json` mempunyai `kid`
- [ ] nginx membenarkan `/.well-known/` melalui
- [ ] `data/oidc-key.json` ada dalam sandaran
- [ ] `state` telah disahkan
- [ ] Tandatangan disahkan dan `iss` / `aud` / `exp` / `nonce` telah disemak
- [ ] `sub` digunakan sebagai kunci utama pengguna, bukan e-mel
- [ ] `refresh_token` disimpan dan "yang lama terbatal" dikendalikan
- [ ] Token dicache sehingga tamat tempoh, tidak ditukar pada setiap permintaan
