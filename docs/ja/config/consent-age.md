# config/consent-age.php

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください。手動で編集すると上書きされます。
>
> 元：`config/consent-age.php`

同意年齢の表：各国で何歳未満が未成年とみなされ、保護者の同意が必要になるかを示します。値は製品ポリシーであり、根拠となる各国の法令は `config/consent-age-sources.php` に書かれています。リストにない国は `default` を使います。

全部で 46 件。

## 設定キー

| キー | 環境変数 | デフォルト | 説明 |
|---|---|---|---|
| `default` | — | 16 | `ages` にない国はこの年齢を使います |

## 10歳以上

| キー | 環境変数 | デフォルト | 説明 |
|---|---|---|---|
| `ages.TH` | — | 10 | — |

## 12歳以上

| キー | 環境変数 | デフォルト | 説明 |
|---|---|---|---|
| `ages.BR` | — | 12 | — |

## 13歳以上

AE、GB、IM、PR

## 14歳以上

AT、ES、TW

## 15歳以上

BL、GF、NC、SI

## 16歳以上

AD、AO、BA、BM、BW、CG、CU、DM、ET、GE、GT、HU、JO、KP、LC、LY、MK、MU、NF、NZ、PS、RW、SN、SX、TG、TO、UZ、WS

## 18歳以上

BB、LS、PH、ZA
