<h1>Panel Pentadbiran</h1>

`/admin` ialah pintu masuk panel pentadbiran. Antara mukanya ialah aplikasi satu halaman Vue, data melalui `/api/admin/*`, tetapi **halaman pemalam masih dikembalikan sebagai HTML oleh pelayan**, dan disisipkan ke dalam panel oleh shell.

## Bar sisi

| Menu | Alamat | Fungsinya |
| --- | --- | --- |
| Ringkasan | `/admin` | Statistik, versi, aktiviti terkini, status pemalam |
| Kebenaran | `/admin/permissions` | Grid kumpulan × keupayaan, togol tiga keadaan: benarkan / tolak / lalai |
| Laman utama | `/admin/homepage` | Mod laman utama, tajuk, butang, pautan bawah |
| Pengguna | `/admin/users` | Senarai, carian, aktif/tidak aktif, ubah peranan, tetapkan kumpulan, lihat butiran |
| Apl | `/admin/apps` | Apl OAuth: cipta, ubah, tetapkan semula secret, padam |
| Kaedah log masuk | `/admin/identities` | Suis lima kaedah log masuk, kaedah log masuk lalai, kaedah pengesahan dua langkah, pengurusan pembekal pihak ketiga |
| Titik mount | `/admin/mounts` | Alamat awam yang diduduki pemalam, laluan boleh diubah |
| Permintaan pemulihan | `/admin/recovery` | Semakan permintaan |
| Log aktiviti | `/admin/logs` | Rekod log masuk dan tindakan, boleh dieksport ke CSV |
| Tetapan | `/admin/settings` | Dasar pengesahan dua langkah, backend cache dan pembersihan, suis API tapak |
| Dari pemalam | `/admin/<slug>` | Halaman yang didaftarkan pemalam, digantung di bawah kumpulan seperti "Kandungan" |

Halaman pemalam didaftarkan melalui `adminPages` atau `Admin::page()`; teks menu dan kumpulan disediakan oleh pemalam.

Menu hanya muncul apabila keupayaan yang sepadan wujud (contohnya tanpa `users.manage` "Pengguna" tidak kelihatan), tetapi sekatan sebenar ada pada API: setiap `/api/admin/*` memasang middleware `can:<keupayaan>` sendiri. Lihat [Model kebenaran](internals/permissions.nomen).

## Halaman kebenaran

Grid kumpulan dan keupayaan. Barisnya kumpulan, kolomnya keupayaan (yang teras sudah ada, yang didaftarkan pemalam muncul automatik).

- Kitaran tiga keadaan dalam sel: lalai → benarkan → tolak → lalai. **Tolak sentiasa mengatasi benarkan**, walaupun beberapa kumpulan wujud serentak.
- "Lalai" datang daripada `config/permissions.php`; peraturan yang diklik ditulis ke jadual `group_rules`; sel bertitik bermakna telah ditindih peraturan pangkalan data.
- Kumpulan tersirat (`*` / `user`) hanya dipaparkan; tidak boleh ditetapkan atau diubah peraturannya.
- Mengubah kumpulan `administrator` menjadi "semua tidak dibenarkan" pun boleh disimpan — itu kebebasan pemilik tapak; selepas itu hanya `php bin/nomen group:assign <akaun> administrator` yang boleh menyelamatkannya.

## Halaman pengguna

