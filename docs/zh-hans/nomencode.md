<h1>NomenCode 3.7</h1>

NomenCode 的 PHP 实现随核心发布，不能单独安装；C 解析器是可选的守护进程或可执行文件。 核心只认下面的原生 \`{}\` / \`::\` 写法；Markdown 兼容由 Pages 插件处理，HTML 按白名单过滤后可以直接写。 2.0 加了模板展开和原生表格，3.0 加了安全 HTML；默认由 PHP 解析，站长也可以安装 NomenCode 守护进程或可执行文件切到更快的 C 解析。 3.7：未解析的链接保留目标为 href 并加 `?nc-redlink=1` 标记，`@redirect` 默认 301，未知标签和函数发出警告；语言分层见 <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a>，完整差异见 <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>。

## 行内

| 写法 | 结果 |
| --- | --- |
| `{b}粗体{/b}` | **粗体** |
| `{i}斜体{/i}` | *斜体* |
| `{u}下划线{/u}` | <u>下划线</u> |
| `{s}删除线{/s}` | ~~删除线~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | 下标 / 上标 |
| `{mark}标出来{/mark}` | <mark>标出来</mark> |
| `{small}小字{/small}` | <small>小字</small> |
| `{link:/w/start\|开始}` | [开始](/w/start) |
| `{url:https://example.com\|官网}` | [官网](https://example.com) |
| `{img:https://example.com/a.png\|示意图}` | ![示意图](https://example.com/a.png) |
| `{br}` | 换行 |

- 标签可以嵌套：`{b}粗体里有 {i}斜体{/i}{/b}`。 - 没登记过的 `{...}` 原样显示，不会报错，也不会执行。 - 想显示字面量 `{b}`，在花括号前加反斜杠转义；`::code` 代码块里的内容不解析。 - 链接目标支持 `plugin:slug`、`/路径`、`#锚点`、`?查询`；其他目标交给 `nomencode.link` 钩子解析，解析不到显示红链。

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

- 列表层级看 `*` / `#` 的个数。 - 代码块写成 `::code php`、正文、`::end` 三部分；正文里的 NomenCode 标签不解析。

## 表格

表格用 `::table` 和 `::end` 包住，行用 `|` 分隔。 第一行是表头；第二行可以写对齐行，`:---` 左对齐、`---:` 右对齐、 `:---:` 居中。对齐行不显示在页面上。

| 键 | 说明 |
| :--- | ---: |
| `engine` | 解析器实现 |
| `html` | 是否允许 HTML（`::html` 与裸标签） |

- 单元格里的 `{link:...|...}`、代码标签里的 `|` 不会拆列。 - 需要字面量竖线时，在它前面加反斜杠转义，表格解析会还原成竖线。 - 表格行必须写在 `::table` 块里；块外一行以 `|` 开头的文本仍然是普通段落。

## 安全 HTML

HTML 可以直接写在正文里，输出前会过一遍白名单。块级标签单独占一行就算一个 HTML 块：

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

行内标签照常夹在文字里，模板正文也一样：

```text
温度 <b>26°C</b>，适合出门。
```

也可以用 `::html` 和 `::end` 明确包住一段结构，适合里面有空行或想写清楚的场合：

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- 保留的标签包括段落、标题、列表、表格、`div`、`span`、`a`、`img`、 `figure`、`details`、`summary`、`blockquote`、`code`、 `pre`、`kbd`、`time` 这些。 - `script`、`style`、`iframe`、`object`、表单控件、SVG、MathML 会被丢掉； 事件属性（`onclick` 这类）和 `javascript:`、`data:` 地址也不会保留。 - 内联样式只放行颜色、边框、留白、宽高、对齐这些属性；带 `url()`、`expression` 的值会被丢掉。 - 裸 HTML 块读到空行结束；`pre` 读到 `</pre>`，注释读到 `-->`。 里面的内容原样交给白名单，不再按 Markdown 或 NomenCode 解析。 - 站点在 `config/nomencode.php` 里把 `html` 设为 `false` 可以关掉 HTML， 关掉后 `::html` 和裸标签都按代码显示。 - 完整的标签、属性、取值和示例见 [NomenCode 的 HTML 文档](https://nomenid.org/w/nomencode/html)。 - 命令行 C 解析器同样走白名单过滤；处理自己写的本地文件时加 `--allow-html` 才会把 `::html` 内容原样输出。Nomen 里走 C 引擎时，带 HTML 的正文仍交给 PHP 过滤，保证和 Pages 页面的输出一致。

## 指令

控制行仍然是 NomenCode 的原生部分：

```text
@redirect|target=/w/start
```

`@redirect` 是核心自带的指令，写在单独一行，决定这个地址怎么交付，正文里不留痕迹。 目标可以写成 `target=` 或第一个位置参数；状态码认这几种写法：

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

都没写状态码时用 `config/nomencode.php` 里的 `redirect_status`，默认 301。 Pages 页面用 `NomenCode::redirect()` 拿归一后的目标与状态，目标不合法就当没写； 早期页面里的 `way=temporary` 仍然认。

容易和正文混淆的指令必须带 `@`。没有歧义的指令可以在注册时打开裸写：

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

裸写只对明确登记过的名字生效；`redirect` 这类保持 `@`。

## 模板

模板用双花括号调用，参数按 `|` 分隔，可以写成 `键=值` 或位置参数：

```text
{{Notice|type=warning|正文}}
```

模板正文里的 `{{{name}}}` 取调用参数，`{{{name|默认值}}}` 在没传时用默认值：

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- 模板正文由 `nomencode.template` 钩子提供；核心本身不读文件、不执行任何东西。 - Pages 插件把 `templates/` 下的已发布页面当模板：`{{Notice}}` 取 `templates/notice` 页面。 - 模板可以再调用模板，深度 1–32（默认 16），输入输出各 1 MiB，单次展开 512 次，总预算 4 MiB；超了保留原文并写日志。 - 模板参数在展开时求值，模板里写 `@redirect` 这类指令也会先生成再解析。 - `{{{name}}}` 只在模板正文里有意义；正常正文里保持字面量。

## 在 Pages 里整页使用

页面可以用 Markdown 或 NomenCode 写，Pages 按正文判断用哪种格式。单独一行写 `@nomencode` 是声明，整页按 NomenCode 渲染， 标题会自动生成锚点，右侧目录也跟着走；没写声明时按正文里先出现的 Markdown 或 NomenCode 特征决定。模板仍然从 `templates/` 取。

## 解析器

默认用 PHP 解析，装好就能用。**建议再装一份 C 解析器**：同一套语法，解析和渲染快得多， 文档站这种整页都是 NomenCode 的站点最明显；核心在 C 不可用或报错时当次回退 PHP，不影响出页面。

最快的方式是让 `nomencode daemon` 常驻：进程活着、配置早就读好了，一次渲染只剩一次本地往返。 把它交给 systemd 之类的服务管理器，然后让 Nomen 连 Unix socket：

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

没有守护进程时，也可以每次起一个 `nomencode` 子进程：

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Windows 或守护进程在另一台机器上时，用 `endpoint` 写 `host:port`；`socket` 优先。 `engine` 是 `auto` 时，有 `socket` / `endpoint` / `binary` 任意一种就走 C。

- 版本页显示当前实现：PHP 版写语言版本，如 `3.7 (PHP Edition)`；C 版直接读守护进程或二进制的版本， 如 `3.7 (C Edition)`，换了就跟着变，结果缓存一天。 - 守护进程连不上，或返回 status 1（正文有解析错误），当次改用 `binary`；再不行回退 PHP。 - 宝塔这类把 `open_basedir` 限制在站点目录的主机，要把 socket 所在目录或二进制目录加进允许列表， 否则核心看不到文件、直接按 PHP 处理。 - C 进程只用于解析和渲染；模板、链接解析、缓存仍由 PHP 负责。 - 有插件注册了标签或函数时自动走 PHP，因为 C 进程执行不了 PHP 回调。 - 裸 HTML 和 \`::html\` 块始终由 PHP 处理，保证白名单过滤生效。 - 守护进程和子进程都带 \`--safe\`：不读站点配置、不展开文件模板、不执行 Module。 - 核心不提供 Module。需要 Module 的站点自己用 NomenCode 命令行，并在配置里写 \`"modules\_enabled": true\`，或者运行时加 \`--allow-modules\`；两者都没有时 Module 不启动。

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

插件启用、自动加载挂上之后，核心会把这些注册进去。标签回调是 `($inner, $context)`，函数回调是 `($args, $context)`；零参数函数可以写 `{references}`，也可以写 `{references:}`。 字段说明见 [清单字段](/w/local-docs/plugin-dev/manifest#nomencode)。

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

正文写 `{ref}来源一{/ref}`，文末写 `{references}`。有状态的标签记得把 `nomencode.render.cache.ttl` 返回 `0`，或者把页面 / 请求放进 `context` 和缓存键里； 否则第二次渲染会直接拿缓存，引用列表不会更新。

### 注册标签

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

用法：`{badge}新{/badge}`。

- 返回字符串：按纯文本转义后输出。 - 返回 `['html' => '...']`：原样输出，插件自己负责转义。 - 标签名只能用小写字母、数字和连字符。

### 注册函数

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

用法：`{upper:abc}`。参数按 `|` 切开，首尾空白会去掉。

### 钩子

| 钩子 | 用途 |
| --- | --- |
| `nomencode.link` | 把内部链接目标解析成 URL；返回 `null` 表示没解析到 |
| `nomencode.template` | 提供模板正文；参数是模板名和上下文，返回 `null` 表示没有这个模板 |
| `nomencode.template.signature` | 模板内容版本；变了之后旧解析 / 渲染缓存失效 |
| `nomencode.tags` | 补标签表，返回 `name => callable` |
| `nomencode.functions` | 补函数表，返回 `name => callable` |
| `nomencode.render` | 整段 HTML 输出前改结果 |
| `nomencode.render.cache.ttl` / `.key` | 渲染缓存；返回 `0` 关闭，键里要带上会影响输出的上下文 |
| `nomencode.link.cache.ttl` / `.key` | 链接解析缓存，规则同上 |
| `nomencode.parse` | 指令解析结果出来之后改写 |
| `nomencode.directives` | 补 `@` 指令表 |

## 安全

- 原生标签、函数、链接的输出默认都会转义；只有插件明确返回 `['html' => ...]` 才原样输出。 - 外部链接只放行 `http` / `https` / `mailto` 和站内相对地址； `javascript:`、`data:` 不会变成链接。 - 没登记的 `{...}` 和 HTML 标签都按文本处理；HTML 只从 `::html` 进来，并且过白名单。

## 缓存

- 指令解析和模板展开结果按正文哈希缓存，默认一小时；模板版本会进缓存键。 - 渲染结果和链接解析各自缓存，默认一小时；上下文会进缓存键。 - 如果你的标签按用户 / 请求返回不同内容，把 `nomencode.render.cache.ttl` 返回 `0`，或者在 `nomencode.render.cache.key` 里把自己的上下文加进去。
