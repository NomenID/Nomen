<h1>Kesehatan situs</h1>

Halaman “Kesehatan situs” di admin (`/admin/site-health`) merangkum PHP, ekstensi, basis data, migrasi, izin direktori, tugas terjadwal, email, alamat situs, cache, pembaruan otomatis, dukungan Nomen, Opcache, disk, hash kata sandi, dan dependensi plugin menjadi satu daftar periksa. Item Versi PHP sekaligus memeriksa PHP2Shell (CVE-2026-109618 / CVE-2026-109619); jika terpengaruh, akan muncul peringatan untuk meningkatkan versi atau menutup situs, beserta tautan referensi. “Hash kata sandi” benar-benar menghitung satu hash dan memverifikasinya, sekaligus menghitung berapa banyak akun yang masih memakai algoritma lama; jika host tidak punya Argon2 atau otomatis turun ke bcrypt karena memori tidak cukup, akan muncul pemberitahuan. Setiap hasil terbagi dalam tiga tingkat:

| Status | Arti |
| --- | --- |
| `critical` | Sudah memengaruhi penggunaan, tangani dulu |
| `recommended` | Tidak menghalangi operasional, tetapi disarankan diubah |
| `good` | Normal |

Halaman ini bisa diklik “Periksa ulang” kapan saja; halaman ringkasan juga menampilkan kartu ringkasan. Setiap pemeriksaan ditutup secara default; setelah dibuka, terlihat deskripsi lengkap, tautan referensi, dan “Abaikan item ini”.

## Mengabaikan pemeriksaan

Pemeriksaan yang diabaikan tidak ikut menentukan status keseluruhan dan tidak muncul di daftar grup; hanya tersisa di “Pemeriksaan yang diabaikan” di bagian bawah halaman dan bisa dipulihkan kapan saja. Aturan abaikan disimpan di `health.ignored` pada `site_settings` (array JSON). Setelah plugin dinonaktifkan, pemeriksaannya tidak bisa dijalankan lagi, tetapi tetap tersisa di daftar abaikan agar mudah dipulihkan.

Mengabaikan hanya menghentikan peringatan, tidak mengubah apa pun. Untuk pemeriksaan seperti versi PHP atau migrasi basis data, masalahnya sendiri tetap ada setelah diabaikan.

## Plugin menambahkan pemeriksaan

Tambahkan lewat filter `admin.site_health.tests`, formatnya:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` hanya boleh diawali huruf kecil dan berisi `a-z0-9._-`, maksimal 64 karakter; jika `status` bukan salah satu dari tiga tingkat, diperlakukan sebagai `good`. `label` / `description` langsung berisi teks final; plugin sendiri yang menerjemahkannya. `links` akan ditampilkan di item yang dibuka.

## Kartu di halaman ringkasan

Kartu “Kesehatan situs”, “Redis”, “Plugin”, “Berita”, dan “Aktivitas” di halaman ringkasan bisa digeser ke atas dan ke bawah; urutannya disimpan per admin, di `users.dashboard_order`; statistik angka di bagian atas tetap di tempatnya. Plugin bisa menambahkan entri ke kartu berita:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
