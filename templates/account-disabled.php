<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/** @var array $props */
$title = t('This account has been disabled');
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
require __DIR__ . '/_loading.php';
?>
<div id="account-disabled-app" class="auth-container">
    <noscript>
        <div class="auth-card">
            <p class="form-hint">The Nomen application area requires JavaScript to function properly.</p>
        </div>
    </noscript>
    <script type="application/json" id="account-disabled-props"><?= json_encode($props ?? [], $jsonFlags) ?></script>
</div>
<?= \Nomen\Src\ViteAssets::entry('src/entries/account-disabled.js') ?>
