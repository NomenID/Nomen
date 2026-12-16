<h1>สถานะบนมือถือและการยืนยันบนโทรศัพท์</h1>

สถานะที่ไคลเอนต์มือถือคอยตรวจสอบ (เช่น คำขอเข้าสู่ระบบที่รอการยืนยัน) มาจาก endpoint เดียว คือ `GET /api/mobile/status` ปลั๊กอินเพิ่มส่วนของตัวเองผ่าน hook `mobile.status` แกนกลางกำหนดเพียงโครงหุ้มและไม่ขึ้นกับปลั๊กอินใด

## Endpoint

| Endpoint | วัตถุประสงค์ |
| --- | --- |
| `GET /api/mobile/status` | รวบรวมสถานะบนมือถือ; ปลั๊กอินคืนส่วนของตนเอง |
| `POST /api/mobile/device-token` | เซิร์ฟเวอร์ของแอปแลก token การเข้าถึง OAuth ของตนเป็น token อุปกรณ์ที่อายุยาว |

`/api/mobile/status` รองรับการยืนยันตัวตนสองแบบ:

- `Authorization: Bearer <access token>`: token การเข้าถึง OAuth หรือ token อุปกรณ์ที่มี scope `mobile.status`
- เซสชันเบราว์เซอร์จาก origin เดียวกัน: ใช้โดยหน้าการยืนยัน; ตรวจเฉพาะเมื่อไม่มี token Bearer

ไม่รับ `access_token` ใน query หากไม่มี token จะคืน 401; token ที่ไม่มี `mobile.status` จะคืน 403 พร้อม `missing_scope: ["mobile.status"]` เพื่อให้ไคลเอนต์ขออนุญาตใหม่ได้ การตอบกลับมี `Cache-Control: no-store` และจำกัดอัตราตาม token/เซสชัน; เกินขีดจำกัดจะคืน 429 พร้อม `poll_after`

## การตอบกลับ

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

`poll_after` มีหน่วยเป็นวินาที ค่าระดับบนสุดคือคำแนะนำขณะว่าง (ค่าเริ่มต้น 15); ส่วนที่ยังมีงานสามารถขอค่าที่เล็กกว่าได้ (เช่น 1–2 ขณะมีคำขอรออยู่) และไคลเอนต์ใช้ค่าที่น้อยที่สุดที่มี หากไม่มีอะไรต้องรายงาน ปลั๊กอินจะไม่ส่งส่วนนั้น; เมื่อไม่มีผู้ฟัง `mobile.status` การตอบกลับยังมี `ok` และ `sections` ว่าง หาก callback ใดโยนข้อยกเว้น จะหายเฉพาะส่วนของมันเอง หากการตอบกลับทั้งหมดเกิน 64 KB ส่วนจะถูกละทิ้งจากท้ายและเพิ่ม `truncated: true`

## Scope

ตาราง scope ของแกนกลางมี `mobile.status` (ความเสี่ยงปานกลาง) ปลั๊กอินลงทะเบียน scope ของตนเองผ่าน `oauth.scopes`; ส่วนที่อ่านข้อมูลอ่อนไหวต้องตรวจ `context.scopes` ตาม scope ของตนเอง ไม่ใช่แค่ scope พื้นฐาน `mobile.status` — ไม่อย่างนั้น token ที่ออกก่อนติดตั้งปลั๊กอินจะเห็นข้อมูลใหม่โดยอัตโนมัติ

## Hook mobile.status

ใน `Hooks::filter` ปกติ callback เดียวที่โยนข้อยกเว้นจะทำให้ทั้งลูกโซ่หยุด; การรวมสถานะแยกแต่ละ callback ออกจากกัน ทำงานเทียบเท่ากับ `Hooks::filterIsolated('mobile.status', [], $context)`:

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

`$context` มี `user_id`, `scopes` (scope ที่ให้แก่ token; เมื่อยืนยันด้วยเซสชันจะเป็น scope ทั้งหมด), `via` (`token` / `session`), `client_id`, `user_agent` และ `ip` กฎ:

- อ่านอย่างเดียว ไม่มีผลข้างเคียง แปลงเป็น JSON ได้; คีย์ของส่วนคือ slug ของปลั๊กอิน
- อย่าใส่การเขียนลงใน endpoint สถานะ (การอนุมัติ/ยกเลิกยังใช้ POST ของปลั๊กอินเอง)
- ผลลัพธ์ของ endpoint สถานะไม่ถูกแคชข้ามคำขอ

## Token อุปกรณ์

แอปบนมือถือมักไม่ได้รับ token การเข้าถึง OAuth ที่เรียก ID ได้โดยตรงหลังเข้าสู่ระบบ เซิร์ฟเวอร์ของแอปสามารถแลก token การเข้าถึงของตนเป็น token อุปกรณ์อายุยาวที่มี scope ที่กำหนดได้:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

คืน `token` (ใช้ใน `Authorization: Bearer` แบบเดียวกัน), `token_type`, `expires_in` และ `scope` หากไม่ส่ง `scope` จะใช้ scope ทั้งหมดของ token แม่; scope ที่ขอต้องมีอยู่ใน token แม่แล้ว หากขาดจะคืน 403 + `missing_scope` อายุการใช้งานควบคุมโดย `device_token_ttl` ใน `config/app.php` (ค่าเริ่มต้น 30 วัน); token อุปกรณ์เก็บในตารางเดียวกับ token การเข้าถึงทั่วไป และเพิกถอนได้เหมือนกัน

## วินัยการ polling

- ทำ polling เฉพาะเมื่ออยู่เบื้องหน้า; หยุดเมื่อหน้าถูกซ่อนหรือแอปย้ายไปเบื้องหลัง และตรวจอีกครั้งเมื่อกลับมา
- ขณะว่างใช้ `poll_after` ระดับบนสุด (ค่าเริ่มต้น 15 วินาที) ขณะมีคำขอค้างอยู่ให้ใช้ค่าของส่วน (ปกติ 1–2 วินาที)
- เมื่อได้ 429 ให้ถอยตาม `poll_after` / `Retry-After`; เมื่อล้มเหลวก็ให้ถอยเช่นกัน
- ไม่มี push โทรศัพท์ที่ไม่ได้เปิดทั้งหน้าและแอปจะไม่ได้รับอะไร; ควรรักษาการเข้าสู่ระบบด้วย QR หรือวิธีสำรองอื่นไว้ที่หน้าเข้าสู่ระบบของคอมพิวเตอร์

## ตัวอย่างอ้างอิง

ปลั๊กอิน `device-login` ที่มาพร้อมชุดเป็นตัวอย่างที่สมบูรณ์: ฝั่งคอมพิวเตอร์ `/device-login/start` กรอกบัญชีและแสดงรหัสสองหลัก; ฝั่งโทรศัพท์ `/device-login/confirm` หรือแอปจะทำ polling ด้วย token ที่มี scope `mobile.status` + `device-login` และอนุมัติหรือยกเลิกผ่าน `POST /device-login/approve` / `deny`
