<h1>NomenCode 3.7</h1>

The PHP implementation of NomenCode ships with the core and cannot be installed separately; the C parser is an optional daemon or executable. The core only understands the native `{}` / `::` forms; Markdown compatibility is handled by the Pages plugin, and HTML can be written directly after passing the whitelist filter. 2.0 added template expansion and native tables; 3.0 added safe HTML. Parsing is done by PHP by default, and site owners can also install the NomenCode daemon or executable to switch to the faster C parser. 3.7: unresolved links keep the target as the href with the `?nc-redlink=1` marker, `@redirect` defaults to 301, and unknown tags and functions emit a warning; the language layers are in <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a> and the full differences in <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>.

## Inline

| Syntax | Result |
| --- | --- |
| `{b}bold{/b}` | **bold** |
| `{i}italic{/i}` | *italic* |
| `{u}underline{/u}` | <u>underline</u> |
| `{s}strikethrough{/s}` | ~~strikethrough~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | subscript / superscript |
| `{mark}highlight{/mark}` | <mark>highlight</mark> |
| `{small}small text{/small}` | <small>small text</small> |
| `{link:/w/start\|Start}` | [Start](/w/start) |
| `{url:https://example.com\|Website}` | [Website](https://example.com) |
| `{img:https://example.com/a.png\|Illustration}` | ![Illustration](https://example.com/a.png) |
| `{br}` | Line break |

- Tags can be nested: `{b}bold with {i}italic{/i}{/b}`. - Unregistered `{...}` is displayed verbatim; it does not error and is not executed. - To show a literal `{b}`, put a backslash before the braces to escape them; content inside `::code` blocks is not parsed. - Link targets support `plugin:slug`, `/path`, `#anchor` and `?query`; other targets are resolved by the `nomencode.link` hook, and unresolved ones are shown as red links.

## Blocks

Native block-level constructs all start with `::`:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- The list nesting level follows the number of `*` / `#`. - A code block is written in three parts: `::code php`, the body, and `::end`; NomenCode tags inside the body are not parsed.

## Tables

A table is wrapped in `::table` and `::end`, with rows separated by `|`. The first row is the header; the second row may be an alignment row: `:---` left-aligns, `---:` right-aligns, and `:---:` centers. Alignment rows are not shown on the page.

| Key | Description |
| :--- | ---: |
| `engine` | Parser implementation |
| `html` | Whether HTML is allowed (`::html` and bare tags) |

- A `{link:...|...}` inside a cell, or a `|` inside a code tag, does not split the column. - For a literal pipe, escape it with a backslash in front; the table parser restores it as a pipe. - Table rows must be written inside a `::table` block; a line starting with `|` outside such a block is still an ordinary paragraph.

## Safe HTML

HTML can be written directly in the body; it passes through the whitelist before output. A block-level tag on its own line counts as an HTML block:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

Inline tags are embedded in text as usual; template bodies work the same way:

```text
温度 <b>26°C</b>，适合出门。
```

You can also wrap a structure explicitly with `::html` and `::end`, which suits cases where there are blank lines inside or you want to be explicit:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- Preserved tags include paragraphs, headings, lists, tables, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd` and `time`. - `script`, `style`, `iframe`, `object`, form controls, SVG and MathML are dropped; event attributes (such as `onclick`) and `javascript:` / `data:` URLs are not kept either. - Inline styles only allow properties like color, border, spacing, width/height and alignment; values carrying `url()` or `expression` are dropped. - A bare HTML block runs until a blank line; `pre` runs until `</pre>` and comments until `-->`. Their content is handed to the whitelist as-is and is no longer parsed as Markdown or NomenCode. - A site can turn HTML off by setting `html` to `false` in `config/nomencode.php`; when off, `::html` and bare tags are displayed as code. - The full list of tags, attributes, values and examples is in [the NomenCode HTML documentation](https://nomenid.org/w/nomencode/html). - The command-line C parser applies the same whitelist filter; add `--allow-html` when processing local files you wrote yourself to output `::html` content as-is. When Nomen uses the C engine, bodies with HTML are still filtered by PHP, keeping the output consistent with Pages pages.

## Directives

Control lines are still a native part of NomenCode:

```text
@redirect|target=/w/start
```

`@redirect` is a built-in directive of the core. Written on its own line, it decides how this address is served without leaving a trace in the body. The target can be written as `target=` or the first positional argument; the status code accepts these forms:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

When no status code is written, `redirect_status` from `config/nomencode.php` is used, which defaults to 301. Pages pages use `NomenCode::redirect()` to get the normalized target and status; an invalid target is treated as if it were absent, and `way=temporary` from earlier pages is still recognized.

Directives that could be confused with body text must carry `@`. Unambiguous directives can be registered with bare writing enabled:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

Bare writing only applies to explicitly registered names; directives like `redirect` keep the `@`.

## Templates

Templates are called with double braces; arguments are separated by `|` and can be written as `键=值` or positional arguments:

```text
{{Notice|type=warning|正文}}
```

In the template body, `{{{name}}}` reads the call argument, and `{{{name|默认值}}}` uses the default value when none is passed:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- The template body is provided by the `nomencode.template` hook; the core itself does not read files or execute anything. - The Pages plugin treats published pages under `templates/` as templates: `{{Notice}}` reads the `templates/notice` page. - Templates can call other templates; the depth is 1–32 (default 16), input and output are limited to 1 MiB, at most 512 expansions are allowed, and the total expansion budget is 4 MiB; beyond that, the original text is kept and a log entry is written. - Template arguments are evaluated during expansion; directives like `@redirect` written in a template are also generated first and parsed afterwards. - `{{{name}}}` only has meaning inside a template body; in ordinary body text it stays literal.

## Using a whole page in Pages

Pages can be written in Markdown or NomenCode, and Pages detects the format from the body. A `@nomencode` line on its own is a declaration and renders the whole page with NomenCode; headings automatically get anchors and the table of contents on the right follows along. Without a declaration, the first Markdown or NomenCode feature in the body decides. Templates are still taken from `templates/`.

## Parser

Parsing uses PHP by default and works right after installation. **Installing a C parser as well is recommended**: with the same syntax, parsing and rendering are much faster, most noticeably on documentation sites where whole pages are NomenCode; when C is unavailable or errors, the core falls back to PHP for that call without affecting page output.

The fastest way is to keep `nomencode daemon` resident: with the process alive and its configuration read in advance, one render is just a single local round trip. Hand it to a service manager like systemd, then have Nomen connect to a Unix socket:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Without a daemon, you can also spawn a `nomencode` subprocess each time:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

On Windows, or when the daemon runs on another machine, use `endpoint` with `host:port`; `socket` takes precedence. When `engine` is `auto`, having any of `socket` / `endpoint` / `binary` enables C.

- The version page shows the current implementation: the PHP edition reports the language version, e.g. `3.7 (PHP Edition)`; the C edition reads the version from the daemon or binary directly, e.g. `3.7 (C Edition)`, following changes, and the result is cached for a day. - If the daemon cannot be connected, or returns status 1 (a parse error in the body), that call switches to `binary`; if that fails too, it falls back to PHP. - On hosts like BaoTa panels that restrict `open_basedir` to the site directory, add the directory containing the socket or the binary directory to the allowed list; otherwise the core cannot see the files and handles everything as PHP. - The C process is only used for parsing and rendering; templates, link resolution and caching remain PHP's responsibility. - When a plugin registers tags or functions, Nomen automatically uses PHP, because the C process cannot run PHP callbacks. - Bare HTML and `::html` blocks are always handled by PHP, ensuring the whitelist filter applies. - Both the daemon and subprocesses run with `--safe`: no site configuration is read, no file templates are expanded, and no Modules are executed. - The core does not provide Modules. Sites that need Modules use the NomenCode command line themselves and write `"modules_enabled": true` in their configuration, or add `--allow-modules` at runtime; Modules do not start when neither is present.

## Plugin extensions

### Declaring in the manifest

A plugin can register directly in `plugin.json` without changing the core:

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

Once the plugin is enabled and its autoloader is attached, the core registers these. Tag callbacks are `($inner, $context)` and function callbacks are `($args, $context)`; a zero-argument function can be written as `{references}` or `{references:}`. Field descriptions are in [the manifest fields](/w/local-docs/plugin-dev/manifest#nomencode).

### A Cite example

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

Write `{ref}来源一{/ref}` in the body and `{references}` at the end. Stateful tags should return `0` from `nomencode.render.cache.ttl`, or put the page / request into `context` and the cache key; otherwise the second render simply hits the cache and the reference list never updates.

### Registering tags

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Usage: `{badge}新{/badge}`.

- Returning a string: output after escaping it as plain text. - Returning `['html' => '...']`: output as-is; the plugin is responsible for escaping. - Tag names may only contain lowercase letters, digits and hyphens.

### Registering functions

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Usage: `{upper:abc}`. Arguments are split by `|` and surrounding whitespace is trimmed.

### Hooks

| Hook | Purpose |
| --- | --- |
| `nomencode.link` | Resolves an internal link target into a URL; returning `null` means it was not resolved |
| `nomencode.template` | Provides the template body; arguments are the template name and context, returning `null` means the template does not exist |
| `nomencode.template.signature` | Template content version; when it changes, old parse / render caches are invalidated |
| `nomencode.tags` | Adds to the tag table, returning `name => callable` |
| `nomencode.functions` | Adds to the function table, returning `name => callable` |
| `nomencode.render` | Modifies the result before the whole HTML is output |
| `nomencode.render.cache.ttl` / `.key` | Render cache; returning `0` disables it, and the key must include context that affects output |
| `nomencode.link.cache.ttl` / `.key` | Link resolution cache, same rules as above |
| `nomencode.parse` | Rewrites the directive parse result after it is produced |
| `nomencode.directives` | Adds to the `@` directive table |

## Security

- Output from native tags, functions and links is escaped by default; only when a plugin explicitly returns `['html' => ...]` is it output as-is. - External links only allow `http` / `https` / `mailto` and site-relative addresses; `javascript:` and `data:` never become links. - Unregistered `{...}` and HTML tags are treated as text; HTML only enters through `::html` and passes the whitelist.

## Caching

- Directive parsing and template expansion results are cached by body hash, one hour by default; the template version goes into the cache key. - Render results and link resolution are cached separately, one hour by default; the context goes into the cache key. - If your tags return different content per user / request, return `0` from `nomencode.render.cache.ttl`, or add your own context to `nomencode.render.cache.key`.
