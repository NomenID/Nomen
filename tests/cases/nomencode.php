<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Hooks;
use Nomen\Src\NomenCode;

Hooks::add('nomencode.cache.ttl', static fn(): int => 0);
Hooks::add('nomencode.render.cache.ttl', static fn(): int => 0);
Hooks::add('nomencode.link.cache.ttl', static fn(): int => 0);
NomenCode::register('redirect');

test('NomenCode 解析 @ 指令和参数', static function (): void {
    $parsed = NomenCode::parse("@redirect|way=temporary|target=/w/start\n\nbody");
    $directive = NomenCode::first($parsed, 'redirect');

    assertSame('redirect', $directive['name']);
    assertSame('temporary', $directive['args']['way']);
    assertSame('/w/start', $directive['args']['target']);
    assertSame("\nbody", $parsed['text']);
});

test('NomenCode 的 redirect 状态码按 C 版的写法归一', static function (): void {
    $plain = NomenCode::redirect(NomenCode::parse("@redirect|target=/w/start"));
    assertSame('/w/start', $plain['target']);
    assertSame(301, $plain['status']);

    $positional = NomenCode::redirect(NomenCode::parse("@redirect|/w/old|302"));
    assertSame('/w/old', $positional['target']);
    assertSame(302, $positional['status']);

    assertSame(301, NomenCode::redirect(NomenCode::parse("@redirect|target=/a|code=301"))['status']);
    assertSame(302, NomenCode::redirect(NomenCode::parse("@redirect|target=/a|status=302"))['status']);
    assertSame(301, NomenCode::redirect(NomenCode::parse("@redirect|target=/a|permanent"))['status']);
    assertSame(302, NomenCode::redirect(NomenCode::parse("@redirect|target=/a|temporary"))['status']);
    assertSame(302, NomenCode::redirect(NomenCode::parse("@redirect|way=temporary|target=/a"))['status']);
    assertSame(302, NomenCode::redirect(NomenCode::parse("@redirect|target=/a"), 302)['status']);

    // 认不出的取值不改变结果，空目标当没写
    assertSame(301, NomenCode::redirect(NomenCode::parse("@redirect|target=/a|code=307"))['status']);
    assertSame(null, NomenCode::redirect(NomenCode::parse("@redirect|code=302")));
    assertSame(null, NomenCode::redirect(NomenCode::parse("plain body")));
});

test('NomenCode 的 offnomen 和代码块不解析', static function (): void {
    $off = NomenCode::parse("<offnomen>@redirect|target=/x</offnomen>\n\nbody");
    assertSame([], $off['directives']);
    assertSame("@redirect|target=/x\n\nbody", $off['text']);

    $fence = NomenCode::parse("```\n@redirect|target=/x\n```\n\nbody");
    assertSame([], $fence['directives']);
    assertSame("```\n@redirect|target=/x\n```\n\nbody", $fence['text']);

    $native = NomenCode::parse("::code\n@redirect|target=/x\n::end\n\nbody");
    assertSame([], $native['directives']);
    assertSame("::code\n@redirect|target=/x\n::end\n\nbody", $native['text']);
});

test('NomenCode 只认已登记的指令', static function (): void {
    $parsed = NomenCode::parse("@hello|there\n\nbody");

    assertSame([], $parsed['directives']);
    assertSame("@hello|there\n\nbody", $parsed['text']);
});

test('NomenCode 支持不带 @ 的裸指令', static function (): void {
    NomenCode::register('baretest', ['bare' => true]);
    $parsed = NomenCode::parse("baretest|target=/x\n\nbody");
    $directive = NomenCode::first($parsed, 'baretest');

    assertSame('/x', $directive['args']['target']);
    assertSame("\nbody", $parsed['text']);
});

test('容易歧义的指令仍然必须带 @', static function (): void {
    $parsed = NomenCode::parse("redirect|target=/x\n\nbody");

    assertSame([], $parsed['directives']);
    assertSame("redirect|target=/x\n\nbody", $parsed['text']);
});

test('NomenCode 1.0 原生行内格式', static function (): void {
    assertSame(
        '<p><strong>粗体</strong> <em>斜体</em> <code>x&lt;y</code></p>',
        NomenCode::render('{b}粗体{/b} {i}斜体{/i} {code}x<y{/code}')
    );

    assertSame(
        '<p><strong>粗 <em>斜</em></strong></p>',
        NomenCode::render('{b}粗 {i}斜{/i}{/b}')
    );
});

