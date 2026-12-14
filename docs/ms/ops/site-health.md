<h1>Kesihatan laman</h1>

Halaman “Kesihatan laman” dalam admin (`/admin/site-health`) mengumpulkan PHP, sambungan, pangkalan data, migrasi, kebenaran direktori, tugas berjadual, e-mel, alamat laman, cache, kemas kini automatik, sokongan Nomen, Opcache, cakera, cincangan kata laluan dan kebergantungan plugin menjadi satu senarai semak. Item Versi PHP turut memeriksa PHP2Shell (CVE-2026-109618 / CVE-2026-109619); jika terjejas, ia memberi amaran untuk menaik taraf atau menutup laman, beserta pautan rujukan. “Cincangan kata laluan” benar-benar mengira satu cincangan dan mengesahkannya, sambil mengira berapa banyak akaun yang masih menggunakan algoritma lama; jika hos tiada Argon2 atau turun secara automatik ke bcrypt kerana memori tidak mencukupi, ia memberi maklum balas. Setiap hasil terbahagi kepada tiga peringkat:

| Status | Maksud |
| --- | --- |
| `critical` | Sudah menjejaskan penggunaan, uruskan dahulu |
| `recommended` | Tidak menghalang operasi, tetapi disarankan untuk diubah |
| `good` | Normal |

Halaman ini boleh diklik “Semak semula” pada bila-bila masa; halaman ringkasan juga memaparkan kad ringkasan. Setiap pemeriksaan dilipat secara lalai; apabila dibuka, paparan penuh, pautan rujukan dan “Abaikan item ini” dapat dilihat.

## Mengabaikan pemeriksaan

Pemeriksaan yang diabaikan tidak menyumbang kepada status keseluruhan dan tidak muncul dalam senarai berkumpulan; ia hanya kekal di “Pemeriksaan yang diabaikan” di bahagian bawah halaman dan boleh dipulihkan pada bila-bila masa. Peraturan abaikan disimpan dalam `health.ignored` pada `site_settings` (array JSON). Selepas plugin dinyahaktifkan, pemeriksaannya tidak dapat dijalankan lagi, tetapi tetap kekal dalam senarai abaikan supaya mudah dipulihkan.

Mengabaikan hanya menghentikan amaran; ia tidak mengubah apa-apa. Untuk pemeriksaan seperti versi PHP atau migrasi pangkalan data, masalah itu sendiri masih wujud selepas diabaikan.

## Plugin menambah pemeriksaan

Tambah melalui penapis `admin.site_health.tests`, formatnya:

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

`id` hanya boleh bermula dengan huruf kecil dan terdiri daripada `a-z0-9._-`, maksimum 64 aksara; jika `status` bukan salah satu daripada tiga peringkat, ia dianggap sebagai `good`. `label` / `description` terus memberikan teks akhir; plugin sendiri yang menterjemahkannya. `links` akan dipaparkan dalam item yang dibuka.

## Kad di halaman ringkasan

Kad “Kesihatan laman”, “Redis”, “Plugin”, “Berita” dan “Aktiviti” di halaman ringkasan boleh dialihkan ke atas dan ke bawah; urutannya disimpan mengikut pentadbir, dalam `users.dashboard_order`; statistik angka di bahagian atas kekal di tempatnya. Plugin boleh menambah entri ke kad berita:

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
