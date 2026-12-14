<h1>静态资源</h1>

皮肤的 CSS / JS 放在皮肤自己的 `assets/` 目录，由核心的 `/skin-assets/<slug>/` 路由发出，带内容哈希和 7 天缓存。不要再往 `public/assets/skins/` 拷文件。

核心的 CSS 在 `public/css/`，所有皮肤共用。**皮肤不要改核心文件**，升级会被覆盖。

## 放成文件

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

布局里用 `Skins::assetUrl()` 生成地址：

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` 是文件内容的 md5 前 8 位，改文件自动变，不用手写。只有安装了皮肤（`skins/<slug>/skin.json` 存在）才会发资源；路径穿越和非白名单后缀会被拒绝。这个能力需要 Nomen 1.14.3+。

几十行的微调也可以直接内联在布局里，但不能缓存，改一次整页变大；正经皮肤用上面的 `assets/`。

## CSS 变量

皮肤改配色就覆盖这些变量，别去改选择器里的颜色。核心 `public/css/style.css` 里定义了一套（深色是默认， `[data-theme="light"]` 下面是浅色），皮肤覆盖 `:root` 和 `[data-theme="light"]` 两处就够：

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

浅色主题写 `[data-theme="light"] { --color-bg: #ffffff; ... }`，**两套都要给**，否则用户切主题会看到一半颜色没跟上。

组件里的用法：

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

加兜底值 `var(--color-bg-secondary, #161b22)` 更稳：皮肤自己漏定义时不会变成透明。

## 深色 / 浅色

- 只写一套颜色 = 只支持一种主题。要么两套都写，要么全部走变量。
- 主题的最终值由布局写在 `<html data-theme>`：没有用户偏好时跟随系统，用户也可以固定亮 / 暗。组件 CSS 只认 `[data-theme="light"]`，不要自己监听 `prefers-color-scheme`，否则会和站点的本地偏好打架。
- 首屏防闪：布局里在 CSS 之前用内联脚本设 `data-theme`（骨架里有这段）。

## RTL

阿拉伯语、希伯来语、波斯语要镜像。核心有 `public/css/rtl.css`，RTL 语言时加载：

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

皮肤自己的 CSS 里别写 `margin-left` / `padding-right` 这种方向性属性，用 `margin-inline-start`、 `padding-inline-end`、`text-align: start`。写了方向性属性就得在 `rtl.css` 里再镜像一遍，容易漏。

`<html dir="...">` 由布局输出（`I18n::dir()`），别写死成 `ltr`。

## 字体

`--font` 里已经带了中文回退（`Noto Sans SC`）。皮肤想换字体：

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

自带字体文件放 `assets/fonts/`，CSS 里用相对路径 `url("fonts/foo.woff2")`——CSS 是从 `/skin-assets/<slug>/skin.css` 发出的，相对路径就落在皮肤自己的 `assets/` 里。`.woff2` 优先，`.woff` 兜底。 **别引外部字体 CDN**，有些地区直接加载不出来，页面会闪一下。

## 图片

- 皮肤用到的图标优先 SVG，放在 `assets/`。
- CSS 里用相对路径 `url("images/foo.svg")`，或 PHP 里用 `Skins::assetUrl($self, 'images/foo.svg')` 生成绝对地址。
- 装饰性图片加 `alt=""`，有信息的图写清 `alt`。

## 检查清单

- [ ] 资源用 `Skins::assetUrl()` 生成，没有手写 `/assets/skins/` 路径
- [ ] 浅色主题下看过一遍（不是只测深色）
- [ ] RTL 语言下看过一遍
- [ ] 手机上打开过，没有横向滚动条
- [ ] 没有改动 `public/css/` 里的任何文件
