<h1>Keluarga dan Perwalian</h1>

Dirancang untuk akun anak di bawah umur: satu grup keluarga, beberapa wali, dan akun yang diwalikan. **Nonaktif secara bawaan**; untuk menggunakannya, aktifkan dulu `guardians` di `app.features` pada `config/installed.php` (atau `FEATURE_GUARDIANS=1`).

## Apa yang bertambah setelah diaktifkan

| Kemampuan | Keterangan |
| --- | --- |
| Penentuan usia persetujuan | Menentukan apakah pendaftar di bawah umur berdasarkan negara saat pendaftaran (`config/consent-age.php`) |
| Persetujuan orang tua | Akun di bawah umur harus memiliki email terverifikasi atau konfirmasi orang tua (`consent_at`) |
| Email orang tua | Alamat orang tua dapat menerima email konfirmasi atas nama anak |
| Halaman keluarga | `/family`, untuk mengelola anggota, undangan, dan pemutusan hubungan |

Tabel usia berdasarkan negara; negara yang tidak tercantum memakai `default` (16). Nilainya adalah kebijakan produk; dasar hukumnya tertulis di `config/consent-age-sources.php`.

## Data

```
family_groups    家庭组（有 unid）
family_members   成员：谁是谁的监护人、邀请状态、关系是否已解除
```

Satu akun di bawah umur termasuk dalam satu grup keluarga; seorang wali dapat berada di beberapa grup. **Memutus hubungan bukan menghapus baris**, melainkan menandai waktu, meninggalkan jejak audit.

## Halaman dan antarmuka

| Jalur | Fungsi |
| --- | --- |
| `/family` | Halaman keluarga: daftar anggota, undangan yang menunggu |
| `POST /family/invite-parent` | Mengundang orang tua |
| `POST /family/accept` | Menerima undangan |
| `POST /family/guardian/add` | Menambah wali |
| `POST /family/child/create` | Membuat akun anak |
| `POST /family/child/profile` | Orang tua mengubah jenis kelamin / tanggal lahir anak |
| `POST /family/claim`、`/claim/send` | Mengklaim (mengaitkan akun anak ke keluarga saat ini) |
| `POST /family/leave` | Keluar dari grup keluarga |
| `POST /family/release` | Memutus hubungan perwalian |
| `POST /family/child/reset`、`/reset/send` | Mereset kata sandi anak |
| `GET /family/child/status` | Status akun anak |

## Hubungan dengan gerbang verifikasi

«Gerbang verifikasi email» setelah masuk mengizinkan dua kasus:

1. `users.email_verified = 1` (email sendiri sudah terverifikasi);
1. `FamilyHelper::guardianConfirmed($userId)` benar (orang tua sudah mengonfirmasi).

Jadi akun anak boleh tidak punya email sama sekali dan tetap mencapai penggunaan normal melalui jalur orang tua. **Ini juga berarti akun yang dikonfirmasi orang tua dapat melewati verifikasi email** —ini disengaja; jika tidak, anak di bawah umur tidak akan bisa menggunakan layanan.

## Memeriksa hubungan perwalian di plugin

Jangan menulis SQL sendiri:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper` juga punya `childMembership()`, `guardianConfirmed()`, dan `createUnclaimedGroup()`.

## Jebakan

- **Sakelar fitur hanya menentukan aktif/tidak, tidak mengubah hasil penilaian**: setelah diaktifkan, usia persetujuan tetap dihitung menurut `consent-age.php` dan tidak dilonggarkan hanya karena fitur menyala.
- **Akun anak «tidak punya email» adalah keadaan normal**: jangan asumsikan di plugin bahwa setiap akun punya email.
- **Email orang tua dan akun orang tua bukan hal yang sama**: orang tua mungkin tidak punya akun, hanya sebuah alamat penerima surat.
- **Pemutusan perwalian langsung berlaku**: setelah diputus, akun anak kembali ke keadaan «harus memverifikasi email sendiri» dan bisa dialihkan ke halaman aktivasi.
- **Tabel usia persetujuan perlu dirawat**: ubah saat regulasi berubah, dan mulai ulang setelah diubah (PHP membaca ulang berkas konfigurasi).

## Daftar periksa

- [ ] `features.guardians` aktif
- [ ] `consent-age.php` memuat usia negara target
- [ ] Orang tua bisa menerima email undangan (SMTP berfungsi)
- [ ] Orang tua bisa mengonfirmasi akun anak, setelah itu berfungsi normal
- [ ] Perilaku setelah pemutusan perwalian sesuai harapan
