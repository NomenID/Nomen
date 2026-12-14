<h1>Masuk dengan Pihak Ketiga</h1>

Pengguna dapat masuk dengan GitHub, Google, Microsoft, CaelLabID, atau penyedia apa pun yang kompatibel dengan OAuth2 / OIDC.

Penyedia disimpan di database `identity_providers`; `config/identity-providers.php` hanyalah «prasetel saat membuat baru».

## Buat yang baru

Panel admin → «Metode Masuk» → Tambah:

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

Arti kolom dapat dilihat di [Menghubungkan Penyedia Identitas Eksternal](integrate/oauth-provider.nomen).

**URL callback sudah tetap**: `https://你的站点/auth/<slug>/callback` — ditampilkan langsung di formulir admin lengkap dengan tombol salin. Saat diisi ke panel penyedia, harus sama persis byte demi byte.

## Detail protokol

- Alur kode otorisasi, `state` untuk mencegah CSRF, **PKCE S256** (diaktifkan jika penyedia mendukungnya).
- Batas laju per IP peminta: `/auth/<slug>/redirect` 120 kali per menit.
- `type` diisi `oauth2` atau `oidc`; `oidc` mengambil endpoint dari dokumen discovery (jika penyedia memilikinya).
- `token_auth` diisi `post` atau `basic`; menentukan di mana kredensial diletakkan saat menukar token.

## Aturan penautan akun

| Situasi | Perilaku |
| --- | --- |
| Penyedia mengembalikan email **terverifikasi** dan sudah ada akun dengan email yang sama di situs | Otomatis ditautkan ke akun tersebut |
| Email tidak terverifikasi / tidak memberikan email | Buat akun baru (konflik nama pengguna otomatis diberi akhiran) |
| Akun eksternal yang sama masuk berulang kali | Gunakan tautan yang sudah ada |

**Membiarkan `email_verified_field` kosong berarti mempercayai email yang dikembalikan penyedia**. Ini adalah trade-off keamanan: jika dibiarkan kosong, email yang belum terverifikasi pun bisa digabung ke akun yang sudah ada, sehingga berpotensi mengatasnamakan orang lain. Jika penyedia memberikan tanda verifikasi, wajib diisi.

## Prasetel

| Pengenal | Tipe | scope bawaan | Catatan |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | Email di info pengguna bisa kosong; maka akan dicari lagi di `/user/emails` |
| `google` | oidc | `openid profile email` | Memeriksa `email_verified` |
| `microsoft` | oidc | `openid profile email` | Memakai `sub` sebagai ID, bukan `id` |
| `caellabid` | oidc | `openid profile` | `avatar` adalah jalur relatif dalam situs; scope email tidak aktif secara bawaan |

## Hubungan dengan saklar utama metode masuk

- «Masuk dengan Pihak Ketiga» di halaman «Metode Masuk» pada panel admin adalah **saklar utama**; jika dimatikan, semua `/auth/*` mengembalikan 404.
- «Aktifkan» untuk satu penyedia hanya mengontrol apakah tombol ditampilkan dan apakah otorisasi dapat dimulai.
- Saat saklar utama mati, pemeriksaan ketersediaan tidak menghitung masuk dengan pihak ketiga sebagai metode yang tersedia.

## Pemecahan masalah

| Gejala | Penyebab |
| --- | --- |
| 400 `invalid_client` | client\_id / secret salah, atau `token_auth` salah diisi |
| Halaman callback 500 | Pemetaan kolom salah atau pertukaran token gagal; lihat log |
| Setelah masuk tidak tergabung ke akun yang ada | Email penyedia tidak terverifikasi |
| Tombol tidak muncul | Penyedia tidak diaktifkan, atau saklar utama mati |
| Terus diarahkan kembali ke halaman masuk | `state` tidak cocok (cookie terhapus? lintas domain?) |

## Daftar periksa

- [ ] URL callback diisi byte demi byte ke panel penyedia
- [ ] `subject_field` adalah kolom yang stabil
- [ ] `email_verified_field` diisi (jika penyedia menyediakannya)
- [ ] Email diminta di scope
- [ ] Pernah masuk penuh sekali dengan akun baru
