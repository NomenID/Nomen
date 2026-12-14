<h1>自动更新</h1>

自动更新默认开启：更新源指向官方发布源，后台总开关默认打开，后台调度器跑起来后每 12 小时检查一次。默认只自动装最后一位（patch）版本，第二位 / 第一位只提示。`config/autoupdate.php` 属于站点自己，自动更新和升级包都不会覆盖已存在的版本。

> ⚠️ **有特殊需求时先关自动更新。** 比如站点有自定义目录、非标准数据库、额外的上传目录、特殊备份要求：先在后台关掉总开关，改好 `config/autoupdate.php`，跑 `php bin/nomen update check` 确认能读到发布源，再决定要不要重新打开，或者改更新流程。不要一边跑自动更新一边改配置。

## 更新源

`feed` 留空就用官方发布源；填 `'off'` 才是完全不检查更新：

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

升级前的老站点如果文件里还是 `'feed' => ''`，升级后也会按官方源检查，不需要手工改。

也可以用环境变量覆盖：

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` 只报本站实际在跑的版本。官方发布信息由 `official` 插件在官方站提供 `/official-api/releases/latest`，它读官方站 `data/releases.json`；普通站点默认没有这个接口，只把 `feed` 指向官方地址即可（也可以指向任何同格式的静态 JSON）。官方站要装并启用 `official` 插件，普通站不需要。这个插件**不随核心发布包分发**，接口和返回文件在官方站自己的 `config/plugins/official.json` 里手写：

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

发版时只改 `data/releases.json`，插件本身不用动。

## 允许自动更新的范围

`scope` 默认 `patch`：**只允许最后一位变动**（`1.7.0 → 1.7.1`）。

| 值 | 允许自动装 |
| --- | --- |
| `patch`（默认） | 只允许 `x.y.z → x.y.z+1` |
| `minor` | 第二位也允许（`1.7 → 1.8`） |
| `major` | 第一位也允许（`1.x → 2.0`） |

第二位 / 第一位变动默认只提示、不自动装；要放开就在配置里显式改 `scope`，或者设环境变量 `NOMEN_UPDATE_SCOPE`。这跟 WordPress「安全 / 小版本默认自动，大版本 opt-in」是同一个思路，只是默认更保守。

## 优先级

发布源给每次发布带一个 `priority`：

| 优先级 | 含义 | 行为 |
| --- | --- | --- |
| `security` | 安全修复 | 绕过维护窗口，立即安装 |
| `critical` | 严重问题 | 绕过维护窗口，立即安装 |
| `normal`（默认） | 常规修复 | 在维护窗口内安装 |
| `feature` | 功能更新 | 默认只提示；`min_priority` 设成 `feature` 才自动装 |

`min_priority` 默认 `normal`，所以 `feature` 不会自动装。

## 每站自己的计划

都写在 `config/autoupdate.php`：

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

`window` 留空时两种模式都不限制安装时间（默认就是随时可装）。`window_mode` 默认 `allow`， 想反过来用就写 `deny`，例如 `window => '09:00-18:00', window_mode => 'deny'` 表示上班时间不装。

时间按 PHP 时区（`date_default_timezone_get()`）算。`security` / `critical` 不受窗口限制。

调度器本身每小时叫一次 `update.check`，由它决定这次该不该真的去查；没配 cron 就不会自动跑，后台会提示。

## 备份：备份失败就不更新

更新前会做两份备份，任何一份失败都直接中止，不动站点文件：

- **数据库**：调用 `php bin/nomen backup` 的逻辑（SQLite 用 `VACUUM INTO`，MySQL 用 `mysqldump`），文件落在 `data/backups/`，权限 `0600`。超时（默认 300 秒）也会中止。
- **文件**：`data/updates/backup-<旧版本>-<时间>.zip`，至少包含：
  - 会被覆盖 / 删除的程序文件；
  - 整个 `config/`（含 `installed.php`、`plugins.php`、`skins.php`、`autoupdate.php`）；
  - `.env`、`public/.user.ini`、`public/assets/brand/`；
  - `plugins/`、`skins/`、`templates/`；
  - 头像 / 证明材料 / 开发者图标（可在 `backup.uploads` 关掉）；
  - `data/oidc-key.json`、`data/build.json` 等。
- 备份包会重新打开做完整性校验，条目数和文件列表都要对得上；体积超过 `backup.max_mb`（默认 512 MB）就中止，避免把磁盘写满。
- 站点自己的额外文件用 `backup.extra` 加进来，用 `backup.exclude` 排除。

### 保护站点自己的文件：`protect`

更新只认识两类文件：**程序文件**跟着版本走，**站点私有文件**永远不碰。后者在 `src/PackageRules.php` 里定义， 包括 `.env`、`config/installed.php`、`config/plugins.php`、`config/skins.php`、`data/`、`config/plugins/`、 `public/nomen-install/`、上传目录、`public/.user.ini`。自动更新和 `bin/nomen deploy` 用的是同一份规则。

在这之外，如果你在站点上放了程序不知道的东西——自定义首页模板 `config/home-<slug>.php`、手装的 PHP 依赖、 自己写的静态页——**写进 `config/autoupdate.php` 的 `protect`**：

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

写目录就整棵子树都受保护。`protect` 里的路径更新时既不覆盖也不删除。

`vendor/`、`composer.json`、`composer.lock`、`config/` 下的其他文件、`public/assets/brand/` 属于「已存在就保留」， 缺的才补——所以手装的依赖不会因为一次更新消失。唯一跟着新版走的是 `config/app.php`（版本号和新配置键靠它下发）。

**这些规则是给装包逻辑用的。** 如果你绕过 `bin/nomen deploy`、改用 `rsync --delete`，它不认识 `protect`， 站点私有文件照样会被删。要么用 `bin/nomen deploy`，要么用 `php bin/nomen deploy:exclude` 生成 rsync 参数。

**回滚只恢复程序文件。** 数据库迁移是增量的，不会自动回退；迁移失败时从 `data/backups/` 里更新前那份数据库备份恢复。备份里可能含密码哈希和密钥，不要放进 web root，也不要外传。数据库备份不会自动清理，定期手动清 `data/backups/`。

## 一次更新做了什么

1. 读 `config/autoupdate.php` 和发布源，比较版本、范围、优先级。
1. 拉一次更新策略（`policy_url`，默认官方站），确认这个版本要不要签名、信哪几把公钥。
1. 下载发布包到 `data/updates/`，校验 SHA-256；没有可用哈希就拒绝。 需要签名的话，接着取同目录的 `.sig` 验签，验不过就停在这一步。
1. 安全解包（拒绝 `..`、绝对路径、反斜杠、符号链接、超大包），核对包内版本。
1. 打文件备份、导出数据库；任何一步失败就停在这里。
1. 进入维护模式，访客看到 503；覆盖文件、跑核心和插件迁移、清缓存。
1. 退出维护模式，回访 `/api/version` 确认真新版本生效。
1. 成功：写更新清单、记活动日志、发成功邮件；失败：自动回滚文件、发失败邮件。

覆盖时会跳过站点自己的东西。完整清单在 `src/PackageRules.php`，这里只给个轮廓——文档里再抄一份，就等于多一个会漂移的地方：

- **永远不覆盖、不删除**：`.env`、`config/installed.php`、`config/plugins.php`、`config/skins.php`、`public/.user.ini`、`data/`、`config/plugins/`、`public/nomen-install/`、头像 / 证明材料 / 开发者图标目录
- **已存在就保留**：`vendor/`、`composer.json`、`composer.lock`、`config/` 下除 `app.php` 的其他文件、`public/assets/brand/`
- **跟着新版走**：`config/app.php`，以及上面之外的其余程序文件

## 发布包签名

发布包旁边可以放一个 `<包名>.sig`，内容是 Ed25519 签名：

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

签名覆盖的是包的 SHA-256 摘要，不是整份 zip。公钥两处来源：核心内置的官方公钥，和 `config/autoupdate.php` 的 `trusted_keys`（`key_id => base64` 的 32 字节公钥）。

官方内置两把：`nomen-2026`（主用，指纹 `9e806c401ddbb82a`）、`nomen-2027`（备用，指纹 `a03b4a1b6818728c`），指纹是公钥 SHA-256 的前 16 位。备用钥平时不用，主钥泄漏时按 下一节「换钥 / 吊销」接手。

- 公钥一把都没配时跳过验签，只记一条日志——自建源不至于被卡住。
- 配了公钥但更新源没给 `.sig`，或者验不过，这次更新中止，不动站点文件。
- 想彻底关掉：`verify_signature` 设 `false`（或环境变量 `NOMEN_UPDATE_VERIFY_SIGNATURE=0`）。关了之后只看 SHA-256，等于把信任全交给更新源。
- 哪些版本必须带签名、哪些公钥算数，还可以由下一节的「更新策略」调整（策略也签名，改不了就是改不了）。

发布方签名，两种方式：

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

`build-dist.php` 没拿到 `NOMEN_SIGNING_KEY` 时会提示“未签名”并继续打包；这样的包发出去，配了公钥的站点会拒绝更新。

私钥走 `NOMEN_SIGNING_KEY` 指的文件（base64 的 64 字节私钥），不要放进仓库和 CI。生成一对新密钥：

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

公钥填进 `trusted_keys`（或核心内置），私钥存到 `NOMEN_SIGNING_KEY` 指的文件里。

## 更新策略：要不要签名、信哪几把钥

有些事不该等用户升级才能改：某个版本想放宽成「不要求签名」，或者某把私钥泄漏了要立刻停用。 所以更新前会拉一份很小、**也签了名**的策略：

```
GET https://nomenid.org/api/update-policy
```

返回的就是签好的那份文件，`Cache-Control: public, max-age=1800`，带 ETag；站点没签过策略时返回 404， 客户端按本地默认处理。换地址改 `config/autoupdate.php` 的 `policy_url`（留空或 `off` = 不拉）。

### 策略里有什么

`php bin/nomen policy:sign` 读 `data/update-policy.source.json`，写 `data/update-policy.json`：

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| 字段 | 作用 |
| --- | --- |
| `signed_from` | 这个版本及以后必须带 `.sig`；更低的老版本不追着要 |
| `unsigned` | 例外：明确允许不带签名的版本（比如没来得及签的快照版） |
| `revoked_keys` | 吊销的 `key_id`，它签的包和策略都不再接受 |
| `add_keys` | 新增公钥 `key_id => base64`，不用发新版就能加 |
| `expires_at` | 过期时间，不写默认一年；过期后按本地默认判断 |

签名覆盖的是 `payload`（一段 base64 的规范 JSON），外面套 `{"payload": "...", "sig": {...}}`。 验签只用**内置公钥 + `trusted_keys`**，不用策略自己新增的钥——信任不能自己给自己发。

### 站点怎么用它

- 拉到、验过、没过期：按 `signed_from` / `unsigned` 判这个版本要不要签名，公钥按 `add_keys` / `revoked_keys` 增减。
- 拉不到、验不过、过期：退回本地默认（配了公钥就要求签名），日志里留一条。**不会因为接口挂了就把校验关掉。**
- 本地缓存 6 小时（`data/updates/policy.json`），不会每次检查都连官方站。

### 换钥 / 吊销

1. 生成新钥（见上一节），把新公钥写进 `add_keys`，用**还没吊销的旧钥**签一份新策略。
1. 站点拉到之后，新钥就进信任列表了；下一个包可以用新钥签。
1. 旧钥泄漏时，用新钥再签一份，把旧 `key_id` 写进 `revoked_keys`。旧钥签的包和策略从此都不认。

顺序不能反：先加新钥、再发新钥签的包、最后吊销旧钥。反过来会让还停在旧策略的站点验不过新包。

### 自建源

自建镜像用官方包，内置公钥就能验，什么都不用改。完全自己打包发布时，两种做法：

- 自己签策略：`policy_url` 指向自己的站，`trusted_keys` 填自己的公钥，用 `php bin/nomen policy:sign` 签；
- 干脆不拉：`policy_url` 设 `off`，回到「有公钥就要求签名」的本地判断。

## 日志与状态

都在 `data/updates/`：

| 文件 | 内容 |
| --- | --- |
| `state.json` | 上次检查、待安装版本、失败记录、停更提醒、最近 10 次结果 |
| `update.log` | 每一步的 JSON 行日志，超过 2 MB 转成 `.1` |
| `manifest.json` | 上一次自动更新装了哪些文件（下次据此清理旧文件） |
| `backup-*.zip` | 文件备份，默认保留最近 5 份 |
| `update.lock` | 同一时间只允许一个更新进程 |

后台「设置 → 更新日志」是单独一张卡片：按 ERROR / WARNING / INFO 过滤（标签上带条数）、 关键字搜索（同时搜步骤名和内容）、100 条一页、新的在最前；「Download」拿到的是原始 `update.log`（含轮转出去的 `.1`），页面上筛不动的时候直接拿去 grep。更新正在跑时面板会 自动刷新，日志两分钟没再写就停下，不会一直空转。

CLI 用 `php bin/nomen update status` 看最近 10 条。

## 停更提醒

发布源可以带 `min_supported`（全局底线）、`support`（按分支）和 `active_until` / `security_until`（功能支持、安全支持截止日）。当前版本低于 `min_supported`，或者它所在的分支到了 `eol`，后台设置卡和「站点健康」都会提示。安全支持期的分支在「站点健康」的「Nomen 支持」一项里显示为黄色，并带上截止日期；功能支持期是绿色；更新源连不上、自建版本或站长关了更新源时显示「无法判断」，不会标红。

停更分支不是直接甩到最新版：

- 本分支还有更高的版本（通常是最后一版补丁）→ 先把那一版装上，装完下一次检查才提示跨分支。
- 跨分支的升级**永远不自动装**，后台会给一条建议路径，比如 `1.7.3 → 1.8.5`，由管理员点「立即更新」或跑 `php bin/nomen update run`。

## 失败与重试

- **下载失败、哈希不对、解包失败、磁盘满**：瞬时失败，第一次不发邮件，一小时后自动再试；连续两次失败才发失败邮件。
- **备份失败 / 备份过大 / 数据库导出失败**：直接中止，不动文件。
- **覆盖失败、迁移失败、回访发现站点没起来**：自动解压备份回滚，发失败邮件。
- **回滚也失败**：发紧急邮件，后台保留失败记录并暂停同一版本的自动重试。
- 处理完可以在后台点「清除失败记录」，或执行 `php bin/nomen update reset`。

## 手动操作

后台「设置 → 自动更新」发现新版本后会显示「立即更新到 x.y.z」。点它只是**排队**，由调度器在下一分钟执行（核心任务 `update.manual`），页面会轮询进度。管理员手动安装会绕过自动开关、`scope`、`min_priority` 和维护窗口，但仍然走 preflight、文件 / 数据库备份和失败记忆；上次失败过的版本要先「清除失败记录」。排队请求 10 分钟没被调度器捡起来就作废。

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP 没有 CA / 服务器连不上更新源

有些 PHP 环境没装 CA 证书，服务器自己请求发布源会失败（`update.log` 里是 `更新源不可达`）。后台「设置 → 自动更新」的「用浏览器检查」可以让浏览器直接读发布源：只发一个 GET，把版本号显示在页面上。**结果只留在页面内存里，不向本站写回任何内容，也不会启用「立即更新」**——安装仍然需要服务器能访问更新源。要根治就修 PHP 的 CA：更新系统的 `ca-certificates`，或在 `php.ini` 里配 `openssl.cafile` / `curl.cainfo`。

发布源（官方站的 `official` 插件）对这条 GET 返回 `Access-Control-Allow-Origin: *`；第三方发布源也要允许跨域，浏览器才读得到。

## 发布源格式

两种形状都认，客户端看 `support` 在不在决定用哪套规则。

**单条**（老格式，只有一个「最新版本」）：

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**按分支列**（同时维护多个分支时用）：

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` 只有三个值：`active`（正常发版）、`maintenance`（只收安全修复）、`eol`（停止支持，可带 `last` 指向最后一版）。从 1.20 起，分支可以只写 `active_until` / `security_until`（`YYYY-MM-DD`），客户端按日期现算阶段：安全期过了算 `eol`，功能期过了算 `maintenance`，到期日当天仍算支持。显式写 `status: eol` 可以提前终止；没有日期时才用 `status`。`until` 等同于 `security_until`，留给旧客户端。没列出来的分支按 `eol` 处理。

