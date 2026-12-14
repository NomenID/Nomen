<h1>Menghubungkan penyedia identitas eksternal</h1>

Selain GitHub / Google / Microsoft / CaelLabID bawaan, Anda juga dapat menghubungkan penyedia OAuth2 standar apa pun. Konfigurasi diubah di area admin, di «Metode masuk», dan tidak ditulis ke dalam kode.

## Membuat di area admin

Area admin → «Metode masuk» → Penyedia baru. Kolom:

| Kolom | Keterangan |
| --- | --- |
| slug | Dipakai di alamat, `/auth/<slug>/redirect` |
| Nama | Teks pada tombol; tulis frasa aslinya dalam bahasa Inggris (akan lewat `t()`) |
| Tipe | Saat ini hanya `oauth2` |
| URL otorisasi | Tempat browser dialihkan |
| URL token | Tempat token ditukar |
| URL info pengguna | Tempat profil diambil |
| URL daftar email | Opsional; dipakai saat mengambil beberapa email |
| scopes | Dipisah spasi, mis. `read:user user:email` |
| Pemetaan kolom | Kunci mana pada JSON mereka yang merupakan ID unik / email / nama tampilan / avatar |
| Metode autentikasi token | `post` (bawaan) atau `basic` |

**URL callback punya format tetap di dalam situs** dan ditampilkan langsung di halaman admin dengan tombol salin:

```
https://situs-anda/auth/<slug>/callback
```

Isikan ke area admin aplikasi lain. URL tersebut harus cocok **byte demi byte**, termasuk http/https dan garis miring di akhir.

## Prasetel

Alamat dan pemetaan kolom keempat penyedia sudah diprasetel di `config/identity-providers.php` dan muncul saat membuat di area admin. Mengubah file ini hanya memengaruhi nilai awal **saat membuat**; yang sudah dibuat di area admin mengikuti database.

| Prasetel | Poin utama pemetaan |
| --- | --- |
| GitHub | `subject_field: id`; email harus dicari terpisah lewat `emails_url` |
| Google | Menyediakan `email_verified` |
| Microsoft | Memakai `sub` sebagai ID, bukan `id` |
| CaelLabID | `avatar` adalah path relatif di dalam situs; perlu ditambah prefiks |

## Arti sebenarnya dari pemetaan kolom

JSON yang mereka kembalikan kira-kira begini (contoh):

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

Pemetaannya diisi begini:

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` adalah **ID unik** dan harus stabil. Memakai email sebagai ID itu salah — email bisa berubah.
- Membiarkan `email_verified_field` kosong berarti **mempercayai email yang mereka kembalikan**. Jika mereka punya penanda terverifikasi (mis. `email_verified: true`), isikan; jika tidak, email yang belum diverifikasi juga bisa otomatis digabung ke akun yang sudah ada, membuka celah peniruan identitas.
- Jika kolom berupa **path bertitik**, dibaca secara bertingkat (seperti `user.email`); lihat petunjuk di halaman admin.

## Hanya email terverifikasi yang digabung

Jika email penyedia **terverifikasi** dan cocok dengan email terverifikasi dari sebuah akun di situs, akun itu akan digabung ke akun tersebut; jika tidak, dibuat akun baru.

Aturan ini menentukan apakah email bisa dipakai sebagai identitas lintas situs:

- Terverifikasi → orang yang sama, gabungkan.
- Belum terverifikasi → mungkin didaftarkan orang lain; buat akun terpisah, jangan digabung.

## Melepas tautan dan konflik

Di «Pengaturan», pengguna bisa melepas identitas pihak ketiga. Setelah dilepas akunnya tetap ada; hanya saja tidak bisa lagi masuk lewat jalur itu.

Satu akun bisa terhubung ke beberapa penyedia. Jika dua identitas mengarah ke email yang sama tetapi salah satunya belum pernah diverifikasi, masing-masing mendapat akun sendiri — ini perilaku yang diharapkan.

## Jebakan penyedia kustom

- **PKCE**: jika penyedia mensyaratkan PKCE (`S256`), centang saat membuat di area admin; Nomen membuat dan memverifikasi verifier-nya sendiri.
- **Metode autentikasi token**: GitHub memakai `post`; sebagian layanan hanya menerima `Authorization: Basic`. Jika salah, muncul `invalid_client`.
- **Pemisah scope**: hampir semua memakai spasi. Beberapa layanan ingin koma; yang seperti itu perlu implementasi kustom.
- **URL info pengguna butuh token**: Nomen otomatis mengirim `Authorization: Bearer <token>`.
- **Responsnya bukan JSON**: sebagian layanan mengembalikan format formulir atau membutuhkan header `Accept` tertentu; yang seperti itu perlu adapter khusus.

## Pemecahan masalah

Saat alur masuk macet, lihat dulu di domain mana browser berhenti:

| Berhenti di | Keterangan |
| --- | --- |
| domain mereka | Urusan pihak lain: akun belum masuk, aplikasi belum diotorisasi, URL callback belum didaftarkan |
| `/auth/<slug>/callback` situs Anda tetapi 500 | Pemetaan kolom atau pertukaran token salah; periksa log error |
| Kembali ke `/login` situs Anda, masuk gagal | `state` di callback tidak cocok, atau logika pembuatan pengguna menolak (email diblokir kebijakan) |

Log berisi kode status dan body error yang mereka kembalikan; log **tidak memuat token**.

## Daftar periksa

- [ ] URL callback diisi byte demi byte di area admin mereka
- [ ] `subject_field` memakai kolom yang stabil
- [ ] `email_verified_field` diisi (jika mereka menyediakannya)
- [ ] Scope meminta email (kalau tidak, Anda tidak akan mendapatkannya)
- [ ] Penyedia dalam keadaan aktif di area admin
- [ ] Masuk sekali dengan akun baru lewat mereka; dipastikan membuat akun dan masuk keduanya berfungsi
