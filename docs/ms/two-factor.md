<h1>Pengesahan dua langkah</h1>

Dua peringkat: dasar tapak (pentadbir) dan dasar pengguna (halaman tetapan).**Kedua-duanya berkuat kuasa, yang lebih ketat yang menang**.

## Dasar tapak

Pentadbir → "Tetapan" → "Pengesahan dua langkah semasa log masuk", disimpan dalam `security.login_2fa` pada `site_settings`:

| Nilai | Perilaku |
| --- | --- |
| `off` (lalai) | Tiada langkah faktor kedua |
| `new_device` | Faktor kedua diperlukan hanya apabila peranti semasa bukan peranti dipercayai |
| `every_login` | Diperlukan pada setiap log masuk |

**Sahkan sebelum menghidupkannya**: tapak telah mengkonfigurasi SMTP, pengguna sudah menyediakan TOTP, atau sudah memautkan akaun pihak ketiga. Jika tidak, pengguna mungkin tiada langsung faktor kedua yang boleh digunakan — dalam keadaan itu sistem membenarkan laluan mereka (lihat "Degradasi" di bawah), yang bermakna sia-sia sahaja.

## Dasar pengguna

Halaman tetapan menawarkan pilihan "Peranti baharu sahaja" atau "Sahkan setiap log masuk" (`POST /settings/two-factor/policy`).

Apabila memilih "Sahkan setiap log masuk", akaun mesti mempunyai sekurang-kurangnya satu faktor kedua yang boleh digunakan; jika tidak, **backend menolak untuk menyimpannya** — untuk mengelakkan anda terkunci di luar.

Apabila dasar tapak ialah `off`, dasar pengguna tidak berkuat kuasa.

## Faktor kedua

Melalui "Kaedah log masuk" → "Kaedah pengesahan dua langkah" dalam pentadbir, anda boleh mematikan satu kategori untuk seluruh tapak; semuanya dihidupkan secara lalai. Faktor hanya muncul apabila akaun benar-benar memilikinya. Kod pemulihan tidak terjejas oleh suis dan sentiasa kekal sebagai sandaran.

Jenis yang telah digunakan sebagai faktor pertama tidak akan muncul lagi (log masuk dengan kata laluan tidak akan meminta kata laluan pada langkah kedua; log masuk dengan GitHub tidak akan menawarkan GitHub lagi).

| Faktor | Syarat | Lokasi |
| --- | --- | --- |
| Kod e-mel | SMTP tersedia + akaun mempunyai e-mel disahkan | Tiada (kod sementara melalui sesi) |
| Aplikasi pengesah (TOTP) | Diaktifkan oleh pengguna di halaman tetapan | `user_totp_secrets` |
| Kod pemulihan | Telah dijana dan masih ada yang belum digunakan | `user_recovery_codes` |
| Kata laluan | Hanya tersedia apabila faktor pertama bukan kata laluan | `users.password_hash` |
| Akaun pihak ketiga | Penyedia diaktifkan + akaun dipautkan + tidak dimatikan dalam pentadbir | `user_identities` |

### Akaun pihak ketiga sebagai faktor kedua

Selepas memilih pilihan ini, pengguna diarahkan ke kebenaran penyedia; apabila kembali, hanya identiti yang **sudah dipautkan ke akaun semasa** diterima; akaun tidak dicipta dan tiada pautan automatik. Kekuatan keselamatan penyedia itu sendiri menentukan kekuatan langkah ini.

### Degradasi: membenarkan laluan apabila tiada faktor yang boleh digunakan

Ini ialah **reka bentuk yang disengajakan**, bukan pepijat: jika tapak mengaktifkan `every_login` tetapi pengguna tiada TOTP, tiada e-mel, tiada kod pemulihan, dan tiada akaun pihak ketiga dipautkan, menyekat dengan paksa akan mengunci orang itu di luar. Jadi dalam keadaan ini ia terus dibenarkan laluan.

Kosnya: **menghidupkan pengesahan dua langkah peringkat tapak tidak bermakna semua orang dilindungi**. Untuk perlindungan sebenar, gunakan TOTP atau wajibkan pengesahan e-mel.

## Menyediakan TOTP

