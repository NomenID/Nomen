# config/assets.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/assets.php`

上传资源（头像、应用图标、登录图标、账号恢复附件）的 URL 前缀和存储方式。默认返回站内 /assets/... 相对路径；配置外域后只改 Nomen 输出的链接，文件仍留在本站 public/assets/，需要站长自己同步或反代到那个域。`buckets` 里的类型把新上传放进两位哈希子目录（目前支持 avatars），已有文件保持原位。`avatar_retention_days` 是旧头像的保留天数，0 表示不自动清理。

共 4 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `base_url` | — | '' | Base URL for every upload type, keeping the /assets/<type>/ path. Example: https://static.example.com -> https://static.example.com/assets/avatars/a.png Empty = relative URLs on this site. |
| `types` | — | 空数组 | Per-type URL prefixes; replaces /assets/<type>/ for that type. Example: 'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | Upload types stored in two-character hash subdirectories (currently avatars). Example: ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png Empty = flat /assets/<type>/ directories; existing files are not moved. |
| `avatar_retention_days` | — | 0 | Replaced avatars stay on disk for this many days before the daily cleanup may remove ones no account points at. 0 = keep them forever (no automatic cleanup). |

