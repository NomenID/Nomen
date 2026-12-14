# config/profile.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`config/profile.php`

個人資料欄位的編輯範圍：一般使用者能不能自己改性別／出生日期。管理員不受限制；家庭中由家長管理孩子的這兩項。

共 2 項。

## editable

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|---|
| `editable.gender` | — | true | 一般使用者能不能自己改性別。管理員不受此限；家庭中由家長管理孩子。 |
| `editable.birth_date` | — | true | 一般使用者能不能自己改出生日期。管理員不受此限；家庭中由家長管理孩子。 |
