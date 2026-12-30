<h1>站点 API</h1>

`/nomen-api` 是给程序读数据的只读接口，参数照 MediaWiki 的习惯：`action=query` 加 `meta` / `list` / `titles`。 返回的永远是 JSON，形状固定成 `{...}`，不跟请求头协商。help 里的说明、模块描述和错误信息固定是英文，不随站点语言变化。

## 基本用法

```bash
# 列出所有模块和参数
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面正文
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'

# 取页面历史
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=revisions&limit=10'
```

| 参数 | 说明 |
| --- | --- |
| `action` | `query` / `help` / 插件注册的 action；不传等于 `help` |
| `format` | 只支持 `json`（别的值 400） |
| `meta` | 站点级信息模块 |
| `list` | 列表模块，支持 `limit` / `offset` |
| `titles` / `prop` | 按标题取字段，多个用 `\|` 分隔 |

`action=help` 列出每个模块的权限、说明和参数；参数的具体写法看模块自己的条目。

**数组参数会被丢掉**（`?x[]=1` 这种），所有值按字符串处理。

## 模块

| 模块 | 形状 | 内容 |
| --- | --- | --- |
| `meta=siteinfo` | query | 站点名、地址、语言、版本、logo |
| `meta=version` | query | 程序版本（`product` / `version` / `url`） |
| `list=allpages` | query | 已发布的 Pages 页面（需要 Pages 插件） |
| `list=search` | query | 搜索已发布的页面（需要 Search 插件） |
| `prop=info` | titles | 页面元信息 |
| `prop=content` | titles | 页面正文，带 `contentmodel`（`markdown` 或 `nomencode`） |
| `prop=revisions` | titles | 页面历史（需要 Pages 插件） |

`allpages` / `info` / `content` / `revisions` 由 Pages 插件注册，`search` 由 Search 插件注册；没装对应插件就没有这些模块。 `meta=siteinfo` 的 `siprop` 认 `general` / `extensions` / `skins` / `rights`，`rights` 会一起给出 `groups`。

## 页面字段

`allpages` 和 `info` 的每个页面条目包含 `slug`、`title`、`summary`、`url`、`status`、`sort_order`、`created_at`、`updated_at`。 `prop=content` 返回 `content` 和 `contentmodel`；`prop=revisions` 按新到旧返回版本，带 `content=1` 时附上每版正文和格式。 页面历史是否公开跟着 Pages 的 `history` 设置走：不公开时非管理员拿 403，非编辑只能看到已通过的版本。

## 限流与权限

- **全站 120 次 / 分钟 / IP**，超了 429 + `Retry-After`。
- 权限可以是 `public`（匿名）、`admin`（管理员会话，或管理员 OAuth Bearer 令牌），或一个能力名（如 `users.manage`，会话或 OAuth 令牌对应的账号要持有这个能力）。
- 写错权限名的插件模块会**直接 500**，不会默认放行。

## 总开关

后台「设置」里的 `api.nomen_api`，默认开。关掉后整个 `/nomen-api` 回 404——包括插件注册的模块。

如果站点在用外部程序对接这个接口，关之前先确认。

## 错误

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

`info` 固定是英文。

| code | 含义 |
| --- | --- |
| `badvalue` | 参数不合法（比如 `format=xml`） |
| `missingparam` | 缺少必填参数 |
| `nosuchaction` | 没有这个 action |
| `unknownmodule` | 没有这个 meta / list / prop 模块 |
| `toomanyvalues` | 一次给的标题太多 |
| `ratelimited` | 触发限流 |
| `api-disabled` | 总开关关着 |
| `permissiondenied` | 权限不够 |
| `internalerror` | 插件写错了权限名或访问级别 |

## 自己加模块

见 [插件开发 / 站点 API](plugin-dev/api.nomen)。

## 在无伪静态的站点上

地址变成：

```
/index.php?page=nomen-api&action=query&list=allpages
```

`page=nomen-api` 这一段是路由，后面的参数和正常模式一样。

## 版本与发布源

这两个是独立于 `/nomen-api` 的小接口：

| 端点 | 说明 |
| --- | --- |
| `GET /api/version` | 本站实际在跑的版本（`product` / `version` / `url`） |
| `GET /official-api/releases/latest` | 官方发布源，由官方站的 `official` 插件提供；普通站点默认没有 |

发布源返回：

```json
{
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` 新的在前，`support` 按次版本号列支持期。`priority` 是 `security` / `critical` / `normal` / `feature`。自动更新的规则见 [自动更新](ops/auto-update.nomen)。

## 坑

- **`formatversion`**：返回形状固定是 `formatversion=2` 的风格（对象数组），不认 `formatversion` 参数。
- **`continue`**：列表放不下时会带 `continue`，客户端拿它翻页，别自己算 offset。
- **`titles` 一次给太多**：几十个没问题，上千个会超时——分批。
- **`admin` 模块用 OAuth 令牌**：令牌必须是管理员账号签发的，普通用户的令牌一样 403。

## 检查清单

- [ ] `action=help` 能列出模块和参数
- [ ] 外部程序用的是 `/nomen-api` 而不是直接读库
- [ ] 限流够不够用（120 次/分钟/IP）
- [ ] 关掉总开关之前沟通过
- [ ] 私有数据的模块都标了 `admin`
