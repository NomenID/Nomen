<h1>Open Platform：開發者入口網站</h1>

給第三方應用一個自助入口：註冊開發者、建立 OAuth 應用、查看自己的應用、修改回呼位址和 scope。不開啟這個外掛，管理員仍然可以在後台的「應用」裡建立應用——核心的 `OAuthClients` 不依賴外掛。

## 安裝

隨套件內建、預設啟用。不想要的話就把它從 `enabled` 裡刪掉，`/open` 立刻消失，既有應用照常可以授權。

## 設定

`config/plugins/open-platform.json`：

```json
{
    "base_path": "/open"
}
```

後台的「存取點」頁面可以修改。

## 開啟了哪些位址

| 位址 | 誰 | 用途 |
| --- | --- | --- |
| `GET /open` | 公開 | 入口網站首頁，介紹能做什麼 |
| `GET /open/dashboard` | 已登入 | 我的應用清單 |
| `GET /open/settings` | 已登入 | 開發者資料 |
| `POST /open/register` | 已登入 | 註冊為開發者 |
| `POST /open/profile` | 已登入 | 修改開發者資料 |
| `GET/POST /open/apps/create` | 已登入 | 建立新應用 |
| `GET /open/apps/{clientId}` | 已登入 | 應用詳情 |
| `POST /open/apps/{clientId}/update` | 已登入 | 修改回呼位址、scope、名稱 |
| `POST /open/apps/{clientId}/reset-secret` | 已登入 | 重設 secret（舊的立刻失效） |
| `POST /open/apps/{clientId}/delete` | 已登入 | 刪除應用 |

後台還有「開發者」頁面（`/admin/developers`），管理員可以查看全部開發者、啟停某個帳號。

## 資料

| 資料表 | 存什麼 |
| --- | --- |
| `developers` | 開發者檔案：所屬帳號、名稱、圖示、API 權杖雜湊、狀態 |
| `oauth_clients` | 應用本身（核心資料表），`developer_id` 指回開發者 |

開發者只能看到 `developer_id` 是自己的應用。**這條歸屬判斷在外掛裡**，核心不管。

## 和核心的分工

| 事項 | 誰做 |
| --- | --- |
| 建立 / 修改 / 刪除應用 | 外掛（後台也能做） |
| 授權頁、發碼、換 token | 核心 `OAuthController` |
| 使用者的授權記錄 | 核心 `user_authorizations` |
| 應用清單的「開發者」欄 | 外掛透過 `admin.apps.list` 鉤子補上 |

所以停用外掛之後，應用還在、還能授權，只是開發者自己看不到管理介面了。

## 雷區

- **secret 只顯示一次**。重設之後舊 secret 立刻失效，接入方會斷線——重設前提醒使用者。
- **回呼位址要逐位元組一致**。在入口網站改完要通知接入方同步改，否則 `invalid_grant`。
- **開發者 ≠ 管理員**。開發者能建立應用，但進不了後台；管理員能給任何應用修改設定。
- **刪除應用不會撤銷已發出的權杖**。刪了應用，使用者手上已經換到的 access\_token 還能用到過期為止。

## 檢查清單

- [ ] `base_path` 沒和別的路由衝突
- [ ] 入口網站首頁能開
- [ ] 用一個一般帳號走完「註冊開發者 → 建立應用 → 取得 secret」
- [ ] 新應用的授權頁能正常確認