客户端怎么挑：

| 当前情况 | 装哪个 | 会不会自动装 |
| --- | --- | --- |
| 本分支有更高版本 | 本分支最高 | 按 `scope` 判断（默认只装最后一位） |
| 分支 `active` / `maintenance`，没有更高版本 | 不动 | — |
| 分支 `eol` 或不在 `support` 里 | 最近的高一级受支持分支，附升级路径 | **不会**，只提示 |
| 没有 `support` 表（老格式） | 全局最高版本 | 按 `scope` 判断 |

发版时用 `build-dist.php --feed=<现有 releases.json>`：它会把这一条合并进 `releases`、保留 `support`，并给每条发布带上 `min_supported`。日期过了不用改文件，客户端按日期降级；要提前终止分支就手写 `status: eol`。

老客户端（1.9.0 及更早）读列表时只取版本最高的一条，行为和单条格式一样，不会被新格式带崩。

## 两个环境注意点

- **cron 用 root 跑也可以**：覆盖出来的文件会按 `public/index.php` 的属主自动改回去，不会变成 root 属主。
- **opcache 关了时间戳校验时**（`opcache.validate_timestamps=0`），文件更新后 FPM 还在跑旧代码，回访会看到旧版本并触发回滚。要么打开时间戳校验（推荐），要么在更新后手动 reload PHP-FPM。

## 排错

- **后台提示更新检查已关闭**：`config/autoupdate.php` 的 `feed` 被设成了 `'off'`，或填的地址不是 http(s) 地址。改回官方地址（或删掉 `feed` 这一项）即可。
- **一直「已是最新」但官方已经发版**：检查 feed 是否可达，或执行 `update check` 看具体错误。
- **服务器报「更新源不可达」但浏览器能打开**：PHP 缺 CA，先修 CA；临时可以用后台「用浏览器检查」看版本，但它只能提示，不能安装。
- **收不到邮件**：后台「设置」里的邮件状态会显示是否配置；`update.log` 里也有 `email` 步骤。
- **更新后站点 503**：先看 `data/maintenance.json` 是否还在（正常更新结束会删掉，最多 15 分钟自动过期）；再看 PHP 错误日志和 `data/updates/update.log`。
- **想彻底关掉**：后台关总开关，或把 `feed` 设成 `'off'`；已经安装的版本不会回退。
