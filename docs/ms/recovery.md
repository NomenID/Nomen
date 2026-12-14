<h1>Pemulihan Akaun</h1>

Langkah terakhir selepas kehilangan kata laluan, e-mel dan pengesahan dua faktor. **Ini ialah proses semakan manual, bukan tetapan semula automatik**——reka bentuk ini disengajakan, kerana tetapan semula automatik sama sahaja dengan membuka pintu kepada kejuruteraan sosial.

## Aliran

```
Pengguna hantar rayuan  →  Tiket pending  →  Pentadbir semak
                                 ├─ Tolak → rejected (pengguna hanya nampak balasan seragam, sebab tidak didedahkan)
                                 └─ Lulus → approved, hantar pautan pemulihan sekali guna (7 hari)
                                             ↓
                                       Pengguna klik pautan → pembaikan keselamatan paksa
                                             ↓
                                      completed (kata laluan baharu + pengesahan dua faktor baharu)
```

## Bahagian pengguna

Pintu masuk: `/recovery`.

1. Isi maklumat akaun (nama pengguna, e-mel yang mungkin, tarikh lahir/jantina yang diisi semasa pendaftaran, dsb.).
1. Tinggalkan maklumat hubungan.
1. Muat naik bahan bukti (pilihan, maksimum 5 keping, 1MB setiap satu).
1. Hantar.

Selepas dihantar, pergi ke `/recovery/sent`; **mesej yang sama dipaparkan sama ada tiket itu benar-benar wujud atau tidak**——untuk mengelak ia digunakan untuk meninjau akaun.

API berkaitan:

| Laluan | Fungsi |
| --- | --- |
| `POST /recovery` | Hantar rayuan |
| `POST /recovery/upload` | Muat naik bahan bukti (disimpan sementara) |
| `GET /recovery/ticket` | Semak status tiket sendiri |
| `GET /recovery/secure` | Halaman pembaikan keselamatan yang dimasuki melalui pautan sekali guna |
| `POST /recovery/secure/finish` | Hantar kata laluan baharu / pengesahan dua faktor baharu, tamatkan mod pemulihan |

## Bahagian pentadbir

Halaman "Pemulihan" di panel pentadbir menyenaraikan tiket; anda boleh lihat:

- Maklumat yang diisi pengguna serta **hasil perbandingan dengan pangkalan data** (tarikh lahir/jantina padan atau tidak, `birth_date_match` / `gender_match`).
- Bahan bukti yang dimuat naik.
- Faktor lain yang masih tersedia untuk akaun ini (ada kata laluan atau tidak, ada e-mel disahkan atau tidak, ada TOTP atau tidak) — asas untuk menilai kebolehpercayaan.

Tindakan semakan dilakukan melalui `POST /admin/recovery/{unid}/{approve,reject}` dan sebagainya; tiket dikenal pasti dengan UNID, id auto-increment tidak didedahkan.

Selepas diluluskan, sistem menghantar e-mel yang mengandungi pautan sekali guna; pautan itu mengandungi hash token, dan **terus tidak sah selepas digunakan sekali**.

## Mod pemulihan

Selepas pengguna membuka pautan, akaun memasuki "mod pemulihan":

- Semua **halaman GET** kecuali halaman yang diperlukan untuk pembaikan akan diarahkan (302) ke `/recovery/secure`.
- POST / AJAX tidak disekat (tindakan pembaikan itu sendiri ialah POST).
- Senarai lulus: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`.

Untuk menyemak keadaan ini dalam plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // Akaun ini sedang dalam pembaikan paksa. Adakah API plugin sendiri perlu ditolak?
}
```

Selepas pembaikan selesai, status menjadi `completed` dan mod pemulihan ditarik balik.

## Data

`account_recovery_requests`:

| Medan | Keterangan |
| --- | --- |
| `unid` | Nombor luaran, digunakan dalam URL panel pentadbir |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | Hasil perbandingan antara nilai yang diisi pengguna dengan pangkalan data |
| `recovery_token_hash` | Hash token pautan sekali guna |
| `recovery_token_expires_at` | 7 hari |
| `recovery_token_used_at` | Masa token digunakan |
| `admin_note` / `reviewed_by` / `reviewed_at` | Rekod semakan |

Fail bahan bukti disimpan dalam `public/assets/recovery/`; **hanya pentadbir boleh mengakses**, jangan letak dalam direktori awam.

## Had kadar

| Perkara | Lalai |
| --- | --- |
| Hantaran rayuan setiap IP | 5 kali / jam |
| Muat naik setiap IP | 40 kali / jam |
| Pembersihan imej sementara | Dipadam jika tiada hantaran dalam 2 jam |
| Pautan sekali guna | 7 hari |

Semuanya dalam kekunci `recovery_*` di `config/app.php`.

## Perangkap

- **Direktori bahan bukti mesti boleh ditulis tetapi tidak boleh dieksekusi**: `public/assets/recovery/` tidak menerima `.php`.
- **Jangan sertakan butiran tiket dalam e-mel**: e-mel mungkin diteruskan. Hantar pautan sahaja.
- **Pautan sekali guna dipra-ambil oleh klien e-mel**: sesetengah e-mel korporat mempra-ambil pautan sehingga token terpakai. Langkah pengurangan: pautan pergi ke halaman pengesahan dahulu, token hanya benar-benar digunakan apabila butang diklik.
- **Semakan pentadbir memerlukan dua orang**: semakan seorang diri berisiko tinggi terhadap kejuruteraan sosial. Untuk laman kecil, terpaksa juga, tetapi anda perlu tahu pertukaran ini.
- **Sesi lama tidak dibersihkan selepas pemulihan selesai**: pengguna mungkin masih log masuk di penyemak imbas lain; sila bersihkan sesi lain apabila aliran pemulihan tamat.

## Senarai semak

- [ ] Halaman rayuan boleh dihantar, bahan bukti boleh dimuat naik
- [ ] Tiket kelihatan di panel pentadbir, hasil perbandingan dipaparkan dengan betul
- [ ] E-mel diterima selepas diluluskan, pautan boleh digunakan sekali sahaja
- [ ] Halaman biasa benar-benar disekat dalam mod pemulihan
- [ ] Mod pemulihan ditarik balik selepas pembaikan selesai
- [ ] Direktori bahan bukti tidak didedahkan kepada awam
