<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/**
 * @var array $client
 * @var array $user
 * @var string $scope
 * @var string $state
 * @var array $scopeDescriptions
 * @var array $scopeRisks scope => low / medium / high，授权页按它排布
 * @var array $requestedScopeList
 * @var string $redirectUri
 * @var string $clientId
 * @var string $responseType
 * @var bool $isFirstParty 第一方应用（开发者 Id=1）
 * @var bool $quickLogin 快速登录但还没授权过：走中间页，打勾后自动提交
 * @var string $quickSettingsUrl 插件给的「关闭快速登录」页面地址，空串表示插件没提供
 */
$title = t('Authorized apps');

$props = [
    'csrf' => \Nomen\Src\Csrf::getToken(),
    'client' => [
        'name' => (string)$client['name'],
        'developer_name' => (string)($client['developer_name'] ?? ''),
        'icon' => (string)($client['icon'] ?? ''),
        'developer_icon' => (string)($client['developer_icon'] ?? ''),
        'icon_url' => \Nomen\Src\IconUpload::url((string)($client['icon'] ?? '')),
        'developer_icon_url' => \Nomen\Src\IconUpload::url((string)($client['developer_icon'] ?? '')),
        'homepage_url' => (string)($client['homepage_url'] ?? ''),
    ],
    'user' => [
        'display_name' => (string)($user['display_name'] ?? $user['username']),
        'username' => (string)$user['username'],
        'avatar_url' => (string)($user['avatar_url'] ?? ''),
    ],
    'scope' => $scope,
    'state' => $state,
    'scopeDescriptions' => $scopeDescriptions,
    'scopeRisks' => (array)$scopeRisks,
    'requestedScopeList' => array_values($requestedScopeList),
    'redirectUri' => $redirectUri,
    'clientId' => $clientId,
    'responseType' => $responseType,
    'isFirstParty' => (bool)$isFirstParty,
    'quickLogin' => (bool)$quickLogin,
    'quickSettingsUrl' => (string)$quickSettingsUrl,
    'urls' => [
        'authorize' => '/oauth/authorize',
        'deny' => '/oauth/deny',
    ],
];

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
require __DIR__ . '/_loading.php';
?>
<div id="authorize-app" class="auth-container">
    <noscript>
        <div class="auth-card auth-card--wide">
            <p class="form-hint">The Nomen application area requires JavaScript to function properly.</p>
        </div>
    </noscript>
    <script type="application/json" id="authorize-props"><?= json_encode($props, $jsonFlags) ?></script>
</div>
<?= \Nomen\Src\ViteAssets::entry('src/entries/authorize.js') ?>
