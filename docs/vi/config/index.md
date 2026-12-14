# Tài liệu tham khảo cấu hình

Mỗi tệp cấu hình một trang. Thứ tự ưu tiên khi đọc cấu hình là **`.env` → `config/installed.php` → giá trị trực tiếp trong tệp**; «giá trị mặc định» trong bảng chỉ mức cuối cùng đó; nếu cột «Biến môi trường» có giá trị, nghĩa là `.env` có thể ghi đè lên nó.

| Tệp | Mục |
|---|---|
| [activity.php](activity.md) | 3 |
| [app.php](app.md) | 59 |
| [assets.php](assets.md) | 3 |
| [autoupdate.php](autoupdate.md) | 25 |
| [brand.php](brand.md) | 18 |
| [consent-age.php](consent-age.md) | 46 |
| [csp.php](csp.md) | 2 |
| [email-policy.php](email-policy.md) | 11 |
| [email.php](email.md) | 7 |
| [identity-providers.php](identity-providers.md) | 56 |
| [nomencode.php](nomencode.md) | 9 |
| [passwords.php](passwords.md) | 3 |
| [permissions.php](permissions.md) | 17 |
| [plugins.php](plugins.md) | 1 |
| [profile.php](profile.md) | 2 |
| [recovery.php](recovery.md) | 3 |
| [report.php](report.md) | 1 |
| [skins.php](skins.md) | 2 |
| [sudo.php](sudo.md) | 4 |
| [time.php](time.md) | 4 |

Các tệp loại dữ liệu (`countries.php` / `genders.php` / `consent-age-sources.php`) là hằng danh sách, không phải mục có thể chỉnh — xem trực tiếp trong `config/`; `home-nomenid.php` chỉ dành cho trang chính thức và không nằm trong gói phát hành.