test('renderText 去掉标签保留文字', static function (): void {
    assertSame("标题\n\n粗体", NomenCode::renderText(":: 标题\n\n{b}粗体{/b}"));
});

test('NomenCode 1.0 原生链接和红链', static function (): void {
    Hooks::add('nomencode.link', static function ($url, string $target): ?string {
        return $target === 'start' ? '/w/start' : null;
    });

    try {
        $html = NomenCode::render('{link:start|开始} {link:missing|没有} {url:https://example.com|官网}');
        assertSame(
            '<p><a href="/w/start" class="nc-internal">开始</a> '
            . '<a href="missing?nc-redlink=1" class="nc-redlink">没有</a> '
            . '<a href="https://example.com" rel="noopener">官网</a></p>',
            $html
        );
    } finally {
        Hooks::removeAll('nomencode.link');
    }
});

test('NomenCode 1.0 原生块级', static function (): void {
    $html = NomenCode::render(":: 标题\n\n::* one\n::* two\n::# first\n::# second\n\n::> quote\n\n::---");

    assertSame(
        '<h2 id="标题">标题</h2>' . "\n"
        . '<ul><li>one</li><li>two</li></ul><ol><li>first</li><li>second</li></ol>' . "\n"
        . '<blockquote><p>quote</p></blockquote>' . "\n"
        . '<hr>',
        $html
    );
});

test('NomenCode 1.0 嵌套列表', static function (): void {
    $html = NomenCode::render("::* a\n::** b\n::* c");

    assertSame('<ul><li>a<ul><li>b</li></ul></li><li>c</li></ul>', $html);
});

test('核心不认 Markdown / wikitext 兼容写法', static function (): void {
    $html = NomenCode::render("'''wiki''' **md** [[start]] [官网](https://example.com)");

    assertSame(
        '<p>&#039;&#039;&#039;wiki&#039;&#039;&#039; **md** [[start]] [官网](https://example.com)</p>',
        $html
    );
});

test('核心不认围栏代码、表格和定义列表', static function (): void {
    assertSame('<p>```</p>', NomenCode::render("```"));
    assertSame('<p>; term : definition</p>', NomenCode::render('; term : definition'));
    assertSame('<p>{| A |}</p>', NomenCode::render('{| A |}'));
});

test('原生 {br} 换行', static function (): void {
    assertSame('<p>a<br>b</p>', NomenCode::render('a{br}b'));
});

test('原生代码块里的指令不执行', static function (): void {
    assertSame(
        '<pre><code>@redirect|target=/x</code></pre>',
        NomenCode::render("::code\n@redirect|target=/x\n::end")
    );
});

test('未登记的 {} 原样保留，HTML 被转义', static function (): void {
    $html = NomenCode::render('{unknown} x {b}ok{/b} <script>alert(1)</script>');

    assertSame('<p>{unknown} x <strong>ok</strong> &lt;script&gt;alert(1)&lt;/script&gt;</p>', $html);
});

test('危险 URL 不会变成链接', static function (): void {
    assertSame('<p>{url:javascript:alert(1)|x}</p>', NomenCode::render('{url:javascript:alert(1)|x}'));
    assertSame('<p><a href="?nc-redlink=1" class="nc-redlink">x</a></p>', NomenCode::render('{link://evil.example|x}'));
});

test('插件能注册原生标签和函数', static function (): void {
    NomenCode::registerTag('badge', static fn(string $inner): array => [
        'html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>',
    ]);
    NomenCode::registerFunction('upper', static fn(array $args): string => strtoupper($args[0] ?? ''));

    assertSame('<p><span class="badge">New</span></p>', NomenCode::render('{badge}New{/badge}'));
    assertSame('<p>ABC</p>', NomenCode::render('{upper:abc}'));
});

