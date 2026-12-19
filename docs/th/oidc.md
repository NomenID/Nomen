<h1>OpenID Connect</h1>

Nomen ให้บริการทั้ง OAuth 2.0 และ OpenID Connect สิ่งที่ฝ่ายที่เชื่อมต่อได้รับคือ «ผู้ใช้รายนี้คือใคร» โดยไม่แตะข้อมูลอื่นใดของเว็บไซต์:

- ต้องการเพียงตัวตนและยินดีเรียก `/api/userinfo` เอง: ใช้โฟลว์รหัสอนุญาต (authorization code) ของ OAuth 2.0
- ไคลเอนต์ OIDC มาตรฐาน: อ่านเอกสาร discovery แล้วดึงตัวตนจาก `id_token` โดยตรง ไม่ต้องเรียกอินเทอร์เฟซอีกครั้ง

**ไม่ต้องมีสวิตช์**: พร้อมใช้งานเสมอเมื่อ PHP มีส่วนขยาย openssl; หากไม่มี openssl จะให้บริการเฉพาะ OAuth ทั่วไปและไม่มีการออก `id_token`

## สร้างแอปก่อน

สร้างในส่วน «แอป» ของแผงผู้ดูแล หรือบนแพลตฟอร์มเปิด (เมื่อติดตั้ง `open-platform`) ให้ผู้พัฒนาสร้างเอง สองสิ่งที่ต้องกรอก:

| ฟิลด์ | คำอธิบาย |
| --- | --- |
| ที่อยู่ callback | รหัสอนุญาตถูกส่งไปที่ไหน **ต้องตรงกันทีละไบต์** มีทับเพิ่มอีกหนึ่งตัวไม่ได้ |
| scope | ติ๊ก scope ที่อนุญาตให้ขอ |

เมื่อสร้างเสร็จจะได้ `client_id` และ `client_secret` **secret แสดงเพียงครั้งเดียว** ถ้าหายต้องรีเซ็ตอย่างเดียว แอปที่ต้องใช้ PKCE สามารถติ๊ก «บังคับ PKCE» บนแอปได้ (`oauth_clients.pkce_required`)

