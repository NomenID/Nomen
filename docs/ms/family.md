<h1>Keluarga dan Penjagaan</h1>

Direka untuk akaun bawah umur: satu kumpulan keluarga, beberapa penjaga, dan akaun yang dijaga. **Dimatikan secara lalai**; untuk menggunakannya, hidupkan dahulu `guardians` dalam `app.features` pada `config/installed.php` (atau `FEATURE_GUARDIANS=1`).

## Apa yang bertambah selepas dihidupkan

| Keupayaan | Keterangan |
| --- | --- |
| Penentuan umur persetujuan | Menentukan sama ada pendaftar di bawah umur mengikut negara semasa pendaftaran (`config/consent-age.php`) |
| Persetujuan ibu bapa | Akaun bawah umur sama ada mempunyai e-mel yang disahkan atau pengesahan ibu bapa (`consent_at`) |
| E-mel ibu bapa | Alamat ibu bapa boleh menerima e-mel pengesahan bagi pihak anak |
| Halaman keluarga | `/family`, untuk mengurus ahli, jemputan, dan pemutusan hubungan |

Jadual umur adalah mengikut negara; negara yang tidak disenaraikan menggunakan `default` (16). Nilai-nilai itu ialah dasar produk; asas undang-undang ditulis dalam `config/consent-age-sources.php`.

## Data

```
family_groups    家庭组（有 unid）
family_members   成员：谁是谁的监护人、邀请状态、关系是否已解除
```

Satu akaun bawah umur tergolong dalam satu kumpulan keluarga; seorang penjaga boleh berada dalam beberapa kumpulan. **Memutuskan hubungan bukan memadam baris**, tetapi menandakan masa, meninggalkan jejak audit.

## Halaman dan antara muka

| Laluan | Fungsi |
| --- | --- |
| `/family` | Halaman keluarga: senarai ahli, jemputan yang belum diproses |
| `POST /family/invite-parent` | Menjemput ibu bapa |
| `POST /family/accept` | Menerima jemputan |
| `POST /family/guardian/add` | Menambah penjaga |
| `POST /family/child/create` | Mencipta akaun anak |
| `POST /family/child/profile` | Ibu bapa menukar jantina / tarikh lahir anak |
| `POST /family/claim`、`/claim/send` | Menuntut (mengikat akaun anak kepada keluarga semasa) |
| `POST /family/leave` | Meninggalkan kumpulan keluarga |
| `POST /family/release` | Memutuskan hubungan penjagaan |
| `POST /family/child/reset`、`/reset/send` | Menetapkan semula kata laluan anak |
| `GET /family/child/status` | Status akaun anak |

## Hubungan dengan pintu pengesahan

«Pintu pengesahan e-mel» selepas log masuk membenarkan dua keadaan:

1. `users.email_verified = 1` (e-mel sendiri telah disahkan);
1. `FamilyHelper::guardianConfirmed($userId)` benar (ibu bapa telah mengesahkan).

Jadi akaun anak boleh tidak mempunyai e-mel langsung dan tetap mencapai penggunaan biasa melalui laluan ibu bapa. **Ini juga bermaksud akaun yang disahkan oleh ibu bapa boleh melangkau pengesahan e-mel** —ini disengajakan; jika tidak, kanak-kanak bawah umur tidak dapat menggunakan perkhidmatan ini.

## Menyemak hubungan penjagaan dalam pemalam

Jangan tulis SQL sendiri:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper` juga mempunyai `childMembership()`, `guardianConfirmed()`, dan `createUnclaimedGroup()`.

## Perangkap

- **Suis ciri hanya menentukan hidup/mati, tidak mengubah hasil penilaian**: selepas dihidupkan, umur persetujuan masih dikira mengikut `consent-age.php` dan tidak dilonggarkan hanya kerana ciri dihidupkan.
- **Akaun anak «tiada e-mel» ialah keadaan normal**: jangan andaikan dalam pemalam bahawa setiap akaun mempunyai e-mel.
- **E-mel ibu bapa dan akaun ibu bapa bukan perkara yang sama**: ibu bapa mungkin tidak mempunyai akaun, hanya alamat penerima surat.
- **Pemutusan penjagaan berkuat kuasa serta-merta**: selepas diputuskan, akaun anak kembali kepada keadaan «mesti mengesahkan e-mel sendiri» dan mungkin diarahkan ke halaman pengaktifan.
- **Jadual umur persetujuan perlu diselenggara**: ubah apabila undang-undang berubah, dan mulakan semula selepas perubahan (PHP membaca semula fail konfigurasi).

## Senarai semak

- [ ] `features.guardians` dihidupkan
- [ ] `consent-age.php` mengandungi umur untuk negara sasaran
- [ ] Ibu bapa boleh menerima e-mel jemputan (SMTP berfungsi)
- [ ] Ibu bapa boleh mengesahkan akaun anak, selepas itu ia berfungsi seperti biasa
- [ ] Tingkah laku selepas pemutusan penjagaan mengikut jangkaan
