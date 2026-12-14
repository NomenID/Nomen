<h1>Akaun dan log masuk</h1>

Semua titik masuk dan struktur data yang dilalui akaun daripada pendaftaran hingga pemadaman. Semua yang perlu diketahui oleh pengendali ada di sini.

## Aliran pendaftaran

```
Isi borang → simpan ke pending_registrations → hantar e-mel pengaktifan → klik pautan → cipta baris users → log masuk automatik
```

- Borang pertama melalui polisi e-mel (`config/email-policy.php`); domain terpelihara dan TLD terpelihara terus ditolak.
- Umur persetujuan ditentukan oleh `config/consent-age.php`; akaun di bawah ambang memerlukan penjaga.
- Akaun kekal dalam `pending_registrations` paling lama mengikut masa luput jadual `pending_registrations`; baris yang luput dibersihkan secara automatik.
- **Pautan pengaktifan mengandungi token sekali guna**; akaun hanya dicipta selepas pengesahan lulus.

Halaman pengaktifan ialah `/activate`; penghantaran semula ialah `POST /activate/send`.

## Kaedah log masuk

Lima kaedah teras; halaman «Kaedah log masuk» dalam admin boleh menghidupkan/mematikan setiap satu. Kaedah ini berada dalam `site_settings` sebagai `login.method_*`:

| Kaedah | Titik masuk | Kebergantungan |
| --- | --- | --- |
| Kata laluan | `POST /login` | tiada |
| Kod e-mel | `POST /login/send-code` → `/login/code` | SMTP + e-mel yang disahkan |
| Kunci sementara | `GET /fast-pass`, `POST /login/temp-key` | pengguna menjananya sendiri di halaman tetapan mereka dahulu |
| Biometrik | `/biometric/auth/options` → `verify` | pelayar menyokong WebAuthn dan pengguna telah mendaftar kelayakan |
| Pihak ketiga | `/auth/<slug>/redirect` | pembekal dibuat dalam admin |

Pemalam juga boleh mendaftar kaedah log masuk baharu (cangkuk `login.methods`, misalnya log masuk kod melalui titik akhir api-code). Kaedah pemalam muncul dalam «Lebih banyak pilihan log masuk» pada halaman log masuk dan, seperti kaedah teras, boleh ditetapkan sebagai lalai; pemalam yang belum mengonfigurasi titik masuknya tidak akan didaftar, jadi tiada pilihan mati yang tertinggal.

**Kaedah log masuk lalai**: halaman «Kaedah log masuk» dalam admin boleh menentukan satu (`login.default` dalam `site_settings`), dan halaman log masuk mengesyorkannya dahulu. Apabila nilai menjadi tidak sah (kaedah dimatikan, pembekal dihentikan, pemalam dimatikan), ia secara automatik jatuh kepada «kaedah teras yang aktif → kaedah pemalam».

**Biarkan sekurang-kurangnya satu kaedah yang boleh digunakan**: jika semuanya dimatikan, menyimpan memulangkan 422. Log masuk pihak ketiga dikira «boleh digunakan» hanya jika, sekurang-kurangnya ada satu pembekal yang diaktifkan.

Kaedah yang dimatikan: tidak dipaparkan pada halaman, ditolak terus oleh titik akhir, tiada jalan pintas.

## Sesi

| Senario | Tempoh sah |
| --- | --- |
| Pelawat yang belum log masuk | 2 jam (`session_lifetime`) |
| Log masuk biasa | 30 hari bergelongsor, dilanjutkan setiap lawatan (`login_ttl`) |
| Dari log masuk | paling lama 90 hari (`login_max_ttl`) |
| Menandakan «ini peranti awam» | kuki sesi pelayar, luput apabila pelayar ditutup |

**Tiada pilihan «Ingat saya»** (sejak 1.4.1). Secara lalai sesi bertahan lama; hanya peranti awam yang diturunkan — supaya semua kaedah log masuk berkelakuan sama.

`last_login_at` hanya ditulis pada titik masuk yang berjaya (`AuthController::touchLogin()`); «Tidak pernah log masuk» dalam admin bermaksud ia memang tidak pernah ditulis.

## Halaman tetapan

`/settings` mengalihkan ke `/settings/profile`. Empat subhalaman kesemuanya, boleh dicapai selepas log masuk:

| Subhalaman | Kandungan |
| --- | --- |
| `/settings/profile` | profil, avatar, maklumat akaun, keluarga |
| `/settings/security` | e-mel, kata laluan, tetapan semula kod pengesahan, pengesahan dua langkah, TOTP, kod pemulihan, biometrik |
| `/settings/access` | pengikatan log masuk pihak ketiga, peranti aktif, kunci sementara, semua peranti |
| `/settings/prefs` | bahasa, penampilan, notifikasi |

