<h1>Halaman admin</h1>

Shell admin adalah aplikasi Vue satu halaman; halaman plugin tetap **HTML yang dikembalikan server**: frontend mengambil `{title, description, tabs, body}` dari `/api/admin/plugin/<slug>` dan memasukkan `body` ke panel. Jadi plugin tidak perlu paham Vue; cukup mengeluarkan HTML.

## Pendaftaran

Tulis di manifest:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

Atau tulis kode di `boot` (setara):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Kolom | Keterangan |
| --- | --- |
| `title` | Nama halaman, ditulis sebagai kalimat Inggris aslinya; saat dirender melewati `t()` |
| `description` | Baris keterangan di bawah nama halaman; juga melewati `t()` |
| `handler` | Mengembalikan string HTML |
| `menu` | String = teks menu; `false` = tidak masuk menu, hanya bisa diakses langsung di `/admin/<slug>` |
| `ability` | Opsional. Kemampuan yang diperlukan untuk melihat halaman dan memanggil endpoint data (misalnya `bookmarks.manage`); jika tidak diisi, hanya `admin.access` yang diminta. Menu, `/api/admin/plugin/<slug>`, dan pengendali semuanya dijaga olehnya |
| `group` | Nama grup sidebar; jika tidak diisi, ditampilkan sejajar dengan halaman inti |
| `order` | Semakin kecil semakin depan; halaman inti memakai 10–30 |

slug hanya boleh berisi `a-z`, `0-9`, dan tanda hubung; jika salah tulis akan ada satu entri di log dan halaman tidak didaftarkan. Saat mendaftarkan rute sendiri untuk endpoint POST kiriman formulir, pasang juga middleware kemampuan yang sama; jangan hanya memasang penjaga di endpoint halaman.

## Tab

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

Jika ada `tabs`, `handler` tidak dipakai lagi. Frontend mengganti tab dengan mengubah `?tab=<id>` dan mengambil ulang JSON, jadi handler setiap tab harus bisa merender secara mandiri.

## Formulir

Tambahkan `data-admin-ajax` ke formulir; pengiriman ditangani oleh shell: ia POST ke `action` formulir, dan setelah sukses panel otomatis ter-refresh.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Kalau ingin memunculkan kotak konfirmasi dulu: `data-admin-confirm="Delete this bookmark?"` (teksnya di-escape, jadi tulis teksnya langsung).
- Kalau ingin kembali ke halaman admin setelah diproses: bawa `<input type="hidden" name="_return" value="admin">` di formulir, periksa sendiri di controller.
- **CSRF wajib dibawa**: `Csrf::field()` mengeluarkan field tersembunyi; di fungsi pemrosesan pakai `Csrf::verify()`.
- Link yang menuju `/admin/...` diambil alih oleh SPA; link eksternal tambahkan `target="_blank"`.

## Gaya

Admin sudah menyediakan satu set kelas; pakai langsung, jangan salin yang lain:

| Kelas | Kegunaan |
| --- | --- |
| `a-card` | Wadah kartu putih |
| `a-table` | Tabel |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Tombol |
| `a-input` / `a-select` / `a-textarea` | Kontrol formulir |
| `a-field` | Pembungkus label + kontrol |
| `a-tabs` | Baris tab |
| `a-empty` | Keadaan kosong |

Butuh CSS / JS tambahan:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Keduanya hanya dikeluarkan di layout admin. Path-nya relatif terhadap akar situs, bukan direktori plugin.

## Mengubah halaman admin inti

Setiap daftar di admin membuka `filter`; plugin bisa menambahkan ke data (tanpa menghapus semantik kolom inti):

| Hook | Menerima | Menambahkan |
| --- | --- | --- |
| `admin.menu.items` | Item menu sidebar | Item menu kustom (jenis yang tidak masuk registry `pages`) |
| `admin.dashboard.stats` | Angka statistik halaman ringkasan | Mengurangi akun khusus sesuai ketentuan situs |
| `admin.dashboard.cards` | Kartu statistik halaman ringkasan | Kartu penghitung milik plugin sendiri |
| `admin.dashboard.online` | Pengguna online | Memfilter daftar online |
| `admin.dashboard.recent_logs` | Aktivitas terbaru | Memfilter log terbaru |
| `admin.dashboard.site` | Blok info situs di halaman ringkasan | Pelengkap seperti status berjalan, versi |
| `admin.dashboard.news` | Kartu berita halaman ringkasan | Pengumuman / kabar milik plugin sendiri |
| `admin.dashboard.data` | Seluruh paket data ringkasan | Jaring pengaman terakhir: ubah kolom atau pagination |
| `admin.site_health.tests` | Daftar tes kesehatan situs | Pemeriksaan kesehatan milik plugin sendiri |
| `admin.users.query` | Kueri daftar pengguna | Menambahkan `where` / `from` / `order` |
| `admin.users.filters` | Opsi filter daftar pengguna | Menambahkan opsi filter |
| `admin.users.sorts` | Opsi urutan daftar pengguna | Menambahkan cara pengurutan |
| `admin.users.rows` | Baris daftar pengguna | Satu kolom data untuk setiap pengguna |
| `admin.users.data` | Seluruh paket data daftar pengguna | Jaring pengaman terakhir: ubah kolom atau pagination |
| `admin.user.detail` | Payload detail pengguna | Menambah satu blok ke halaman detail |
| `admin.apps.list` / `admin.apps.detail` | Daftar / detail aplikasi | Sama seperti di atas |
| `admin.logs.rows` | Baris log aktivitas | Sama seperti di atas |
| `admin.settings.data` | Data halaman pengaturan | Menambah bagian ke halaman pengaturan |
| `admin.settings.saved` | Nilai pengaturan yang tersimpan | Menyimpan atau membersihkan cache sesuai |
| `admin.plugin.page.body` | HTML halaman admin plugin | Menambah sesuatu di halaman plugin lain (jarang dipakai) |

### Kueri daftar pengguna

`admin.users.query` menerima `select`, `from`, `where`, `params`, `order`, `limit`, `offset`, dan `search` / `filter` / `sort` / `page`, lalu mengembalikan struktur yang sama. `where` adalah array fragmen SQL, `params` adalah placeholder bernama; `from` dan `order` disisipkan apa adanya ke SQL, plugin sendiri yang menjamin keamanannya. Untuk memfilter lewat tabel terkait pakai `EXISTS`, jangan JOIN satu-ke-banyak, kalau tidak total pagination akan ganda. Tambahkan opsi filter di `admin.users.filters`, dan di kueri tambahkan `where` yang sesuai berdasarkan `filter`.

### Format tes kesehatan situs

Setiap item yang ditambahkan ke `admin.site_health.tests`:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` diterjemahkan sendiri oleh plugin; inti hanya mengategorikan dan menampilkan.

Item berita di halaman ringkasan (`admin.dashboard.news`) memakai `{id, title, date, url, priority, summary}`; `priority` memakai `security` / `critical` / `normal` / `feature`, hanya memengaruhi warna badge.

Saat menambahkan kolom ke `admin.users.rows` perhatikan: **jangan masukkan nilai sensitif**; daftar di admin diekspor ke CSV.

## Contoh lengkap

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

Alamat `save` bukan halaman `/admin/...`, melainkan rute POST biasa, didaftarkan di `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

Target POST formulir admin bisa berupa alamat apa pun; `data-admin-ajax` hanya menuntut JSON dikembalikan.
