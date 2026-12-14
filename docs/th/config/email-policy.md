# config/email-policy.php

> หน้านี้สร้างโดย `code-scripts/docgen.php`; หลังแก้โค้ดให้สร้างใหม่ได้เลย — การแก้ด้วยมือจะถูกเขียนทับ
>
> ที่มา: `config/email-policy.php`

บัญชีดำโดเมนอีเมล การสมัครและการเปลี่ยนอีเมลถูกบล็อกที่นี่ คำขอที่ถูกบล็อกทั้งหมดจะได้รับข้อความเดียวกัน ไม่แยกเหตุผลตามโดเมน — การแยกเหตุผลเท่ากับบอกอีกฝ่ายว่าเหลืออีกแค่หนึ่งโดเมนก็ผ่าน

รวม 11 รายการ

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

## อื่น ๆ

| คีย์ | ตัวแปรสภาพแวดล้อม | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|
| `blocked_domains` | — | อาร์เรย์ว่าง | Add extra blocked domains here; the message stays the same. |
