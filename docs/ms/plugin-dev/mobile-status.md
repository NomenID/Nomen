<h1>Status mudah alih dan pengesahan pada telefon</h1>

Status yang dipoll oleh klien mudah alih (contohnya permintaan log masuk yang menunggu pengesahan) datang daripada satu endpoint, `GET /api/mobile/status`. Pemalam menambah bahagiannya sendiri melalui cangkuk `mobile.status`. Teras hanya menentukan rangka dan tidak bergantung pada mana-mana pemalam.

## Endpoint

| Endpoint | Tujuan |
| --- | --- |
| `GET /api/mobile/status` | Menggabungkan status mudah alih; pemalam memulangkan bahagian |
| `POST /api/mobile/device-token` | Pelayan aplikasi menukar token akses OAuthnya dengan token peranti yang berumur panjang |

`/api/mobile/status` menerima dua jenis pengesahan:

- `Authorization: Bearer <access token>`: token akses OAuth atau token peranti yang membawa skop `mobile.status`.
- Sesi pelayar dari origin yang sama: digunakan oleh halaman pengesahan; hanya disemak apabila tiada token Bearer.

Parameter query `access_token` tidak diterima. Token yang tiada mengembalikan 401; token tanpa `mobile.status` mengembalikan 403 dengan `missing_scope: ["mobile.status"]` supaya klien boleh mengesahkan semula. Respons membawa `Cache-Control: no-store` dan dihadkan kadar bagi setiap token/sesi; melebihi had mengembalikan 429 dengan `poll_after`.

## Respons

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` dalam saat. Nilai peringkat atas ialah cadangan semasa melahu (lalai 15); bahagian boleh meminta nilai lebih kecil apabila ada kerja (contohnya 1–2 semasa permintaan masih menunggu), dan klien menggunakan nilai terkecil yang ada. Pemalam tidak memaparkan bahagiannya apabila tiada apa-apa untuk dilaporkan; tanpa pendengar `mobile.status`, respons masih mengandungi `ok` dan `sections` kosong. Jika satu callback melontar pengecualian, hanya bahagiannya sendiri yang hilang. Jika keseluruhan respons melebihi 64 KB, bahagian digugurkan dari hujung dan `truncated: true` ditambah.

## Skop

Jadual skop teras mengandungi `mobile.status` (risiko sederhana). Pemalam mendaftarkan skopnya sendiri melalui `oauth.scopes`; bahagian yang membaca data sensitif mesti menyemak `context.scopes` untuk skopnya sendiri, bukan sekadar skop asas `mobile.status` — jika tidak, token yang dikeluarkan sebelum pemalam dipasang akan melihat data baharu secara automatik.

## Cangkuk mobile.status

Dalam `Hooks::filter` biasa, satu callback yang melontar pengecualian akan menggagalkan keseluruhan rantai; pengagregatan status mengasingkan setiap callback. Ia bersamaan dengan `Hooks::filterIsolated('mobile.status', [], $context)`:

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` mengandungi `user_id`, `scopes` (skop yang diberi kepada token; semua skop untuk pengesahan sesi), `via` (`token` / `session`), `client_id`, `user_agent`, dan `ip`. Peraturan:

- Baca sahaja, tiada kesan sampingan, boleh disiri ke JSON; kunci bahagian ialah slug pemalam.
- Jangan letakkan operasi tulis dalam endpoint status (lulus/batal masih menggunakan POST pemalam sendiri).
- Hasil respons status tidak pernah dicache antara permintaan.

## Token peranti

Aplikasi mudah alih biasanya tidak dapat memanggil laman ID secara terus selepas log masuk. Pelayannya boleh menukar token aksesnya sendiri dengan token peranti yang lebih tahan lama yang membawa skop tertentu:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

Memulangkan `token` (digunakan dengan cara yang sama dalam `Authorization: Bearer`), `token_type`, `expires_in`, dan `scope`. Jika `scope` ditinggalkan, semua skop token induk digunakan; skop yang diminta mesti sudah dimiliki token induk, dan yang tiada mengembalikan 403 + `missing_scope`. Tempoh sah dikawal oleh `device_token_ttl` dalam `config/app.php` (lalai 30 hari); token peranti disimpan dalam jadual yang sama dengan token akses biasa dan boleh dibatalkan dengan cara yang sama.

## Disiplin polling

- Polling hanya di latar depan; berhenti apabila halaman tersembunyi atau aplikasi ke latar belakang, dan semak sekali apabila kembali.
- Semasa melahu, gunakan `poll_after` peringkat atas (lalai 15 saat). Semasa permintaan masih menunggu, gunakan nilai bahagian (biasanya 1–2 saat).
- Pada 429, berundur mengikut `poll_after` / `Retry-After`; berundur juga apabila gagal.
- Tiada push. Telefon yang tidak membuka halaman atau aplikasinya tidak menerima apa-apa; kekalkan log masuk QR atau sandaran lain di halaman log masuk komputer.

## Pelaksanaan rujukan

Pemalam `device-login` yang disertakan ialah contoh lengkap: di komputer, `/device-login/start` mengambil akaun dan memaparkan kod dua digit; di telefon, `/device-login/confirm` atau aplikasi melakukan polling dengan token yang membawa skop `mobile.status` + `device-login` dan meluluskan atau membatalkan melalui `POST /device-login/approve` / `deny`.
