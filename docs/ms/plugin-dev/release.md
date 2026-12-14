<h1>Menerbitkan Pemalam</h1>

Nombor versi pemalam, README, lesen dan proses keluaran adalah perkara yang berasingan daripada teras. Naik taraf teras tidak sepatutnya memaksa pemalam turut dinaikkan, dan pemalam juga tidak sepatutnya menganggap ia sentiasa diterbitkan serentak dengan teras.

## Nombor versi

`major.minor.patch`, ditulis dalam `version` pada `plugin.json`:

| Bahagian | Bila diubah |
| --- | --- |
| `patch` | Hanya pembaikan bug, perubahan teks, atau penukaran lesen |
| `minor` | Menambah keupayaan (cangkuk baharu, halaman baharu, arahan baharu) |
| `major` | Perubahan tidak serasi: kunci konfigurasi dipadam, struktur jadual diubah, memerlukan versi teras yang lebih tinggi |

`requires.Nomen` turut dikemas kini: jika menggunakan antara muka yang hanya wujud dalam teras baharu, naikkan had bawah. **Meletakkan had bawah lebih rendah tidak memudaratkan**; meletakkannya terlalu tinggi bermakna menutup pintu bagi laman lama yang masih boleh digunakan.

## Sebelum keluaran

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

Perkara ke-4 mudah terlepas: `.mysql.sql` ditulis secantik mana pun, versi SQLite mungkin ada perbezaan sintaks; jika tidak dicuba di tempatan, terpaksa menunggu pengguna melaporkannya.

## Apa yang perlu disertakan dalam pakej

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

Perenggan pertama `LICENSE` ialah kenyataan penulis sendiri, diikuti teks penuh lesen selepas satu baris kosong; `license` pada `plugin.json` ditulis dengan pengecam SPDX, dan kedua-duanya mesti sepadan. Kepala fail sumber juga mengikut set yang sama (kebiasaan repositori ini ialah tujuh baris: hak cipta, lesen, rujukan kepada LICENSE, Source, Project).

## Yang mesti dijelaskan dalam README

- Apa yang pemalam lakukan, dan di mana ia dipasang (`enabled` pada `config/plugins.php`)
- Alamat yang dibuka: halaman khas, titik pelekap, halaman pentadbir, laluan (route)
- Sama ada membuat jadual, dan migrasi apa yang telah dijalankan
- Arahan yang didaftarkan
- Sambungan PHP yang diperlukan, dan keperluan versi teras
- Lesen

**Jangan biarkan penyelenggara seterusnya meneka.** Perkara ini adalah satu-satunya bahagian kontrak pemalam yang tidak boleh disemak secara automatik, tetapi paling mempengaruhi penyelenggaraan jangka panjang.

## Keluaran

```bash
git tag v1.2.0
git push origin main --tags
```

Dalam GitHub Release, tuliskan apa yang berubah dalam versi ini (perubahan yang dapat dirasai pengguna, bukan tajuk commit), dan lampirkan zip atau pakej sumber. Pemalam biasanya tidak memerlukan laman muat turun yang berasingan: `git clone` ialah cara pemasangannya.

## Pengedaran bersama pakej teras

Jika pemalam akan diterbitkan bersama pakej keluaran teras (pada masa ini enam: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), tiga perkara perlu dilakukan:

1. Tambah slug pada `$bundledPlugins` dalam `code-scripts/build-dist.php` repositori teras;
1. Senarai lalai `enabled` dalam `config/plugins.php` menentukan sama ada ia diaktifkan secara lalai selepas pemasangan—**berhati-hati**, diaktifkan secara lalai bermakna setiap laman baharu mendapat satu lagi permukaan serangan dan beban penyelenggaraan; `search` ialah contoh yang disertakan dalam pakej tetapi dimatikan secara lalai;
1. Tambah satu baris pada jadual pemalam rasmi dalam `docs/plugins/index.md`.

Skrip pembungkusan akan clone pemalam ini ke `plugins/` dahulu sebelum membungkus; jika satu sahaja hilang, skrip terus melaporkan ralat dan keluar.

## Pengedaran tanpa disertakan dalam pakej

Pemalam masih boleh diterbitkan hanya dalam repositori sendiri; pengguna clone ke `plugins/<slug>` kemudian mengaktifkannya. Dengan cara ini pakej teras tidak membesar kerana pemalam. `quick-central-login` rasmi ialah contohnya.

## Jangan hilangkan data pengguna semasa naik taraf

- Migrasi hanya menambah ke hadapan; fail yang telah diterbitkan tidak diubah.
- Apabila menukar nama kunci konfigurasi, baca juga kunci lama pada masa yang sama (`Plugins::config()` menggabungkan fail ke atas nilai lalai, jadi selagi kunci lama masih ada ia boleh dibaca), dan padamkannya pada versi major seterusnya.
- Menyahpasang pemalam**tidak sama dengan** memadam jadual. Data kekal dalam pangkalan data selepas pengguna memadam direktori adalah perkara yang baik; jika benar-benar perlu dibersihkan, sediakan arahan `example:uninstall` untuk pengguna membuat keputusan sendiri.
