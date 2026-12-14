# Şablon Referansı

Temel şablonlar `templates/` içindedir; temalar (skin) aynı ada sahip dosyaları geçersiz kılabilir (`skins/<slug>/templates/`). Değişken sütunu yalnızca **temel kod** içindeki `Response::view('<şablon>', [...])` çağrı noktalarını sayar: bir eklenti aynı şablonu çağırdığında kendi değişkenlerini iletir ve bunlar sayılmaz. Listede bir anahtar eksikse, sayfa onu undefined olarak gösterir.

| Grup | Şablon |
|---|---|
| Oturum açma ve kayıt | [login](auth.md) |
| Oturum açma ve kayıt | [register](auth.md) |
| Oturum açma ve kayıt | [register-verify](auth.md) |
| Oturum açma ve kayıt | [activate](auth.md) |
| Oturum açma ve kayıt | [2fa-verify](auth.md) |
| Oturum açma ve kayıt | [authorize](auth.md) |
| Oturum açma ve kayıt | [fast-pass](auth.md) |
| Hesap kurtarma | [recovery](recovery.md) |
| Hesap kurtarma | [recovery-family](recovery.md) |
| Hesap kurtarma | [recovery-secure](recovery.md) |
| Hesap kurtarma | [recovery-sent](recovery.md) |
| Sayfa kabukları | [app-shell](shell.md) |
| Sayfa kabukları | [admin-shell](shell.md) |
| Sayfa kabukları | [special](shell.md) |
| Ana sayfa | [home](home.md) |
| Ana sayfa | [home-page](home.md) |
| Ana sayfa | [home-custom](home.md) |
| Ortak parçalar | [_email_list](partial.md) |
| Ortak parçalar | [_lang_picker](partial.md) |
| Ortak parçalar | [_mobile_menu](partial.md) |
| Ortak parçalar | [_site_sky](partial.md) |
