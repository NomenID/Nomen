# NomenCode 1.0

NomenCode 是核心自带的内容语法，随核心发布，不能单独安装。它先认 Nomen 自己的 `{}` / `::` 写法；
`'''粗体'''`、`**粗体**`、`[[页面]]`、`[文字](网址)` 这些只是兼容输入，冲突时原生写法优先。

## 行内

| 写法 | 结果 |
|---|---|
| `{b}粗体{/b}` | 粗体 |
| `{i}斜体{/i}` | 斜体 |
| `{u}下划线{/u}` | 下划线 |
| `{s}删除线{/s}` | 删除线 |
| `{code}echo 1;{/code}` | 行内代码，内容不解析 |
| `{sub}2{/sub}` / `{sup}2{/sup}` | 下标 / 上标 |
| `{mark}标出来{/mark}` | 高亮 |
| `{small}小字{/small}` | 小字 |
| `{link:/w/start|开始}` | 站内链接 |
| `{url:https://example.com|官网}` | 外部链接 |
| `{img:https://example.com/a.png|示意图}` | 图片 |

- 标签可以嵌套：`{b}粗体里有 {i}斜体{/i}{/b}`。
- 没登记过的 `{...}` 原样显示，不会报错，也不会执行。
- 想显示字面量 `{b}`，写成 `\{b}`；代码块里的 `{}` 不解析。
- 链接目标支持 `plugin:slug`（指向插件主页，没有主页时指向 `/special/plugins#plugin-slug`）、`/路径`、`#锚点`、`?查询`；其他目标交给 `nomencode.link` 钩子解析，解析不到显示红链。

## 块级

原生块级都以 `::` 开头：

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- 列表层级看 `*` / `#` 的个数。
- 代码块：

  ```text
  ::code php
  echo 'hello';
  ::end
  ```

- 表格和定义列表暂时用兼容写法：`{| ... |}`、管道表格、`; 术语 : 定义`。

## 指令

控制行仍然是 NomenCode 的原生部分：

```text
@redirect|target=/w/start
```

容易和正文混淆的指令必须带 `@`。没有歧义的指令可以在注册时打开裸写：

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

裸写只对明确登记过的名字生效；`redirect` 这类保持 `@`。

## 兼容写法

下面这些在不会和原生语法冲突时生效：

- 强调：`'''粗体'''`、`''斜体''`、`**粗体**`、`*斜体*`、`__粗体__`、`_斜体_`、`~~删除线~~`
- 行内代码：`` `code` ``、`<code>...</code>`
- 站内链接：`[[目标]]`、`[[目标|文字]]`
- 外部链接：`[https://example.com 文字]`、`[文字](https://example.com)`
- 裸网址自动变成链接
- 围栏代码：```` ``` ````
- 维基表格：`{| ... |}`；管道表格：`| a | b |`
- 定义列表：`; 术语 : 定义`、`: 定义`

冲突时原生写法赢；兼容层没有登记的名字不会被当成语法。

## 插件扩展

### 注册标签

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

用法：`{badge}新{/badge}`。

- 返回字符串：按纯文本转义后输出。
- 返回 `['html' => '...']`：原样输出，插件自己负责转义。
- 标签名只能用小写字母、数字和连字符。

### 注册函数

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

用法：`{upper:abc}`。参数按 `|` 切开，首尾空白会去掉。

### 钩子

| 钩子 | 用途 |
|---|---|
| `nomencode.link` | 把内部链接目标解析成 URL；返回 `null` 表示没解析到 |
| `nomencode.tags` | 补标签表，返回 `name => callable` |
| `nomencode.functions` | 补函数表，返回 `name => callable` |
| `nomencode.render` | 整段 HTML 输出前改结果 |
| `nomencode.render.cache.ttl` / `.key` | 渲染缓存；返回 `0` 关闭，键里要带上会影响输出的上下文 |
| `nomencode.link.cache.ttl` / `.key` | 链接解析缓存，规则同上 |
| `nomencode.parse` | 指令解析结果出来之后改写 |
| `nomencode.directives` | 补 `@` 指令表 |

## 安全

- 原生标签、函数、链接的输出默认都会转义；只有插件明确返回 `['html' => ...]` 才原样输出。
- 外部链接只放行 `http` / `https` / `mailto` 和站内相对地址；`javascript:`、`data:` 不会变成链接。
- 没登记的 `{...}`、`<script>` 和带属性的陌生标签都按文本处理。

## 缓存

- 指令解析按正文哈希缓存，默认一小时。
- 渲染结果和链接解析各自缓存，默认一小时；上下文会进缓存键。
- 如果你的标签按用户 / 请求返回不同内容，把 `nomencode.render.cache.ttl` 返回 `0`，或者在 `nomencode.render.cache.key` 里把自己的上下文加进去。
