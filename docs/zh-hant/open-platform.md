<h1>開放平台</h1>

給第三方應用程式一個自助入口：開發者註冊、建 OAuth 應用程式、改回呼位址和 scope。**不裝也能在後台建應用程式** ，核心的 `OAuthClients` 不依賴外掛。

## 開在哪

`config/plugins/open-platform.json`：

```json
{"base_path": "/open"}
```

後台「接入點」能改。預設位址 `/open`。

## 開發者能做什麼

| 位址 | 幹什麼 |
| --- | --- |
| `/open` | 入口首頁 |
| `/open/dashboard` | 我的應用程式 |
| `/open/apps/create` | 新建應用程式 |
| `/open/apps/{clientId}` | 詳情、改設定、重設 secret、刪除 |
| `/open/settings` | 開發者資料 |

管理員在後台「應用程式」頁能看到全部應用程式，在「開發者」頁能啟停開發者帳號。

## 停用之後

應用程式還在、還能授權，只是開發者看不到管理介面了。核心的授權和令牌流程完全不受影響。

## 詳細說明

資料表、路由清單、坑：見 [官方外掛 / Open Platform](plugins/open-platform.nomen)。 接入方怎麼用這些應用程式拿身分：見 [OpenID Connect](oidc.nomen)。
