# مرجع القوالب

توجد القوالب الأساسية في `templates/`؛ ويمكن للأشكال (skins) استبدال الملفات التي تحمل الاسم نفسه (`skins/<slug>/templates/`). يحصي عمود المتغيرات مواضع استدعاء `Response::view('<قالب>', [...])` في **الكود الأساسي** فقط: عندما يستدعي إضافة قالبًا بنفس الاسم فإنه يمرر متغيراته الخاصة، وهذه لا تُحصى. إذا نَقَص مفتاح من القائمة، فسيُعرض على الصفحة undefined.

| المجموعة | القالب |
|---|---|
| تسجيل الدخول والتسجيل | [login](auth.md) |
| تسجيل الدخول والتسجيل | [register](auth.md) |
| تسجيل الدخول والتسجيل | [register-verify](auth.md) |
| تسجيل الدخول والتسجيل | [activate](auth.md) |
| تسجيل الدخول والتسجيل | [2fa-verify](auth.md) |
| تسجيل الدخول والتسجيل | [authorize](auth.md) |
| تسجيل الدخول والتسجيل | [fast-pass](auth.md) |
| استعادة الحساب | [recovery](recovery.md) |
| استعادة الحساب | [recovery-family](recovery.md) |
| استعادة الحساب | [recovery-secure](recovery.md) |
| استعادة الحساب | [recovery-sent](recovery.md) |
| أغلفة الصفحات | [app-shell](shell.md) |
| أغلفة الصفحات | [admin-shell](shell.md) |
| أغلفة الصفحات | [special](shell.md) |
| الصفحة الرئيسية | [home](home.md) |
| الصفحة الرئيسية | [home-page](home.md) |
| الصفحة الرئيسية | [home-custom](home.md) |
| الأجزاء المشتركة | [_email_list](partial.md) |
| الأجزاء المشتركة | [_lang_picker](partial.md) |
| الأجزاء المشتركة | [_mobile_menu](partial.md) |
| الأجزاء المشتركة | [_site_sky](partial.md) |
