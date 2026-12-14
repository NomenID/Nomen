# مرجع قالبها

قالبهای اصلی در `templates/` قرار دارند؛ اسکینها میتوانند فایلهایی با همین نام را بازنویسی کنند (`skins/<slug>/templates/`). ستون متغیرها فقط نقاط فراخوانی `Response::view('<قالب>', [...])` را در **کد اصلی** شمارش میکند: وقتی یک افزونه همان قالب را فراخوانی کند، متغیرهای خودش را میفرستد که شمارش نمیشوند. اگر کلیدی در فهرست کم باشد، صفحه آن را بهصورت undefined نمایش میدهد.

| گروه | قالب |
|---|---|
| ورود به سیستم و ثبتنام | [login](auth.md) |
| ورود به سیستم و ثبتنام | [register](auth.md) |
| ورود به سیستم و ثبتنام | [register-verify](auth.md) |
| ورود به سیستم و ثبتنام | [activate](auth.md) |
| ورود به سیستم و ثبتنام | [2fa-verify](auth.md) |
| ورود به سیستم و ثبتنام | [authorize](auth.md) |
| ورود به سیستم و ثبتنام | [fast-pass](auth.md) |
| بازیابی حساب | [recovery](recovery.md) |
| بازیابی حساب | [recovery-family](recovery.md) |
| بازیابی حساب | [recovery-secure](recovery.md) |
| بازیابی حساب | [recovery-sent](recovery.md) |
| پوستههای صفحه | [app-shell](shell.md) |
| پوستههای صفحه | [admin-shell](shell.md) |
| پوستههای صفحه | [special](shell.md) |
| صفحه اصلی | [home](home.md) |
| صفحه اصلی | [home-page](home.md) |
| صفحه اصلی | [home-custom](home.md) |
| بخشهای مشترک | [_email_list](partial.md) |
| بخشهای مشترک | [_lang_picker](partial.md) |
| بخشهای مشترک | [_mobile_menu](partial.md) |
| بخشهای مشترک | [_site_sky](partial.md) |
