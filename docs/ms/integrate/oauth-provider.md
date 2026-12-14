<h1>Menyambung pembekal identiti luaran</h1>

Selain GitHub / Google / Microsoft / CaelLabID yang terbina dalam, anda boleh menyambung mana-mana pembekal OAuth2 standard. Konfigurasi diubah dalam bahagian admin "Kaedah log masuk", bukan ditulis dalam kod.

## Membuatnya di bahagian admin

Bahagian admin → "Kaedah log masuk" → Pembekal baharu. Medan:

| Medan | Penerangan |
| --- | --- |
| slug | Digunakan dalam URL. `/auth/<slug>/redirect` |
| Nama | Teks pada butang; tulis frasa Inggeris asal (ia melalui `t()`) |
| Jenis | Pada masa ini hanya `oauth2` |
| URL kebenaran | Tempat pelayar dialihkan |
| URL token | Tempat token ditukar |
| URL maklumat pengguna | Tempat profil diambil |
| URL senarai e-mel | Pilihan; digunakan untuk mengambil berbilang e-mel |
| scopes | Dipisahkan dengan ruang, cth. `read:user user:email` |
| Pemetaan medan | Kekunci JSON mereka yang mana ialah ID unik / e-mel / nama paparan / avatar |
| Kaedah pengesahan token | `post` (lalai) atau `basic` |

**URL panggil balik ialah format tetap dalam tapak**; ia dipaparkan secara langsung pada halaman pengurusan dengan butang salin:

```
https://laman-anda/auth/<slug>/callback
```

Masukkan ia ke dalam bahagian admin aplikasi pihak lain. Ia mesti padan **sebait demi bait**, termasuk http/https dan garis condong di hujung.

## Pratetap

URL dan pemetaan medan keempat-empat pembekal dipratetap dalam `config/identity-providers.php` dan akan terisi apabila anda mencipta satu di bahagian admin. Mengedit fail ini hanya mempengaruhi nilai awal **semasa mencipta**; yang telah dicipta di bahagian admin mengikut pangkalan data.

| Pratetap | Nota pemetaan medan |
| --- | --- |
| GitHub | `subject_field: id`; e-mel perlu diambil secara berasingan melalui `emails_url` |
| Google | Ada `email_verified` |
| Microsoft | Menggunakan `sub` sebagai ID, bukan `id` |
| CaelLabID | `avatar` ialah laluan relatif dalam tapak; perlu menambah awalan |

## Maksud sebenar pemetaan medan

JSON yang mereka kembalikan kelihatan seperti ini (contoh):

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

Pemetaan diisi seperti ini:

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` ialah **ID unik** dan mesti kekal stabil. Menggunakan e-mel sebagai ID adalah salah — e-mel boleh berubah.
- Membiarkan `email_verified_field` kosong bermakna **mempercayai e-mel yang mereka kembalikan**. Jika mereka ada tanda pengesahan (cth. `email_verified: true`), isikannya — jika tidak, e-mel yang belum disahkan pun boleh digabung secara automatik ke akaun sedia ada, iaitu laluan untuk menyamar.
- Jika medan ialah **laluan bertitik**, ia dibaca secara bersarang (seperti `user.email`); lihat petunjuk pada halaman pengurusan.

## Hanya e-mel disahkan digabung

Apabila e-mel pembekal telah **disahkan** dan sama dengan e-mel disahkan sesebuah akaun dalam tapak, ia digabung ke akaun itu; jika tidak, akaun baharu dicipta.

Peraturan ini menentukan sama ada e-mel boleh digunakan sebagai identiti merentas tapak:

- Disahkan → orang yang sama, gabung.
- Tidak disahkan → mungkin didaftar orang lain; cipta akaun berasingan, jangan gabung.

## Nyahikat dan konflik

Pengguna boleh menyahikat identiti pihak ketiga dalam "Tetapan". Selepas nyahikat akaun masih kekal; cuma tidak boleh log masuk melalui pintu masuk itu lagi.

Satu akaun boleh diikat pada beberapa pembekal. Jika dua identiti menunjuk ke e-mel yang sama tetapi salah satunya tidak pernah disahkan, masing-masing mendapat akaun sendiri — ini tingkah laku yang dijangkakan.

## Perangkap pembekal tersuai

- **PKCE**: jika pembekal memerlukan PKCE (`S256`), tanda semasa mencipta di bahagian admin; Nomen menjana dan mengesahkan verifier sendiri.
- **Kaedah pengesahan token**: GitHub menggunakan `post`; sesetengah perkhidmatan hanya menerima `Authorization: Basic`. Jika salah, anda akan dapat `invalid_client`.
- **Pemisah scope**: kebanyakannya ialah ruang. Sesetengah perkhidmatan memerlukan koma; yang itu perlu ditukar kepada implementasi tersuai.
- **URL maklumat pengguna perlu token**: Nomen akan menambah `Authorization: Bearer <token>` secara automatik.
- **Yang dikembalikan bukan JSON**: sesetengah perkhidmatan mengembalikan format borang atau memerlukan header `Accept` tertentu; yang itu perlu menulis penyesuai berasingan.

## Penyelesaian masalah

Apabila aliran log masuk tersekat, periksa dahulu domain mana pelayar tersekat padanya:

| Tersekat di | Penerangan |
| --- | --- |
| Domain mereka | Hal ehwal pihak mereka: akaun tidak log masuk, aplikasi tidak diberi kebenaran, URL panggil balik tidak didaftarkan |
| `/auth/<slug>/callback` tapak anda tetapi 500 | Pemetaan medan atau pertukaran token salah; lihat log ralat |
| Kembali ke `/login` tapak anda, log masuk tidak berjaya | `state` dalam panggil balik tidak padan, atau logik penciptaan pengguna menolak (e-mel disekat oleh dasar) |

Log akan mengandungi kod status dan badan ralat yang mereka kembalikan; ia **tidak pernah mengandungi token**.

## Senarai semak

- [ ] URL panggil balik diisi sebait demi bait dalam bahagian admin mereka
- [ ] `subject_field` menggunakan medan yang stabil
- [ ] `email_verified_field` diisi (jika mereka menyediakannya)
- [ ] scopes meminta e-mel (jika tidak anda tidak akan mendapat email)
- [ ] Pembekal ini dalam keadaan diaktifkan di bahagian admin
- [ ] Log masuk sekali dengan akaun baharu melalui mereka; sahkan kedua-dua penciptaan akaun dan log masuk berfungsi
