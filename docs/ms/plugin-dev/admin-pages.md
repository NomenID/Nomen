<h1>Halaman pentadbiran</h1>

Cangkerang pentadbiran ialah aplikasi Vue satu halaman; halaman pemalam masih **HTML yang dikembalikan oleh pelayan**: bahagian hadapan mengambil `{title, description, tabs, body}` daripada `/api/admin/plugin/<slug>` dan memasukkan `body` ke dalam panel. Jadi pemalam tidak perlu faham Vue; cukup sekadar mengeluarkan HTML.

## Pendaftaran

Tulis dalam manifest:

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

Atau tulis kod dalam `boot` (setara):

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

| Medan | Keterangan |
| --- | --- |
| `title` | Nama halaman, ditulis sebagai ayat Inggeris asal; semasa render melalui `t()` |
| `description` | Baris keterangan di bawah nama halaman; turut melalui `t()` |
| `handler` | Mengembalikan rentetan HTML |
| `menu` | Rentetan = teks menu; `false` = tidak masuk menu, hanya boleh diakses terus di `/admin/<slug>` |
| `ability` | Pilihan. Keupayaan yang diperlukan untuk melihat halaman dan memanggil endpoint data (contoh: `bookmarks.manage`); jika tidak ditulis, hanya `admin.access` yang diminta. Menu, `/api/admin/plugin/<slug>` dan pengawal semuanya disekat berdasarkannya |
| `group` | Nama kumpulan bar sisi; jika tidak ditulis, dipaparkan sebaris dengan halaman teras |
| `order` | Semakin kecil semakin ke hadapan; halaman teras menggunakan 10–30 |

slug hanya boleh menggunakan `a-z`, `0-9` dan tanda sempang; jika salah tulis akan ada satu entri dalam log dan halaman tidak didaftarkan. Semasa mendaftarkan laluan sendiri untuk endpoint POST penghantaran borang, sertakan middleware keupayaan yang sama; jangan letak sekatan hanya pada endpoint halaman.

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

Apabila ada `tabs`, `handler` tidak digunakan lagi. Bahagian hadapan menukar tab dengan menukar `?tab=<id>` dan mengambil semula JSON, jadi handler setiap tab mesti boleh merender secara bebas.

## Borang

Tambahkan `data-admin-ajax` pada borang; penghantaran diuruskan oleh cangkerang: ia POST ke `action` borang, dan selepas berjaya panel disegarkan secara automatik.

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

- Jika ingin memaparkan kotak pengesahan dahulu: `data-admin-confirm="Delete this bookmark?"` (teks akan di-escape, jadi tulis teks terus).
- Jika ingin kembali ke halaman pentadbiran selepas diproses: bawa `<input type="hidden" name="_return" value="admin">` dalam borang; nilailah sendiri dalam pengawal.
- **CSRF wajib dibawa**: `Csrf::field()` mengeluarkan medan tersembunyi; dalam fungsi pemprosesan gunakan `Csrf::verify()`.
- Pautan yang menuju ke `/admin/...` diambil alih oleh SPA; pautan luaran tambahkan `target="_blank"`.

## Gaya

Pentadbiran menyediakan satu set kelas; gunakan terus, jangan salin set lain:

| Kelas | Kegunaan |
| --- | --- |
| `a-card` | Bekas kad putih |
| `a-table` | Jadual |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Butang |
| `a-input` / `a-select` / `a-textarea` | Kawalan borang |
| `a-field` | Pembungkus label + kawalan |
| `a-tabs` | Bar tab |
| `a-empty` | Keadaan kosong |

Perlukan CSS / JS tambahan:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Kedua-duanya hanya dikeluarkan dalam reka letak pentadbiran. Laluan adalah relatif kepada akar laman, bukan direktori pemalam.

## Mengubah halaman pentadbiran teras

Setiap senarai dalam pentadbiran membuka `filter`; pemalam boleh menambah data (tanpa membuang semantik medan teras):

