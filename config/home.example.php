<?php
/**
 * Custom homepage example.
 *
 * Usage: copy this file to config/home-<name>.php, then select it under Admin -> Homepage.
 * This file renders the page body only; the header, footer, and styles come from the active skin.
 * Available variables: $home (homepage settings), $brand (site info).
 */
?>
<section style="max-width: 820px; margin: 0 auto; padding: 64px 24px;">
    <h1 style="margin: 0 0 12px; font-size: 2.2rem; line-height: 1.2;"><?= htmlspecialchars((string)$brand['name']) ?></h1>
    <p style="margin: 0 0 28px; color: var(--color-text-muted); line-height: 1.7;">
        这是 config 下的自定义首页。改这个文件就能换版式，不用动皮肤。
    </p>
    <p>
        <a class="btn btn-primary" href="/login">登录</a>
        <a class="btn btn-ghost" href="<?= htmlspecialchars((string)$brand['base_url']) ?>/special/version">版本信息</a>
    </p>
</section>
