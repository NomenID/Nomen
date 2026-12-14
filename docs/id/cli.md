<h1>Baris Perintah</h1>

`php bin/nomen` adalah satu-satunya pintu masuk. Semua perintah dijalankan di direktori akar situs dan perlu dapat membaca `config/installed.php`.

```bash
php bin/nomen help
```

## Semua perintah

| Perintah | Fungsi |
| --- | --- |
| `install` | Instalasi baris perintah (interaktif) |
| `upgrade` | Menjalankan migrasi inti, mengisi UNID, memperbarui catatan versi |
| `migrate` | Menjalankan migrasi inti saja (tanpa memperbarui nomor versi) |
| `deploy <包.zip> [--dry-run]` | Deploy manual: memasang paket lokal, aturan yang sama dengan pembaruan otomatis |
| `deploy:exclude` | Mencetak parameter pengecualian rsync (aturan dari `src/PackageRules.php`) |
| `update check\\|run\\|status\\|reset` | Pembaruan otomatis: periksa, pasang, lihat status, hapus catatan kegagalan |
| `doctor` | Pemeriksaan: basis data, izin direktori, pepper, ekstensi, direktori skin/plugin |
| `plugins list` | Mencetak daftar tiga status plugin dan perintah yang didaftarkan olehnya |
| `plugins migrate [slug]` | Menjalankan migrasi plugin |
| `plugins <命令>` | Menjalankan perintah yang didaftarkan plugin (misalnya `pages:import`) |
| `schedule run` | Menjalankan tugas terjadwal yang jatuh tempo pada menit ini (dipanggil crontab setiap menit) |
| `schedule list` | Mencetak daftar tugas, waktu terakhir/berikutnya, crontab yang perlu ditambahkan |
| `user:passwd <用户>` | Mengubah kata sandi |
| `user:promote <用户>` | Menjadikan administrator |
| `user:demote <用户>` | Mencabut administrator |
| `group:assign <用户> <组>` | Menambahkan pengguna ke grup izin (boleh beberapa grup; kemampuan diambil sebagai gabungan) |
| `group:remove <用户> <组>` | Menghapus dari grup |
| `group:list` | Mencetak daftar grup, jumlah anggota, kemampuan yang dijabarkan |
| `perms:list` | Mencetak daftar semua kemampuan yang terdaftar (termasuk yang didaftarkan plugin) |
| `auth:reset` | Mengembalikan kelima cara masuk ke aktif (cadangan saat semuanya dimatikan) |
| `backup [目录]` | Mencadangkan basis data |
| `restore <文件> [--yes]` | Memulihkan basis data |

## Skenario umum

### Pemeriksaan dulu setelah instalasi

```bash
php bin/nomen doctor
```

Akan dilaporkan: apakah basis data dapat terhubung, izin direktori, apakah pepper masih nilai bawaan, algoritma hash kata sandi (termasuk penurunan otomatis), ekstensi opsional, dan apakah direktori skin dan plugin dapat dibaca. **Jalankan sekali setelah pindah mesin, setelah upgrade, dan sebelum terjadi hal aneh.**

### Administrator mengunci diri di luar

```bash
# 密码忘了但有 SSH
php bin/nomen user:passwd yunyun

# 权限没了
php bin/nomen user:promote yunyun

# 五种登录方式全被关掉了
php bin/nomen auth:reset
```

`user:passwd` akan meminta kata sandi baru tanpa menampilkannya (tidak ada gema).

### Upgrade

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` bersifat idempoten: migrasi yang sudah dijalankan tidak dijalankan ulang; UNID hanya diisi untuk yang kosong.

### Deploy manual (memasang paket lokal)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # 先看：覆盖哪些、跳过哪些、删哪些
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # 确认后执行，自动跑迁移
```

Menggunakan `UpdatePackage` yang sama dengan pembaruan otomatis: aturan "file mana yang tidak boleh disentuh" yang sama (`src/PackageRules.php`), pratinjau yang sama, cadangan file yang sama. Daftar "dilewati" yang dicetak `--dry-run` adalah hal-hal milik situs sendiri (`config/`, `vendor/`, direktori unggahan…).

Opsi: `--yes` menghilangkan konfirmasi (untuk skrip), `--sha256=<值>` memverifikasi sumber, `--no-backup` / `--no-migrate` melewati langkah terkait (tidak disarankan).

Jika benar-benar harus memakai rsync, jangan salin parameter pengecualian secara manual:

```bash
php bin/nomen deploy:exclude
```

Ia mencetak satu baris parameter rsync siap pakai; aturannya seinduk dengan logika pemasangan paket. Intinya hanya satu: seluruh `config/` dikecualikan, hanya `config/app.php` yang diizinkan.

### Perintah plugin

```bash
php bin/nomen plugins list                       # 先看有哪些
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Tugas terjadwal

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

Di server, crontab memanggil `schedule run` setiap menit. Setelah dikonfigurasi, gunakan `schedule list` untuk melihat waktu detak jantung; jika tidak berjalan, periksa sesuai baris yang dicetaknya. Detail lihat[Tugas terjadwal](ops/schedule.nomen).

### Cadangan

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Hanya menangani basis data. File (`config/installed.php`, `.env`, `data/`, direktori unggahan) harus dicadangkan terpisah; lihat [Cadangan dan pemulihan](integrate/backup-restore.nomen).

## Kode keluar

| Kode | Arti |
| --- | --- |
| 0 | Berhasil |
| 1 | Gagal (lihat stderr) |

Sebelum merangkai dengan `&&` di dalam skrip, pastikan dulu perintah sebelumnya benar-benar mengembalikan 0 — `doctor` juga mengembalikan 1 saat menemukan masalah.

## Di CI / kontainer

```bash
php bin/nomen upgrade --yes     # 非交互
php bin/nomen doctor || exit 1
```

`install` bersifat interaktif; di kontainer lebih praktis memakai variabel lingkungan + `installed.php` yang ditulis pemasang.

## Jebakan

- **Dijalankan di direktori yang salah**: `bin/nomen` mencari konfigurasi berdasarkan `dirname(__DIR__)`; `php /path/bin/nomen` dari tempat lain juga bisa berjalan, tetapi pastikan `config/` ada di sampingnya.
- **Tidak mencadangkan sebelum `upgrade`**: ia mengubah struktur tabel; jika terjadi masalah, hanya cadangan yang bisa diandalkan.
- **`restore` menimpa tanpa konfirmasi**: secara bawaan ia bertanya; `--yes` melewatinya. Gunakan `--yes` di dalam skrip dengan sangat hati-hati.
- **PHP yang dipakai CLI dan FPM bukan yang sama**: ekstensi dan versinya mungkin berbeda. Cocokkan dengan `which php` dan versi FPM di panel.

## Daftar periksa

- [ ] Menjalankan `doctor` setelah instalasi
- [ ] Mencadangkan sebelum upgrade
- [ ] Memeriksa kode keluar di dalam skrip
- [ ] Dapat masuk setelah `user:passwd`
