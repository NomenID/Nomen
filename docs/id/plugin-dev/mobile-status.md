<h1>Status seluler dan konfirmasi di ponsel</h1>

Status yang di-polling klien seluler (misalnya permintaan masuk yang menunggu konfirmasi) berasal dari satu endpoint, `GET /api/mobile/status`. Plugin menambahkan bagiannya sendiri melalui hook `mobile.status`. Inti hanya mendefinisikan kerangkanya dan tidak bergantung pada plugin apa pun.

## Endpoint

| Endpoint | Tujuan |
| --- | --- |
| `GET /api/mobile/status` | Menggabungkan status seluler; plugin mengembalikan bagian |
| `POST /api/mobile/device-token` | Server aplikasi menukar token akses OAuth-nya dengan token perangkat berumur panjang |

`/api/mobile/status` menerima dua jenis autentikasi:

- `Authorization: Bearer <access token>`: token akses OAuth atau token perangkat yang membawa scope `mobile.status`.
- Sesi browser dari origin yang sama: digunakan halaman konfirmasi; hanya diperiksa jika tidak ada token Bearer.

Parameter query `access_token` tidak diterima. Token yang hilang mengembalikan 401; token tanpa `mobile.status` mengembalikan 403 dengan `missing_scope: ["mobile.status"]` agar klien dapat mengotorisasi ulang. Respons membawa `Cache-Control: no-store` dan dibatasi lajunya per token/sesi; melewati batas mengembalikan 429 dengan `poll_after`.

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

`poll_after` dalam detik. Nilai tingkat atas adalah saran saat menganggur (default 15); bagian dapat meminta nilai lebih kecil saat ada pekerjaan (misalnya 1–2 selama ada permintaan yang tertunda), dan klien memakai nilai terkecil yang ada. Plugin tidak menyertakan bagiannya bila tidak ada yang dilaporkan; tanpa listener `mobile.status`, respons tetap berisi `ok` dan `sections` kosong. Jika satu callback melempar pengecualian, hanya bagiannya sendiri yang hilang. Jika seluruh respons melebihi 64 KB, bagian dibuang dari akhir dan `truncated: true` ditambahkan.

## Scope

Tabel scope inti berisi `mobile.status` (risiko sedang). Plugin mendaftarkan scope-nya sendiri melalui `oauth.scopes`; bagian yang membaca data sensitif harus memeriksa `context.scopes` untuk scope-nya sendiri, bukan hanya scope dasar `mobile.status` — jika tidak, token yang terbit sebelum plugin dipasang akan otomatis melihat data baru.

## Hook mobile.status

Pada `Hooks::filter` biasa, pengecualian di satu callback akan menghentikan seluruh rantai; agregasi status mengisolasi setiap callback. Ini setara dengan `Hooks::filterIsolated('mobile.status', [], $context)`:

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

`$context` berisi `user_id`, `scopes` (scope yang diberikan ke token; semua scope untuk autentikasi sesi), `via` (`token` / `session`), `client_id`, `user_agent`, dan `ip`. Aturan:

- Hanya baca, tanpa efek samping, dapat diserialisasi ke JSON; kunci bagian adalah slug plugin.
- Jangan menaruh operasi tulis di endpoint status (setujui/batalkan tetap memakai POST milik plugin).
- Hasil respons status tidak pernah di-cache antarpermintaan.

## Token perangkat

Aplikasi seluler biasanya tidak bisa memanggil situs ID secara langsung setelah login. Server aplikasinya dapat menukar token aksesnya sendiri dengan token perangkat yang lebih berumur panjang dengan scope tertentu:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

Mengembalikan `token` (dipakai dengan cara yang sama di `Authorization: Bearer`), `token_type`, `expires_in`, dan `scope`. Jika `scope` tidak diisi, semua scope token induk dipakai; scope yang diminta harus sudah dimiliki token induk, dan yang kurang mengembalikan 403 + `missing_scope`. Masa berlakunya diatur oleh `device_token_ttl` di `config/app.php` (default 30 hari); token perangkat disimpan di tabel yang sama dengan token akses biasa dan dapat dicabut dengan cara yang sama.

## Disiplin polling

- Polling hanya di latar depan; berhenti saat halaman tersembunyi atau aplikasi masuk latar belakang, dan periksa sekali saat kembali.
- Saat menganggur, gunakan `poll_after` tingkat atas (default 15 detik). Selama ada permintaan tertunda, gunakan nilai bagian (biasanya 1–2 detik).
- Saat 429, mundurlah sesuai `poll_after` / `Retry-After`; mundurlah juga saat gagal.
- Tidak ada push. Ponsel yang tidak membuka halaman atau aplikasinya tidak menerima apa pun; tetap sediakan login QR atau fallback lain di halaman login komputer.

## Referensi implementasi

Plugin `device-login` yang disertakan adalah contoh lengkap: di komputer, `/device-login/start` menerima akun dan menampilkan kode dua digit; di ponsel, `/device-login/confirm` atau aplikasi melakukan polling dengan token yang membawa scope `mobile.status` + `device-login` dan menyetujui atau membatalkan melalui `POST /device-login/approve` / `deny`.
