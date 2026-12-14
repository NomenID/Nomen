# config/email-policy.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; selepas mengubah kod, jana semula sahaja — perubahan manual akan ditimpa.
>
> Sumber: `config/email-policy.php`

Senarai hitam domain e-mel. Pendaftaran dan penukaran e-mel disekat di sini; semua permintaan yang disekat menerima teks yang sama, tanpa membezakan sebab mengikut domain — membezakannya sama dengan memberitahu pihak lain bahawa mereka hanya tinggal satu domain lagi.

Jumlah 11 item.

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

## Lain-lain

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `blocked_domains` | — | tatasusunan kosong | Add extra blocked domains here; the message stays the same. |
