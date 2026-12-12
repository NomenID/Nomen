<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/** @var string|null $error */
/** @var string|null $success */
/** @var string $redirect_to */
/** @var bool $requireCaptcha 仅当该 IP 登录尝试过多时才要求图片验证码 */
/** @var array<string,array{at:int,reason:string}> $failedMethods 本次会话里试过且没成功的方式 */
/** @var array<string,bool> $methods 登录方式总开关（后台「登录方式」页） */
$title = t('Sign in');
$requireCaptcha = $requireCaptcha ?? false;
$failedMethods = $failedMethods ?? [];
$methods = array_merge([
    'password' => true, 'email_code' => true, 'biometric' => true, 'temp_key' => true, 'oauth' => true,
], (array)($methods ?? []));
$authNotice = (string)\Nomen\Src\Hooks::filter('auth.notice', '');

$props = [
    'csrf' => \Nomen\Src\Csrf::getToken(),
    'error' => $error ?: '',
    'success' => $success ?: '',
    'redirectTo' => $redirect_to,
    'requireCaptcha' => $requireCaptcha,
    'failedMethods' => array_keys($failedMethods),
    'triedLabels' => array_map('t', \Nomen\Controllers\AuthController::LOGIN_METHOD_LABELS),
    'initialUsername' => $_GET['username'] ?? '',
    'initialEmail' => $_GET['email'] ?? '',
    'legalLinks' => \Nomen\Src\Brand::legalLinks(),
    'additionalTerms' => \Nomen\Src\Brand::additionalTerms(),
    'supportEmail' => (string)\Nomen\Src\Brand::get('support_email'),
    'supportName' => (string)\Nomen\Src\Brand::get('support_name'),
    'mailEnabled' => \Nomen\Src\Email::isConfigured(),
    'brandLogo' => (string)\Nomen\Src\Brand::get('logo'),
    'authNotice' => $authNotice,
    'providers' => \Nomen\Src\IdentityProviders::publicList(),
    'methods' => $methods,
    'defaultMethod' => \Nomen\Src\LoginMethods::default(),
    'extraMethods' => \Nomen\Src\LoginMethods::extra(),
    'urls' => [
        'sendCode' => '/login/send-code',
        'biometricOptions' => '/biometric/auth/options',
        'biometricVerify' => '/biometric/auth/verify',
    ],
];

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
require __DIR__ . '/_loading.php';
?>
<div id="login-app" class="auth-container">
    <noscript>
        <div class="auth-card">
            <p class="form-hint">The Nomen application area requires JavaScript to function properly.</p>
        </div>
    </noscript>
    <script type="application/json" id="login-props"><?= json_encode($props, $jsonFlags) ?></script>
</div>
<?= \Nomen\Src\ViteAssets::entry('src/entries/login.js') ?>
