<h1>E-mel dan Notifikasi</h1>

E-mel mempunyai dua kegunaan: **berkaitan akaun** (pengaktifan, pemulihan, kod pengesahan dua faktor) dan **salinan e-mel untuk notifikasi dalam tapak**. Apabila SMTP tidak dikonfigurasikan, kedua-duanya dilangkau secara senyap——fungsi tidak rosak, cuma pengguna tidak menerimanya.

Cara mengonfigurasi SMTP dan menyediakan SPF/DKIM, lihat [E-mel (SMTP)](integrate/smtp.nomen). Halaman ini menerangkan mekanisme e-mel dan notifikasi dalaman tapak.

## Templat e-mel

| E-mel | Pencetus | Templat |
| --- | --- | --- |
| Pengaktifan | Selepas pendaftaran | Terbina dalam, butang menunjuk ke `/activate` |
| Pengesahan pertukaran e-mel | Pengguna menambah/menukar e-mel | Terbina dalam |
| Tetapan semula kata laluan | Permintaan pengguna | Terbina dalam |
| Kod pengesahan dua faktor | Log masuk memerlukan faktor kedua dan e-mel dipilih | Terbina dalam (teks pendek) |
| Tiket pemulihan diluluskan | Diluluskan oleh admin | Terbina dalam, butang menunjuk ke pautan sekali guna |
| Peringatan tiket baharu untuk admin | Ada aduan baharu | Terbina dalam, dirumus mengikut tetingkap |
| E-mel notifikasi | Selepas notifikasi dalam tapak disimpan | Mengikut kandungan notifikasi |

Semua e-mel melalui `EmailTemplate`: pengepala seragam (nama tapak, logo), gaya butang, pengaki (jenama + e-mel sokongan). **Nama tapak, logo dan alamat semuanya diambil daripada konfigurasi jenama**, jangan tulis mati dalam templat.

Awalan subjek ialah `EmailTemplate::subjectPrefix()`, dengan format `[Nama tapak] subjek`.

## Apa yang boleh dikawal oleh pengguna

| Tetapan | Disimpan di mana |
| --- | --- |
| Suis kategori notifikasi | `user_notification_settings` |
| Alamat e-mel | `user_emails` (e-mel utama menentukan alamat penerima) |

Tiada rekod bermakna mengikut lalai (hantar). Pengguna mengubahnya di `/settings/notifications`.

## Kategori notifikasi

Notifikasi dalam tapak terbahagi kepada tiga kategori (`NotificationHelper::CATEGORY_LABELS`):

| Jenis | Penerangan |
| --- | --- |
| Notifikasi sistem penting | Berkaitan keselamatan, **tidak dipengaruhi oleh suis pengguna** |
| Notifikasi sistem umum | Jenis pengumuman tapak |
| Interaksi sistem | Seseorang menyebut anda, perkara anda diproses, dsb. |

Notifikasi penting tidak boleh dimatikan——mematikannya bermakna pengguna akan terlepas mesej seperti「kata laluan anda telah ditukar」.

## Kawalan kadar penghantaran

| Senario | Kawalan kadar |
| --- | --- |
| Penghantaran semula e-mel pengaktifan | `email_verify_last_sent_at`, alamat yang sama hanya dihantar sekali dalam masa singkat |
| Peringatan tiket baharu untuk admin | `admin_notify_window` (lalai 86400 saat = maksimum satu setiap hari) |

Peraturan peringatan tiket: apabila **tiket pertama** masuk dalam tetingkap, satu ringkasan dihantar serta-merta; tiket berikutnya dalam tetingkap hanya disimpan tanpa dihantar, dan dihantar bersama apabila tetingkap seterusnya dibuka.

## Alamat yang diblokir

`config/email-policy.php` menyekat domain rizab dan TLD rizab (`example.com`, `.test`, `.invalid` dan seumpamanya). Semua yang diblokir menerima **mesej yang sama**, tanpa membezakan sebab mengikut domain.

Untuk menambah domain yang anda tidak mahu terima:

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Menyelesaikan masalah e-mel tidak terhantar

1. Periksa sama ada `smtp.host` dalam `.env` / `installed.php` kosong.
1. Cari `SMTP` atau `mail` dalam log ralat, lihat hasil sambungan dan kod ralat.
1. Cuba sekali secara berasingan dari baris arahan dengan `swaks` (perintahnya ada dalam [SMTP](integrate/smtp.nomen)).
1. Penerima masuk ke folder spam? Periksa SPF / DKIM / DMARC.

**Halaman sentiasa memaparkan「Dihantar」**, tidak kira sama ada ia benar-benar dihantar——ini untuk mengelakkan penggunaan「kejayaan penghantaran」untuk mengesan sama ada e-mel wujud. Jadi hanya boleh dinilai melalui log.

## Mengubah templat e-mel

Templat teras berada dalam `src/EmailTemplate.php` (struktur) dan badan e-mel setiap pengawal. Untuk mengubah teks, gunakan kekunci `t()`, jangan ubah string secara langsung: e-mel juga perlu mengikut bahasa.

```php
$subject = t('Your password was changed');
```

## Perangkap

- **`from_email` tidak sepadan dengan akaun SMTP**: ditolak oleh pihak penerima.
- **Pautan relatif dalam e-mel**: pengguna membukanya menjadi `http://localhost/...`. Sentiasa gunakan `base_url` untuk membina alamat mutlak.
- **Lampiran besar**: jangan masukkan bahan bukti dalam e-mel, hantar pautan sahaja.
- **Maklumat sensitif dalam e-mel notifikasi**: e-mel boleh diteruskan; badan notifikasi hanya tulis「apa yang berlaku」, jangan tulis butiran.

## Senarai semak

- [ ] SMTP dikonfigurasikan dan satu e-mel diterima melalui alamat sebenar
- [ ] Awalan subjek menunjukkan nama tapak, bukan nilai lalai
- [ ] Pautan dalam e-mel adalah alamat mutlak dan boleh dibuka
- [ ] Notifikasi penting tidak dimatikan oleh suis pengguna
- [ ] Domain yang diblokir ditambah mengikut keperluan
- [ ] Tiada kegagalan pengesahan SMTP dalam log ralat
