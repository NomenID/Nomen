<h1>Panel Administrasi</h1>

`/admin` adalah pintu masuk panel administrasi. Antarmukanya berupa aplikasi satu halaman Vue, data mengalir melalui `/api/admin/*`, tetapi **halaman plugin tetap dikembalikan sebagai HTML dari server**, lalu disisipkan ke dalam panel oleh shell.

## Bilah samping

| Menu | Alamat | Fungsinya |
| --- | --- | --- |
| Ringkasan | `/admin` | Statistik, versi, aktivitas terbaru, status plugin |
| Izin | `/admin/permissions` | Kisi grup × kapabilitas, sakelar tiga keadaan: izinkan / tolak / default |
| Beranda | `/admin/homepage` | Mode beranda, judul, tombol, tautan bawah |
| Pengguna | `/admin/users` | Daftar, pencarian, aktif/nonaktif, ubah peran, tetapkan grup, lihat detail |
| Aplikasi | `/admin/apps` | Aplikasi OAuth: buat, ubah, reset secret, hapus |
| Metode masuk | `/admin/identities` | Sakelar lima metode masuk, metode masuk default, metode verifikasi dua langkah, kelola penyedia pihak ketiga |
| Titik mount | `/admin/mounts` | Alamat publik yang ditempati plugin, jalurnya bisa diubah |
| Permintaan pemulihan | `/admin/recovery` | Tinjauan permintaan |
| Log aktivitas | `/admin/logs` | Catatan masuk dan tindakan, bisa diekspor ke CSV |
| Pengaturan | `/admin/settings` | Kebijakan verifikasi dua langkah, backend cache dan pembersihannya, sakelar API situs |
| Dari plugin | `/admin/<slug>` | Halaman yang didaftarkan plugin, digantung di bawah grup seperti "Konten" |

Halaman plugin didaftarkan melalui `adminPages` atau `Admin::page()`; teks menu dan grupnya diberikan oleh plugin.

Menu hanya muncul jika kapabilitas terkait ada (misalnya tanpa `users.manage` "Pengguna" tidak terlihat), tetapi penyaringan sebenarnya ada di API: setiap `/api/admin/*` memasang middleware `can:<kapabilitas>` sendiri. Lihat [Model izin](internals/permissions.nomen).

## Halaman izin

Kisi grup dan kapabilitas. Barisnya grup, kolomnya kapabilitas (yang inti sudah ada, yang didaftarkan plugin muncul otomatis).

- Siklus tiga keadaan dalam sel: default → izinkan → tolak → default. **Tolak selalu mengalahkan izinkan**, juga saat beberapa grup berjalan bersamaan.
- "Default" berasal dari `config/permissions.php`; aturan yang diklik ditulis ke tabel `group_rules`; sel bertitik berarti sudah ditimpa aturan database.
- Grup implisit (`*` / `user`) hanya ditampilkan; tidak bisa ditetapkan atau diubah aturannya.
- Mengubah grup `administrator` menjadi "tidak boleh apa-apa" pun bisa disimpan — itu kebebasan pemilik situs; setelahnya hanya bisa `php bin/nomen group:assign <akun> administrator` untuk menyelamatkan.

## Halaman pengguna

