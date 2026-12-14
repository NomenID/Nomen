# config/assets.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`config/assets.php`

上傳資源（頭像、應用圖示、登入圖示、帳號復原附件）的 URL 前綴。預設回傳站內 /assets/... 相對路徑；設定外域後只改 Nomen 輸出的連結，檔案仍留在本站 public/assets/，需要站長自己同步或反代到那個網域。 `buckets` 裡的類型會把新上傳放進兩位雜湊子目錄（目前支援 avatars），既有檔案保持原位。

共 3 項。

## 設定項目

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `base_url` | — | '' | 所有上傳類型的基礎 URL，保留 /assets/<type>/ 路徑。例如：https://static.example.com -> https://static.example.com/assets/avatars/a.png 空 = 本站相對 URL。 |
| `types` | — | 空陣列 | 各類型的 URL 前綴；對該類型替換 /assets/<type>/。例如：'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | 以兩位雜湊子目錄存放上傳的類型（目前支援 avatars）。例如：['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png 空 = 平鋪 /assets/<type>/ 目錄；既有檔案不會搬移。 |
