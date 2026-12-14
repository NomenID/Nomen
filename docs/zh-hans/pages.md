<h1>站内页面（Pages）</h1>

在站点里写 Markdown 页面，不用另起文档站。默认挂 `/w`。

## 打开

随包自带、默认启用。挂载点：

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

后台「接入点」能改。`history` 是 `public`、`editors` 或 `admin`；设成 `admin` 时只有管理员能看页面历史， 普通访客（包括能编辑的人）打开历史地址会拿到 404。`html` 默认打开，页面正文里的 HTML 走白名单过滤； 设成 `false` 就全部按文本转义。`sitemap` 默认打开，`sitemap_interval` 是重新生成的间隔（秒， 60–86400，默认 3600）；页面一改缓存键就换，下一次请求会立即重新生成。

## 写页面

后台 →「内容」→ 新建，或者导入目录：

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- 页面可以用 Markdown 或 NomenCode 写，Pages 按正文判断格式：单独一行写 `@nomencode` 是声明，整页按 NomenCode 渲染；没写声明时看特征，Markdown 的 `#` 标题、列表、链接和 NomenCode 的 `::` 标题、行内标签等谁先出现就按谁渲染，都没有时按 Markdown 渲染。标题和右侧目录照常生成。
- 正文可以直接写 HTML：块级标签（`<div>`、`<table>`、`<details>` 等）读到空行结束，行内标签（`<b>`、`<span>`、`<a>` 等） 照常混在文字里。标签和属性都过白名单，脚本、事件属性、`javascript:` 地址会被丢掉。
- `@nomencode` 页面和 `templates/` 模板同样能用 HTML；模板参数展开后仍然会再过一遍过滤。
- `--prefix` 决定站内路径（`local-docs/install`）。
- `--update` 覆盖已有页面；不加只补缺。
- 目录**递归**，别把内部笔记放在被导入的目录下。
- 相对 `.md` 链接会被改写成站内地址；跨目录引用要写绝对地址。

页面地址后面加 `?view=nomenpagesraw` 可以看未渲染的正文，输出是 `text/plain`。草稿只有能编辑的人拿得到。

## 历史

每次保存都会留一条版本，页面右上角的「历史」可以对比和恢复。管理员在历史页能删单条版本，也能清空整页历史； 页面正文不受影响。删除版本会写进活动日志。

## 侧边栏

`page_menus` 有两种模式：

- `manual`：后台手写条目（老站默认）。
- `auto`：按 slug 树生成，子目录成一组，当前页所在组展开。新页面自动出现。

## 数据

两张表，插件自己建（`CREATE TABLE IF NOT EXISTS`，不用跑迁移）：`pages`、`page_menus`。 老站升级后第一次访问会自动补 `page_menus` 的新列。

## 详细说明

地址清单、导入细节、模板与皮肤的边界、Markdown 能力的限制：见 [官方插件 / Pages](plugins/pages.nomen)。
