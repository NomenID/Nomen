# config/consent-age.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼重新產生即可；手動修改會被覆蓋。
>
> 來源：`config/consent-age.php`

同意年齡表：某個國家低於多少歲算未成年、需要監護人同意。值是產品策略，依據的國家法規寫在 `config/consent-age-sources.php`。沒列到的國家用 `default`。

共 46 項。

## 設定項

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `default` | — | 16 | `ages` 裡沒列到的國家用這個年齡 |

## 滿 10 歲

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `ages.TH` | — | 10 | — |

## 滿 12 歲

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `ages.BR` | — | 12 | — |

## 滿 13 歲

AE、GB、IM、PR

## 滿 14 歲

AT、ES、TW

## 滿 15 歲

BL、GF、NC、SI

## 滿 16 歲

AD、AO、BA、BM、BW、CG、CU、DM、ET、GE、GT、HU、JO、KP、LC、LY、MK、MU、NF、NZ、PS、RW、SN、SX、TG、TO、UZ、WS

## 滿 18 歲

BB、LS、PH、ZA
