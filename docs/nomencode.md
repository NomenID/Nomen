@nomencode
:: NomenCode 3.0

NomenCode 的 PHP 实现随核心发布，不能单独安装；C 解析器是可选的守护进程或可执行文件。
核心只认下面的原生 `{}` / `::` 写法；Markdown 兼容由 Pages 插件处理，HTML 按白名单过滤后可以直接写。
2.0 加了模板展开和原生表格，3.0 加了安全 HTML；默认由 PHP 解析，站长也可以安装 NomenCode 守护进程或可执行文件切到更快的 C 解析。

:: 行内

::table
| 写法 | 结果 |
| --- | --- |
| {code}{b}粗体{/b}{/code} | {b}粗体{/b} |
| {code}{i}斜体{/i}{/code} | {i}斜体{/i} |
| {code}{u}下划线{/u}{/code} | {u}下划线{/u} |
| {code}{s}删除线{/s}{/code} | {s}删除线{/s} |
| {code}{code}echo 1;{/code}{/code} | {code}echo 1;{/code}，内容不解析 |
| {code}{sub}2{/sub}{/code} / {code}{sup}2{/sup}{/code} | 下标 / 上标 |
| {code}{mark}标出来{/mark}{/code} | {mark}标出来{/mark} |
| {code}{small}小字{/small}{/code} | {small}小字{/small} |
| {code}{link:/w/start|开始}{/code} | {link:/w/start|开始} |
| {code}{url:https://example.com|官网}{/code} | {url:https://example.com|官网} |
| {code}{img:https://example.com/a.png|示意图}{/code} | {img:https://example.com/a.png|示意图} |
| {code}{br}{/code} | 换行 |
::end

- 标签可以嵌套：{code}{b}粗体里有 {i}斜体{/i}{/b}{/code}。
- 没登记过的 {code}{...}{/code} 原样显示，不会报错，也不会执行。
- 想显示字面量 {code}{b}{/code}，在花括号前加反斜杠转义；{code}::code{/code} 代码块里的内容不解析。
- 链接目标支持 {code}plugin:slug{/code}、{code}/路径{/code}、{code}#锚点{/code}、{code}?查询{/code}；其他目标交给
  {code}nomencode.link{/code} 钩子解析，解析不到显示红链。

:: 块级

原生块级都以 {code}::{/code} 开头：

::code text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
::end

- 列表层级看 {code}*{/code} / {code}#{/code} 的个数。
- 代码块写成 {code}::code php{/code}、正文、{code}::end{/code} 三部分；正文里的 NomenCode 标签不解析。

:: 表格

表格用 {code}::table{/code} 和 {code}::end{/code} 包住，行用 {code}|{/code} 分隔。
第一行是表头；第二行可以写对齐行，{code}:---{/code} 左对齐、{code}---:{/code} 右对齐、
{code}:---:{/code} 居中。对齐行不显示在页面上。

::table
| 键 | 说明 |
| :--- | ---: |
| {code}engine{/code} | 解析器实现 |
| {code}html{/code} | 是否允许 HTML（{code}::html{/code} 与裸标签） |
::end

- 单元格里的 {code}{link:...|...}{/code}、{code}{code}...{/code}{/code} 里的 {code}|{/code} 不会拆列。
- 需要字面量竖线时，在它前面加反斜杠转义，表格解析会还原成竖线。
- 表格行必须写在 {code}::table{/code} 块里；块外一行以 {code}|{/code} 开头的文本仍然是普通段落。

:: 安全 HTML

HTML 可以直接写在正文里，输出前会过一遍白名单。块级标签单独占一行就算一个 HTML 块：

::code text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
::end

行内标签照常夹在文字里，模板正文也一样：

::code text
温度 <b>26°C</b>，适合出门。
::end

也可以用 {code}::html{/code} 和 {code}::end{/code} 明确包住一段结构，适合里面有空行或想写清楚的场合：

::html
<pre><code>&lt;div class="infobox" style="border:1px solid #ccc;padding:8px"&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>
::end

- 保留的标签包括段落、标题、列表、表格、{code}div{/code}、{code}span{/code}、{code}a{/code}、{code}img{/code}、
  {code}figure{/code}、{code}details{/code}、{code}summary{/code}、{code}blockquote{/code}、{code}code{/code}、
  {code}pre{/code}、{code}kbd{/code}、{code}time{/code} 这些。
- {code}script{/code}、{code}style{/code}、{code}iframe{/code}、{code}object{/code}、表单控件、SVG、MathML 会被丢掉；
  事件属性（{code}onclick{/code} 这类）和 {code}javascript:{/code}、{code}data:{/code} 地址也不会保留。
- 内联样式只放行颜色、边框、留白、宽高、对齐这些属性；带 {code}url(){/code}、{code}expression{/code} 的值会被丢掉。
- 裸 HTML 块读到空行结束；{code}pre{/code} 读到 {code}</pre>{/code}，注释读到 {code}-->{/code}。
  里面的内容原样交给白名单，不再按 Markdown 或 NomenCode 解析。
- 站点在 {code}config/nomencode.php{/code} 里把 {code}html{/code} 设为 {code}false{/code} 可以关掉 HTML，
  关掉后 {code}::html{/code} 和裸标签都按代码显示。
- 完整的标签、属性、取值和示例见 {url:https://nomenid.org/w/nomencode/html|NomenCode 的 HTML 文档}。
- 命令行 C 解析器同样走白名单过滤；处理自己写的本地文件时加 {code}--allow-html{/code} 才会把 {code}::html{/code}
  内容原样输出。Nomen 里走 C 引擎时，带 HTML 的正文仍交给 PHP 过滤，保证和 Pages 页面的输出一致。

:: 指令

控制行仍然是 NomenCode 的原生部分：

::code text
@redirect|target=/w/start
::end

{code}@redirect{/code} 是核心自带的指令，写在单独一行，决定这个地址怎么交付，正文里不留痕迹。
目标可以写成 {code}target={/code} 或第一个位置参数；状态码认这几种写法：

::code text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
::end

都没写状态码时用 {code}config/nomencode.php{/code} 里的 {code}redirect_status{/code}，默认 301。
Pages 页面用 {code}NomenCode::redirect(){/code} 拿归一后的目标与状态，目标不合法就当没写；
早期页面里的 {code}way=temporary{/code} 仍然认。

容易和正文混淆的指令必须带 {code}@{/code}。没有歧义的指令可以在注册时打开裸写：

::code php
NomenCode::registerDirective('notice', ['bare' => true]);
::end

裸写只对明确登记过的名字生效；{code}redirect{/code} 这类保持 {code}@{/code}。

:: 模板

模板用双花括号调用，参数按 {code}|{/code} 分隔，可以写成 {code}键=值{/code} 或位置参数：

::code text
{{Notice|type=warning|正文}}
::end

模板正文里的 {code}{{{name}}}{/code} 取调用参数，{code}{{{name|默认值}}}{/code} 在没传时用默认值：

::code text
:: {{{title}}}

{{{body|还没有正文。}}}
::end

- 模板正文由 {code}nomencode.template{/code} 钩子提供；核心本身不读文件、不执行任何东西。
- Pages 插件把 {code}templates/{/code} 下的已发布页面当模板：{code}{{Notice}}{/code} 取 {code}templates/notice{/code} 页面。
- 模板可以再调用模板，但最多 16 层、单次展开 512 次；超了保留原文并写日志。
- 模板参数在展开时求值，模板里写 {code}@redirect{/code} 这类指令也会先生成再解析。
- {code}{{{name}}}{/code} 只在模板正文里有意义；正常正文里保持字面量。

:: 在 Pages 里整页使用

页面默认按 Markdown 渲染。在第一行单独写 {code}@nomencode{/code}，Pages 会改用 NomenCode 渲染整页，
标题会自动生成锚点，右侧目录也跟着走。模板仍然从 {code}templates/{/code} 取。

:: 解析器

默认用 PHP 解析，装好就能用。**建议再装一份 C 解析器**：同一套语法，解析和渲染快得多，
文档站这种整页都是 NomenCode 的站点最明显；核心在 C 不可用或报错时当次回退 PHP，不影响出页面。

最快的方式是让 {code}nomencode daemon{/code} 常驻：进程活着、配置早就读好了，一次渲染只剩一次本地往返。
把它交给 systemd 之类的服务管理器，然后让 Nomen 连 Unix socket：

::code php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
::end

没有守护进程时，也可以每次起一个 {code}nomencode{/code} 子进程：

::code php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
::end

Windows 或守护进程在另一台机器上时，用 {code}endpoint{/code} 写 {code}host:port{/code}；{code}socket{/code} 优先。
{code}engine{/code} 是 {code}auto{/code} 时，有 {code}socket{/code} / {code}endpoint{/code} / {code}binary{/code} 任意一种就走 C。

- 版本页显示当前实现：PHP 版写语言版本，如 {code}3.0 (PHP Edition){/code}；C 版直接读守护进程或二进制的版本，
  如 {code}3.4 (C Edition){/code}，换了就跟着变，结果缓存一天。
- 守护进程连不上，或返回 status 1（正文有解析错误），当次改用 {code}binary{/code}；再不行回退 PHP。
- 宝塔这类把 {code}open_basedir{/code} 限制在站点目录的主机，要把 socket 所在目录或二进制目录加进允许列表，
  否则核心看不到文件、直接按 PHP 处理。
- C 进程只用于解析和渲染；模板、链接解析、缓存仍由 PHP 负责。
- 有插件注册了标签或函数时自动走 PHP，因为 C 进程执行不了 PHP 回调。
- 裸 HTML 和 `::html` 块始终由 PHP 处理，保证白名单过滤生效。
- 守护进程和子进程都带 `--safe`：不读站点配置、不展开文件模板、不执行 Module。
- 核心不提供 Module。需要 Module 的站点自己用 NomenCode 命令行，并在配置里写
  `"modules_enabled": true`，或者运行时加 `--allow-modules`；两者都没有时 Module 不启动。

:: 插件扩展

::: 在清单里声明

插件可以在 {code}plugin.json{/code} 里直接注册，不用改核心：

::code json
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
::end

插件启用、自动加载挂上之后，核心会把这些注册进去。标签回调是 {code}($inner, $context){/code}，函数回调是
{code}($args, $context){/code}；零参数函数可以写 {code}{references}{/code}，也可以写 {code}{references:}{/code}。
字段说明见 {link:/w/local-docs/plugin-dev/manifest#nomencode|清单字段}。

::: 一个 Cite 例子

::code php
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
::end

正文写 {code}{ref}来源一{/ref}{/code}，文末写 {code}{references}{/code}。有状态的标签记得把
{code}nomencode.render.cache.ttl{/code} 返回 {code}0{/code}，或者把页面 / 请求放进 {code}context{/code} 和缓存键里；
否则第二次渲染会直接拿缓存，引用列表不会更新。

::: 注册标签

::code php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
::end

用法：{code}{badge}新{/badge}{/code}。

- 返回字符串：按纯文本转义后输出。
- 返回 {code}['html' => '...']{/code}：原样输出，插件自己负责转义。
- 标签名只能用小写字母、数字和连字符。

::: 注册函数

::code php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
::end

用法：{code}{upper:abc}{/code}。参数按 {code}|{/code} 切开，首尾空白会去掉。

::: 钩子

::table
| 钩子 | 用途 |
| --- | --- |
| {code}nomencode.link{/code} | 把内部链接目标解析成 URL；返回 {code}null{/code} 表示没解析到 |
| {code}nomencode.template{/code} | 提供模板正文；参数是模板名和上下文，返回 {code}null{/code} 表示没有这个模板 |
| {code}nomencode.template.signature{/code} | 模板内容版本；变了之后旧解析 / 渲染缓存失效 |
| {code}nomencode.tags{/code} | 补标签表，返回 {code}name => callable{/code} |
| {code}nomencode.functions{/code} | 补函数表，返回 {code}name => callable{/code} |
| {code}nomencode.render{/code} | 整段 HTML 输出前改结果 |
| {code}nomencode.render.cache.ttl{/code} / {code}.key{/code} | 渲染缓存；返回 {code}0{/code} 关闭，键里要带上会影响输出的上下文 |
| {code}nomencode.link.cache.ttl{/code} / {code}.key{/code} | 链接解析缓存，规则同上 |
| {code}nomencode.parse{/code} | 指令解析结果出来之后改写 |
| {code}nomencode.directives{/code} | 补 {code}@{/code} 指令表 |
::end

:: 安全

- 原生标签、函数、链接的输出默认都会转义；只有插件明确返回 {code}['html' => ...]{/code} 才原样输出。
- 外部链接只放行 {code}http{/code} / {code}https{/code} / {code}mailto{/code} 和站内相对地址；
  {code}javascript:{/code}、{code}data:{/code} 不会变成链接。
- 没登记的 {code}{...}{/code} 和 HTML 标签都按文本处理；HTML 只从 {code}::html{/code} 进来，并且过白名单。

:: 缓存

- 指令解析和模板展开结果按正文哈希缓存，默认一小时；模板版本会进缓存键。
- 渲染结果和链接解析各自缓存，默认一小时；上下文会进缓存键。
- 如果你的标签按用户 / 请求返回不同内容，把 {code}nomencode.render.cache.ttl{/code} 返回 {code}0{/code}，或者在
  {code}nomencode.render.cache.key{/code} 里把自己的上下文加进去。
