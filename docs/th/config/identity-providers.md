# config/identity-providers.php

> หน้านี้สร้างขึ้นโดย `code-scripts/docgen.php` หากแก้ไขโค้ดแล้วให้สร้างใหม่ได้เลย การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `config/identity-providers.php`

ค่าเริ่มต้นสำหรับการเข้าสู่ระบบของบุคคลที่สาม ในส่วน「วิธีการเข้าสู่ระบบ」ของหน้าผู้ดูแลระบบ (admin) ยังปรับทีละฟิลด์ได้ ตารางนี้เป็นเพียงค่าเริ่มต้นตอนสร้างผู้ให้บริการ (provider) ใหม่ ชื่อฟิลด์ตรงกับคีย์ JSON ที่ userinfo ของแต่ละบริการส่งกลับมา

ทั้งหมด 56 รายการ

## github

| คีย์ | ตัวแปรสภาพแวดล้อม | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | URL ของไอคอนบนปุ่ม หากปล่อยว่างจะใช้ตัวอักษรแรกแทน |
| `github.name` | — | GitHub | ชื่อที่แสดง |
| `github.type` | — | oauth2 | ประเภทโปรโตคอล ปัจจุบันมีเพียง `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | URL ของหน้าให้สิทธิ์ ที่เบราว์เซอร์จะไปยังหน้านั้น |
| `github.token_url` | — | https://github.com/login/oauth/access_token | URL สำหรับแลก token |
| `github.userinfo_url` | — | https://api.github.com/user | URL สำหรับดึงข้อมูลผู้ใช้ |
| `github.emails_url` | — | https://api.github.com/user/emails | URL สำหรับดึงรายการอีเมล หากปล่อยว่างจะไม่ตรวจสอบ |
| `github.scopes` | — | read:user user:email | scope ที่ขอ โดยแยกด้วยช่องว่าง |
| `github.subject_field` | — | id | ฟิลด์ในข้อมูลผู้ใช้ที่ใช้เป็น ID ที่ไม่ซ้ำ |
| `github.email_field` | — | email | ฟิลด์อีเมล |
| `github.name_field` | — | name | ฟิลด์ชื่อเล่น |
| `github.avatar_field` | — | avatar_url | ฟิลด์รูปภาพผู้ใช้ (avatar) |
| `github.email_verified_field` | — | '' | ฟิลด์ที่บอกว่า「อีเมลได้รับการยืนยันแล้วหรือไม่」 หากปล่อยว่างหมายถึงเชื่อถืออีเมลที่ฝ่ายนั้นส่งกลับมา |
| `github.token_auth` | — | post | วางข้อมูลประจำตัว (credentials) ตรงไหนเมื่อแลก token: `post` วางในฟอร์ม `basic` วางในหัว (header) Authorization |

## google

| คีย์ | ตัวแปรสภาพแวดล้อม | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | URL ของไอคอนบนปุ่ม หากปล่อยว่างจะใช้ตัวอักษรแรกแทน |
| `google.name` | — | Google | ชื่อที่แสดง |
| `google.type` | — | oidc | ประเภทโปรโตคอล ปัจจุบันมีเพียง `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | URL ของหน้าให้สิทธิ์ ที่เบราว์เซอร์จะไปยังหน้านั้น |
| `google.token_url` | — | https://oauth2.googleapis.com/token | URL สำหรับแลก token |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | URL สำหรับดึงข้อมูลผู้ใช้ |
| `google.emails_url` | — | '' | URL สำหรับดึงรายการอีเมล หากปล่อยว่างจะไม่ตรวจสอบ |
| `google.scopes` | — | openid profile email | scope ที่ขอ โดยแยกด้วยช่องว่าง |
| `google.subject_field` | — | sub | ฟิลด์ในข้อมูลผู้ใช้ที่ใช้เป็น ID ที่ไม่ซ้ำ |
| `google.email_field` | — | email | ฟิลด์อีเมล |
| `google.name_field` | — | name | ฟิลด์ชื่อเล่น |
| `google.avatar_field` | — | picture | ฟิลด์รูปภาพผู้ใช้ (avatar) |
| `google.email_verified_field` | — | email_verified | ฟิลด์ที่บอกว่า「อีเมลได้รับการยืนยันแล้วหรือไม่」 หากปล่อยว่างหมายถึงเชื่อถืออีเมลที่ฝ่ายนั้นส่งกลับมา |
| `google.token_auth` | — | post | วางข้อมูลประจำตัว (credentials) ตรงไหนเมื่อแลก token: `post` วางในฟอร์ม `basic` วางในหัว (header) Authorization |

