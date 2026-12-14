# config/email-policy.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; setelah mengubah kode, buat ulang saja — perubahan manual akan tertimpa.
>
> Sumber: `config/email-policy.php`

Daftar hitam domain email. Pendaftaran dan penggantian email diblokir di sini; semua permintaan yang diblokir menerima teks yang sama, tanpa membedakan alasan per domain — membedakannya sama saja memberi tahu lawan bahwa mereka tinggal selangkah (satu domain) lagi.

Total 11 item.

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## Lainnya

| Kunci | Variabel lingkungan | Nilai default | Keterangan |
|---|---|---|---|
| `blocked_domains` | — | larik kosong | Add extra blocked domains here; the message stays the same. |
