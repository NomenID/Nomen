<h1>Log Masuk Pihak Ketiga</h1>

Pengguna boleh log masuk dengan GitHub, Google, Microsoft, CaelLabID atau mana-mana pembekal yang serasi dengan OAuth2 / OIDC.

Pembekal disimpan dalam pangkalan data `identity_providers`; `config/identity-providers.php` hanyalah «pratetap semasa mencipta baharu».

## Cipta satu baharu

Panel admin → «Kaedah Log Masuk» → Tambah:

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

Maksud medan boleh dilihat dalam [Menyambung Pembekal Identiti Luaran](integrate/oauth-provider.nomen).

**URL panggilan balik (callback) adalah tetap**: `https://你的站点/auth/<slug>/callback` — ia dipaparkan secara langsung dalam borang admin dengan butang salin. Apabila diisi ke dalam panel pembekal, ia mesti sama tepat bait demi bait.

## Perincian protokol

- Aliran kod kebenaran, `state` untuk mencegah CSRF, **PKCE S256** (diaktifkan jika pembekal menyokongnya).
- Had kadar per IP peminta: `/auth/<slug>/redirect` 120 kali seminit.
- `type` ialah `oauth2` atau `oidc`; `oidc` mendapat titik akhir daripada dokumen penemuan (jika pembekal ada).
- `token_auth` ialah `post` atau `basic`; ia menentukan tempat meletakkan bukti kelayakan semasa menukar token.

## Peraturan pemautan akaun

| Situasi | Tindakan |
| --- | --- |
| Pembekal mengembalikan e-mel **disahkan** dan akaun dengan e-mel yang sama sudah wujud di tapak | Pautkan secara automatik ke akaun tersebut |
| E-mel tidak disahkan / tiada e-mel diberikan | Cipta akaun baharu (konflik nama pengguna ditambah akhiran secara automatik) |
| Akaun luaran yang sama log masuk berulang kali | Gunakan pautan sedia ada |

**Membiarkan `email_verified_field` kosong bermakna mempercayai e-mel yang dikembalikan pembekal**. Ini adalah pertukaran keselamatan: jika dibiarkan kosong, e-mel yang tidak disahkan juga boleh digabung ke dalam akaun sedia ada, yang mungkin membolehkan pemalsuan identiti. Jika pembekal memberikan tanda pengesahan, pastikan ia diisi.

## Pratetap

| Pengecam | Jenis | scope lalai | Nota |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | E-mel dalam maklumat pengguna mungkin kosong; maka `/user/emails` akan disemak tambahan |
| `google` | oidc | `openid profile email` | Menyemak `email_verified` |
| `microsoft` | oidc | `openid profile email` | Menggunakan `sub` sebagai ID, bukan `id` |
| `caellabid` | oidc | `openid profile` | `avatar` ialah laluan relatif dalam tapak; scope e-mel tidak diaktifkan secara lalai |

## Hubungan dengan suis utama kaedah log masuk

- «Log Masuk Pihak Ketiga» pada halaman «Kaedah Log Masuk» dalam panel admin ialah **suis utama**; apabila dimatikan, semua `/auth/*` mengembalikan 404.
- «Aktifkan» untuk pembekal individu hanya mengawal sama ada butang dipaparkan dan sama ada kebenaran boleh dimulakan.
- Apabila suis utama dimatikan, semakan ketersediaan tidak mengira log masuk pihak ketiga sebagai kaedah yang tersedia.

## Penyelesaian masalah

| Gejala | Punca |
| --- | --- |
| 400 `invalid_client` | client\_id / secret salah, atau `token_auth` diisi salah |
| Halaman panggilan balik 500 | Pemetaan medan salah atau pertukaran token gagal; lihat log |
| Selepas log masuk tidak digabung ke akaun sedia ada | E-mel pembekal tidak disahkan |
| Butang tidak dipaparkan | Pembekal tidak diaktifkan, atau suis utama dimatikan |
| Sentiasa diarahkan semula ke halaman log masuk | `state` tidak padan (kuki dipadam? silang domain?) |

## Senarai semak

- [ ] URL panggilan balik diisi bait demi bait ke dalam panel pembekal
- [ ] `subject_field` ialah medan yang stabil
- [ ] `email_verified_field` diisi (jika pembekal menyediakannya)
- [ ] E-mel diminta dalam scope
- [ ] Satu log masuk penuh dilakukan sekali dengan akaun baharu