test('NomenCode 2.0 模板展开', static function (): void {
    Hooks::add('nomencode.template', static function ($value, string $name): ?string {
        return match ($name) {
            'Box' => ":: {{{title}}}\n\n{{{body|默认正文}}}",
            'Redirect' => '@redirect|target=/start',
            'Loop' => '{{Loop}}',
            default => null,
        };
    });

    try {
        assertSame(
            '<h2 id="标题">标题</h2>' . "\n" . '<p>正文</p>',
            NomenCode::render('{{Box|title=标题|body=正文}}')
        );
        assertSame(
            '<h2 id="只有标题">只有标题</h2>' . "\n" . '<p>默认正文</p>',
            NomenCode::render('{{Box|title=只有标题}}')
        );
        assertSame('<p>{{Missing}}</p>', NomenCode::render('{{Missing}}'));
        assertSame('<p>{{Loop}}</p>', NomenCode::render('{{Loop}}'));

        $parsed = NomenCode::parse('{{Redirect}}');
        assertSame('/start', NomenCode::first($parsed, 'redirect')['args']['target']);
    } finally {
        Hooks::removeAll('nomencode.template');
    }
});

test('原生表格、对齐与单元格里的竖线', static function (): void {
    $html = NomenCode::render(
        "::table\n"
        . "| 键 | 说明 |\n"
        . "| :--- | ---: |\n"
        . "| {code}{link:/w/start|开始}{/code} | {b}通过{/b} |\n"
        . "::end"
    );

    assertSame(
        '<div class="nc-table"><table><thead><tr>'
        . '<th style="text-align:left">键</th><th style="text-align:right">说明</th>'
        . '</tr></thead><tbody><tr>'
        . '<td style="text-align:left"><code>{link:/w/start|开始}</code></td>'
        . '<td style="text-align:right"><strong>通过</strong></td>'
        . '</tr></tbody></table></div>',
        $html
    );
});

test('::html 过滤脚本、事件和危险地址', static function (): void {
    $html = NomenCode::render(
        "::html\n"
        . '<div class="infobox" style="border:1px solid #ccc;background:url(x)" onclick="alert(1)">'
        . '<a href="javascript:alert(1)">坏</a>'
        . '<a href="https://example.com">好</a>'
        . '<script>alert(1)</script>'
        . '</div>'
        . "\n::end"
    );

    assertSame(
        '<div class="nc-html"><div class="infobox" style="border:1px solid #ccc">'
        . '<a>坏</a><a href="https://example.com" rel="noopener nofollow">好</a></div></div>',
        $html
    );
});

test('行内 HTML 走白名单，脚本和事件属性丢掉', static function (): void {
    $html = NomenCode::render(
        '前 <b>粗</b> <a href="javascript:alert(1)" onclick="alert(1)">链</a>'
        . ' <img src="/x.png" onerror="alert(1)"> 后 <svg onload="alert(1)"></svg>'
    );

    assertSame(
        '<p>前 <b>粗</b> <a>链</a> <img src="/x.png" loading="lazy"> 后'
        . ' &lt;svg onload=&quot;alert(1)&quot;&gt;&lt;/svg&gt;</p>',
        $html
    );
});

test('裸块级 HTML 与 details / summary', static function (): void {
    $html = NomenCode::render(
        '<details open ontoggle="alert(1)">' . "\n"
        . '<summary>更多</summary>' . "\n"
        . '<b>正文</b><script>alert(1)</script>' . "\n"
        . '</details>'
    );

    assertSame(
        "<div class=\"nc-html\"><details open>\n<summary>更多</summary>\n<b>正文</b>\n</details></div>",
        $html
    );
});

test('模板正文里的 HTML 也过滤，参数注入不会留下事件属性', static function (): void {
    Hooks::add('nomencode.template', static function ($value, string $name): ?string {
        return match ($name) {
            'Panel' => '<div class="panel {{{class}}}">{{{body}}}</div>',
            default => null,
        };
    });

    try {
        assertSame(
            '<div class="nc-html"><div class="panel wide">正文</div></div>',
            NomenCode::render('{{Panel|class=wide|body=正文}}')
        );
        assertSame(
            '<div class="nc-html"><div class="panel wide">正文</div></div>',
            NomenCode::render('{{Panel|class=wide" onclick="alert(1)|body=正文}}')
        );
    } finally {
        Hooks::removeAll('nomencode.template');
    }
});

