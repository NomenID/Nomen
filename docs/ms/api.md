<h1>API Tapak</h1>

`/nomen-api` ialah antara muka baca sahaja untuk program membaca data; parameter mengikut kebiasaan MediaWiki: `action=query` dengan `meta` / `list` / `titles`. Nilai pulangan sentiasa JSON, bentuknya tetap `{...}`, tidak berunding dengan header permintaan. Semua keterangan dalam bantuan, keterangan modul dan mesej ralat sentiasa dalam bahasa Inggeris, tanpa mengira bahasa laman.

## Penggunaan asas

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| Parameter | Keterangan |
| --- | --- |
| `action` | `query` / `help` / action yang didaftarkan pemalam; jika tidak dihantar, sama dengan `help` |
| `format` | hanya menyokong `json` (nilai lain 400) |
| `meta` | modul maklumat peringkat tapak |
| `list` | modul senarai, menyokong `limit` / `offset` |
| `titles` / `prop` | ambil medan mengikut tajuk; berbilang dipisahkan dengan `\|` |

**Parameter tatasusunan akan dibuang** (seperti `?x[]=1`); semua nilai diproses sebagai rentetan.

## Modul teras

| Modul | Bentuk | Kandungan |
| --- | --- | --- |
| `meta=siteinfo` | query | nama laman, alamat, bahasa, versi, logo |
| `meta=version` | query | versi program (`product` / `version` / `url`) |
| `list=allpages` | query | halaman Pages yang diterbitkan (memerlukan pemalam Pages) |
| `list=search` | query | cari halaman yang diterbitkan (perlukan plugin Search) |
| `prop=info` | titles | maklumat meta halaman |
| `prop=content` | titles | isi halaman dengan `contentmodel` (`markdown` atau `nomencode`) |
| `prop=revisions` | titles | sejarah halaman (perlukan plugin Pages) |

`allpages` / `info` / `content` / `revisions` didaftarkan oleh plugin Pages, `search` oleh plugin Search; tanpa plugin itu, modulnya tiada. `meta=siteinfo` menerima `siprop`: `general` / `extensions` / `skins` / `rights`; `rights` juga mengembalikan `groups`.

Entri halaman daripada `allpages` dan `info` mengandungi `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` dan `updated_at`. `prop=revisions` mengembalikan revisi dari terbaharu; `content=1` menambah isi dan format setiap revisi. Sama ada sejarah awam mengikut tetapan `history` Pages.

## Had kadar dan kebenaran

- **120 kali / minit / IP untuk seluruh tapak**; jika melebihi, 429 + `Retry-After`.
- Akses boleh jadi `public` (sesiapa), `admin` (sesi admin atau token OAuth Bearer admin), atau nama keupayaan seperti `users.manage` (akaun sesi atau token OAuth mesti memilikinya).
- Modul pemalam yang tersilap menulis nama kebenaran akan**terus 500**, tidak diluluskan secara lalai.

## Suis utama

`api.nomen_api` dalam "Tetapan" di backend, diaktifkan secara lalai. Jika dimatikan, keseluruhan `/nomen-api` akan mengembalikan 404——termasuk modul yang didaftarkan pemalam.

Jika tapak disambungkan dengan program luaran untuk antara muka ini, sahkan dahulu sebelum mematikannya.

## Ralat

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Maksud |
| --- | --- |
| `badvalue` | parameter tidak sah (contohnya `format=xml`) |
| `missingparam` | parameter wajib tiada |
| `nosuchaction` | tiada action itu |
| `unknownmodule` | tiada modul meta / list / prop itu |
| `toomanyvalues` | terlalu banyak tajuk dalam satu permintaan |
| `ratelimited` | had kadar dicapai |
| `api-disabled` | suis utama dimatikan |
| `permissiondenied` | kebenaran tidak cukup |
| `internalerror` | plugin menulis nama kebenaran atau tahap akses yang salah |

## Tambah modul sendiri

Lihat [Pembangunan pemalam / API tapak](plugin-dev/api.nomen).

## Pada tapak tanpa penulisan semula URL

Alamat menjadi:

```
/index.php?page=nomen-api&action=query&list=allpages
```

Bahagian `page=nomen-api` ialah laluan; parameter selepasnya sama seperti mod biasa.

## Versi dan sumber keluaran

Kedua-duanya ialah antara muka kecil yang bebas daripada `/nomen-api`:

| Titik akhir | Keterangan |
| --- | --- |
| `GET /api/version` | versi yang sebenarnya dijalankan oleh tapak ini (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | sumber keluaran rasmi, disediakan oleh pemalam `official` tapak rasmi; tapak biasa tiada secara lalai |

Sumber keluaran mengembalikan:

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

`releases` disusun dari terbaharu; `support` mengikut versi minor.

`priority` ialah `security` / `critical` / `normal` / `feature`. Peraturan kemas kini automatik lihat [Kemas kini automatik](ops/auto-update.nomen).

## Perangkap

- **`formatversion`**: bentuk yang dikembalikan sentiasa gaya `formatversion=2` (tatasusunan objek) dan tidak mengenali parameter `formatversion`.
- **`continue`**: apabila senarai tidak muat, `continue` akan disertakan; klien menggunakannya untuk menukar halaman——jangan kira offset sendiri.
- **memberi terlalu banyak `titles` sekaligus**: berpuluh-puluh tidak mengapa, beribu-ribu akan tamat masa——hantar secara berkelompok.
- **modul `admin` menggunakan token OAuth**: token mesti dikeluarkan oleh akaun pentadbir; token pengguna biasa juga akan menerima 403.

## Senarai semak

- [ ] `action=help` dapat menyenaraikan modul
- [ ] program luaran menggunakan `/nomen-api` dan bukannya membaca pangkalan data secara langsung
- [ ] had kadar mencukupi (120 kali / minit / IP)
- [ ] telah berbincang sebelum mematikan suis utama
- [ ] modul dengan data peribadi semuanya ditanda `admin`
