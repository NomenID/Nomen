<h1>API situs</h1>

`/nomen-api` adalah antarmuka hanya-baca untuk program membaca data; parameternya mengikuti kebiasaan MediaWiki: `action=query` bersama `meta` / `list` / `titles`. Respons selalu berupa JSON dengan bentuk tetap `{...}`; tidak ada negosiasi dengan header permintaan.

## Penggunaan dasar

```bash
# 列出所有模块
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面内容
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'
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
| `meta=siteinfo` | query | Nama situs, alamat, bahasa, versi, skin, daftar plugin |
| `meta=version` | query | Versi program, versi PHP, jenis basis data |
| `list=allpages` | query | Halaman Pages yang sudah diterbitkan (memerlukan plugin Pages) |
| `prop=info` | titles | Metadata halaman |
| `prop=content` | titles | Isi halaman (Markdown) |

`allpages` / `info` / `content` didaftarkan oleh plugin Pages; tanpa Pages ketiganya tidak ada.

## Batas laju dan izin

- **120 permintaan per menit per IP di seluruh situs**; lebih dari itu, 429 + `Retry-After`.
- Modul memiliki dua tingkat izin: `public` (anonim) dan `admin` (sesi admin, atau token OAuth Bearer dari admin).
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
| `badvalue` | Parameter tidak valid (misalnya `format=xml`) |
| `nosuchaction` | Tidak ada action tersebut |
| `ratelimited` | Batas laju terlampaui |
| `api-disabled` | Saklar utama dimatikan |
| `permissiondenied` | Perlu admin |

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
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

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
