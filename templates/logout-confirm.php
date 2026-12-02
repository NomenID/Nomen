<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/**
 * 登出确认页。GET /logout 只到这里，真正退出是下面那个表单发起的 POST。
 *
 * @var string $redirectTo 退出后去哪
 * @var string $backTo     取消时回哪
 */
$title = t('Sign out');
?>

<div class="auth-container">
    <div class="auth-card" style="max-width:460px;">
        <div class="auth-header">
            <div class="auth-logo">
                <img src="<?= htmlspecialchars((string)\Nomen\Src\Brand::get('logo')) ?>" alt="" width="48" height="48">
            </div>
            <h1><?= t('Sign out') ?></h1>
            <p><?= t('Sign out of this account?') ?></p>
        </div>

        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:24px;">
            <a class="btn btn-secondary" href="<?= htmlspecialchars($backTo) ?>"><?= t('Cancel') ?></a>
            <form method="post" action="/logout" style="display:inline;">
                <?= \Nomen\Src\Csrf::field() ?>
                <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($redirectTo) ?>">
                <button type="submit" class="btn btn-primary"><?= t('Sign out') ?></button>
            </form>
        </div>
    </div>
</div>
