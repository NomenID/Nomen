<h1>Baris Arahan</h1>

`php bin/nomen` ialah satu-satunya pintu masuk. Semua arahan dijalankan dalam direktori akar laman dan perlu dapat membaca `config/installed.php`.

```bash
php bin/nomen help
```

## Semua arahan

| Arahan | Fungsi |
| --- | --- |
| `install` | Pemasangan baris arahan (interaktif) |
| `upgrade` | Menjalankan migrasi teras, mengisi UNID, mengemas kini rekod versi |
| `migrate` | Menjalankan migrasi teras sahaja (tanpa mengemas kini nombor versi) |
| `deploy <包.zip> [--dry-run]` | Deploy manual: memasang pakej tempatan, peraturan yang sama dengan kemas kini automatik |
| `deploy:exclude` | Mencetak parameter pengecualian rsync (peraturan daripada `src/PackageRules.php`) |
| `update check\\|run\\|status\\|reset` | Kemas kini automatik: semak, pasang, lihat status, padam rekod kegagalan |
| `doctor` | Pemeriksaan: pangkalan data, kebenaran direktori, pepper, sambungan, direktori skin/plugin |
| `plugins list` | Menyenaraikan tiga keadaan plugin dan arahan yang didaftarkan olehnya |
| `plugins migrate [slug]` | Menjalankan migrasi plugin |
| `plugins <命令>` | Menjalankan arahan yang didaftarkan plugin (cth. `pages:import`) |
| `schedule run` | Menjalankan tugas berjadual yang sampai masa pada minit ini (crontab memanggil setiap minit) |
| `schedule list` | Menyenaraikan tugas, masa terakhir/berikutnya, crontab yang perlu ditambah |
| `user:passwd <用户>` | Menukar kata laluan |
| `user:promote <用户>` | Menetapkan sebagai pentadbir |
| `user:demote <用户>` | Membuang pentadbir |
| `group:assign <用户> <组>` | Menambah pengguna ke kumpulan kebenaran (boleh berbilang kumpulan; kebolehan diambil sebagai kesatuan) |
| `group:remove <用户> <组>` | Mengeluarkan daripada kumpulan |
| `group:list` | Menyenaraikan kumpulan, bilangan ahli, kebolehan yang dikembangkan |
| `perms:list` | Menyenaraikan semua kebolehan yang didaftarkan (termasuk yang didaftarkan plugin) |
| `auth:reset` | Memulihkan kelima-lima kaedah log masuk kepada aktif (sandaran apabila semuanya dimatikan) |
| `backup [目录]` | Mencadangkan pangkalan data |
| `restore <文件> [--yes]` | Memulihkan pangkalan data |

## Senario biasa

### Pemeriksaan dahulu selepas pemasangan

```bash
php bin/nomen doctor
```

Ia akan melaporkan: sama ada pangkalan data dapat disambung, kebenaran direktori, sama ada pepper ialah nilai lalai, algoritma cincang kata laluan (termasuk penurunan automatik), sambungan pilihan, dan sama ada direktori skin dan plugin boleh dibaca. **Jalankan sekali selepas menukar mesin, selepas naik taraf, dan sebelum perkara pelik berlaku.**

### Pentadbir mengunci diri di luar

```bash
# 密码忘了但有 SSH
php bin/nomen user:passwd yunyun

# 权限没了
php bin/nomen user:promote yunyun

# 五种登录方式全被关掉了
php bin/nomen auth:reset
```

`user:passwd` akan meminta kata laluan baharu tanpa memaparkannya (tiada gema).

### Naik taraf

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` bersifat idempoten: migrasi yang sudah dijalankan tidak akan dijalankan semula; UNID hanya mengisi yang kosong.

### Deploy manual (memasang pakej tempatan)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # 先看：覆盖哪些、跳过哪些、删哪些
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # 确认后执行，自动跑迁移
```

Menggunakan `UpdatePackage` yang sama dengan kemas kini automatik: peraturan "fail mana yang tidak boleh disentuh" yang sama (`src/PackageRules.php`), pratonton yang sama, sandaran fail yang sama. Senarai "dilangkau" yang dicetak `--dry-run` ialah barang milik laman sendiri (`config/`, `vendor/`, direktori muat naik…).

Pilihan: `--yes` menghilangkan pengesahan (untuk skrip), `--sha256=<值>` mengesahkan sumber, `--no-backup` / `--no-migrate` melangkau langkah berkenaan (tidak disyorkan).

Jika benar-benar mahu menggunakan rsync, jangan salin parameter pengecualian dengan tangan:

```bash
php bin/nomen deploy:exclude
```

Ia mencetak satu baris parameter rsync sedia untuk digunakan; peraturannya sepunca dengan logik pemasangan pakej. Inti hanya satu: seluruh `config/` dikecualikan, hanya `config/app.php` dibenarkan.

### Arahan plugin

```bash
php bin/nomen plugins list                       # 先看有哪些
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Tugas berjadual

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

Di pelayan, crontab memanggil `schedule run` setiap minit. Selepas dikonfigurasi, gunakan `schedule list` untuk melihat masa degupan jantung; jika tidak berjalan, semak mengikut baris yang dicetaknya. Butiran lihat[Tugas berjadual](ops/schedule.nomen).

### Sandaran

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Hanya mengendalikan pangkalan data. Fail (`config/installed.php`, `.env`, `data/`, direktori muat naik) perlu dicadangkan secara berasingan; lihat [Sandaran dan pemulihan](integrate/backup-restore.nomen).

## Kod keluar

| Kod | Maksud |
| --- | --- |
| 0 | Berjaya |
| 1 | Gagal (lihat stderr) |

Sebelum merangkaikan dengan `&&` dalam skrip, sahkan dahulu arahan sebelumnya benar-benar mengembalikan 0 — `doctor` juga mengembalikan 1 apabila menemui masalah.

## Dalam CI / kontena

```bash
php bin/nomen upgrade --yes     # 非交互
php bin/nomen doctor || exit 1
```

`install` bersifat interaktif; dalam kontena, lebih mudah menggunakan pemboleh ubah persekitaran + `installed.php` yang ditulis oleh pemasang.

## Perangkap

- **Dijalankan dalam direktori yang salah**: `bin/nomen` mencari konfigurasi berdasarkan `dirname(__DIR__)`; `php /path/bin/nomen` daripada tempat lain juga boleh berjalan, tetapi pastikan `config/` berada di sebelahnya.
- **Tidak mencadangkan sebelum `upgrade`**: ia mengubah struktur jadual; jika berlaku masalah, hanya sandaran yang boleh diharapkan.
- **`restore` menimpa tanpa pengesahan**: secara lalai ia akan bertanya; `--yes` melangkauinya. Berhati-hati terutamanya apabila menggunakan `--yes` dalam skrip.
- **PHP yang digunakan CLI dan FPM bukan yang sama**: sambungan dan versi mungkin berbeza. Padankan dengan `which php` dan versi FPM dalam panel.

## Senarai semak

- [ ] Menjalankan `doctor` selepas pemasangan
- [ ] Mencadangkan sebelum naik taraf
- [ ] Memeriksa kod keluar dalam skrip
- [ ] Dapat log masuk selepas `user:passwd`
