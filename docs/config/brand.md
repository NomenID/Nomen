# config/brand.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/brand.php`

品牌相关的兜底值：站点名、地址、支持邮箱、图标、页脚版权、法律链接。安装向导和后台「设置」写的是 `installed.php` 和数据库，这里的字面量只是初始值；在后台改过的不会回头覆盖这里。

共 18 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Site icon: used in the header, favicon, and footer. Empty = the bundled Nomen icon. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Social preview image (og:image). Many platforms reject SVG, so this is separate from the site icon. Defaults to the bundled 1200x630 cover; set your own image, or leave empty to omit og:image. |
| `loading_logo` | — | false | Use the site icon as the first-paint loading mark. Default false: always use the bundled Nomen mark, so the loading animation stays recognizable after replacing the site icon. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Footer copyright line, filled in by the site owner. Empty = hidden. Links use [text](https://example.com). |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Public policy pages and developer guidelines; empty values hide the corresponding links. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | 空数组 | Site policies, up to three. role is privacy / terms / other and decides how the item is used by the sign-up checkbox and policy links; label may be empty for privacy / terms (dictionary keys are used) but is required for other; an empty url hides the item. The database wins once the admin settings page has been used; these are defaults. |
| `additional_terms` | — | 空数组 | Additional terms: any number of items, rendered as a separate group without using the three policy slots. Each item: ['label' => ..., 'url' => ...] |
| `legal_links` | — | 空数组 | Legal links on auth pages (sign-in / temp key), each ['label' => ..., 'url' => ...]. Labels are shown as written; dictionary keys such as 'Privacy Policy' are translated. Empty = fall back to privacy_url / terms_url / developer_guidelines_url in that order. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Support team name used on sign-in and recovery pages; empty = "Support team". |
| `footer_links` | — | 空数组 | Footer links, add as needed: ['label' => 'Privacy', 'url' => '/privacy'] When the Pages plugin is enabled, Brand::footerLinks() also adds a docs entry. |
| `powered_by` | — | true | Footer attribution. Optional: disabling it does not affect any license (NOTICE is advisory). When enabled it links to /special/version; without JS the href points straight at the version page. |

