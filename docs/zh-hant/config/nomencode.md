# config/nomencode.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`config/nomencode.php`

NomenCode 解析器的設定：用 PHP 還是常駐守護行程 / 本機安裝的 C 可執行檔、要不要展開檔案範本、HTML 白名單開關，以及 `@redirect` 沒寫狀態碼時使用的預設值。

共 9 項。

## 設定項目

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `engine` | — | php | 解析器：`php` 使用核心內建的實作（預設），`c` 使用常駐守護行程或 `binary` 指定的 NomenCode 可執行檔，`auto` 只要有其中一種就走 C。 |
| `socket` | — | '' | `nomencode daemon --socket` 的 Unix socket 路徑，例如 `/run/nomencode/render.sock`。設定了就優先走常駐程序，一次轉譯只花一次本機往返；連不上時自動回退 `binary` 和 PHP。 |
| `endpoint` | — | '' | 守護行程的 `host:port`，給 Windows 或另一台機器用；`socket` 優先。 |
| `binary` | — | '' | C 解析器的絕對路徑；沒有守護行程時用它啟動子程序。留空等於不用 C。寶塔主機要把這個目錄加進 `open_basedir`。 |
| `templates` | — | true | 是否透過 `nomencode.template` 鉤子展開 `{{Name\|arg}}`。核心自己不讀檔案，範本由 Pages 提供。 |
| `template_depth` | — | 16 | 範本最多可以巢狀幾層，超過就保留原文並寫入紀錄。 |
| `html` | — | true | 是否允許裸 HTML 和 `::html` 區塊。關掉後兩種寫法都按程式碼顯示，內容一律跳脫。 |
| `timeout` | — | 1 | 單次 C 轉譯（守護行程或子程序）最多等幾秒，超過就當次回退 PHP。 |
| `redirect_status` | — | 301 | `@redirect` 沒寫 `code=` / `status=` / `permanent` / `temporary` 時使用的狀態碼，只能是 301 或 302。Pages 預設 301；想和命令列 C 版一致就寫 302。 |