- Daftar ditampilkan menurut UNID — **id inkremental tidak muncul di antarmuka**.
- Bisa mencari nama pengguna / email / UNID.
- "Pengguna baru" langsung membuat akun: nama pengguna, email, nama tampilan, kata sandi (dikosongkan = dibuat otomatis); negara / wilayah, tanggal lahir, jenis kelamin semuanya opsional. Akun yang dibuat admin dianggap sudah aktif, tidak perlu lagi menerima email verifikasi.
- Jika email dikosongkan, `nama pengguna@0user.nomenid.org` dipakai sebagai alamat pengganti (kolom email OAuth tidak boleh kosong), dan alamat ini otomatis diperlakukan sebagai "tidak pernah mengirim".
- Saat membuat akun bisa mencentang "email ini dianggap aktif, tetapi tidak akan pernah dikirimi email". Setelah dicentang `users.email_send_disabled = 1`, **email apa pun di seluruh situs tidak akan dikirim lagi ke alamat ini** (`Email::sendDetailed()` memblokirnya secara terpusat), cocok untuk alamat uji yang tidak ada. Saat pengguna mengganti dan memverifikasi email baru sendiri, tanda ini otomatis dihapus; admin juga bisa menyalakan/mematikan manual di halaman detail.
- Tindakan satu baris: nonaktif / aktifkan, jadikan admin / batalkan admin. Kedua tindakan ini memicu hook `admin.user.status_changed` dan `admin.user.role_changed`.
- Halaman detail: profil, daftar email, perangkat, status dua langkah, ikatan pihak ketiga, **grup izin** (centang lalu simpan, memicu `admin.user.groups_changed`), aktivitas terbaru.
- Di halaman detail bisa **mereset kata sandi**: isi kata sandi baru atau kosongkan untuk dibuat otomatis, dan bisa mencentang "kirim kata sandi baru ke emailnya". Jika email ditandai tidak pernah dikirim, atau akun tidak punya alamat yang tersedia, tidak dikirim — antarmuka menjelaskan alasannya. Reset mencabut semua token OAuth akun dan sesi lainnya.
- Dropdown **verifikasi dua langkah** di halaman detail bisa memilih "jangan pernah aktifkan" (`users.two_factor_disabled = 1`). Ini mengalahkan kebijakan situs, cocok untuk akun yang emailnya berupa alamat pengganti dan tidak bisa menerima kode verifikasi; saat pengguna mengubah kebijakan di pengaturan, penimpaan ini hilang.
- **Hapus akun** hanya muncul di halaman detail, dan hanya untuk akun biasa dalam 7 hari setelah dibuat (tidak bisa menghapus diri sendiri atau admin lain). Sebelum menghapus, nama pengguna, email, negara, tanggal lahir, jenis kelamin ditulis ke log aktivitas (`admin.user_delete`), lalu sesuai alur penghapusan dibersihkan tabel runtime tanpa foreign key; hook `user.deleted` tetap terpicu seperti biasa.
- Nama kolom ekspor CSV adalah "ID / ID operator / ID target", nilainya semua UNID.

## Halaman aplikasi

Membuat aplikasi harus diisi: nama, alamat callback (lebih dari satu, masing-masing baris baru), scopes, dan apakah PKCE dipaksakan.

- `client_secret` **hanya ditampilkan sekali**; setelahnya hanya bisa direset.
- Mereset secret membuat secret lama langsung tidak berlaku.
- Menghapus aplikasi **tidak mencabut token yang sudah diterbitkan** (token kedaluwarsa dengan sendirinya).

## Log aktivitas

Mencatat login, ganti kata sandi, tindakan administrasi, perubahan verifikasi dua langkah, dan sebagainya. Bisa difilter menurut tindakan, kategori, dan waktu.

**Jangan menulis nilai sensitif ke dalamnya**: kata sandi, token, kunci semua tidak boleh; log akan diekspor dan dicadangkan. `ActivityLog` punya daftar hitam kolom, plugin juga harus menghindarinya saat menulis log.

## Halaman pengaturan

| Bagian | Yang bisa diubah |
| --- | --- |
| Verifikasi dua langkah saat masuk | `off` / `new_device` / `every_login` |
| Cache | `auto` / `redis` / `file` / `db`, dan "bersihkan cache" (hanya prefix situs ini) |
| API situs | Sakelar utama |
| Beranda | Mode, judul, subjudul, tombol, tautan |
| Metode masuk | Sakelar lima metode, metode masuk default, metode verifikasi dua langkah |

Perubahan berlaku langsung (disimpan di `site_settings`, dibaca dari database pada permintaan berikutnya).

## Permintaan pemulihan

Halaman tinjauan menampilkan data yang diisi pengguna, bukti pendukung, hasil perbandingan dengan database, dan faktor yang tersedia pada akun. Setelah disetujui, tautan sekali pakai dikirim.

Detail di [Pemulihan akun](recovery.nomen).

## Titik buta

- **Panel tidak menampilkan id inkremental**: saat penelusuran masalah gunakan UNID, jangan mencocokkan id di database.
- **Gaya halaman plugin**: pakai kelas `a-*`, jangan menulis gaya sendiri (akan bentrok dengan tema panel).
- **Panel tidak diadaptasi untuk ponsel**: di HP sekadar bisa dipakai; operasi serius tetap di desktop.
- **Multibahasa panel**: antarmuka tetap bahasa Mandarin (`tIn('zh-hans', ...)`). Ini desain yang disengaja, bukan kekurangan terjemahan.
- **Cache panel**: `/api/admin/*` tidak di-cache, setiap kali data real-time.

## Daftar periksa

- [ ] Minimal dua akun admin (satu terkunci masih ada satu lagi)
- [ ] Permintaan pemulihan punya alur tinjauan yang jelas (siapa yang meninjau, seberapa cepat)
- [ ] Log aktivitas punya kebijakan retensi (jangan membengkak tanpa batas)
- [ ] Halaman plugin tampil normal di panel
