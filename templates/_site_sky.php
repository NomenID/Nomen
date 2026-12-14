<?php /*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */
$sky = dirname(__DIR__) . '/public/assets/site-sky.html';
$skyVersion = is_file($sky) ? substr((string)md5_file($sky), 0, 8) : '0';
$scriptUrl = \Nomen\Src\StaticAssets::url('/js/site-sky.js');
?>
<script src="<?= htmlspecialchars($scriptUrl) ?>" data-src="/assets/site-sky.html?v=<?= $skyVersion ?>" defer></script>
