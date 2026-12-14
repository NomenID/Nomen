<h1>Quick Central Login：第一方免確認</h1>

第一方應用程式（`developer_id = 1`）的授權請求直接發碼，不彈確認頁；回呼位址上帶一個 `spicallogin` 標記， 接入方據此提示「快速登入成功」。

**不隨發布套件分發**，需要的話自己 clone。這個外掛本質是「CaelLabID 那套中心登入」的實作， 別的站裝了沒有意義。

## 安裝

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

要求核心 **≥ 1.10.2**（`oauth.authorize.quick` 從 1.3.2 起有；外掛 1.1.0 起用到的 `oauth.authorize.quick.settings` 從 1.10.2 起有）。

## 它做什麼

1. 掛 `oauth.authorize.quick`：判定這個請求是不是第一方應用程式 + 使用者沒關掉快速登入。
1. 是的話回傳一個標記字串，核心免掉逐項勾權限：
  - 應用程式**已經授權過**：直接發 code，回呼帶上 `spicallogin=<標記>`；
  - **還沒授權過**：顯示中間頁（打勾動畫 + 自動送出），使用者看完直接回來，回呼**不帶** `spicallogin`。
1. 掛 `oauth.authorize.quick.settings`：告訴中間頁「關閉快速登入」的入口是 `/special/quick-login`。
1. 在 `/special/quick-login` 給使用者一個開關頁。

使用者偏好存在外掛自己的表 `quick_login_prefs` 裡，**沒有記錄 = 開啟**（預設開）。

## 使用者看到什麼

- 開著、應用程式授權過：從第一方應用程式點登入，直接回來，頁面不閃。
- 開著、第一次用：先看到打勾中間頁，1.2 秒後自動返回應用程式。
- 關了：正常彈確認頁。
- 使用者能在 `/special/quick-login` 改，中間頁上也有入口。

## 接入方要做的

看到回呼裡帶 `spicallogin` 就提示一句「快速登入成功」——因為這條路上**可能連授權頁都沒渲染過**， 使用者無感回來，不提示會以為沒生效。

```php
$quick = isset($_GET['spicallogin']);
```

**只判參數在不在，絕不比對值**：值是產品標記（`caellab-launch-plan-sister-project-quick-login`）， 會改，而且別的執行個體不一樣。

## 坑

- **`developer_id = 1` 是寫死的第一方判斷**。站點自己的應用程式如果不是 id 1，要先在後台把 `developer_id` 改對，否則永遠走確認流程。
- **核心移除了內建快速登入**（1.3.2 起）。舊版本核心內建這個能力，外掛和它不要同時開。
- **跳確認頁是安全預設**。別為了讓流程「順」把這個外掛裝在所有站上——它的前提是「這個應用程式就是本站自己的」。
- **使用者關掉之後** `quick_login_prefs` 裡會有一行 `0`，刪掉那行等於重新打開。

## 檢查清單

- [ ] 核心 ≥ 1.3.2
- [ ] 第一方應用程式的 `developer_id` 是 1
- [ ] `/special/quick-login` 能開，開關能儲存
- [ ] 從第一方應用程式登入：不彈確認頁，回呼帶 `spicallogin`
- [ ] 關掉之後會彈確認頁
