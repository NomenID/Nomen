<h1>Backend carian</h1>

Pemalam carian (`search`) menyemak pangkalan data secara langsung secara lalai dan terus boleh digunakan selepas pemasangan. Apabila halaman bertambah, anda boleh bertukar kepada Meilisearch, OpenSearch atau Elasticsearch.

**Sebelum menukar enjin, sahkan dahulu bahawa ia benar-benar diperlukan**: enjin pangkalan data masih boleh digunakan pada skala berpuluh ribu halaman (kueri `LIKE` + indeks); bertukar kepada enjin luaran bermakna satu lagi perkhidmatan yang perlu diselenggara, disandarkan, dan boleh rosak.

## Konfigurasi

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<kunci carian>",
        "index": "nomen_pages"
    }
}
```

| Kunci | Penerangan |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Bilangan setiap halaman, 1–50, lalai 10 |
| `cache_ttl` | Tempoh cache hasil dalam saat, lalai 300; `0` mematikan cache |
| `<engine>` | Parameter sambungan untuk enjin yang sepadan |

Parameter setiap enjin:

| Enjin | Kunci |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` boleh tanpa garis miring di hujung; kod akan mengendalikannya. `index` lalai `nomen_pages`.

**Jika enjin salah diisi atau tidak dapat disambungkan, ia akan jatuh balik ke pangkalan data secara automatik**; halaman carian tidak akan memaparkan ralat, cuma lebih perlahan. Jadi jika anda «mengonfigurasi Meili tetapi rasanya tidak berkesan», lihat dahulu log ralat.

## Membina indeks

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- Tanpa `--fresh`: hanya menambah dokumen baharu (tulis ganti mengikut slug).
- Dengan `--fresh`: **kosongkan dahulu semua dokumen dalam indeks dengan nama yang sama**, kemudian tolak semuanya.

Apabila `engine` ialah `db`, arahan ini tidak melakukan apa-apa dan terus memberitahu anda bahawa tiada indeks perlu dibina.

## Tetingkap pembinaan semula penuh

`--fresh` ialah «kosongkan di tempat dan isi semula»: antara pengosongan dan pengisian, carian adalah kosong. Beberapa saat jika halaman hanya beratus-ratus; mungkin berpuluh saat jika berpuluh ribu.

**Jika tapak besar dan anda tidak mahu gangguan**, jangan gunakan `--fresh`; lakukan sebaliknya dalam dua langkah:

1. Bina nama indeks baharu secara manual dalam Meilisearch (contohnya `nomen_pages_new`), halakan `index` dalam `config/plugins/search.json` kepadanya, jalankan `search:reindex` sekali tanpa `--fresh` (indeks baharu sememangnya kosong).
1. Selepas selesai menolak, tukar `index` kembali kepada nama rasmi, tukar secara atomik menggunakan `POST /swap-indexes` Meilisearch, kemudian padam indeks lama.

**Bagi tapak yang cakera tidak muat untuk dua salinan «lama + baharu», anda sendiri perlu membuat keputusan ini**: `--fresh` akan ada tempoh kosong, swap memerlukan ruang untuk satu salinan lagi.

## Di mana Meilisearch dipasang

Jika mesin menggunakan cakera mekanikal, **indeks mesti diletakkan pada cakera pantas**. Dalam ujian, meletakkan indeks LMDB Meilisearch pada cakera perlahan menjadikan kependaman carian daripada 60ms menjadi 9.6 saat. Log dan sandaran dengan baca/tulis berjujukan tidak mengapa pada cakera perlahan; data yang padat dengan bacaan rawak tidak boleh.

```bash
# sahkan direktori data
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

Dalam persekitaran pengeluaran, berikan Meilisearch sekurang-kurangnya satu proses berasingan dan satu `master_key`; gunakan kunci carian baca sahaja sebagai `api_key`, jangan isikan admin key ke dalam konfigurasi pemalam, pemalam hanya perlu menulis dokumen dan mencari.

## Apa yang dimasukkan ke dalam indeks

Yang ditolak oleh pemalam ialah **halaman Pages yang telah diterbitkan**: tajuk, ringkasan, teks biasa badan, slug, masa kemas kini. Jika selepas `--fresh` halaman carian langsung tidak menjumpai sebarang hasil, semak mengikut urutan ini:

1. Adakah halaman itu `published` (draf tidak masuk ke indeks).
1. Adakah bilangan output `search:reindex` sepadan dengan bilangan halaman di panel admin.
1. Adakah nama `index` dalam enjin sepadan dengan konfigurasi (huruf besar/kecil, sama ada ada ruang tambahan).

## Halaman carian

Titik pelekap lalai ialah `/search`; ia boleh diubah di panel admin di bawah «Titik sambungan». Rentetan kueri ialah `?q=`, nombor halaman ialah `?page=`.

Anda juga boleh melalui API tapak:

```
GET /nomen-api?action=query&list=search&srsearch=<kata kunci>
```

Hasil yang dikembalikan mengandungi medan `engine`, yang menunjukkan enjin mana yang menjawab kali ini, berguna semasa menyelesaikan masalah.

## Cache

`cache_ttl` lalai 300 saat. Hasil carian dicache mengikut «enjin + kata kunci + nombor halaman + bilangan setiap halaman», jadi:

- Selepas mengubah kandungan halaman, carian hanya memaparkannya selewat-lewatnya 5 minit kemudian; untuk kesan serta-merta, kosongkan cache.
- Backend cache ialah yang disatukan tapak (Redis / fail / pangkalan data); jika Redis tidak dikonfigurasi, ia jatuh ke fail.

## Senarai semak

- [ ] Ejaan `engine` betul
- [ ] `host` boleh disambungkan dari tapak ini (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` ialah kunci carian, bukan master key
- [ ] `search:reindex` telah dijalankan, bilangan sepadan
- [ ] Untuk tapak besar, sahkan dahulu ruang cakera dan tempoh kosong yang boleh diterima sebelum pembinaan semula
- [ ] Masa cache telah dilaraskan mengikut «kekerapan kemas kini kandungan»
