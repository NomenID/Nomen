<?php /*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */
$script = dirname(__DIR__) . '/public/js/site-sky.js';
$sky = dirname(__DIR__) . '/public/assets/site-sky.html';
$version = is_file($script) ? substr((string)md5_file($script), 0, 8) : '0';
$skyVersion = is_file($sky) ? substr((string)md5_file($sky), 0, 8) : '0';
?>
<script src="/js/site-sky.js?v=<?= $version ?>" data-src="/assets/site-sky.html?v=<?= $skyVersion ?>" defer></script>
