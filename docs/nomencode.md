# NomenCode 1.0

NomenCode 是核心自带的内容语法，随核心发布，不能单独安装。核心只认下面的原生 `{}` / `::` 写法；
Markdown、wikitext、HTML 兼容由 Pages 这类插件在自己的渲染器里做，不进核心。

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
| `{br}` | 换行 |

- 标签可以嵌套：`{b}粗体里有 {i}斜体{/i}{/b}`。
- 没登记过的 `{...}` 原样显示，不会报错，也不会执行。
- 想显示字面量 `{b}`，写成 `\{b}`；`::code` 代码块里的内容不解析。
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

## 插件扩展

### 在清单里声明

插件可以在 `plugin.json` 里直接注册，不用改核心：

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

插件启用、自动加载挂上之后，核心会把这些注册进去。标签回调是 `($inner, $context)`，函数回调是
`($args, $context)`；零参数函数可以写 `{references}`，也可以写 `{references:}`。字段说明见
[清单字段](plugin-dev/manifest.md#nomencode)。

### 一个 Cite 例子

```php
final class Refs
{
    /** @var array<string, array<int, string>> */
    private static array $items = [];

    public static function tag(string $inner, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        self::$items[$page][] = $inner;

        return ['html' => '<sup class="cite">' . count(self::$items[$page]) . '</sup>'];
    }

    public static function list(array $args, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        $html = '<ol class="cite-list">';
        foreach (self::$items[$page] ?? [] as $item) {
            $html .= '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
        }

        return ['html' => $html . '</ol>'];
    }
}
```

正文写 `{ref}来源一{/ref}`，文末写 `{references}`。有状态的标签记得把
`nomencode.render.cache.ttl` 返回 `0`，或者把页面 / 请求放进 `context` 和缓存键里；否则第二次
渲染会直接拿缓存，引用列表不会更新。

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
- 没登记的 `{...}` 和 HTML 标签都按文本处理。

## 缓存

- 指令解析按正文哈希缓存，默认一小时。
- 渲染结果和链接解析各自缓存，默认一小时；上下文会进缓存键。
- 如果你的标签按用户 / 请求返回不同内容，把 `nomencode.render.cache.ttl` 返回 `0`，或者在 `nomencode.render.cache.key` 里把自己的上下文加进去。
