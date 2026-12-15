# ฮุก: เนื้อหาและ Site API

> หน้านี้สร้างโดย `code-scripts/docgen.php` แก้โค้ดแล้วสร้างใหม่ได้เลย การแก้ด้วยมือจะถูกเขียนทับ
>
> ที่มา: `docs-internal/docmeta/hooks.json` และจุดเรียกใช้ `Hooks::filter` / `Hooks::emit` ในโค้ด

## ฮุกในกลุ่มนี้

| ฮุก | ประเภท | พารามิเตอร์ | จังหวะ |
|---|---|---|---|
| `activity.levels` | filter | levels | ก่อนเขียน / แสดงบันทึกกิจกรรม; ปลั๊กอินใช้「ชื่อแอ็กชัน => white\|blue\|amber\|red」เพื่อเพิ่มสีของตัวเอง |
| `api.request` | filter | params | หลังรวมพารามิเตอร์ของ `/nomen-api` (`$_GET` + `$_POST`) และกรองประเภทแล้ว ก่อนตรวจสอบ format / action; เปลี่ยนแปลงพารามิเตอร์หรือแยกการทำงานตาม action ได้ |
| `api.response` | filter | data | ก่อนที่การตอบสนองปกติของ `/nomen-api` จะถูกเข้ารหัสเป็น JSON; การตอบสนองข้อผิดพลาด (`api.error`) ไม่ผ่านจุดนี้ |
| `api.siteinfo` | filter | info, siprops, params | หลังประกอบ siteinfo ของ `/nomen-api` เสร็จ |
| `app.shell.props` | filter | props, userId, page | หลังเปลือก SPA ของพื้นที่แอปประกอบ props ครบชุด (viewer / brand / footerHtml / csrf / locales / page); ใช้ร่วมกับ `/api/app/*` และการโหลดครั้งแรก `page` คืออาร์เรย์ page / data ของหน้าปัจจุบัน คืนค่าที่ไม่ใช่ null เพื่อแทนที่ props ทั้งชุด |
| `asset.base_url` | filter | base, kind, config | เมื่อ `Assets::url()` กำหนดฐานสำหรับประเภททรัพยากร; `base` คือคำนำหน้าที่คำนวณจาก `config/assets.php` และ `asset.kinds` (สตริงว่าง = พาธสัมพัทธ์กับไซต์), `config` คืออาร์เรย์การกำหนดค่าที่โหลดแล้ว คืนค่า non-null เพื่อแทนที่ฐาน |
| `asset.deleted` | run | kind, file, context | หลังจากไฟล์เก่าบนเครื่องถูกลบจริง; ปัจจุบันทริกเกอร์เมื่อเปลี่ยนอวาตาร์ `context` มี user_id |
| `asset.kinds` | filter | kinds | เมื่ออ่านตารางประเภททรัพยากรที่อัปโหลด; `kinds` จับคู่ประเภท => คำนำหน้าเริ่มต้นของไซต์ (ค่าเริ่มต้น avatars / develops / recovery) ปลั๊กอินสามารถเพิ่มประเภทหรือเปลี่ยนคำนำหน้าได้ |
| `asset.stored` | run | kind, file, context | หลังจากไฟล์ที่อัปโหลดถูกเขียน; `file` สัมพัทธ์กับ `/assets/<kind>/` (ไฟล์แนบการกู้คืนใช้ `รหัสคำขอ/ชื่อไฟล์`), `context` มีข้อมูลแหล่งที่มา (อวาตาร์มี user_id / previous; ไฟล์แนบมี request_id / name) |
| `asset.url` | filter | url, kind, path, context | เมื่อสร้าง URL ของทรัพยากรที่อัปโหลด (อวาตาร์ ไอคอนแอป / ลงชื่อเข้าใช้ ไฟล์แนบการกู้คืนบัญชี); `url` คือ URL สุดท้ายที่ประกอบแล้ว, `kind` คือ `avatars` / `develops` / `recovery`, `path` สัมพัทธ์กับ `/assets/<kind>/`, `context` มี `base` (คำนำหน้าภายนอก สตริงว่าง = สัมพัทธ์กับไซต์) คืนค่า non-null เพื่อแทนที่ URL สุดท้าย |
| `bot.action` | filter | actions | หลังประกอบรายการแอ็กชันของ BotKey ในไซต์นี้เสร็จ; ปลั๊กอินลงทะเบียน แทนที่ หรือลบแอ็กชันได้ |
| `bot.action.approval` | filter | needs, action, key, input | ก่อนตัดสินว่าแอ็กชันหนึ่งต้องผ่านการอนุมัติหรือไม่; คืนค่า true เพื่อบังคับให้อนุมัติ false เพื่อดำเนินการทันที (แอ็กชัน destructive ก็จะดำเนินการทันทีเช่นกัน) |
| `bot.approval.decide` | run | approval, approved | หลังจากผู้ใช้อนุมัติหรือปฏิเสธการอนุมัติ BotKey หนึ่งรายการ |
| `bot.approval.ttl` | filter | seconds, key, scope, action | เมื่อสร้างเหตุการณ์การอนุมัติ; ปรับอายุการใช้งานได้ แกนกลางจำกัดไว้ที่ 60–3600 วินาที |
| `bot.clients` | filter | clients | เมื่ออ่านแผนผัง「OAuth client → แพลตฟอร์มที่ออกคีย์ได้」; ปลั๊กอินผนวก client ของตัวเองได้โดยไม่ต้องแก้การกำหนดค่าไซต์ |
| `bot.event` | run | event | หลังจากเขียนเหตุการณ์ BotKey แล้ว; `event` คืออาร์เรย์ดิบ (ไม่รวมคีย์ต้นฉบับ) |
| `bot.key.create` | filter | plan, user, clientId | ก่อนสร้าง BotKey; `plan` มี name / platforms / expires_at / full_access ปลั๊กอินจำกัดให้เข้มงวดขึ้นหรือโยนข้อยกเว้นเพื่อปฏิเสธได้ หลังแก้แล้วแกนกลางจะตรวจสอบซ้ำอีกครั้ง |
| `bot.key.created` | run | key, user | หลังจากเขียน BotKey ลงฐานข้อมูลแล้ว; `key` คือแถวในฐานข้อมูล (ไม่รวมคีย์ต้นฉบับ) ปลั๊กอินสามารถส่งการแจ้งเตือนหรือซิงก์ในขั้นตอนนี้ได้ |
| `bot.key.deleted` | run | key, userId | หลังจากลบ BotKey ที่ถูกเพิกถอน / หมดอายุแล้ว; บันทึกกิจกรรมและบันทึกการอนุมัติยังคงอยู่ |
| `bot.key.revoked` | run | key | หลังจากเพิกถอน BotKey แล้ว |
| `bot.key.updated` | run | key, before, userId | หลังจากแก้ชื่อ / แพลตฟอร์ม / สิทธิ์ของ BotKey แล้ว; `before` คือ publicRow ก่อนแก้ไข |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | เมื่อตรวจสอบว่าคีย์สามารถดำเนินการกับทรัพยากรใดได้หรือไม่; ประเภททรัพยากรที่ไม่ใช่ sites (โปรเจกต์ / รีพอซิทอรี / แชนเนล) ใช้ส่วนขยายนี้ |
| `bot.resources` | filter | items, audience, user, meta | เมื่อหน้าออกคีย์ประกอบรายการทรัพยากรของแพลตฟอร์มหนึ่ง; ถ้าคืนค่าเป็นอาร์เรย์ (อาจว่างได้) ปลั๊กอินจะ接管 ถ้าคืนค่า null จึงจะใช้ provider จากการกำหนดค่าไซต์ |
| `bot.scopes` | filter | audiences | หลังประกอบแคตตาล็อก audience / scope ของ BotKey เสร็จ; ปลั๊กอินผนวก scope ของไซต์ในระบบนิเวศ หรือแก้ label / risk ได้ |
| `bot.verify` | filter | result, key, client | หลังประกอบการตอบสนองของไซต์ทรัพยากรในการตรวจสอบ BotKey เสร็จ ก่อนส่งกลับ; ปลั๊กอินเปลี่ยนคำตัดสินได้ (ช่วง IP, ระดับความเสี่ยง) |
| `brand.data` | filter | data | หลัง `Brand::all()` โหลด `config/brand.php` ครั้งแรก; `data` คืออาร์เรย์การตั้งค่าแบรนด์ทั้งหมด คืนอาร์เรย์เพื่อแทนที่ กรองเพียงครั้งเดียวและแคช |
| `error.page` | filter | html, code, message, id | หลังหน้าข้อผิดพลาดแยกต่างหากสร้าง HTML และก่อนส่งออก (`ErrorPage::show()` / ข้อยกเว้นที่ไม่ถูกจับ / ข้อผิดพลาดร้ายแรง); `id` มีเฉพาะในโหมดไม่ดีบักที่เป็น 5xx คืนสตริงเพื่อแทนที่ HTML ทั้งหน้า |
| `gate.check` | filter | allowed, ability, userId, context | หลัง `Gate::userCan()` คำนวณการตัดสินกลุ่มเสร็จ; ปลั๊กอินเปลี่ยนคำตัดสินได้ (ตามช่วง IP, ตามสวิตช์ของไซต์) โดยคืนค่าบูลีนเพื่อแทนที่ผลลัพธ์ |
| `gate.groups` | filter | groups, userId | หลัง `Gate::userGroups()` อ่านกลุ่มจากฐานข้อมูลและก่อนตัดสินสิทธิ์; `groups` คือรายการชื่อกลุ่ม (ผู้ไม่ระบุตัวตนมีเพียง `*`) ปลั๊กอินเพิ่มหรือลบกลุ่มตามแหล่งภายนอกได้ (การแมป SSO องค์กร ตัวตนตามช่วง IP ฯลฯ) คืนอาร์เรย์เพื่อแทนที่ ชื่อกลุ่มที่ไม่ถูกต้องจะถูกละเว้น |
| `http.headers` | filter | headers, kind | ก่อนส่งออกการตอบสนอง; `kind` คือ `view` / `json` / `redirect` คืนค่าอาร์เรย์「ชื่อ => ค่า」 ถ้าค่าเป็นอาร์เรย์อีกชั้นจะส่งเฮดเดอร์ชื่อเดียวกันหลายรายการ เพิ่มเฮดเดอร์อย่างเดียว อย่าแก้รหัสสถานะ |
| `login.methods` | filter | methods | เมื่อหน้าล็อกอินประกอบวิธีเข้าสู่ระบบ; ปลั๊กอินคืนรายการเพื่อลงทะเบียนวิธีเข้าสู่ระบบของตัวเอง (id / label ข้อความสำเร็จรูป / จุดเข้าใช้งาน url / logo ไม่บังคับ / by ชื่อที่แสดงของปลั๊กอิน) หน้าล็อกอินจะเรนเดอร์เป็นตัวเลือกแยก และตั้งเป็นวิธีเริ่มต้นได้ |
| `nomencode.cache.key` | filter | key, text, context | ก่อน NomenCode แยกวิเคราะห์; คืนคีย์แคชที่กำหนดเอง โดยค่าเริ่มต้นสร้างจากตารางไดเรกทีฟและแฮชของเนื้อหา |
| `nomencode.cache.ttl` | filter | ttl, context | ก่อน NomenCode แยกวิเคราะห์; คืนจำนวนวินาทีของแคช 0 หมายถึงไม่แคชครั้งนี้ `context` คือบริบทที่ฝ่ายเรียกส่งเข้ามา |
| `nomencode.directives` | filter | directives | เมื่อประกอบตารางไดเรกทีฟของ NomenCode; คืนค่า `name => ['bare' => bool, 'strip' => bool]` หรือรายการ name เฉพาะไดเรกทีฟที่ลงทะเบียนแล้วจะถูกแยกวิเคราะห์ |
| `nomencode.functions` | filter | functions | เมื่อประกอบตารางฟังก์ชันของ NomenCode; คืนค่า `name => callable` ปลั๊กอินเพิ่มฟังก์ชันเนทีฟ `{name:arg\|arg}` ได้ |
| `nomencode.link` | filter | url, target, context | เมื่อแยกวิเคราะห์ลิงก์ภายในเนทีฟ `{link:目标}`; คืนสตริง URL ถ้าคืน null หมายถึงแยกวิเคราะห์ไม่ได้ (เรนเดอร์เป็นลิงก์แดง) |
| `nomencode.link.cache.key` | filter | key, target, context | คีย์แคชของการแยกวิเคราะห์ลิงก์ภายใน; ถ้าบริบทส่งผลต่อผลการแยกวิเคราะห์ ให้นำมันใส่ในคีย์ด้วย |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | แคชการแยกวิเคราะห์ลิงก์ภายใน; คืนจำนวนวินาที 0 หมายถึงไม่แคชครั้งนี้ |
| `nomencode.parse` | filter | parsed, context | หลัง NomenCode แยกวิเคราะห์เสร็จหรือโดนแคช; คืนโครงสร้าง `text` / `directives` แก้ผลลัพธ์ได้ |
| `nomencode.render` | filter | html, context | หลัง NomenCode เรนเดอร์เป็น HTML แล้ว ก่อนส่งกลับ; แก้ผลลัพธ์ทั้งส่วนได้ |
| `nomencode.render.cache.key` | filter | key, text, context | คีย์แคชการเรนเดอร์ของ NomenCode; ถ้าบริบทส่งผลต่อเอาต์พุต ให้นำมันใส่ในคีย์ด้วย |
| `nomencode.render.cache.ttl` | filter | ttl, context | แคชการเรนเดอร์ของ NomenCode; คืนจำนวนวินาที 0 หมายถึงไม่แคชครั้งนี้ |
| `nomencode.tags` | filter | tags | เมื่อประกอบตารางแท็กของ NomenCode; คืนค่า `name => callable` ปลั๊กอินเพิ่มแท็กเนทีฟ `{name}...{/name}` ได้ |
| `nomencode.template` | filter | template, name, context | เมื่อขยาย `{{名称\|参数}}` จะดึงเนื้อหาเทมเพลต; พารามิเตอร์คือชื่อเทมเพลตและบริบท คืนสตริงเป็นแหล่งเนื้อหา ถ้าคืน null หมายถึงไม่มีเทมเพลตนี้ (คงต้นฉบับไว้) |
| `nomencode.template.signature` | filter | signature | หลังเนื้อหาเทมเพลตเปลี่ยน ให้แคชการแยกวิเคราะห์ / การเรนเดอร์เดิมหมดอายุลง; คืนสตริงที่แทนเวอร์ชันปัจจุบันของเทมเพลตได้ |
| `pages.admin.editor.extras` | filter | html, page | ใต้ตัวแก้ไข Markdown ในแดชบอร์ดของปลั๊กอิน Pages ค่าที่คืนจะถูกส่งออกตามเดิม ใช้เพิ่มส่วนฟอร์มพิเศษให้ตัวแก้ไข |
| `pages.content.before_save` | filter | data, existing, isNew | ก่อนปลั๊กอิน Pages เขียนฐานข้อมูล แก้ฟิลด์ได้ |
| `pages.content.deleted` | run | pageId, page, userId | ก่อนปลั๊กอิน Pages ลบ |
| `pages.content.saved` | run | pageId, data, isNew, userId | หลังปลั๊กอิน Pages บันทึกแล้ว |
| `permissions.changed` | run | event, context | หลังการเปลี่ยนแปลงกฎสิทธิ์ / การใช้บทบาท / กลุ่มที่กำหนดเอง / การเป็นสมาชิกกลุ่มผู้ใช้บันทึกลงฐานข้อมูล; `event` คือ `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups` และ `context` มีฟิลด์ที่เกี่ยวข้อง เช่น group, ability, allowed, label, user_id, actor_id เป็นต้น ปลั๊กอินใช้ข้อมูลนี้ล้างแคชหรือซิงก์ระบบภายนอกได้ |
| `plugin.disabled` | run | slug, manifest | หลังปิดใช้งานปลั๊กอินเสร็จและเขียนรายการ enabled กลับแล้ว; ข้อมูลและการตั้งค่ายังอยู่ครบ |
| `plugin.enabled` | run | slug, manifest, firstTime | หลังเปิดใช้งานปลั๊กอินเสร็จและเขียนรายการ enabled กลับแล้ว; `firstTime` บอกว่าเป็นการติดตั้งครั้งแรกหรือไม่ |
| `plugin.installed` | run | slug, manifest | หลังปลั๊กอินถูกเปิดใช้งานครั้งแรกและคอลแบ็ก install ทำงานเสร็จ (`plugins enable`; ไม่ใช่ทุกคำขอ) |
| `plugin.settings.saved` | run | slug, changed, before | หลังเขียนการตั้งค่าปลั๊กอินสำเร็จ; `changed` มีเฉพาะคีย์ที่เปลี่ยนจริง `before` คือค่าที่สมบูรณ์ก่อนบันทึก |
| `plugin.uninstalled` | run | slug, purge | หลังถอนการติดตั้งปลั๊กอิน; `purge` เป็น true หมายถึงไฟล์กำหนดค่าของไซต์นี้ถูกลบแล้ว |
| `plugin.upgraded` | run | slug, from, to, manifest | หลังเลขเวอร์ชันปลั๊กอินเปลี่ยน และไมเกรชันกับคอลแบ็ก upgrade ทำงานเสร็จ (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | ก่อนดำเนินการเมื่อผู้ดูแลระบบตรวจสอบคำขอกู้คืน (อนุมัติ / ปฏิเสธ / ส่งลิงก์อีกครั้ง); `context` มี action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | ก่อนเขียนคำอุทธรณ์กู้คืนลงฐานข้อมูลและส่งการแจ้งเตือน; `context` มี user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent การ block จะกลับไปที่หน้าอุทธรณ์และเก็บเนื้อหาที่กรอกไว้ |
| `response.html` | filter | html, layout | หลังเรนเดอร์เลย์เอาต์หน้าและ `Url::filterHtml` เสร็จ ก่อนส่งออก; เหมาะกับงานทั้งหน้า เช่น แทรกสคริปต์วิเคราะห์ แก้ลิงก์ทั้งไซต์ |
| `response.json` | filter | data, status, context | `Response::json()` ก่อนเข้ารหัสและส่งออก; API แบบ JSON ทั้งหมดที่ผ่าน Response (รวมถึง /api/app/*, API หลังบ้าน, การตอบกลับการอัปโหลด, รหัสยืนยัน) จะผ่านที่นี่ `context` คือ method / path / ajax; คืนค่าที่ไม่ใช่ null เพื่อแทนที่ข้อมูลการตอบกลับ ไม่แก้รหัสสถานะที่นี่ |
| `response.minify` | filter | enabled, layout | ก่อนส่งออก HTML ของหน้า; คืน false เพื่อข้ามการบีบอัดช่องว่างและการเยื้องระหว่างแท็ก เนื้อหาใน `pre` / `textarea` / `script` / `style` ไม่ได้รับผล |
| `response.redirect` | filter | url, status, context | `Response::redirect()` ก่อนส่งเฮดเดอร์ Location; `url` ผ่าน `Url::to()` แล้ว และ `context` คือ method / path / ajax คืนสตริงที่ไม่ว่างเพื่อแทนที่ที่อยู่ปลายทางสุดท้าย |
| `robots.txt` | filter | body | ก่อนส่งออก `/robots.txt`; คืนเนื้อหาทั้งหมด |
| `schedule.budget` | filter | budget | เมื่อ `schedule run` เริ่ม; คืนจำนวนวินาทีที่ฮาร์ตบีตนี้ใช้ได้ ขั้นต่ำ 5 วินาที |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | หลัง `Schedule::soon()` เขียนงานลงตารางคิวแล้ว; `rowId` คือ id ของแถวคิว |
| `schedule.handlers` | filter | handlers | ก่อนทำงานคิวแบบครั้งเดียว; คืนค่า `id => callable(payload)` เฉพาะงานที่ลงทะเบียนแล้วเท่านั้นที่จะใช้ `Schedule::soon()` จัดคิวในนาทีถัดไปได้ |
| `schedule.run.after` | run | lines | เมื่อ `schedule run` สิ้นสุด; `lines` คือบรรทัดบันทึกที่จะพิมพ์ในรอบนี้ |
| `schedule.run.before` | run | budget | เมื่อ `schedule run` เริ่ม ก่อนทำงานใดๆ; `budget` คืองบเวลาของรอบนี้ |
| `schedule.task.after` | run | id, source, status, error, seconds | หลังทำงานปกติหรืองานคิวเสร็จ; `status` คือ `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | ก่อนทำงานปกติหรืองานคิว; `source` คือ `task` / `queue` คืน false เพื่อข้ามงานนี้ |
| `schedule.tasks` | filter | tasks | เมื่อประกอบรายการงานตามกำหนดเวลา (`schedule run`, หน้าตั้งค่าในแดชบอร์ด); คืนรายการเพื่อลงทะเบียนงานของปลั๊กอินเอง id ใช้ `slug.name` ความถี่เขียนเป็น `every` (วินาที) หรือ `daily_at` (HH:MM) `run` คือคอลแบ็ก |
| `site.settings.get` | filter | value, key, default | เมื่อ `Settings::get()` อ่านการตั้งค่าไซต์รายรายการ; `value` คือค่าจากฐานข้อมูลหรือค่าเริ่มต้น, `key` คือชื่อการตั้งค่า และ `default` คือค่าเริ่มต้นที่ส่งเข้ามา คืนค่าที่ไม่ใช่ null เพื่อแทนที่ผลลัพธ์ |
| `sitemap.xml` | filter | xml | ก่อนส่งออก `/sitemap.xml`; คืน XML ที่สมบูรณ์ |
| `sudo.commands` | filter | commands, actorId | เมื่อประกอบตารางคำสั่งเทอร์มินัล sudo (เทอร์มินัลในแดชบอร์ด, `php bin/nomen sudo`); คืนค่า「ชื่อคำสั่ง => รายการ」เพื่อเพิ่มคำสั่งของตัวเอง `run` ของรายการคือ `(Commander $shell, array $args, array $flags)` `actorId` คือบัญชีปัจจุบัน |
| `update.completed` | run | from, to, info | คำขอปกติครั้งแรกของไซต์หลังอัปเดตอัตโนมัติสำเร็จ (ปลั๊กอินเริ่มด้วยโค้ดใหม่แล้ว); ไม่ถูกเรียกภายในกระบวนการอัปเดต หนึ่งครั้งการอัปเดตเรียกเพียงครั้งเดียว |
| `update.preflight` | filter | reason, offer, current | ก่อนการอัปเดตอัตโนมัติดาวน์โหลดและตรวจสอบแพ็กเกจเสร็จแล้วเขียนทับไฟล์; ถ้าคืนสตริงที่ไม่ว่างจะยกเลิกการอัปเดตนี้ (ตอนนี้ปลั๊กอินยังเป็นโค้ดเก่า ไฟล์และฐานข้อมูลครบถ้วน การยกเลิกปลอดภัย) |
| `upload.allowed_mimes` | filter | mimes, kind, context | ก่อนที่การตรวจสอบการอัปโหลดจะตรวจ MIME จริง (อวาตาร์ kind=avatars, ไอคอนแอป / ล็อกอิน kind=develops, ไฟล์แนบการกู้คืน kind=recovery); คืนอาร์เรย์ MIME ที่อนุญาต อาร์เรย์ว่างหรือไม่ใช่อาร์เรย์จะใช้ค่าเริ่มต้น |
| `upload.max_bytes` | filter | bytes, kind, context | ก่อนตรวจสอบขีดจำกัดขนาดไฟล์ที่อัปโหลด; `bytes` คือขีดจำกัดเริ่มต้น / จากการตั้งค่า (อวาตาร์และไอคอน 2MB ไฟล์แนบการกู้คืนอ่าน `config/recovery.php`); คืนจำนวนเต็มบวกเพื่อแทนที่ 0 หรือไม่ใช่ตัวเลขจะใช้ค่าเริ่มต้น |
| `view.data` | filter | data, template, layout | ก่อน `Response::view()` เรนเดอร์เทมเพลต; `data` คืออาร์เรย์ตัวแปรของเทมเพลต เพิ่ม ลบ แก้ไขได้ หากค่าที่คืนไม่ใช่อาร์เรย์ จะเรนเดอร์ด้วยข้อมูลเดิม |

## จุดเรียกใช้

### activity.levels

- ประเภท: filter
- พารามิเตอร์: levels
- จังหวะ: ก่อนเขียน / แสดงบันทึกกิจกรรม; ปลั๊กอินใช้「ชื่อแอ็กชัน => white|blue|amber|red」เพื่อเพิ่มสีของตัวเอง
- จุดเรียกใช้:
  - `src/ActivityLog.php` (filter)

### api.request

- ประเภท: filter
- พารามิเตอร์: params
- จังหวะ: หลังรวมพารามิเตอร์ของ `/nomen-api` (`$_GET` + `$_POST`) และกรองประเภทแล้ว ก่อนตรวจสอบ format / action; เปลี่ยนแปลงพารามิเตอร์หรือแยกการทำงานตาม action ได้
- จุดเรียกใช้:
  - `src/Api.php` (filter)

### api.response

- ประเภท: filter
- พารามิเตอร์: data
- จังหวะ: ก่อนที่การตอบสนองปกติของ `/nomen-api` จะถูกเข้ารหัสเป็น JSON; การตอบสนองข้อผิดพลาด (`api.error`) ไม่ผ่านจุดนี้
- จุดเรียกใช้:
  - `src/Api.php` (filter)

### api.siteinfo

- ประเภท: filter
- พารามิเตอร์: info, siprops, params
- จังหวะ: หลังประกอบ siteinfo ของ `/nomen-api` เสร็จ
- จุดเรียกใช้:
  - `src/Api/Core.php` (filter)

### app.shell.props

- ประเภท: filter
- พารามิเตอร์: props, userId, page
- จังหวะ: หลังเปลือก SPA ของพื้นที่แอปประกอบ props ครบชุด (viewer / brand / footerHtml / csrf / locales / page); ใช้ร่วมกับ `/api/app/*` และการโหลดครั้งแรก `page` คืออาร์เรย์ page / data ของหน้าปัจจุบัน คืนค่าที่ไม่ใช่ null เพื่อแทนที่ props ทั้งชุด
- จุดเรียกใช้:
  - `src/AppData.php` (filter)

### asset.base_url

- ประเภท: filter
- พารามิเตอร์: base, kind, config
- จังหวะ: เมื่อ `Assets::url()` กำหนดฐานสำหรับประเภททรัพยากร; `base` คือคำนำหน้าที่คำนวณจาก `config/assets.php` และ `asset.kinds` (สตริงว่าง = พาธสัมพัทธ์กับไซต์), `config` คืออาร์เรย์การกำหนดค่าที่โหลดแล้ว คืนค่า non-null เพื่อแทนที่ฐาน
- จุดเรียกใช้:
  - `src/Assets.php` (filter)

### asset.deleted

- ประเภท: run
- พารามิเตอร์: kind, file, context
- จังหวะ: หลังจากไฟล์เก่าบนเครื่องถูกลบจริง; ปัจจุบันทริกเกอร์เมื่อเปลี่ยนอวาตาร์ `context` มี user_id
- จุดเรียกใช้:
  - `src/Assets.php` (run)

### asset.kinds

- ประเภท: filter
- พารามิเตอร์: kinds
- จังหวะ: เมื่ออ่านตารางประเภททรัพยากรที่อัปโหลด; `kinds` จับคู่ประเภท => คำนำหน้าเริ่มต้นของไซต์ (ค่าเริ่มต้น avatars / develops / recovery) ปลั๊กอินสามารถเพิ่มประเภทหรือเปลี่ยนคำนำหน้าได้
- จุดเรียกใช้:
  - `src/Assets.php` (filter)

### asset.stored

- ประเภท: run
- พารามิเตอร์: kind, file, context
- จังหวะ: หลังจากไฟล์ที่อัปโหลดถูกเขียน; `file` สัมพัทธ์กับ `/assets/<kind>/` (ไฟล์แนบการกู้คืนใช้ `รหัสคำขอ/ชื่อไฟล์`), `context` มีข้อมูลแหล่งที่มา (อวาตาร์มี user_id / previous; ไฟล์แนบมี request_id / name)
- จุดเรียกใช้:
  - `src/Assets.php` (run)

### asset.url

- ประเภท: filter
- พารามิเตอร์: url, kind, path, context
- จังหวะ: เมื่อสร้าง URL ของทรัพยากรที่อัปโหลด (อวาตาร์ ไอคอนแอป / ลงชื่อเข้าใช้ ไฟล์แนบการกู้คืนบัญชี); `url` คือ URL สุดท้ายที่ประกอบแล้ว, `kind` คือ `avatars` / `develops` / `recovery`, `path` สัมพัทธ์กับ `/assets/<kind>/`, `context` มี `base` (คำนำหน้าภายนอก สตริงว่าง = สัมพัทธ์กับไซต์) คืนค่า non-null เพื่อแทนที่ URL สุดท้าย
- จุดเรียกใช้:
  - `src/Assets.php` (filter)

### bot.action

- ประเภท: filter
- พารามิเตอร์: actions
- จังหวะ: หลังประกอบรายการแอ็กชันของ BotKey ในไซต์นี้เสร็จ; ปลั๊กอินลงทะเบียน แทนที่ หรือลบแอ็กชันได้
- จุดเรียกใช้:
  - `src/BotActions.php` (filter)

### bot.action.approval

- ประเภท: filter
- พารามิเตอร์: needs, action, key, input
- จังหวะ: ก่อนตัดสินว่าแอ็กชันหนึ่งต้องผ่านการอนุมัติหรือไม่; คืนค่า true เพื่อบังคับให้อนุมัติ false เพื่อดำเนินการทันที (แอ็กชัน destructive ก็จะดำเนินการทันทีเช่นกัน)
- จุดเรียกใช้:
  - `src/BotActions.php` (filter, 2 จุด)

### bot.approval.decide

- ประเภท: run
- พารามิเตอร์: approval, approved
- จังหวะ: หลังจากผู้ใช้อนุมัติหรือปฏิเสธการอนุมัติ BotKey หนึ่งรายการ
- จุดเรียกใช้:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- ประเภท: filter
- พารามิเตอร์: seconds, key, scope, action
- จังหวะ: เมื่อสร้างเหตุการณ์การอนุมัติ; ปรับอายุการใช้งานได้ แกนกลางจำกัดไว้ที่ 60–3600 วินาที
- จุดเรียกใช้:
  - `src/BotApprovals.php` (filter)

### bot.clients

- ประเภท: filter
- พารามิเตอร์: clients
- จังหวะ: เมื่ออ่านแผนผัง「OAuth client → แพลตฟอร์มที่ออกคีย์ได้」; ปลั๊กอินผนวก client ของตัวเองได้โดยไม่ต้องแก้การกำหนดค่าไซต์
- จุดเรียกใช้:
  - `src/BotScopes.php` (filter)

### bot.event

- ประเภท: run
- พารามิเตอร์: event
- จังหวะ: หลังจากเขียนเหตุการณ์ BotKey แล้ว; `event` คืออาร์เรย์ดิบ (ไม่รวมคีย์ต้นฉบับ)
- จุดเรียกใช้:
  - `src/BotEvents.php` (run)

### bot.key.create

- ประเภท: filter
- พารามิเตอร์: plan, user, clientId
- จังหวะ: ก่อนสร้าง BotKey; `plan` มี name / platforms / expires_at / full_access ปลั๊กอินจำกัดให้เข้มงวดขึ้นหรือโยนข้อยกเว้นเพื่อปฏิเสธได้ หลังแก้แล้วแกนกลางจะตรวจสอบซ้ำอีกครั้ง
- จุดเรียกใช้:
  - `src/BotKeys.php` (filter)

### bot.key.created

- ประเภท: run
- พารามิเตอร์: key, user
- จังหวะ: หลังจากเขียน BotKey ลงฐานข้อมูลแล้ว; `key` คือแถวในฐานข้อมูล (ไม่รวมคีย์ต้นฉบับ) ปลั๊กอินสามารถส่งการแจ้งเตือนหรือซิงก์ในขั้นตอนนี้ได้
- จุดเรียกใช้:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- ประเภท: run
- พารามิเตอร์: key, userId
- จังหวะ: หลังจากลบ BotKey ที่ถูกเพิกถอน / หมดอายุแล้ว; บันทึกกิจกรรมและบันทึกการอนุมัติยังคงอยู่
- จุดเรียกใช้:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- ประเภท: run
- พารามิเตอร์: key
- จังหวะ: หลังจากเพิกถอน BotKey แล้ว
- จุดเรียกใช้:
  - `src/BotKeys.php` (run)

### bot.key.updated

- ประเภท: run
- พารามิเตอร์: key, before, userId
- จังหวะ: หลังจากแก้ชื่อ / แพลตฟอร์ม / สิทธิ์ของ BotKey แล้ว; `before` คือ publicRow ก่อนแก้ไข
- จุดเรียกใช้:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- ประเภท: filter
- พารามิเตอร์: allowed, key, resource, audience
- จังหวะ: เมื่อตรวจสอบว่าคีย์สามารถดำเนินการกับทรัพยากรใดได้หรือไม่; ประเภททรัพยากรที่ไม่ใช่ sites (โปรเจกต์ / รีพอซิทอรี / แชนเนล) ใช้ส่วนขยายนี้
- จุดเรียกใช้:
  - `src/BotScopes.php` (filter)

### bot.resources

- ประเภท: filter
- พารามิเตอร์: items, audience, user, meta
- จังหวะ: เมื่อหน้าออกคีย์ประกอบรายการทรัพยากรของแพลตฟอร์มหนึ่ง; ถ้าคืนค่าเป็นอาร์เรย์ (อาจว่างได้) ปลั๊กอินจะ接管 ถ้าคืนค่า null จึงจะใช้ provider จากการกำหนดค่าไซต์
- จุดเรียกใช้:
  - `src/BotScopes.php` (filter)

### bot.scopes

- ประเภท: filter
- พารามิเตอร์: audiences
- จังหวะ: หลังประกอบแคตตาล็อก audience / scope ของ BotKey เสร็จ; ปลั๊กอินผนวก scope ของไซต์ในระบบนิเวศ หรือแก้ label / risk ได้
- จุดเรียกใช้:
  - `src/BotScopes.php` (filter)

### bot.verify

- ประเภท: filter
- พารามิเตอร์: result, key, client
- จังหวะ: หลังประกอบการตอบสนองของไซต์ทรัพยากรในการตรวจสอบ BotKey เสร็จ ก่อนส่งกลับ; ปลั๊กอินเปลี่ยนคำตัดสินได้ (ช่วง IP, ระดับความเสี่ยง)
- จุดเรียกใช้:
  - `controllers/BotApiController.php` (filter)

### brand.data

- ประเภท: filter
- พารามิเตอร์: data
- จังหวะ: หลัง `Brand::all()` โหลด `config/brand.php` ครั้งแรก; `data` คืออาร์เรย์การตั้งค่าแบรนด์ทั้งหมด คืนอาร์เรย์เพื่อแทนที่ กรองเพียงครั้งเดียวและแคช
- จุดเรียกใช้:
  - `src/Brand.php` (filter)

### error.page

- ประเภท: filter
- พารามิเตอร์: html, code, message, id
- จังหวะ: หลังหน้าข้อผิดพลาดแยกต่างหากสร้าง HTML และก่อนส่งออก (`ErrorPage::show()` / ข้อยกเว้นที่ไม่ถูกจับ / ข้อผิดพลาดร้ายแรง); `id` มีเฉพาะในโหมดไม่ดีบักที่เป็น 5xx คืนสตริงเพื่อแทนที่ HTML ทั้งหน้า
- จุดเรียกใช้:
  - `src/ErrorPage.php` (filter)

### gate.check

- ประเภท: filter
- พารามิเตอร์: allowed, ability, userId, context
- จังหวะ: หลัง `Gate::userCan()` คำนวณการตัดสินกลุ่มเสร็จ; ปลั๊กอินเปลี่ยนคำตัดสินได้ (ตามช่วง IP, ตามสวิตช์ของไซต์) โดยคืนค่าบูลีนเพื่อแทนที่ผลลัพธ์
- จุดเรียกใช้:
  - `src/Gate.php` (filter)

### gate.groups

- ประเภท: filter
- พารามิเตอร์: groups, userId
- จังหวะ: หลัง `Gate::userGroups()` อ่านกลุ่มจากฐานข้อมูลและก่อนตัดสินสิทธิ์; `groups` คือรายการชื่อกลุ่ม (ผู้ไม่ระบุตัวตนมีเพียง `*`) ปลั๊กอินเพิ่มหรือลบกลุ่มตามแหล่งภายนอกได้ (การแมป SSO องค์กร ตัวตนตามช่วง IP ฯลฯ) คืนอาร์เรย์เพื่อแทนที่ ชื่อกลุ่มที่ไม่ถูกต้องจะถูกละเว้น
- จุดเรียกใช้:
  - `src/Gate.php` (filter)

### http.headers

- ประเภท: filter
- พารามิเตอร์: headers, kind
- จังหวะ: ก่อนส่งออกการตอบสนอง; `kind` คือ `view` / `json` / `redirect` คืนค่าอาร์เรย์「ชื่อ => ค่า」 ถ้าค่าเป็นอาร์เรย์อีกชั้นจะส่งเฮดเดอร์ชื่อเดียวกันหลายรายการ เพิ่มเฮดเดอร์อย่างเดียว อย่าแก้รหัสสถานะ
- จุดเรียกใช้:
  - `src/Response.php` (filter)

### login.methods

- ประเภท: filter
- พารามิเตอร์: methods
- จังหวะ: เมื่อหน้าล็อกอินประกอบวิธีเข้าสู่ระบบ; ปลั๊กอินคืนรายการเพื่อลงทะเบียนวิธีเข้าสู่ระบบของตัวเอง (id / label ข้อความสำเร็จรูป / จุดเข้าใช้งาน url / logo ไม่บังคับ / by ชื่อที่แสดงของปลั๊กอิน) หน้าล็อกอินจะเรนเดอร์เป็นตัวเลือกแยก และตั้งเป็นวิธีเริ่มต้นได้
- จุดเรียกใช้:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- ประเภท: filter
- พารามิเตอร์: key, text, context
- จังหวะ: ก่อน NomenCode แยกวิเคราะห์; คืนคีย์แคชที่กำหนดเอง โดยค่าเริ่มต้นสร้างจากตารางไดเรกทีฟและแฮชของเนื้อหา
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- ประเภท: filter
- พารามิเตอร์: ttl, context
- จังหวะ: ก่อน NomenCode แยกวิเคราะห์; คืนจำนวนวินาทีของแคช 0 หมายถึงไม่แคชครั้งนี้ `context` คือบริบทที่ฝ่ายเรียกส่งเข้ามา
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- ประเภท: filter
- พารามิเตอร์: directives
- จังหวะ: เมื่อประกอบตารางไดเรกทีฟของ NomenCode; คืนค่า `name => ['bare' => bool, 'strip' => bool]` หรือรายการ name เฉพาะไดเรกทีฟที่ลงทะเบียนแล้วจะถูกแยกวิเคราะห์
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- ประเภท: filter
- พารามิเตอร์: functions
- จังหวะ: เมื่อประกอบตารางฟังก์ชันของ NomenCode; คืนค่า `name => callable` ปลั๊กอินเพิ่มฟังก์ชันเนทีฟ `{name:arg|arg}` ได้
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.link

- ประเภท: filter
- พารามิเตอร์: url, target, context
- จังหวะ: เมื่อแยกวิเคราะห์ลิงก์ภายในเนทีฟ `{link:目标}`; คืนสตริง URL ถ้าคืน null หมายถึงแยกวิเคราะห์ไม่ได้ (เรนเดอร์เป็นลิงก์แดง)
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- ประเภท: filter
- พารามิเตอร์: key, target, context
- จังหวะ: คีย์แคชของการแยกวิเคราะห์ลิงก์ภายใน; ถ้าบริบทส่งผลต่อผลการแยกวิเคราะห์ ให้นำมันใส่ในคีย์ด้วย
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- ประเภท: filter
- พารามิเตอร์: ttl, target, context
- จังหวะ: แคชการแยกวิเคราะห์ลิงก์ภายใน; คืนจำนวนวินาที 0 หมายถึงไม่แคชครั้งนี้
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- ประเภท: filter
- พารามิเตอร์: parsed, context
- จังหวะ: หลัง NomenCode แยกวิเคราะห์เสร็จหรือโดนแคช; คืนโครงสร้าง `text` / `directives` แก้ผลลัพธ์ได้
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.render

- ประเภท: filter
- พารามิเตอร์: html, context
- จังหวะ: หลัง NomenCode เรนเดอร์เป็น HTML แล้ว ก่อนส่งกลับ; แก้ผลลัพธ์ทั้งส่วนได้
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- ประเภท: filter
- พารามิเตอร์: key, text, context
- จังหวะ: คีย์แคชการเรนเดอร์ของ NomenCode; ถ้าบริบทส่งผลต่อเอาต์พุต ให้นำมันใส่ในคีย์ด้วย
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- ประเภท: filter
- พารามิเตอร์: ttl, context
- จังหวะ: แคชการเรนเดอร์ของ NomenCode; คืนจำนวนวินาที 0 หมายถึงไม่แคชครั้งนี้
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- ประเภท: filter
- พารามิเตอร์: tags
- จังหวะ: เมื่อประกอบตารางแท็กของ NomenCode; คืนค่า `name => callable` ปลั๊กอินเพิ่มแท็กเนทีฟ `{name}...{/name}` ได้
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### nomencode.template

- ประเภท: filter
- พารามิเตอร์: template, name, context
- จังหวะ: เมื่อขยาย `{{名称|参数}}` จะดึงเนื้อหาเทมเพลต; พารามิเตอร์คือชื่อเทมเพลตและบริบท คืนสตริงเป็นแหล่งเนื้อหา ถ้าคืน null หมายถึงไม่มีเทมเพลตนี้ (คงต้นฉบับไว้)
- จุดเรียกใช้:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- ประเภท: filter
- พารามิเตอร์: signature
- จังหวะ: หลังเนื้อหาเทมเพลตเปลี่ยน ให้แคชการแยกวิเคราะห์ / การเรนเดอร์เดิมหมดอายุลง; คืนสตริงที่แทนเวอร์ชันปัจจุบันของเทมเพลตได้
- จุดเรียกใช้:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- ประเภท: filter
- พารามิเตอร์: html, page
- จังหวะ: ใต้ตัวแก้ไข Markdown ในแดชบอร์ดของปลั๊กอิน Pages ค่าที่คืนจะถูกส่งออกตามเดิม ใช้เพิ่มส่วนฟอร์มพิเศษให้ตัวแก้ไข
- หมายเหตุ: เป็นฮุกของปลั๊กอิน Pages เอง แกนกลางไม่เรียก; ถ้าไม่ได้เปิดใช้งาน Pages จะไม่มีฮุกนี้
- จุดเรียกใช้: เรียกจากฝั่งปลั๊กอิน Pages ต้นทางอยู่ในรีพอซิทอรีของมันเอง

### pages.content.before_save

- ประเภท: filter
- พารามิเตอร์: data, existing, isNew
- จังหวะ: ก่อนปลั๊กอิน Pages เขียนฐานข้อมูล แก้ฟิลด์ได้
- จุดเรียกใช้: เรียกจากฝั่งปลั๊กอิน Pages ต้นทางอยู่ในรีพอซิทอรีของมันเอง

### pages.content.deleted

- ประเภท: run
- พารามิเตอร์: pageId, page, userId
- จังหวะ: ก่อนปลั๊กอิน Pages ลบ
- จุดเรียกใช้: เรียกจากฝั่งปลั๊กอิน Pages ต้นทางอยู่ในรีพอซิทอรีของมันเอง

### pages.content.saved

- ประเภท: run
- พารามิเตอร์: pageId, data, isNew, userId
- จังหวะ: หลังปลั๊กอิน Pages บันทึกแล้ว
- จุดเรียกใช้: เรียกจากฝั่งปลั๊กอิน Pages ต้นทางอยู่ในรีพอซิทอรีของมันเอง

### permissions.changed

- ประเภท: run
- พารามิเตอร์: event, context
- จังหวะ: หลังการเปลี่ยนแปลงกฎสิทธิ์ / การใช้บทบาท / กลุ่มที่กำหนดเอง / การเป็นสมาชิกกลุ่มผู้ใช้บันทึกลงฐานข้อมูล; `event` คือ `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups` และ `context` มีฟิลด์ที่เกี่ยวข้อง เช่น group, ability, allowed, label, user_id, actor_id เป็นต้น ปลั๊กอินใช้ข้อมูลนี้ล้างแคชหรือซิงก์ระบบภายนอกได้
- จุดเรียกใช้:
  - `src/Permissions.php` (run, 8 จุด)

### plugin.disabled

- ประเภท: run
- พารามิเตอร์: slug, manifest
- จังหวะ: หลังปิดใช้งานปลั๊กอินเสร็จและเขียนรายการ enabled กลับแล้ว; ข้อมูลและการตั้งค่ายังอยู่ครบ
- จุดเรียกใช้:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- ประเภท: run
- พารามิเตอร์: slug, manifest, firstTime
- จังหวะ: หลังเปิดใช้งานปลั๊กอินเสร็จและเขียนรายการ enabled กลับแล้ว; `firstTime` บอกว่าเป็นการติดตั้งครั้งแรกหรือไม่
- จุดเรียกใช้:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- ประเภท: run
- พารามิเตอร์: slug, manifest
- จังหวะ: หลังปลั๊กอินถูกเปิดใช้งานครั้งแรกและคอลแบ็ก install ทำงานเสร็จ (`plugins enable`; ไม่ใช่ทุกคำขอ)
- จุดเรียกใช้:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- ประเภท: run
- พารามิเตอร์: slug, changed, before
- จังหวะ: หลังเขียนการตั้งค่าปลั๊กอินสำเร็จ; `changed` มีเฉพาะคีย์ที่เปลี่ยนจริง `before` คือค่าที่สมบูรณ์ก่อนบันทึก
- จุดเรียกใช้:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- ประเภท: run
- พารามิเตอร์: slug, purge
- จังหวะ: หลังถอนการติดตั้งปลั๊กอิน; `purge` เป็น true หมายถึงไฟล์กำหนดค่าของไซต์นี้ถูกลบแล้ว
- จุดเรียกใช้:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- ประเภท: run
- พารามิเตอร์: slug, from, to, manifest
- จังหวะ: หลังเลขเวอร์ชันปลั๊กอินเปลี่ยน และไมเกรชันกับคอลแบ็ก upgrade ทำงานเสร็จ (`plugins upgrade`)
- จุดเรียกใช้:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- ประเภท: filter
- พารามิเตอร์: screen, context
- จังหวะ: ก่อนดำเนินการเมื่อผู้ดูแลระบบตรวจสอบคำขอกู้คืน (อนุมัติ / ปฏิเสธ / ส่งลิงก์อีกครั้ง); `context` มี action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- จุดเรียกใช้:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- ประเภท: filter
- พารามิเตอร์: screen, context
- จังหวะ: ก่อนเขียนคำอุทธรณ์กู้คืนลงฐานข้อมูลและส่งการแจ้งเตือน; `context` มี user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent การ block จะกลับไปที่หน้าอุทธรณ์และเก็บเนื้อหาที่กรอกไว้
- จุดเรียกใช้:
  - `controllers/RecoveryController.php` (filter)

### response.html

- ประเภท: filter
- พารามิเตอร์: html, layout
- จังหวะ: หลังเรนเดอร์เลย์เอาต์หน้าและ `Url::filterHtml` เสร็จ ก่อนส่งออก; เหมาะกับงานทั้งหน้า เช่น แทรกสคริปต์วิเคราะห์ แก้ลิงก์ทั้งไซต์
- จุดเรียกใช้:
  - `src/Response.php` (filter)

### response.json

- ประเภท: filter
- พารามิเตอร์: data, status, context
- จังหวะ: `Response::json()` ก่อนเข้ารหัสและส่งออก; API แบบ JSON ทั้งหมดที่ผ่าน Response (รวมถึง /api/app/*, API หลังบ้าน, การตอบกลับการอัปโหลด, รหัสยืนยัน) จะผ่านที่นี่ `context` คือ method / path / ajax; คืนค่าที่ไม่ใช่ null เพื่อแทนที่ข้อมูลการตอบกลับ ไม่แก้รหัสสถานะที่นี่
- จุดเรียกใช้:
  - `src/Response.php` (filter)

### response.minify

- ประเภท: filter
- พารามิเตอร์: enabled, layout
- จังหวะ: ก่อนส่งออก HTML ของหน้า; คืน false เพื่อข้ามการบีบอัดช่องว่างและการเยื้องระหว่างแท็ก เนื้อหาใน `pre` / `textarea` / `script` / `style` ไม่ได้รับผล
- จุดเรียกใช้:
  - `src/Response.php` (filter)

### response.redirect

- ประเภท: filter
- พารามิเตอร์: url, status, context
- จังหวะ: `Response::redirect()` ก่อนส่งเฮดเดอร์ Location; `url` ผ่าน `Url::to()` แล้ว และ `context` คือ method / path / ajax คืนสตริงที่ไม่ว่างเพื่อแทนที่ที่อยู่ปลายทางสุดท้าย
- จุดเรียกใช้:
  - `src/Response.php` (filter)

### robots.txt

- ประเภท: filter
- พารามิเตอร์: body
- จังหวะ: ก่อนส่งออก `/robots.txt`; คืนเนื้อหาทั้งหมด
- จุดเรียกใช้:
  - `public/index.php` (filter)

### schedule.budget

- ประเภท: filter
- พารามิเตอร์: budget
- จังหวะ: เมื่อ `schedule run` เริ่ม; คืนจำนวนวินาทีที่ฮาร์ตบีตนี้ใช้ได้ ขั้นต่ำ 5 วินาที
- จุดเรียกใช้:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- ประเภท: run
- พารามิเตอร์: id, payload, dueAt, rowId
- จังหวะ: หลัง `Schedule::soon()` เขียนงานลงตารางคิวแล้ว; `rowId` คือ id ของแถวคิว
- จุดเรียกใช้:
  - `src/Schedule.php` (run)

### schedule.handlers

- ประเภท: filter
- พารามิเตอร์: handlers
- จังหวะ: ก่อนทำงานคิวแบบครั้งเดียว; คืนค่า `id => callable(payload)` เฉพาะงานที่ลงทะเบียนแล้วเท่านั้นที่จะใช้ `Schedule::soon()` จัดคิวในนาทีถัดไปได้
- จุดเรียกใช้:
  - `src/Schedule.php` (filter)

### schedule.run.after

- ประเภท: run
- พารามิเตอร์: lines
- จังหวะ: เมื่อ `schedule run` สิ้นสุด; `lines` คือบรรทัดบันทึกที่จะพิมพ์ในรอบนี้
- จุดเรียกใช้:
  - `src/Schedule.php` (run)

### schedule.run.before

- ประเภท: run
- พารามิเตอร์: budget
- จังหวะ: เมื่อ `schedule run` เริ่ม ก่อนทำงานใดๆ; `budget` คืองบเวลาของรอบนี้
- จุดเรียกใช้:
  - `src/Schedule.php` (run)

### schedule.task.after

- ประเภท: run
- พารามิเตอร์: id, source, status, error, seconds
- จังหวะ: หลังทำงานปกติหรืองานคิวเสร็จ; `status` คือ `ok` / `skipped` / `error`
- จุดเรียกใช้:
  - `src/Schedule.php` (run, 2 จุด)

### schedule.task.before

- ประเภท: run
- พารามิเตอร์: id, source, payload
- จังหวะ: ก่อนทำงานปกติหรืองานคิว; `source` คือ `task` / `queue` คืน false เพื่อข้ามงานนี้
- จุดเรียกใช้:
  - `src/Schedule.php` (run, 2 จุด)

### schedule.tasks

- ประเภท: filter
- พารามิเตอร์: tasks
- จังหวะ: เมื่อประกอบรายการงานตามกำหนดเวลา (`schedule run`, หน้าตั้งค่าในแดชบอร์ด); คืนรายการเพื่อลงทะเบียนงานของปลั๊กอินเอง id ใช้ `slug.name` ความถี่เขียนเป็น `every` (วินาที) หรือ `daily_at` (HH:MM) `run` คือคอลแบ็ก
- จุดเรียกใช้:
  - `src/Schedule.php` (filter)

### site.settings.get

- ประเภท: filter
- พารามิเตอร์: value, key, default
- จังหวะ: เมื่อ `Settings::get()` อ่านการตั้งค่าไซต์รายรายการ; `value` คือค่าจากฐานข้อมูลหรือค่าเริ่มต้น, `key` คือชื่อการตั้งค่า และ `default` คือค่าเริ่มต้นที่ส่งเข้ามา คืนค่าที่ไม่ใช่ null เพื่อแทนที่ผลลัพธ์
- จุดเรียกใช้:
  - `src/Settings.php` (filter)

### sitemap.xml

- ประเภท: filter
- พารามิเตอร์: xml
- จังหวะ: ก่อนส่งออก `/sitemap.xml`; คืน XML ที่สมบูรณ์
- จุดเรียกใช้:
  - `public/index.php` (filter)

### sudo.commands

- ประเภท: filter
- พารามิเตอร์: commands, actorId
- จังหวะ: เมื่อประกอบตารางคำสั่งเทอร์มินัล sudo (เทอร์มินัลในแดชบอร์ด, `php bin/nomen sudo`); คืนค่า「ชื่อคำสั่ง => รายการ」เพื่อเพิ่มคำสั่งของตัวเอง `run` ของรายการคือ `(Commander $shell, array $args, array $flags)` `actorId` คือบัญชีปัจจุบัน
- จุดเรียกใช้:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- ประเภท: run
- พารามิเตอร์: from, to, info
- จังหวะ: คำขอปกติครั้งแรกของไซต์หลังอัปเดตอัตโนมัติสำเร็จ (ปลั๊กอินเริ่มด้วยโค้ดใหม่แล้ว); ไม่ถูกเรียกภายในกระบวนการอัปเดต หนึ่งครั้งการอัปเดตเรียกเพียงครั้งเดียว
- จุดเรียกใช้:
  - `src/AutoUpdate.php` (run)

### update.preflight

- ประเภท: filter
- พารามิเตอร์: reason, offer, current
- จังหวะ: ก่อนการอัปเดตอัตโนมัติดาวน์โหลดและตรวจสอบแพ็กเกจเสร็จแล้วเขียนทับไฟล์; ถ้าคืนสตริงที่ไม่ว่างจะยกเลิกการอัปเดตนี้ (ตอนนี้ปลั๊กอินยังเป็นโค้ดเก่า ไฟล์และฐานข้อมูลครบถ้วน การยกเลิกปลอดภัย)
- จุดเรียกใช้:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- ประเภท: filter
- พารามิเตอร์: mimes, kind, context
- จังหวะ: ก่อนที่การตรวจสอบการอัปโหลดจะตรวจ MIME จริง (อวาตาร์ kind=avatars, ไอคอนแอป / ล็อกอิน kind=develops, ไฟล์แนบการกู้คืน kind=recovery); คืนอาร์เรย์ MIME ที่อนุญาต อาร์เรย์ว่างหรือไม่ใช่อาร์เรย์จะใช้ค่าเริ่มต้น
- จุดเรียกใช้:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- ประเภท: filter
- พารามิเตอร์: bytes, kind, context
- จังหวะ: ก่อนตรวจสอบขีดจำกัดขนาดไฟล์ที่อัปโหลด; `bytes` คือขีดจำกัดเริ่มต้น / จากการตั้งค่า (อวาตาร์และไอคอน 2MB ไฟล์แนบการกู้คืนอ่าน `config/recovery.php`); คืนจำนวนเต็มบวกเพื่อแทนที่ 0 หรือไม่ใช่ตัวเลขจะใช้ค่าเริ่มต้น
- จุดเรียกใช้:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- ประเภท: filter
- พารามิเตอร์: data, template, layout
- จังหวะ: ก่อน `Response::view()` เรนเดอร์เทมเพลต; `data` คืออาร์เรย์ตัวแปรของเทมเพลต เพิ่ม ลบ แก้ไขได้ หากค่าที่คืนไม่ใช่อาร์เรย์ จะเรนเดอร์ด้วยข้อมูลเดิม
- จุดเรียกใช้:
  - `src/Response.php` (filter)
