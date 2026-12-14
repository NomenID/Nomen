# config/assets.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/assets.php`

上传资源（头像、应用图标、登录图标、账号恢复附件）的 URL 前缀。默认返回站内 /assets/... 相对路径；配置外域后只改 Nomen 输出的链接，文件仍留在本站 public/assets/，需要站长自己同步或反代到那个域。

共 2 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `base_url` | — | '' | Base URL for every upload type, keeping the /assets/<type>/ path. Example: https://static.example.com -> https://static.example.com/assets/avatars/a.png Empty = relative URLs on this site. |
| `types` | — | 空数组 | Per-type URL prefixes; replaces /assets/<type>/ for that type. Example: 'avatars' => 'https://avatars.example.com/u' |

