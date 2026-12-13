<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Html;

test('HTML 压缩只收拾标签之间的空白', static function (): void {
    $src = "<div>\n  <span>a</span>\n  <span>b</span>\n</div>\n";
    assertSame('<div><span>a</span> <span>b</span></div>', Html::minify($src));
});

test('HTML 压缩保护 pre / textarea / 脚本', static function (): void {
    $src = "<pre>\n  keep\n</pre>\n<textarea> a\n b </textarea>\n<script>if (a < b) { x(); }</script>";
    $out = Html::minify($src);

    assertSame("<pre>\n  keep\n</pre><textarea> a\n b </textarea><script>if (a < b) { x(); }</script>", $out);
});

test('HTML 压缩去掉注释', static function (): void {
    assertSame('<div>x</div>', Html::minify('<div><!-- internal -->x</div>'));
});

test('HTML 压缩折叠标签内部的属性缩进，引号里的值原样保留', static function (): void {
    $src = "<a class=\"lang-option\"\n                       data-lang=\"en\"\n                       data-search=\"english  english  en en\">English</a>";
    $out = Html::minify($src);

    assertSame('<a class="lang-option" data-lang="en" data-search="english  english  en en">English</a>', $out);
});

test('HTML 压缩折叠闭合标签里的换行', static function (): void {
    assertSame('<div>x</div>', Html::minify("<div\n>x</div\n>"));
});