CaelLabID เป็นหนึ่งในอินสแตนซ์ดังกล่าว แพลตฟอร์มเปิดอยู่ที่ [https://id.caellab.com/open](https://id.caellab.com/open) อินสแตนซ์ Nomen อื่น ๆ ให้เปลี่ยนโดเมนในตัวอย่างเป็นของตัวเอง

## scope และความเสี่ยง

หน้าอนุญาตจัดเรียงตามระดับความเสี่ยง: scope ความเสี่ยงต่ำติ๊กไว้ตามค่าเริ่มต้น ส่วนปานกลางและสูงไม่ติ๊ก ผู้ใช้ต้องติ๊กเอง; เมื่อติ๊กความเสี่ยงปานกลางหรือสูง จะมีหน้ายืนยันอีกครั้งก่อนส่ง

| scope | ความเสี่ยง | ให้อะไร |
| --- | --- | --- |
| `openid` | ต่ำ | ให้เสมอ เฉพาะ `sub` |
| `profile` | ต่ำ | ชื่อผู้ใช้ ชื่อที่แสดง อวตาร |
| `email` | ปานกลาง | อีเมลที่ตรวจสอบแล้ว |
| `gender` | ปานกลาง | เพศ |
| `birthdate` | ปานกลาง | วันเกิด `YYYY-MM-DD` |
| `country` | ปานกลาง | ประเทศ / ภูมิภาค (`ISO 3166-1 alpha-2`) |
| `bot.keys` | สูง | ออกคีย์ Bot ในนามผู้ใช้ คีย์เขียนแทนผู้ใช้ได้ |

ระดับเปลี่ยนได้ใน `scope_risks` ใน `config/app.php` และยอมรับเฉพาะ `low` / `medium` / `high`; scope ที่ปลั๊กอินเพิ่ม หากไม่ประกาศความเสี่ยงจะนับเป็น `high` หากเปลี่ยนแล้วรายการ scope ในเอกสาร discovery ไม่ตามมา แสดงว่าขาดที่นี่

บนเว็บไซต์ที่ติดตั้ง `quick-central-login` แอปของฝั่งแรกจะข้ามหน้ายืนยันทั้งหมด — ออกแบบตามหลัก «แอปนี้เป็นของเว็บไซต์นี้เอง» สิ่งที่เหลือให้ผู้ใช้เป็นเพียง `spicallogin` ใน callback

## เอนด์พอยต์

| ที่อยู่ | วัตถุประสงค์ |
| --- | --- |
| `/.well-known/openid-configuration` | เอกสาร discovery: เอนด์พอยต์, scope, อัลกอริทึมลายเซ็น ไคลเอนต์มาตรฐานมักอ่านเพียงอันนี้ |
| `/oidc/jwks.json` | คีย์สาธารณะสำหรับลงนาม `id_token` (RS256) พร้อม `kid` |
| `/oauth/authorize` | หน้าอนุญาต (ใช้ร่วมกันระหว่าง OAuth และ OIDC) |
| `/oauth/token` | แลกเปลี่ยนรหัสอนุญาตเป็นโทเคน, รีเฟรชโทเคน |
| `/api/userinfo` | อ่านข้อมูลผู้ใช้ (Bearer) |
| `/api/token-info` | ตรวจว่าโทเคนยังใช้ได้หรือไม่ |
| `/oauth/revoke` | เพิกถอนโทเคน |

`issuer` ในเอกสาร discovery นำมาจาก `base_url` ฝ่ายที่เชื่อมต่อตรวจ `iss` โดยยึดตามค่านั้น

**nginx ต้องปล่อย `/.well-known/`**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

อาการเมื่อขาด: «เอกสาร discovery คืน 404 แต่เอนด์พอยต์อื่นปกติ» — มักถูกวินิจฉัยผิดว่าไม่ได้ใช้งาน OIDC

## โฟลว์รหัสอนุญาต

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

หลังจากผู้ใช้ยืนยันแล้วจะถูกส่งกลับ:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **ต้องตรวจ `state`** ไม่เช่นนั้นจะเป็น CSRF
- **`spicallogin` เป็นเพียงเครื่องหมาย «เข้าสู่ระบบด่วน»** อย่าเทียบค่า (ต่างกันในแต่ละเว็บไซต์) เห็นแล้วถือเป็นคำใบ้
- `code` ใช้ได้ **10 นาที** และใช้ครั้งเดียวแล้วหมดอายุทันที

แลกเปลี่ยนเป็นโทเคน:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

ยังสามารถใส่ `client_id` / `client_secret` ในฟอร์มได้ รองรับทั้งสองวิธี คำตอบ:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## โทเคน

| ประเภท | อายุใช้งาน |
| --- | --- |
| รหัสอนุญาต | 10 นาที |
| access\_token | 1 ชั่วโมง |
| refresh\_token | 180 วัน **รีเฟรชครั้งเดียวทำให้อันเก่าหมดอายุทันที** |

โทเคนเก็บเป็น hash เท่านั้น หลังออกแล้วแม้แต่เว็บไซต์เองก็ดึงข้อความดิบไม่ได้ การเพิกถอนใช้ `POST /oauth/revoke` (`token` + เลือก `token_type_hint=access_token|refresh_token`) คืน 200 เสมอ การยืนยันไคลเอนต์: `client_id` + `client_secret` (ไคลเอนต์ลับ) หรือเฉพาะ `client_id` (ไคลเอนต์สาธารณะ) หรือใช้ Basic

เมื่อรีเฟรช อายุของ `refresh_token` ใหม่นับใหม่จาก 180 วัน

## id\_token

`id_token` คือ JWT ที่ลงนามด้วย RS256 โดย `kid` ตรงกับ JWKS

| claim | เมื่อใดมี | คำอธิบาย |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | เสมอ | `aud` คือ client\_id; `exp` เป็นไปตาม `access_token_ttl` |
| `nonce` | เมื่อคำขออนุญาตมี `nonce` | เขียนกลับตามเดิม ไคลเอนต์เปรียบเทียบเอง |
| `preferred_username` / `name` / `picture` | เมื่อ scope มี `profile` | `picture` เป็นที่อยู่แบบสัมบูรณ์ |
| `email` / `email_verified` | เมื่อ scope มี `email` |  |
| `gender` | เมื่อ scope มี `gender` | ค่าต่าง ๆ กำหนดโดย `config/genders.php` |
| `birthdate` | เมื่อ scope มี `birthdate` | `YYYY-MM-DD` ไม่กรอกก็ไม่แสดง claim นี้ |
| `country` | เมื่อ scope มี `country` | `ISO 3166-1 alpha-2` |

**`sub` เป็นระดับแอป**: คนเดียวกันได้ `sub` ต่างกันในแต่ละแอป และเป็นค่าเดียวกับที่ `/api/userinfo` คืน การเชื่อมโยงข้ามแอปต้องใช้วิธีอื่น

เมื่อรีเฟรชโทเคน `id_token` จะออกใหม่ด้วย แต่ไม่เขียน `nonce` กลับ (สเปกกำหนดเฉพาะขั้นรหัสอนุญาต)

## คีย์ลงนาม

สร้าง RSA 2048 เมื่อใช้ครั้งแรก เก็บใน `data/oidc-key.json` (0600 ไม่เข้า repo ไม่เข้าแพ็กเกจปล่อย)

- **ลบไฟล์นี้เท่ากับเปลี่ยนคีย์**: ฝ่ายที่แคช JWKS ไว้ต้องดึงใหม่ และ id\_token ที่ออกไปแล้วทั้งหมดตรวจไม่ผ่าน
- การใช้คีย์ร่วมกันหลายเครื่องต้องแชร์ `data/`
- ไม่มี openssl `jwks.json` จะคืนลิสต์ว่าง และ `/oauth/token` ไม่ออก `id_token` นอกนั้นทำงานปกติ

## ตรวจสอบ id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**อย่าอ่านแค่ payload โดยไม่ตรวจลายเซ็น**: `id_token` เป็น JWT payload เป็น base64 — ใครก็แก้ได้

## ข้อมูลผู้ใช้

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

ฟิลด์ให้ตาม scope: `openid` ให้ `sub`; `profile` ให้ `username` / `display_name` / `avatar`; `email` ให้ `email` / `email_verified`; `gender` ให้ `gender`; `birthdate` ให้ `birthdate` (`YYYY-MM-DD`) สองรายการหลังไม่กรอกจะคืน `null` ฝ่ายที่เชื่อมต่อสามารถลบค่าเก่าตามนั้น `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` อาจเป็นพาธสัมพัทธ์ในเว็บไซต์** ใช้ก่อนให้ต่อที่อยู่เว็บไซต์ด้านหน้า
- **`sub` เป็นระดับแอป** อย่าใช้ระบุคนเดียวกันข้ามแอป

|  | id\_token | userinfo |
| --- | --- | --- |
| รูปแบบ | โทเคนลงนามใช้ครั้งเดียว | ต้องเรียกด้วย Bearer ทุกครั้ง |
| `picture` | ที่อยู่แบบสัมบูรณ์ | `avatar` เป็นพาธสัมพัทธ์ในเว็บไซต์ |
| ปรับแต่ง claim | ฮุก `oidc.claims` | ฮุก `userinfo.claims` |

ฮุกสองตัวไม่เกี่ยวข้องกัน: `oidc.claims` ส่งผลกับ id\_token เท่านั้น

## ขีดจำกัดอัตรา

| เอนด์พอยต์ | ขีดจำกัด (ต่อ IP ที่ขอ) |
| --- | --- |
| `/oauth/token` | 30 ครั้ง / นาที |
| `/api/userinfo` | 60 ครั้ง / นาที |
| `/api/token-info` | 30 ครั้ง / นาที |

เกินจะคืน 429 โดยเฮดเดอร์มี `Retry-After` **การเรียกระหว่างเซิร์ฟเวอร์อย่าแลกโทเคนต่อผู้ใช้** แคช access\_token จนหมดอายุ

## ข้อผิดพลาด

รูปแบบเดียวกัน:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | สาเหตุทั่วไป |
| --- | --- |
| `invalid_client` | client\_id / secret ผิด หรือวิธีตรวจสอบสิทธิ์ไม่ถูกต้อง |
| `invalid_grant` | รหัสหมดอายุ ใช้ไปแล้ว หรือ redirect\_uri ไม่ตรงกัน |
| `invalid_request` | พารามิเตอร์ขาด หรือ `response_type` ผิด |
| `invalid_scope` | ขอ scope ที่ไม่ได้ติ๊ก |
| `rate_limited` | โดนขีดจำกัดอัตรา |

`redirect_uri` ไม่ตรงกันเป็นกรณีที่พบบ่อยที่สุด เวลาดีบั๊กให้ปริ้นต์ที่อยู่ทั้งสองแล้วเทียบทีละตัวอักษร สังเกตทับท้าย, http/https และหมายเลขพอร์ต

## การทดสอบ

ไม่ต้องมีบัญชีจริงก็ตรวจได้เกือบหมด:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

ถ้าโครงสร้างถูกต้องและ `kid` ตรงกับคีย์สาธารณะ แสดงว่าสายการลงนามใช้ได้ การเข้าสู่ระบบจริงยังต้องให้ผู้ใช้อนุมัติการอนุญาต (อาจมีการตรวจสอบสองขั้นตอนเพิ่ม)

## กับดัก

- **พร็อกซีย้อนกลับปล่อยเฉพาะ `/oauth/*`**: เอกสาร discovery คืน 404
- **Cloudflare แคช `/.well-known/*`**: หลังหมุนคีย์ ฝ่ายที่เชื่อมต่อยังได้อันเก่า ให้ตั้งแคชสั้นให้พาธนี้
- **`iss` กับ `base_url` ไม่ตรงกัน**: เปลี่ยนโดเมนแต่ไม่ได้เปลี่ยน `base_url` การตรวจ `iss` ของทุกฝ่ายจึงล้มเหลว
- **สิทธิ์ไฟล์คีย์ส่วนตัว**: `data/oidc-key.json` ต้องเป็น 0600 และเจ้าของคือ `www`
- **ทับเพิ่มหนึ่งตัวใน `redirect_uri`**: แลกรหัสอนุญาตเป็นโทเคนจะได้ `invalid_grant` ทันที

## รายการตรวจสอบ

- [ ] เอกสาร discovery คืน 200 และ `issuer` เป็นที่อยู่ที่ถูกต้อง
- [ ] `jwks.json` มี `kid`
- [ ] nginx ปล่อย `/.well-known/`
- [ ] `data/oidc-key.json` อยู่ในแบ็กอัป
- [ ] ตรวจ `state` แล้ว
- [ ] ตรวจลายเซ็นและตรวจ `iss` / `aud` / `exp` / `nonce`
- [ ] ใช้ `sub` เป็นคีย์หลักของผู้ใช้ ไม่ใช่อีเมล
- [ ] เก็บ `refresh_token` และจัดการ «อันเก่าหมดอายุ»
- [ ] แคชโทเคนจนหมดอายุ ไม่แลกใหม่ทุกคำขอ
