# config/recovery.php

> 本頁由 `code-scripts/docgen.php` 產生，改程式碼後重新產生即可；手動修改會被覆寫。
>
> 來源：`config/recovery.php`

共 3 項。

## 設定項目

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `require_reset` | — | true | 復原後要求變更密碼，或新增並驗證過的電子郵件。false 會停用此要求。 |
| `extra_methods` | — | off | 額外登入方式的需求；請見上文。 |
| `min_methods` | — | 3 | require 下登入方式的最少數量（密碼 / 電子郵件 / 復原碼 / 驗證器）。 |