Halaman tetapan → "Pengesahan dua langkah" → "Aplikasi pengesah":

1. Pelayan menjana kunci rahsia dan pautan `otpauth://` (`/2fa/totp/setup`).
1. Halaman memaparkan kod QR (dilukis dalam pelayar jika plugin `totp-qr` dipasang) dan kunci rahsia untuk kemasukan manual.
1. Pengguna memasukkan kod 6 digit; selepas `/2fa/totp/verify` mengesahkannya dan menetapkan `verified = 1`, TOTP diaktifkan secara rasmi.
1. Menyahaktifkan (`/2fa/totp/disable`) juga memerlukan pengesahan identiti.

Hanya satu rekod disimpan bagi setiap akaun. Kunci rahsia terletak dalam `user_totp_secrets`; **memadam baris itu sama dengan menutup pengesahan dua langkah**.

## Kod pemulihan

```bash
# 生成（需要密码确认）
curl -X POST https://你的站点/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- 8 pada satu masa, 12 digit setiap satu, **hanya dipaparkan sekali**.
- Menjana kumpulan baharu akan memadam kumpulan lama.
- Setiap kod hanya boleh digunakan sekali; selepas digunakan, `used_at` ditulis.
- Menjana dan memadam kedua-duanya memerlukan memasukkan kata laluan; dalam mod pemulihan akaun ini dilangkau (kata laluan lama itulah masalahnya).

Kod pemulihan **hanyalah faktor kedua untuk log masuk**, bukan pemulihan akaun. Apabila akaun benar-benar tidak dapat diakses, gunakan [Pemulihan akaun](recovery.nomen).

## Sesi tertunda

Apabila faktor pertama lulus dan faktor kedua diperlukan, sesi `2fa_pending` ditulis, sah selama `two_factor_pending_ttl` (lalai 600 saat). Masa tamat atau menukar pelayar kedua-duanya memerlukan log masuk semula.

Sesi ini juga membawa snapshot akaun: mengklik "tidak dapat mengesahkan" pada halaman pengesahan dua langkah akan membawanya ke aliran rayuan, supaya pengguna tidak perlu mengisi semula nama pengguna dan e-mel.

## Rangkaian log masuk yang lengkap

```
POST /login
  ├─ 密码正确、站点策略 off        → 建会话，完成
  ├─ 需要第二因素
  │    ├─ 有 TOTP        → /2fa/verify（输码）
  │    ├─ 有邮箱         → /2fa/verify（发码）
  │    ├─ 有第三方账号   → 跳提供方确认后回来完成
  │    ├─ 有恢复码       → /2fa/verify（输恢复码）
  │    └─ 一个都没有     → 放行
  └─ 密码错误            → 记一次失败，超阈值要验证码
```

## Perangkap

- **Tapak menghidupkan `every_login` tetapi tiada siapa menyediakan TOTP**: sama seperti tidak dihidupkan.
- **Pentadbir mematikan salah satu kategori dan akaun tiada faktor lain yang boleh digunakan**: ia akan melalui laluan degradasi di atas.
- **SMTP gagal dan laluan kod e-mel terputus**: pengguna hanya tinggal TOTP, kod pemulihan, atau akaun pihak ketiga yang telah dipautkan.
- **Kod pemulihan dipaparkan sekali sahaja**: jika pengguna tidak menyimpannya, satu-satunya pilihan ialah menjana semula, dan menjana semula memerlukan log masuk — terkunci sepenuhnya.
- **`two_factor_pending_ttl` terlalu pendek**: jika pengguna agak lambat memasukkan kod, masa tamat dan gejalanya ialah "kod betul tetapi halaman log masuk muncul semula".

## Senarai semak

- [ ] Sebelum menghidupkan dasar tapak, pastikan SMTP berfungsi atau ada pengguna yang menyediakan TOTP
- [ ] Sekurang-kurangnya satu akaun pentadbir menyediakan TOTP dan menyimpan kod pemulihannya
- [ ] Halaman `/2fa/verify` dapat memaparkan kod QR dengan betul
- [ ] Simpan kod pemulihan sebaik sahaja dijana (hanya dipaparkan sekali)
- [ ] Menutup pengesahan dua langkah memerlukan pengesahan identiti
