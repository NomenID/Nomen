# config/consent-age.php

> Trang này do `code-scripts/docgen.php` tạo ra; sau khi sửa mã hãy tạo lại; sửa tay sẽ bị ghi đè.
>
> Nguồn: `config/consent-age.php`

Bảng độ tuổi đồng ý: dưới độ tuổi nào một người ở một quốc gia được coi là chưa thành niên và cần sự đồng ý của người giám hộ. Các giá trị là chính sách sản phẩm; quy định quốc gia làm căn cứ được viết trong `config/consent-age-sources.php`. Các nước không có trong danh sách dùng `default`.

Tổng cộng 46 mục.

## Khóa cấu hình

| Khóa | Biến môi trường | Mặc định | Mô tả |
|---|---|---|---|
| `default` | — | 16 | các nước không có trong `ages` dùng độ tuổi này |

## Từ 10 tuổi trở lên

| Khóa | Biến môi trường | Mặc định | Mô tả |
|---|---|---|---|
| `ages.TH` | — | 10 | — |

## Từ 12 tuổi trở lên

| Khóa | Biến môi trường | Mặc định | Mô tả |
|---|---|---|---|
| `ages.BR` | — | 12 | — |

## Từ 13 tuổi trở lên

AE, GB, IM, PR

## Từ 14 tuổi trở lên

AT, ES, TW

## Từ 15 tuổi trở lên

BL, GF, NC, SI

## Từ 16 tuổi trở lên

AD, AO, BA, BM, BW, CG, CU, DM, ET, GE, GT, HU, JO, KP, LC, LY, MK, MU, NF, NZ, PS, RW, SN, SX, TG, TO, UZ, WS

## Từ 18 tuổi trở lên

BB, LS, PH, ZA