test('HTML 块里的指令和 :: 标题不当成语法', static function (): void {
    $parsed = NomenCode::parse("<div>\n@redirect|target=/x\n:: 不是标题\n</div>\n\n正文");
    assertSame([], $parsed['directives']);
    assertSame("<div>\n@redirect|target=/x\n:: 不是标题\n</div>\n\n正文", $parsed['text']);
    assertSame([['level' => 2, 'id' => '真标题', 'text' => '真标题']], NomenCode::outline(
        "<div>\n:: 不是标题\n</div>\n\n:: 真标题"
    ));
});

test('Html 标签级过滤与块识别', static function (): void {
    assertSame(
        ['name' => 'span', 'kind' => 'open', 'html' => '<span class="x">'],
        \Nomen\Src\NomenCode\Html::tag('<span class="x">')
    );
    assertSame(
        ['name' => 'img', 'kind' => 'void', 'html' => '<img src="/x.png" loading="lazy">'],
        \Nomen\Src\NomenCode\Html::tag('<img src="/x.png" onerror="alert(1)">')
    );
    assertSame(
        ['name' => 'details', 'kind' => 'open', 'html' => '<details open>'],
        \Nomen\Src\NomenCode\Html::tag('<details open ontoggle="alert(1)">')
    );
    assertSame(null, \Nomen\Src\NomenCode\Html::tag('<script>alert(1)</script>'));
    assertSame(
        ['name' => 'a', 'kind' => 'open', 'html' => '<a>'],
        \Nomen\Src\NomenCode\Html::tag('<a href="&#12;javascript:alert(1)">')
    );
    assertSame(
        ['name' => 'a', 'kind' => 'open', 'html' => '<a>'],
        \Nomen\Src\NomenCode\Html::tag('<a href="\\\\evil.example">')
    );
    assertSame(
        ['name' => 'a', 'kind' => 'open', 'html' => '<a href="/ok" rel="noopener nofollow">'],
        \Nomen\Src\NomenCode\Html::tag('<a href="/ok">')
    );
    assertSame(['tag' => 'div', 'end' => 'blank'], \Nomen\Src\NomenCode\Html::block('<div class="x">'));
    assertSame(['tag' => 'pre', 'end' => 'pre'], \Nomen\Src\NomenCode\Html::block('<pre>'));
    assertSame(['tag' => 'hr', 'end' => 'line'], \Nomen\Src\NomenCode\Html::block('<hr>'));
    assertSame(null, \Nomen\Src\NomenCode\Html::block('<span>'));
});

test('反斜杠可以转义行内 HTML', static function (): void {
    assertSame('<p>&lt;b&gt;粗&lt;/b&gt;</p>', NomenCode::render('\<b>粗\</b>'));
});

test('outline 和标题锚点保持一致', static function (): void {
    $text = ":: 一\n\n::: 二\n\n::code\n:: 不算\n::end\n\n:: 一";

    assertSame([
        ['level' => 2, 'id' => '一', 'text' => '一'],
        ['level' => 3, 'id' => '二', 'text' => '二'],
        ['level' => 2, 'id' => '一-1', 'text' => '一'],
    ], NomenCode::outline($text));

    $html = NomenCode::render($text);
    assertTrue(str_contains($html, '<h2 id="一">'));
    assertTrue(str_contains($html, '<h3 id="二">'));
    assertTrue(str_contains($html, '<h2 id="一-1">'));
});

test('NomenCode 版本', static function (): void {
    assertSame('3.7', NomenCode::LANGUAGE_VERSION);
    assertSame('3.7 (PHP Edition)', NomenCode::versionLabel());
    // 没有配 binary 时不该去问 C 版要版本号
    assertSame(null, \Nomen\Src\NomenCode\Engine::version());
});

test('NomenCode 未知标签和函数发出警告', static function (): void {
    $log = tempnam(sys_get_temp_dir(), 'nomencode-warning-');
    assertTrue($log !== false);
    $previous = ini_get('error_log');
    ini_set('error_log', $log);
    try {
        $html = NomenCode::render('{unknown} {foo:bar} {b}未闭合');
        $text = (string)file_get_contents($log);
    } finally {
        ini_set('error_log', $previous === false ? '' : $previous);
        @unlink($log);
    }

    assertTrue(str_contains($html, '{unknown}'));
    assertTrue(str_contains($html, '{foo:bar}'));
    assertTrue(str_contains($text, '未知标签'));
    assertTrue(str_contains($text, '未知函数'));
    assertTrue(str_contains($text, '未闭合标签'));
});

