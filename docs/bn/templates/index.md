# টেমপ্লেট রেফারেন্স

মূল টেমপ্লেটগুলো `templates/`-এ থাকে; স্কিনগুলো একই নামের ফাইল ওভাররাইড করতে পারে (`skins/<slug>/templates/`)। ভেরিয়েবল কলামটি শুধু **মূল কোডে** `Response::view('<টেমপ্লেট>', [...])` কল পয়েন্ট গণনা করে: প্লাগইন একই টেমপ্লেট কল করলে নিজের ভেরিয়েবল পাঠায়, সেগুলো গণনায় আসে না। তালিকায় একটি কী অনুপস্থিত থাকলে পৃষ্ঠায় সেটি undefined হিসেবে দেখায়।

| গ্রুপ | টেমপ্লেট |
|---|---|
| সাইন-ইন এবং নিবন্ধন | [login](auth.md) |
| সাইন-ইন এবং নিবন্ধন | [register](auth.md) |
| সাইন-ইন এবং নিবন্ধন | [register-verify](auth.md) |
| সাইন-ইন এবং নিবন্ধন | [activate](auth.md) |
| সাইন-ইন এবং নিবন্ধন | [2fa-verify](auth.md) |
| সাইন-ইন এবং নিবন্ধন | [authorize](auth.md) |
| সাইন-ইন এবং নিবন্ধন | [fast-pass](auth.md) |
| অ্যাকাউন্ট পুনরুদ্ধার | [recovery](recovery.md) |
| অ্যাকাউন্ট পুনরুদ্ধার | [recovery-family](recovery.md) |
| অ্যাকাউন্ট পুনরুদ্ধার | [recovery-secure](recovery.md) |
| অ্যাকাউন্ট পুনরুদ্ধার | [recovery-sent](recovery.md) |
| পৃষ্ঠার শেল | [app-shell](shell.md) |
| পৃষ্ঠার শেল | [admin-shell](shell.md) |
| পৃষ্ঠার শেল | [special](shell.md) |
| হোমপেজ | [home](home.md) |
| হোমপেজ | [home-page](home.md) |
| হোমপেজ | [home-custom](home.md) |
| শেয়ার্ড পার্শিয়াল | [_email_list](partial.md) |
| শেয়ার্ড পার্শিয়াল | [_lang_picker](partial.md) |
| শেয়ার্ড পার্শিয়াল | [_mobile_menu](partial.md) |
| শেয়ার্ড পার্শিয়াল | [_site_sky](partial.md) |