| Cangkuk | Menerima | Menambah |
| --- | --- | --- |
| `admin.menu.items` | Item menu bar sisi | Item menu tersuai (jenis yang tidak masuk daftar `pages`) |
| `admin.dashboard.stats` | Angka statistik halaman ringkasan | Menolak akaun khas mengikut kriteria laman |
| `admin.dashboard.cards` | Kad statistik halaman ringkasan | Kad pembilang sendiri pemalam |
| `admin.dashboard.online` | Pengguna dalam talian | Menapis senarai dalam talian |
| `admin.dashboard.recent_logs` | Aktiviti terkini | Menapis log terkini |
| `admin.dashboard.site` | Blok maklumat laman dalam ringkasan | Pelengkap seperti status berjalan, versi |
| `admin.dashboard.news` | Kad berita halaman ringkasan | Pengumuman / berita sendiri pemalam |
| `admin.dashboard.data` | Keseluruhan data ringkasan | Jaring terakhir: ubah medan atau penomboran halaman |
| `admin.site_health.tests` | Senarai ujian kesihatan laman | Pemeriksaan kesihatan sendiri pemalam |
| `admin.users.query` | Kueri senarai pengguna | Menambah `where` / `from` / `order` |
| `admin.users.filters` | Pilihan penapis senarai pengguna | Menambah pilihan penapis |
| `admin.users.sorts` | Pilihan susunan senarai pengguna | Menambah cara penyusunan |
| `admin.users.rows` | Baris senarai pengguna | Satu lajur data untuk setiap pengguna |
| `admin.users.data` | Keseluruhan data senarai pengguna | Jaring terakhir: ubah medan atau penomboran halaman |
| `admin.user.detail` | Payload butiran pengguna | Menambah satu blok pada halaman butiran |
| `admin.apps.list` / `admin.apps.detail` | Senarai / butiran aplikasi | Sama seperti di atas |
| `admin.logs.rows` | Baris log aktiviti | Sama seperti di atas |
| `admin.settings.data` | Data halaman tetapan | Menambah bahagian pada halaman tetapan |
| `admin.settings.saved` | Nilai tetapan yang disimpan | Menyimpan atau membersihkan cache sewajarnya |
| `admin.plugin.page.body` | HTML halaman pentadbiran pemalam | Menambah sesuatu pada halaman pemalam lain (jarang digunakan) |

### Kueri senarai pengguna

`admin.users.query` menerima `select`, `from`, `where`, `params`, `order`, `limit`, `offset` dan `search` / `filter` / `sort` / `page`, lalu mengembalikan struktur yang sama. `where` ialah tatasusunan serpihan SQL, `params` ialah placeholder bernama; `from` dan `order` disisipkan ke dalam SQL seadanya, pemalam sendiri yang menjamin keselamatan. Untuk menapis melalui jadual berkaitan gunakan `EXISTS`, jangan JOIN satu-ke-banyak, jika tidak jumlah penomboran halaman akan berganda. Tambahkan pilihan penapis dalam `admin.users.filters`, dan dalam kueri tambahkan `where` yang sepadan berdasarkan `filter`.

### Format ujian kesihatan laman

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

`label` / `description` diterjemahkan oleh pemalam sendiri; teras hanya mengkategorikan dan memaparkan.

Item berita halaman ringkasan (`admin.dashboard.news`) menggunakan `{id, title, date, url, priority, summary}`; `priority` menggunakan `security` / `critical` / `normal` / `feature`, hanya mempengaruhi warna lencana.

Apabila menambah medan pada `admin.users.rows` ambil perhatian: **jangan letakkan nilai sensitif**; senarai pentadbiran dieksport ke CSV.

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

Alamat `save` bukan halaman `/admin/...`, tetapi laluan POST biasa, didaftarkan dalam `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

Sasaran POST borang pentadbiran boleh jadi sebarang alamat; `data-admin-ajax` hanya memerlukan JSON dikembalikan.