## microsoft

| คีย์ | ตัวแปรสภาพแวดล้อม | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | URL ของไอคอนบนปุ่ม หากปล่อยว่างจะใช้ตัวอักษรแรกแทน |
| `microsoft.name` | — | Microsoft | ชื่อที่แสดง |
| `microsoft.type` | — | oidc | ประเภทโปรโตคอล ปัจจุบันมีเพียง `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | URL ของหน้าให้สิทธิ์ ที่เบราว์เซอร์จะไปยังหน้านั้น |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | URL สำหรับแลก token |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | URL สำหรับดึงข้อมูลผู้ใช้ |
| `microsoft.emails_url` | — | '' | URL สำหรับดึงรายการอีเมล หากปล่อยว่างจะไม่ตรวจสอบ |
| `microsoft.scopes` | — | openid profile email | scope ที่ขอ โดยแยกด้วยช่องว่าง |
| `microsoft.subject_field` | — | sub | ฟิลด์ในข้อมูลผู้ใช้ที่ใช้เป็น ID ที่ไม่ซ้ำ |
| `microsoft.email_field` | — | email | ฟิลด์อีเมล |
| `microsoft.name_field` | — | name | ฟิลด์ชื่อเล่น |
| `microsoft.avatar_field` | — | picture | ฟิลด์รูปภาพผู้ใช้ (avatar) |
| `microsoft.email_verified_field` | — | '' | ฟิลด์ที่บอกว่า「อีเมลได้รับการยืนยันแล้วหรือไม่」 หากปล่อยว่างหมายถึงเชื่อถืออีเมลที่ฝ่ายนั้นส่งกลับมา |
| `microsoft.token_auth` | — | post | วางข้อมูลประจำตัว (credentials) ตรงไหนเมื่อแลก token: `post` วางในฟอร์ม `basic` วางในหัว (header) Authorization |

## caellabid

| คีย์ | ตัวแปรสภาพแวดล้อม | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | URL ของไอคอนบนปุ่ม หากปล่อยว่างจะใช้ตัวอักษรแรกแทน |
| `caellabid.name` | — | CaelLabID | ชื่อที่แสดง |
| `caellabid.type` | — | oidc | ประเภทโปรโตคอล ปัจจุบันมีเพียง `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | URL ของหน้าให้สิทธิ์ ที่เบราว์เซอร์จะไปยังหน้านั้น |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | URL สำหรับแลก token |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | URL สำหรับดึงข้อมูลผู้ใช้ |
| `caellabid.emails_url` | — | '' | URL สำหรับดึงรายการอีเมล หากปล่อยว่างจะไม่ตรวจสอบ |
| `caellabid.scopes` | — | openid profile | scope ที่ขอ โดยแยกด้วยช่องว่าง |
| `caellabid.subject_field` | — | sub | ฟิลด์ในข้อมูลผู้ใช้ที่ใช้เป็น ID ที่ไม่ซ้ำ |
| `caellabid.email_field` | — | email | ฟิลด์อีเมล |
| `caellabid.name_field` | — | display_name | ฟิลด์ชื่อเล่น |
| `caellabid.avatar_field` | — | avatar | ฟิลด์รูปภาพผู้ใช้ (avatar) |
| `caellabid.email_verified_field` | — | '' | ฟิลด์ที่บอกว่า「อีเมลได้รับการยืนยันแล้วหรือไม่」 หากปล่อยว่างหมายถึงเชื่อถืออีเมลที่ฝ่ายนั้นส่งกลับมา |
| `caellabid.token_auth` | — | post | วางข้อมูลประจำตัว (credentials) ตรงไหนเมื่อแลก token: `post` วางในฟอร์ม `basic` วางในหัว (header) Authorization |
