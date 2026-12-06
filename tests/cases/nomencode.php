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
            . '<span class="nc-redlink">没有</span> '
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
        '<h2>标题</h2>' . "\n"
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
    assertSame('<p><span class="nc-redlink">x</span></p>', NomenCode::render('{link://evil.example|x}'));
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
            '<h2>标题</h2>' . "\n" . '<p>正文</p>',
            NomenCode::render('{{Box|title=标题|body=正文}}')
        );
        assertSame(
            '<h2>只有标题</h2>' . "\n" . '<p>默认正文</p>',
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

test('NomenCode 版本', static function (): void {
    assertSame('2.0', NomenCode::LANGUAGE_VERSION);
    assertSame('2.0 (PHP Edition)', NomenCode::versionLabel());
});

