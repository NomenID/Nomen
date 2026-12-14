# टेम्पलेट संदर्भ

मुख्य टेमपलेट `templates/` में हैं; स्किन समान नाम वाली फ़ाइलों को ओवरराइड कर सकते हैं (`skins/<slug>/templates/`)। चर कॉलम केवल **मुख्य कोड** में `Response::view('<टेम्पलेट>', [...])` कॉल पॉइंट गिनता है: जब कोई प्लगइन उसी टेमपलेट को कॉल करता है तो वह अपने चर भेजता है, जो गिने नहीं जाते। यदि सूची में एक कुंजी कम हो, तो पृष्ठ उसे undefined के रूप में दिखाता है।

| समूह | टेम्पलेट |
|---|---|
| साइन-इन और पंजीकरण | [login](auth.md) |
| साइन-इन और पंजीकरण | [register](auth.md) |
| साइन-इन और पंजीकरण | [register-verify](auth.md) |
| साइन-इन और पंजीकरण | [activate](auth.md) |
| साइन-इन और पंजीकरण | [2fa-verify](auth.md) |
| साइन-इन और पंजीकरण | [authorize](auth.md) |
| साइन-इन और पंजीकरण | [fast-pass](auth.md) |
| खाता पुनर्प्राप्ति | [recovery](recovery.md) |
| खाता पुनर्प्राप्ति | [recovery-family](recovery.md) |
| खाता पुनर्प्राप्ति | [recovery-secure](recovery.md) |
| खाता पुनर्प्राप्ति | [recovery-sent](recovery.md) |
| पृष्ठ शेल | [app-shell](shell.md) |
| पृष्ठ शेल | [admin-shell](shell.md) |
| पृष्ठ शेल | [special](shell.md) |
| मुख पृष्ठ | [home](home.md) |
| मुख पृष्ठ | [home-page](home.md) |
| मुख पृष्ठ | [home-custom](home.md) |
| साझा अंश | [_email_list](partial.md) |
| साझा अंश | [_lang_picker](partial.md) |
| साझा अंश | [_mobile_menu](partial.md) |
| साझा अंश | [_site_sky](partial.md) |
