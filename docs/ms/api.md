<h1>API Tapak</h1>

`/nomen-api` ialah antara muka baca sahaja untuk program membaca data; parameter mengikut kebiasaan MediaWiki: `action=query` dengan `meta` / `list` / `titles`. Nilai pulangan sentiasa JSON, bentuknya tetap `{...}`, tidak berunding dengan header permintaan.

## Penggunaan asas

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
| `action` | `query` / `help` / action yang didaftarkan pemalam; jika tidak dihantar, sama dengan `help` |
| `format` | hanya menyokong `json` (nilai lain 400) |
| `meta` | modul maklumat peringkat tapak |
| `list` | modul senarai, menyokong `limit` / `offset` |
| `titles` / `prop` | ambil medan mengikut tajuk; berbilang dipisahkan dengan `\|` |

**Parameter tatasusunan akan dibuang** (seperti `?x[]=1`); semua nilai diproses sebagai rentetan.

## Modul teras

| Modul | Bentuk | Kandungan |
| --- | --- | --- |
| `meta=siteinfo` | query | nama tapak, alamat, bahasa, versi, kulit, senarai pemalam |
| `meta=version` | query | versi program, versi PHP, jenis pangkalan data |
| `list=allpages` | query | halaman Pages yang diterbitkan (memerlukan pemalam Pages) |
| `prop=info` | titles | maklumat meta halaman |
| `prop=content` | titles | isi halaman (Markdown) |

`allpages` / `info` / `content` didaftarkan oleh pemalam Pages; tanpa Pages dipasang, ketiga-tiganya tiada.

## Had kadar dan kebenaran

- **120 kali / minit / IP untuk seluruh tapak**; jika melebihi, 429 + `Retry-After`.
- Modul mempunyai dua tahap kebenaran: `public` (tanpa nama) dan `admin` (sesi pentadbir, atau token OAuth Bearer pentadbir).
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
| `nosuchaction` | tiada action sedemikian |
| `ratelimited` | had kadar dicetuskan |
| `api-disabled` | suis utama dimatikan |
| `permissiondenied` | memerlukan pentadbir |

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
