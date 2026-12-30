<h1>API situs</h1>

`/nomen-api` adalah antarmuka hanya-baca untuk program membaca data; parameternya mengikuti kebiasaan MediaWiki: `action=query` bersama `meta` / `list` / `titles`. Respons selalu berupa JSON dengan bentuk tetap `{...}`; tidak ada negosiasi dengan header permintaan. Semua deskripsi di bantuan, deskripsi modul, dan pesan galat selalu berbahasa Inggris, apa pun bahasa situsnya.

## Penggunaan dasar

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| Parameter | Keterangan |
| --- | --- |
| `action` | `query` / `help` / action yang didaftarkan plugin; jika tidak dikirim, sama dengan `help` |
| `format` | Hanya `json` yang didukung (nilai lain menghasilkan 400) |
| `meta` | Modul informasi tingkat situs |
| `list` | Modul daftar; mendukung `limit` / `offset` |
| `titles` / `prop` | Mengambil bidang berdasarkan judul; beberapa nilai dipisahkan dengan `\|` |

**Parameter array dibuang** (seperti `?x[]=1`); semua nilai diperlakukan sebagai string.

## Modul inti

| Modul | Bentuk | Isi |
| --- | --- | --- |
| `meta=siteinfo` | query | nama situs, alamat, bahasa, versi, logo |
| `meta=version` | query | versi program (`product` / `version` / `url`) |
| `list=allpages` | query | Halaman Pages yang sudah diterbitkan (memerlukan plugin Pages) |
| `list=search` | query | cari halaman yang sudah diterbitkan (perlu plugin Search) |
| `prop=info` | titles | Metadata halaman |
| `prop=content` | titles | isi halaman dengan `contentmodel` (`markdown` atau `nomencode`) |
| `prop=revisions` | titles | riwayat halaman (perlu plugin Pages) |

`allpages` / `info` / `content` / `revisions` didaftarkan oleh plugin Pages, `search` oleh plugin Search; tanpa plugin tersebut, modulnya tidak ada. `meta=siteinfo` menerima `siprop`: `general` / `extensions` / `skins` / `rights`; `rights` juga mengembalikan `groups`.

Entri halaman dari `allpages` dan `info` memuat `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at`, dan `updated_at`. `prop=revisions` mengembalikan revisi dari terbaru ke terlama; `content=1` menambahkan isi dan format tiap revisi. Apakah riwayat publik mengikuti setelan `history` di Pages.

## Batas laju dan izin

- **120 permintaan per menit per IP di seluruh situs**; lebih dari itu, 429 + `Retry-After`.
- Akses bisa `public` (siapa saja), `admin` (sesi admin atau token OAuth Bearer admin), atau nama kemampuan seperti `users.manage` (akun sesi atau token OAuth harus memiliki kemampuan itu).
- Modul plugin dengan nama izin yang salah ketik akan **langsung 500**; tidak otomatis diizinkan.

## Saklar utama

`api.nomen_api` ada di Pengaturan panel admin, aktif secara default. Setelah dimatikan, seluruh `/nomen-api` mengembalikan 404 — termasuk modul yang didaftarkan plugin.

Jika situs memakai program eksternal untuk terhubung ke antarmuka ini, konfirmasi dulu sebelum mematikannya.

## Kesalahan

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Arti |
| --- | --- |
| `badvalue` | parameter tidak valid (misalnya `format=xml`) |
| `missingparam` | parameter wajib tidak ada |
| `nosuchaction` | tidak ada action tersebut |
| `unknownmodule` | tidak ada modul meta / list / prop tersebut |
| `toomanyvalues` | terlalu banyak judul dalam satu permintaan |
| `ratelimited` | batas laju tercapai |
| `api-disabled` | sakelar utama mati |
| `permissiondenied` | izin tidak cukup |
| `internalerror` | plugin menulis nama izin atau tingkat akses yang salah |

## Menambahkan modul sendiri

Lihat [Pengembangan plugin / API situs](plugin-dev/api.nomen).

## Di situs tanpa penulisan ulang URL

Alamatnya menjadi:

```
/index.php?page=nomen-api&action=query&list=allpages
```

Bagian `page=nomen-api` adalah rute; parameter setelahnya bekerja seperti mode normal.

## Versi dan feed rilis

Keduanya adalah antarmuka kecil yang independen dari `/nomen-api`:

| Endpoint | Keterangan |
| --- | --- |
| `GET /api/version` | Versi yang sebenarnya dijalankan situs ini (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | Feed rilis resmi, disediakan oleh plugin `official` dari situs resmi; situs biasa tidak memilikinya secara default |

Feed rilis mengembalikan:

```json
{
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` diurutkan dari terbaru; `support` dikelompokkan per versi minor.

`priority` adalah `security` / `critical` / `normal` / `feature`. Aturan pembaruan otomatis ada di [Pembaruan otomatis](ops/auto-update.nomen).

## Jebakan

- **`formatversion`**: bentuk respons tetap dalam gaya `formatversion=2` (array objek); parameter `formatversion` tidak dikenali.
- **`continue`**: jika daftar tidak muat seluruhnya, disertakan `continue`; klien memakainya untuk membalik halaman, jangan hitung offset sendiri.
- **Terlalu banyak judul sekaligus di `titles`**: beberapa puluh tidak masalah; lebih dari seribu akan timeout — kirim bertahap.
- **Modul `admin` dengan token OAuth**: token harus diterbitkan oleh akun admin; token pengguna biasa juga menghasilkan 403.

## Daftar periksa

- [ ] `action=help` bisa mendaftar modul
- [ ] Program eksternal memakai `/nomen-api`, bukan membaca basis data langsung
- [ ] Batas laju cukup (120 permintaan/menit/IP)
- [ ] Sudah berkomunikasi sebelum mematikan saklar utama
- [ ] Modul dengan data pribadi semuanya ditandai `admin`