`/settings#sec-xxx` lama dipetakan ke sauh subhalaman yang sepadan; pengikatan OAuth kembali ke `/settings/access#sec-identities`.

Titik akhirnya masih sama, dikumpulkan mengikut fungsi:

| Fungsi | Alamat |
| --- | --- |
| Profil (nama paparan, bio) | `POST /settings/profile` |
| Avatar | `POST /settings/avatar` |
| Kata laluan | `POST /settings/password` (kod pengesahan boleh dihantar menggantikan kata laluan lama) |
| Pengurusan e-mel | `/settings/emails/{add,primary,remove,resend,verify}` |
| Peranti | `POST /settings/devices/revoke`, `revoke-all` |
| Biometrik | `/settings/biometrics`, `/delete` |
| Kunci sementara | `/settings/temp-keys`, `/generate`, `/delete` |
| Pengesahan dua langkah | `/settings/two-factor/policy`, `/2fa/*` |
| Suis notifikasi | `POST /settings/notifications` |
| Bahasa | `POST /settings/locale` |
| Skin | `POST /settings/skin` |
| Pengikatan pihak ketiga | `POST /settings/identities/unlink` |

## Pelbagai e-mel

Satu akaun boleh membawa beberapa e-mel, salah satunya utama:

- E-mel utama menentukan alamat lalai untuk log masuk dan notifikasi.
- `users.email` ialah **medan lama**; data sebenar berada dalam `user_emails`.
- Menukar e-mel utama memerlukan pengesahan alamat baharu; pertukaran hanya berlaku selepas pengesahan.
- Menukar e-mel berlaku dalam dua langkah: `pending_email` menyimpan sementara alamat baharu, dan selepas pengesahan ia ditulis ke `user_emails`.

**Menilai «ada e-mel yang disahkan atau tidak» perlu melihat kedua-dua belah**: `users.email_verified` hanya meliputi e-mel utama — akaun kanak-kanak mungkin langsung tiada.

## Peranti

Peranti yang pernah log masuk direkodkan dalam `user_devices`: `device_id`, nama, IP, UA, masa pertama/kali terakhir dilihat, dan sama ada dipercayai.

- Pengguna boleh membatalkan satu peranti atau semua daripada halaman tetapan.
- `trusted_at` yang tidak kosong bermakna peranti pernah dipercayai — apabila polisi pengesahan dua langkah ialah `new_device`, peranti yang dipercayai tidak diminta faktor kedua.

## Memadam akaun

`POST /activate/delete-account`: memadam akaun dan membersihkan sesi. **Data berkaitan dikendalikan mengikut jadual**:

- E-mel, peranti, pengesahan dua langkah, kod pemulihan, kunci sementara: dipadam bersama.
- Log aktiviti, notifikasi: dikekalkan (perlu untuk audit), tetapi tidak lagi dikaitkan dengan orang tertentu.
- Pengikatan pihak ketiga: dipadam.
- Jadual pemalam sendiri: dikendalikan oleh pemalam (teras tidak tahu).

Tapak yang mahu «pembersihan penuh» juga perlu membersihkan rujukan `user_id` dalam jadual pemalam selepas memadam.

## Penyelesaian masalah

| Gejala | Punca |
| --- | --- |
| Terus dilempar ke `/activate` selepas log masuk | tiada e-mel yang disahkan langsung |
| Kata laluan betul tetapi log masuk gagal | pepper berubah (pangkalan data dan `installed.php` bukan satu set) |
| Kod pengesahan tidak diterima | SMTP belum dikonfigurasi, atau e-mel disekat oleh polisi |
| Pelayar yang sama muncul beberapa kali dalam senarai peranti | `device_id` berada dalam kuki; membersihkan kuki menjadikannya peranti baharu |
| Admin menunjukkan «Tidak pernah log masuk» | akaun itu tidak pernah melalui `touchLogin()` (laluan yang log masuk terus selepas pendaftaran dan yang klik pautan pengaktifan tetap menulisnya) |

## Senarai semak

- [ ] Sekurang-kurangnya satu kaedah log masuk dihidupkan
- [ ] SMTP berfungsi (kod e-mel dan pengaktifan kedua-duanya bergantung padanya)
- [ ] Akaun tanpa e-mel yang disahkan dihentikan di halaman pengaktifan (tidak terus boleh digunakan)
- [ ] Sesi peranti awam tidak kekal lama
- [ ] Aliran pemadaman membersihkan pengesahan dua langkah dan kod pemulihan
