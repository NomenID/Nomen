<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/** @var string|null $error */
/** @var array $old */
/** @var string $detectedCountry */
/** @var string $redirect_to 注册完成后要回去的站内地址（应用发起登录时带过来） */
/** @var array $registration 注册策略（邮箱是否必填 / 方式 / 至少几种主登录方式） */
$title = t('Sign up');
$extraCss = '/css/register.css';

$featureCountry = \Nomen\Src\Features::country();
$featureGuardians = \Nomen\Src\Features::guardians();

$registration = $registration ?? [
    'emailRequired'    => true,
    'emailSkipConfirm' => true,
    'minMethods'       => 1,
    'methods'          => ['password' => true, 'email' => true, 'oauth' => false],
];
$providers = !empty($registration['methods']['oauth']) ? \Nomen\Src\IdentityProviders::publicList() : [];

$old = $old ?? [];
$registrationCountries = $featureCountry ? \Nomen\Src\FamilyHelper::registrationCountries() : [];
$countryValue = $featureCountry ? ($old['country'] ?? '') : '';
if ($countryValue !== '' && !isset($registrationCountries[$countryValue])) {
    $countryValue = '';
}
$autoCountry = false;
if ($featureCountry && $countryValue === '' && ($detectedCountry ?? '') !== '') {
    $countryValue = $detectedCountry;
    $autoCountry = true;
}

$countries = [];
if ($featureCountry) {
    foreach ($registrationCountries as $code => $country) {
        $countries[] = [
            'code' => $code,
            'zh' => $country['zh'] ?? $code,
            'en' => $country['en'] ?? '',
            'local' => $country['local'] ?? '',
            'available' => (bool)($country['available'] ?? true),
        ];
    }
}

// 儿童同意年龄不预存进页面：选完国家由 /api/consent-age 现查（带来源），
// 真正的判定在服务端
$props = [
    'csrf' => \Nomen\Src\Csrf::getToken(),
    'error' => $error ?: '',
    'old' => $old ?: new \stdClass(),
    'redirectTo' => (string)($redirect_to ?? ''),
    'country' => $countryValue,
    'autoCountry' => $autoCountry,
    'today' => \Nomen\Src\Time::siteDate(),
    'countries' => $countries,
    'features' => [
        'country' => $featureCountry,
        'guardians' => $featureGuardians,
    ],
    'providers' => $providers,
    'registration' => $registration,
    'passwordRegistration' => (bool)($passwordRegistration ?? true),
    'requireCaptcha' => (bool)($requireCaptcha ?? true),
    'privacyUrl' => \Nomen\Src\Brand::privacyUrl(),
    'termsUrl' => \Nomen\Src\Brand::termsUrl(),
    'genders' => \Nomen\Src\Gender::translated(),
    'supportEmail' => (string)\Nomen\Src\Brand::get('support_email'),
    'brandLogo' => (string)\Nomen\Src\Brand::get('logo'),
    'authNotice' => (string)\Nomen\Src\Hooks::filter('auth.notice', ''),
    'urls' => [
        'consentAge' => '/api/consent-age',
        'checkUsername' => '/api/check-username',
        'captcha' => '/captcha',
    ],
];

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
require __DIR__ . '/_loading.php';
?>
<div id="register-app" class="auth-container">
    <noscript><p class="form-hint"><?= t('Sign-up requires JavaScript.') ?></p></noscript>
    <script type="application/json" id="register-props"><?= json_encode($props, $jsonFlags) ?></script>
</div>
<?= \Nomen\Src\ViteAssets::entry('src/entries/register.js') ?>