- Senarai dipaparkan mengikut UNID — **id auto-increment tidak muncul pada antara muka**.
- Boleh mencari nama pengguna / e-mel / UNID.
- "Pengguna baharu" terus mencipta akaun: nama pengguna, e-mel, nama paparan, kata laluan (dikosongkan = dijana automatik); negara / wilayah, tarikh lahir, jantina semuanya pilihan. Akaun yang dicipta pentadbir dianggap aktif, tidak perlu lagi menerima e-mel pengesahan.
- Jika e-mel dikosongkan, `nama pengguna@0user.nomenid.org` digunakan sebagai alamat ganti (medan email OAuth tidak boleh kosong), dan alamat ini automatik dianggap "tidak pernah menghantar".
- Semasa mencipta akaun boleh menandakan "e-mel ini dianggap aktif, tetapi tidak akan pernah dihantar mel ke alamat ini". Selepas ditandakan `users.email_send_disabled = 1`, **sebarang mel di seluruh tapak tidak akan dihantar lagi ke alamat ini** (`Email::sendDetailed()` menyekatnya secara berpusat), sesuai untuk alamat ujian yang tidak wujud. Apabila pengguna menukar dan mengesahkan e-mel baharu sendiri, tanda ini automatik hilang; pentadbir juga boleh menukarnya secara manual di halaman butiran.
- Tindakan satu baris: tidak aktif / aktifkan, jadikan pentadbir / batalkan pentadbir. Kedua-dua tindakan ini mencetuskan hook `admin.user.status_changed` dan `admin.user.role_changed`.
- Halaman butiran: profil, senarai e-mel, peranti, status dua langkah, ikatan pihak ketiga, **kumpulan kebenaran** (tanda lalu simpan, mencetuskan `admin.user.groups_changed`), aktiviti terkini.
- Di halaman butiran boleh **menetapkan semula kata laluan**: isi kata laluan baharu atau kosongkan untuk penjanaan automatik, dan boleh menandakan "hantar kata laluan baharu ke e-melnya". Jika e-mel ditandakan tidak pernah dihantar, atau akaun tiada alamat yang tersedia, ia tidak dihantar — antara muka menerangkan sebabnya. Tetapan semula mencabut semua token OAuth akaun dan sesi lain.
- Juntai bawah **pengesahan dua langkah** di halaman butiran boleh memilih "jangan sekali-kali aktifkan" (`users.two_factor_disabled = 1`). Ini mengatasi dasar tapak, sesuai untuk akaun yang e-melnya ialah alamat ganti dan tidak dapat menerima kod pengesahan; apabila pengguna menukar dasar dalam tetapan, tindihan ini dibatalkan.
- **Padam akaun** hanya muncul di halaman butiran, dan hanya untuk akaun biasa dalam 7 hari selepas dicipta (tidak boleh memadam diri sendiri atau pentadbir lain). Sebelum memadam, nama pengguna, e-mel, negara, tarikh lahir, jantina ditulis ke log aktiviti (`admin.user_delete`), kemudian mengikut aliran pemadaman dibersihkan jadual runtime tanpa kunci asing; hook `user.deleted` tetap dicetuskan seperti biasa.
- Nama kolum eksport CSV ialah "ID / ID pengendali / ID sasaran", dan nilainya semua UNID.

## Halaman apl

Mencipta apl perlu diisi: nama, alamat callback (lebih daripada satu, setiap satu baris baharu), scopes, dan sama ada PKCE dipaksa.

- `client_secret` **hanya dipaparkan sekali**; selepas itu hanya boleh ditetapkan semula.
- Menetapkan semula secret menjadikan secret lama serta-merta tidak sah.
- Memadam apl **tidak mencabut token yang telah diterbitkan** (token luput dengan sendirinya).

## Log aktiviti

Merekod log masuk, tukar kata laluan, tindakan pentadbiran, perubahan pengesahan dua langkah dan sebagainya. Boleh ditapis mengikut tindakan, kategori dan masa.

**Jangan tulis nilai sensitif ke dalamnya**: kata laluan, token, kunci semuanya tidak dibenarkan; log akan dieksport dan disandarkan. `ActivityLog` mempunyai senarai hitam medan, pemalam juga perlu mengelakkannya semasa menulis log.

## Halaman tetapan

| Bahagian | Yang boleh diubah |
| --- | --- |
| Pengesahan dua langkah semasa log masuk | `off` / `new_device` / `every_login` |
| Cache | `auto` / `redis` / `file` / `db`, dan "bersihkan cache" (hanya prefix tapak ini) |
| API tapak | Suis utama |
| Laman utama | Mod, tajuk, subtajuk, butang, pautan |
| Kaedah log masuk | Suis lima kaedah, kaedah log masuk lalai, kaedah pengesahan dua langkah |

Perubahan berkuat kuasa serta-merta (disimpan dalam `site_settings`, dibaca daripada pangkalan data pada permintaan seterusnya).

## Permintaan pemulihan

Halaman semakan memaparkan data yang diisi pengguna, bahan bukti, hasil perbandingan dengan pangkalan data, dan faktor sedia ada akaun. Selepas diluluskan, pautan sekali guna dihantar.

Butiran di [Pemulihan akaun](recovery.nomen).

## Titik buta

- **Panel tidak memaparkan id auto-increment**: semasa menyiasat masalah gunakan UNID, jangan padankan id dalam pangkalan data.
- **Gaya halaman pemalam**: gunakan kelas `a-*`, jangan cipta gaya sendiri (akan bertembung dengan tema panel).
- **Panel tidak disesuaikan untuk mudah alih**: di telefon sekadar boleh digunakan; operasi serius tetap di desktop.
- **Pelbagai bahasa panel**: antara muka tetap dalam bahasa Cina (`tIn('zh-hans', ...)`). Ini reka bentuk yang disengajakan, bukan kekurangan terjemahan.
- **Cache panel**: `/api/admin/*` tidak dicache, setiap kali data masa nyata.

## Senarai semak

- [ ] Sekurang-kurangnya dua akaun pentadbir (satu terkunci masih ada satu lagi)
- [ ] Permintaan pemulihan mempunyai aliran semakan yang jelas (siapa menyemak, seberapa pantas)
- [ ] Log aktiviti mempunyai dasar penyimpanan (jangan membesar tanpa had)
- [ ] Halaman pemalam dipaparkan dengan normal dalam panel
