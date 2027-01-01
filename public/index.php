<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/**
 * Nomen SSO - 入口文件
 */

// .env、Composer 依赖、自动加载都在这里
require __DIR__ . '/../src/bootstrap.php';

// 伪静态自检：这个地址没有对应文件，能走到这里就说明 rewrite 生效了
if (($_SERVER['REQUEST_URI'] ?? '') === '/__rewrite_probe') {
    header('Content-Type: text/plain');
    echo 'ok';
    exit;
}

// 还没装：全站引导到安装向导。静态资源由 nginx 直接发，不会走到这里。
if (!is_file(__DIR__ . '/../config/installed.php') && !is_file(__DIR__ . '/../.env')) {
    header('Location: /nomen-install/');
    exit;
}

// 自动更新正在覆盖文件 / 跑迁移：在会话和数据库之前拦住，统一返回 503
if (\Nomen\Src\Maintenance::active()) {
    \Nomen\Src\Maintenance::render();
}

// 多语言：先于一切输出，全局 t() 助手在这里定义
require_once __DIR__ . '/../src/I18n.php';

use Nomen\Src\{Api, Router, Session, Response, Database, RecoveryHelper, FamilyHelper, Features, AppData, Nav, Admin, Plugins, Skins, Oidc, Csp};
use Nomen\Controllers\{AuthController, OAuthController, DashboardController, ApiController, ActivationController, BiometricController, TwoFactorController, NotificationController, RecoveryController, AdminController, AdminSudoController, AdminAppsController, AdminMountsController, AdminSettingsController, AdminHomepageController, AdminIdentityController, IdentityController, FamilyController, EmailController, SiteHealthController, BotController, BotApiController, AccountDisabledController};

// 全局安全响应头（HSTS 由 nginx 统一设置，此处不重复）
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
// CSP 的模式在 config/csp.php 里配；默认只上报，站长看完报告再切 enforce
Csp::send();

// 启动 Session
Session::start();

// 最后活跃：已登录请求按会话节流写入 user_activity（默认 30 秒一次）
\Nomen\Src\UserActivity::touch();

// 语言判定：?lang > 账号偏好 > cookie > 浏览器语言 > en（详见 src/I18n.php）
\Nomen\Src\I18n::init();

// 插件：清单在 plugins/*/plugin.json，启用列表在 config/plugins.php
\Nomen\Src\Plugins::boot();

// 上次自动更新成功后，第一次正常请求里通知插件（此时磁盘和内存都是新代码）
\Nomen\Src\AutoUpdate::fireCompleted();

// 核心导航与后台菜单。插件在 boot 里已经登记过自己的，核心后登记，同名项由核心接管。
Nav::add('notifications', [
    'label' => 'Messages', 'href' => '/notifications', 'icon' => 'bell', 'order' => 5,
    'spa' => true, 'visible' => static fn(?int $uid): bool => $uid !== null && $uid > 0,
]);
Nav::add('dashboard', [
    'label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'chart', 'order' => 20,
    'spa' => true, 'visible' => static fn(?int $uid): bool => $uid !== null && $uid > 0,
]);
Nav::add('settings', [
    'label' => 'Settings', 'href' => '/settings', 'icon' => 'sliders', 'order' => 30, 'group' => 'user',
    'spa' => true, 'visible' => static fn(?int $uid): bool => $uid !== null && $uid > 0,
]);
Nav::add('family', [
    'label' => 'Family', 'href' => '/family', 'icon' => 'family', 'order' => 25, 'group' => 'user',
    'spa' => true,
    'visible' => static fn(?int $uid): bool => $uid !== null && $uid > 0
        && Features::guardians() && FamilyHelper::hasMembership($uid),
]);
Nav::add('admin', [
    'label' => Admin::label(), 'href' => '/admin', 'icon' => 'shield', 'order' => 40, 'group' => 'user',
    'visible' => static fn(?int $uid): bool => $uid !== null && $uid > 0 && AdminController::isAdminUser($uid),
]);

// 菜单项的 ability：决定这条菜单在侧栏显不显（真正的拦截在路由中间件上）
Admin::menu('dashboard', '/admin', 'Overview', 10, 'General');
Admin::menu('permissions', '/admin/permissions', 'Permissions', 15, 'Users and access', 'permissions.manage');
Admin::menu('homepage', '/admin/homepage', 'Home page', 14, 'Content', 'homepage.manage');
Admin::menu('users', '/admin/users', 'Users', 20, 'Users and access', ['users.view', 'users.manage', 'users.groups']);
Admin::menu('apps', '/admin/apps', 'Apps', 30, 'Users and access', 'apps.manage');
Admin::menu('identities', '/admin/identities', 'Sign-in methods', 35, 'Users and access', 'identities.manage');
Admin::menu('mounts', '/admin/mounts', 'Endpoints', 40, 'Users and access', 'mounts.manage');
Admin::menu('recovery', '/admin/recovery', 'Recovery requests', 50, 'Security', 'recovery.review');
Admin::menu('appeals', '/admin/appeals', 'Account appeals', 50, 'Users and access', 'users.manage');
Admin::menu('logs', '/admin/logs', 'Activity log', 60, 'Security', 'logs.view');
Admin::menu('site-health', '/admin/site-health', 'Site Health', 65, 'System', 'site-health.view');
Admin::menu('settings', '/admin/settings', 'Settings', 70, 'System', 'settings.manage');
Admin::menu('terminal', '/admin/terminal', 'Terminal', 80, 'System', 'sudo.access');

// 核心自带的特殊页面。注册在插件之后，插件不能顶掉它。
// title 存键原文，渲染时才翻译 —— 插件在清单里写的标题同样吃这套
\Nomen\Src\SpecialPages::add('version', [
    'title' => 'Version',
    'handler' => [\Nomen\Src\Special\Version::class, 'render'],
]);
\Nomen\Src\SpecialPages::add('plugins', [
    'title' => 'Plugins',
    'access' => 'admin',
    'handler' => [\Nomen\Src\Special\Plugins::class, 'render'],
]);
\Nomen\Src\SpecialPages::add('lang', [
    'title' => 'Language',
    'handler' => [\Nomen\Src\Special\Lang::class, 'render'],
]);

// 关键密钥健康检查：pepper 缺失会导致密码哈希强度被削弱
$appConfig = require __DIR__ . '/../config/app.php';
if (str_starts_with((string)$appConfig['pepper'], 'change-me-to')) {
    error_log('[SECURITY] APP_PEPPER 未配置，正在使用默认值，请在 .env 中设置随机字符串');
}

// 全局检查：已登录但一个收信地址都没验证的用户，重定向到激活页
$userId = Session::get('user_id');
$currentUri = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$recoveryActive = $userId && RecoveryHelper::isActiveFor((int)$userId);
// 站点 API 自己按 token 判权限，不能被页面的「去激活 / 去修复」重定向接管
$isSiteApi = $currentUri === '/nomen-api' || str_starts_with($currentUri, '/nomen-api/')
    || str_starts_with($currentUri, '/bot-api/');
// OIDC 的发现文档 / 公钥也可能被已登录但没验证邮箱的人打开，不该被弹去激活页
$isOidcMeta = $currentUri === '/.well-known/openid-configuration' || str_starts_with($currentUri, '/oidc/');

$accountUser = null;
if ($userId && !$isSiteApi && !$isOidcMeta) {
    $accountDb = Database::getInstance();
    $accountStmt = $accountDb->prepare('SELECT status, email, email_verified FROM users WHERE id = :id');
    $accountStmt->execute([':id' => $userId]);
    $accountUser = $accountStmt->fetch() ?: null;

    if ($accountUser && (int)$accountUser['status'] !== 1) {
        AuthController::enterDisabled((int)$userId);
    }
}

// 恢复模式自己有一套更严的闸（见下），两者叠加会让修复用的 POST 被这一步弹走
if ($userId && !$recoveryActive && !$isSiteApi && !$isOidcMeta) {
    // 白名单：激活流程自己要用到的页面
    $whitelist = ['/activate', '/activate/send', '/activate/verify', '/activate/delete-account', '/logout', '/settings/emails/verify'];

    $isWhitelisted = in_array($currentUri, $whitelist)
        || str_starts_with($currentUri, '/activate/verify')
        || str_starts_with($currentUri, '/settings/emails/verify');

    if (!$isWhitelisted && $accountUser !== null) {
        // 至少一个收信地址验证通过才能用：自己的邮箱（users.email_verified），
        // 或者没有自己邮箱的孩子走家长那条（家长点确认 / 接受邀请会记 consent_at）。
        // 光填一个别人的地址就能用账号，等于给批量注册留口子。
        if (empty($accountUser['email_verified']) && !FamilyHelper::guardianConfirmed((int)$userId)
            && FamilyHelper::contactEmail(['id' => (int)$userId, 'email' => (string)($accountUser['email'] ?? '')]) !== null) {
            Response::redirect('/activate');
        }
    }
}

// 恢复模式：安全修复完成前，除修复所需的接口外一律拉回修复页。
// 只拦页面型 GET —— 修复动作本身是 POST/AJAX，拦了会把接口打残。
if ($recoveryActive && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !$isSiteApi && !$isOidcMeta) {
    $recoveryWhitelist = ['/recovery', '/recovery/secure', '/recovery/sent', '/recovery/ticket', '/activate', '/logout', '/captcha'];

    $isAllowed = in_array($currentUri, $recoveryWhitelist)
        || str_starts_with($currentUri, '/2fa/')
        || str_starts_with($currentUri, '/biometric/')
        || str_starts_with($currentUri, '/settings/biometrics')
        || str_starts_with($currentUri, '/settings/emails/verify')
        || str_starts_with($currentUri, '/activate/');

    if (!$isAllowed) {
        Response::redirect('/recovery/secure');
    }
}

$router = new Router();

// 插件路由先灌进去；核心路由在后面注册，同名路径由核心覆盖
\Nomen\Src\Plugins::applyRoutes($router);
// 插件注册的后台页面（/admin/<slug>），同样在核心管理路由之前
Admin::applyRoutes($router);

// 插件静态资源：plugins/<slug>/assets/ 下的文件，只发白名单类型
$router->get('/plugin-assets/{slug}/{path:.*}', static function (string $slug, string $path): void {
    Plugins::serveAsset($slug, $path);
});

// 皮肤静态资源：skins/<slug>/assets/ 下的文件，只发白名单类型
$router->get('/skin-assets/{slug}/{path:.*}', static function (string $slug, string $path): void {
    Skins::serveAsset($slug, $path);
});

// 前端词典（app.js 与 Vue 共用；管理后台不挂，t() 拿不到词典就原样显示中文键）。
// 不带 .js 后缀：nginx 的静态 location 会把 *.js 拦在 PHP 前面（2026-11-05 线上踩过）
$router->get('/i18n/{locale}', fn(string $locale) => \Nomen\Src\I18n::serveScript($locale));

// 站点地图：Pages 的挂载点可以在后台改，这里按当前路径生成
$router->get('/sitemap.xml', function () {
    $base = rtrim((string)\Nomen\Src\Brand::get('base_url'), '/');
    $docs = Plugins::mountUrl('pages');

    header('Content-Type: application/xml; charset=utf-8');

    if ($docs === null) {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>';
    } else {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>'
            . htmlspecialchars($base . \Nomen\Src\Url::to($docs . '/sitemap'))
            . '</loc></sitemap></sitemapindex>';
    }

    echo (string)\Nomen\Src\Hooks::filter('sitemap.xml', $xml);
});

$router->get('/robots.txt', function () {
    $base = rtrim((string)\Nomen\Src\Brand::get('base_url'), '/');

    header('Content-Type: text/plain; charset=utf-8');
    $body = "User-agent: *\nAllow: /\n\nSitemap: " . $base . \Nomen\Src\Url::to('/sitemap.xml') . "\n";

    echo (string)\Nomen\Src\Hooks::filter('robots.txt', $body);
});

// 人机验证
$router->get('/captcha', fn() => \Nomen\Src\Captcha::generate());

// CSP 违规上报（浏览器 POST 过来，不需要登录）
$router->post('/csp-report', fn() => Csp::receive());

// OpenID Connect：发现文档与签名公钥（jwks.json 不能被 nginx 的静态规则拦走）
$router->get('/.well-known/openid-configuration', static function (): void {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo json_encode(Oidc::discovery(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
});
$router->get('/oidc/jwks.json', static function (): void {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo json_encode(Oidc::jwks(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
});

// 首页：已登录用户直接进仪表盘，带 redirect=no 时仍显示落地页
// 版本页的 SBOM 下载（和版本页一样公开）
$router->get('/special/version/sbom', fn() => \Nomen\Src\Special\Version::downloadSbom());
// 特殊页面：/special/version 这类，注册表在 src/SpecialPages.php
// 单项许可全文：/special/version/plugin/geoip/license
$router->get('/special/version/{type}/{name}/license', function (string $type, string $name) {
    \Nomen\Src\Special\License::render($type, $name);
});
// 附加条款与声明：/special/version/core/nomen/notice
$router->get('/special/version/{type}/{name}/notice', function (string $type, string $name) {
    \Nomen\Src\Special\License::renderNotice($type, $name);
});
// 插件作者自己写的说明：/special/version/plugin/geoip/readme
$router->get('/special/version/{type}/{name}/readme', function (string $type, string $name) {
    \Nomen\Src\Special\License::renderReadme($type, $name);
});
// 贡献者名单：/special/version/credits
$router->get('/special/version/credits', fn() => \Nomen\Src\Special\Credits::render());
// 特殊页面：/special/version、/special/pages/allpages 这类，注册表在 src/SpecialPages.php
// 插件注册的 slug 可以带斜杠，所以这里是多段匹配；上面的固定路由先匹配
$router->get('/special/{page:.+}', function (string $page) {
    \Nomen\Src\SpecialPages::render($page);
});

$router->get('/', function () {
    \Nomen\Src\Homepage::render();
});

// 认证相关
$router->get('/login',    [AuthController::class, 'login']);
$router->post('/login',   [AuthController::class, 'handleLogin']);
$router->post('/login/send-code', [AuthController::class, 'sendLoginCode']);
$router->post('/login/code', [AuthController::class, 'handleLoginWithCode']);
$router->post('/login/temp-key', [AuthController::class, 'handleLoginWithTempKey']);
$router->get('/fast-pass', [AuthController::class, 'fastPass']);
$router->get('/register', [AuthController::class, 'register']);
$router->post('/register',[AuthController::class, 'handleRegister']);
// 邮箱被未验证账号占用时的回收验证：只凭邮箱收到的验证码生效，不依赖登录会话
$router->get('/register/verify',         [AuthController::class, 'showRegisterVerify']);
$router->post('/register/verify',        [AuthController::class, 'handleRegisterVerify']);
$router->post('/register/verify/resend', [AuthController::class, 'resendRegisterVerifyCode']);
$router->get('/api/check-username', [AuthController::class, 'checkUsername']);
$router->get('/api/consent-age', [ApiController::class, 'consentAge']);
$router->get('/api/version',     [ApiController::class, 'siteVersion']);
// 更新策略（发布方签好的小文件，只读）：告诉站点哪些版本必须带签名
$router->get('/api/update-policy', fn() => \Nomen\Src\UpdatePolicy::serve());
$router->get('/logout',   [AuthController::class, 'logout']);
$router->post('/logout',  [AuthController::class, 'logoutNow']);
$router->get('/account/disabled', [AccountDisabledController::class, 'show']);
$router->post('/account/appeal',  [AccountDisabledController::class, 'submitAppeal']);
$router->post('/account/appeal/reply', [AccountDisabledController::class, 'replyAppeal']);

// 第三方登录（GitHub / Google / Microsoft / CaelLabID / 自定义 OAuth2）
$router->get('/auth/{slug}/redirect', [IdentityController::class, 'redirect']);
$router->get('/auth/{slug}/callback', [IdentityController::class, 'callback']);
$router->post('/settings/identities/unlink', [IdentityController::class, 'unlink'], ['auth']);

// 双因素验证（2FA）：新设备验证与「每次登录验证」共用这一条链路
$router->get('/2fa/verify',              [TwoFactorController::class, 'verifyPage']);
$router->post('/2fa/verify',             [TwoFactorController::class, 'verifyComplete']);
$router->post('/2fa/verify/send-code',   [TwoFactorController::class, 'sendCode']);
$router->get('/2fa/oauth/{slug}',        [TwoFactorController::class, 'oauthStart']);
$router->get('/2fa/totp/setup',          [TwoFactorController::class, 'totpSetup']);
$router->post('/2fa/totp/verify',        [TwoFactorController::class, 'totpVerify']);
$router->post('/2fa/totp/disable',       [TwoFactorController::class, 'totpDisable']);
$router->get('/2fa/totp/status',         [TwoFactorController::class, 'totpStatus']);
$router->get('/2fa/recovery-codes',      [TwoFactorController::class, 'getRecoveryCodes']);
$router->post('/2fa/recovery-codes/generate', [TwoFactorController::class, 'generateRecoveryCodes']);
$router->post('/2fa/recovery-codes/delete',   [TwoFactorController::class, 'deleteRecoveryCodes']);
$router->post('/2fa/recovery-codes/verify',   [TwoFactorController::class, 'verifyRecoveryCode']);

// 生物识别（WebAuthn）
$router->get('/biometric/registration/options',  [BiometricController::class, 'registrationOptions']);
$router->post('/biometric/registration/verify',  [BiometricController::class, 'verifyRegistration']);
$router->get('/biometric/auth/options',          [BiometricController::class, 'authenticationOptions']);
$router->post('/biometric/auth/verify',          [BiometricController::class, 'verifyAuthentication']);

// 邮箱激活
$router->get('/activate',            [ActivationController::class, 'activate']);
$router->post('/activate/send',      [ActivationController::class, 'sendVerification']);
$router->get('/activate/verify',     [ActivationController::class, 'verify']);
$router->post('/activate/delete-account', [ActivationController::class, 'deleteAccount']);

// OAuth 端点
$router->get('/oauth/authorize',  [OAuthController::class, 'authorize']);
$router->post('/oauth/authorize', [OAuthController::class, 'handleAuthorize']);
$router->get('/oauth/deny',       [OAuthController::class, 'deny']);
$router->post('/oauth/token',     [OAuthController::class, 'token']);
$router->post('/oauth/revoke',    [OAuthController::class, 'revoke']);

// 用户仪表盘（需登录）
$router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);
$router->get('/settings',           function () {
    Response::redirect('/settings/profile');
}, ['auth']);
$router->get('/settings/profile',  [DashboardController::class, 'settings'], ['auth']);
$router->get('/settings/security', [DashboardController::class, 'settings'], ['auth']);
$router->get('/settings/access',   [DashboardController::class, 'settings'], ['auth']);
$router->get('/settings/abilities', [DashboardController::class, 'settings'], ['auth']);
$router->get('/settings/prefs',    [DashboardController::class, 'settings'], ['auth']);
$router->post('/settings/profile',  [DashboardController::class, 'updateProfile'], ['auth']);
$router->post('/settings/avatar',  [DashboardController::class, 'uploadAvatar'], ['auth']);
$router->post('/settings/password', [DashboardController::class, 'changePassword'], ['auth']);
$router->post('/settings/emails/add',     [DashboardController::class, 'addEmail'], ['auth']);
$router->post('/settings/emails/resend',  [DashboardController::class, 'resendEmailVerify'], ['auth']);
$router->post('/settings/emails/primary', [DashboardController::class, 'setPrimaryEmail'], ['auth']);
$router->post('/settings/emails/remove',  [DashboardController::class, 'removeEmail'], ['auth']);
// 邮箱验证链接可能在其他浏览器中打开，只凭 token 生效，不做登录校验。
// 走独立的 EmailController —— DashboardController 的构造函数会先要求登录
$router->get('/settings/emails/verify', [EmailController::class, 'verify']);
$router->post('/settings/password/send-code', [DashboardController::class, 'sendPasswordResetCode'], ['auth']);
$router->post('/settings/password/reset-code', [DashboardController::class, 'resetPasswordWithCode'], ['auth']);
$router->post('/settings/devices/revoke', [DashboardController::class, 'revokeDevice'], ['auth']);
$router->post('/settings/devices/revoke-all', [DashboardController::class, 'revokeAllDevices'], ['auth']);
$router->post('/settings/two-factor/policy', [DashboardController::class, 'updateTwoFactorPolicy'], ['auth']);
$router->post('/settings/locale', [DashboardController::class, 'changeLocale'], ['auth']);
$router->post('/settings/skin', [DashboardController::class, 'changeSkin'], ['auth']);
$router->post('/settings/timezone', [DashboardController::class, 'changeTimezone'], ['auth']);
$router->get('/settings/temp-keys', [DashboardController::class, 'getTempKeys'], ['auth']);
$router->post('/settings/temp-keys', [DashboardController::class, 'createTempKey'], ['auth']);
$router->post('/settings/temp-keys/delete', [DashboardController::class, 'deleteTempKey'], ['auth']);
$router->get('/settings/temp-keys/generate', [DashboardController::class, 'generateTempKey'], ['auth']);
$router->get('/settings/biometrics', [DashboardController::class, 'getBiometrics'], ['auth']);
$router->post('/settings/biometrics/delete', [DashboardController::class, 'deleteBiometric'], ['auth']);
$router->post('/dashboard/revoke/{clientId}', [DashboardController::class, 'revokeAuthorization'], ['auth']);

// 应用区真 SPA 的数据端点：与各页首屏 props 共用 AppData 构建（模板壳 / 这里两处同源）
$router->get('/api/app/dashboard', function () {
    $userId = (int)Session::get('user_id');
    Response::json(['ok' => true] + AppData::shell($userId, AppData::dashboard($userId)));
}, ['auth']);
$router->get('/api/app/settings', function () {
    $userId = (int)Session::get('user_id');
    Response::json(['ok' => true] + AppData::shell($userId, AppData::settings($userId)));
}, ['auth']);
$router->get('/api/me/abilities', [DashboardController::class, 'myAbilities'], ['auth']);
if (Features::guardians()) {
    $router->get('/api/app/family', function () {
        $userId = (int)Session::get('user_id');
        Response::json(['ok' => true] + AppData::shell($userId, AppData::family($userId)));
    }, ['auth']);
}
$router->get('/api/app/notifications', function () {
    $userId = (int)Session::get('user_id');
    $page = max(1, (int)($_GET['page'] ?? 1));
    Response::json(['ok' => true] + AppData::shell($userId, AppData::notifications($userId, $page)));
}, ['auth']);
$router->get('/api/app/notifications/{id}', function ($id) {
    $userId = (int)Session::get('user_id');
    $data = AppData::notificationDetail($userId, (int)$id);
    if (!$data) {
        Response::json(['ok' => false, 'message' => t('Message not found')], 404);
    }
    Response::json(['ok' => true] + AppData::shell($userId, $data));
}, ['auth']);

// 开放平台四页（开发者侧）由 plugins/open-platform 自己注册路由，核心不再引

// 站内消息
$router->get('/notifications', [NotificationController::class, 'index'], ['auth']);
$router->get('/notifications/{id}', [NotificationController::class, 'show'], ['auth']);
$router->post('/notifications/read-all', [NotificationController::class, 'readAll'], ['auth']);
$router->post('/notifications/read', [NotificationController::class, 'readOne'], ['auth']);
$router->post('/settings/notifications', [DashboardController::class, 'updateNotificationSettings'], ['auth']);

// 家庭：孩子账号 + 家长账号的邀请 / 加入 / 停止监护（可选功能，默认关）
if (Features::guardians()) {
    $router->get('/family',                   [FamilyController::class, 'index'], ['auth']);
    $router->post('/family/accept',           [FamilyController::class, 'accept'], ['auth']);
    $router->post('/family/claim/send',       [FamilyController::class, 'claimSend'], ['auth']);
    $router->post('/family/claim',            [FamilyController::class, 'claimVerify'], ['auth']);
    $router->post('/family/invite-parent',    [FamilyController::class, 'inviteParent'], ['auth']);
    $router->post('/family/guardian/add',     [FamilyController::class, 'guardianAdd'], ['auth']);
    $router->post('/family/child/create',     [FamilyController::class, 'childCreate'], ['auth']);
    $router->post('/family/child/profile',    [FamilyController::class, 'childProfileUpdate'], ['auth']);
    $router->post('/family/child/status',     [FamilyController::class, 'childStatus'], ['auth']);
    $router->post('/family/child/reset/send', [FamilyController::class, 'childResetSend'], ['auth']);
    $router->post('/family/child/reset',      [FamilyController::class, 'childResetVerify'], ['auth']);
    $router->post('/family/release',          [FamilyController::class, 'release'], ['auth']);
    $router->post('/family/leave',            [FamilyController::class, 'leave'], ['auth']);
}

// API 端点
$router->get('/api/userinfo',   [ApiController::class, 'userinfo']);
$router->get('/api/token-info', [ApiController::class, 'tokenInfo']);
$router->get('/api/mobile/status', [\Nomen\Controllers\MobileController::class, 'status']);
$router->post('/api/mobile/device-token', [\Nomen\Controllers\MobileController::class, 'deviceToken']);

// 站点 API：/nomen-api?action=query&meta=siteinfo&format=json
$router->any('/nomen-api', static fn() => Api::handle());

// BotKey：设置页子页 + 给资源站用的校验 / 签发接口（可选功能）
if (Features::botkeys()) {
    // 入口在设置页侧栏；/bot 留给文档和旧链接
    $router->get('/settings/bot', [BotController::class, 'index'], ['auth']);
    $router->get('/api/app/bot', function () {
        $userId = (int)Session::get('user_id');
        Response::json(['ok' => true] + AppData::shell($userId, AppData::bot($userId)));
    }, ['auth']);
    $router->get('/bot', static fn() => Response::redirect('/settings/bot'), ['auth']);

    $router->post('/bot/keys', [BotController::class, 'createKey'], ['auth']);
    $router->post('/bot/keys/{uid}', [BotController::class, 'update'], ['auth']);
    $router->post('/bot/keys/{uid}/revoke', [BotController::class, 'revoke'], ['auth']);
    $router->post('/bot/keys/{uid}/delete', [BotController::class, 'delete'], ['auth']);
    $router->get('/bot/approvals/{uid}', [BotController::class, 'approval'], ['auth']);
    $router->post('/bot/approvals/{uid}/decide', [BotController::class, 'decide'], ['auth']);

    $router->post('/bot-api/verify', [BotApiController::class, 'verify']);
    $router->post('/bot-api/keys', [BotApiController::class, 'createKey']);
    $router->get('/bot-api/keys', [BotApiController::class, 'listKeys']);
    $router->post('/bot-api/keys/{uid}/revoke', [BotApiController::class, 'revokeKey']);
    $router->get('/bot-api/scopes', [BotApiController::class, 'scopes']);
    $router->post('/bot-api/v1/actions', [BotApiController::class, 'actions']);
    $router->get('/bot-api/v1/operations/{uid}', [BotApiController::class, 'operation']);
}

// 账号恢复（申诉 → 一次性恢复链接 → 强制安全修复）
$router->get('/recovery',                [RecoveryController::class, 'form']);
$router->post('/recovery',               [RecoveryController::class, 'submit']);
$router->post('/recovery/upload',        [RecoveryController::class, 'upload']);
$router->get('/recovery/sent',           [RecoveryController::class, 'sent']);
$router->get('/recovery/ticket',         [RecoveryController::class, 'ticket']);
$router->get('/recovery/secure',         [RecoveryController::class, 'secure']);
$router->post('/recovery/secure/finish', [RecoveryController::class, 'finish']);

// 管理后台：GET 一律交给 SPA 外壳，数据走 /api/admin/*
$router->get('/admin', function (): void {
    \Nomen\Src\AdminShell::render();
}, ['admin']);
$router->get('/admin/logs/export',          [AdminController::class, 'logExport'], ['can:logs.view']);
$router->get('/admin/{path:.*}', function (string $path): void {
    \Nomen\Src\AdminShell::render();
}, ['admin']);

// 后台数据接口按能力拆中间件（can:<ability>）；外壳 /admin 仍是 admin（= can:admin.access）。
// administrator 组默认 '*'，管理员看到的行为与旧版完全一致。
$router->get('/api/admin/dashboard',        [AdminController::class, 'index'], ['admin']);
$router->post('/admin/dashboard/order',     [AdminController::class, 'saveDashboardOrder'], ['admin']);
$router->post('/admin/dashboard/hidden',    [AdminController::class, 'saveDashboardHidden'], ['admin']);
$router->get('/api/admin/version',          [AdminController::class, 'version'], ['admin']);
$router->get('/api/admin/users',            [AdminController::class, 'users'], ['can:users.view|users.manage|users.groups']);
// 具体路径要排在 {id} 前面，否则 create 会被当成 UNID 查详情
$router->get('/api/admin/users/create',     [AdminController::class, 'createUserOptions'], ['can:users.manage']);
$router->get('/api/admin/users/{id}',       [AdminController::class, 'userDetail'], ['can:users.view|users.manage|users.groups']);
$router->post('/admin/users/toggle-status', [AdminController::class, 'toggleStatus'], ['can:users.manage']);
$router->post('/admin/users/create',        [AdminController::class, 'createUser'], ['can:users.manage']);
$router->post('/admin/users/reset-password', [AdminController::class, 'resetUserPassword'], ['can:users.manage']);
$router->post('/admin/users/mail-policy',   [AdminController::class, 'userMailPolicy'], ['can:users.manage']);
$router->post('/admin/users/two-factor',    [AdminController::class, 'userTwoFactorPolicy'], ['can:users.manage']);
$router->post('/admin/users/delete',        [AdminController::class, 'deleteUser'], ['can:users.delete|users.delete.any']);
$router->post('/admin/users/columns',       [AdminController::class, 'saveUserColumns'], ['can:users.view|users.manage|users.groups']);
$router->post('/admin/users/toggle-admin',  [AdminController::class, 'toggleAdmin'], ['can:users.groups']);
$router->post('/admin/users/groups',        [AdminController::class, 'userGroups'], ['can:users.groups']);
$router->get('/api/admin/permissions',      [AdminController::class, 'permissions'], ['admin', 'can:permissions.manage']);
$router->post('/admin/permissions/rule',    [AdminController::class, 'permissionRule'], ['admin', 'can:permissions.manage']);
$router->post('/admin/permissions/role',    [AdminController::class, 'permissionRole'], ['admin', 'can:permissions.manage']);
$router->post('/admin/permissions/groups/create', [AdminController::class, 'permissionGroupCreate'], ['admin', 'can:permissions.manage']);
$router->post('/admin/permissions/groups/update', [AdminController::class, 'permissionGroupUpdate'], ['admin', 'can:permissions.manage']);
$router->post('/admin/permissions/groups/delete', [AdminController::class, 'permissionGroupDelete'], ['admin', 'can:permissions.manage']);
// sudo 终端：先过 admin.access，具体是不是 root 由控制器返回 JSON 403
// （路由中间件的 Response::error 是 HTML 页面，AJAX 拿到会整页跳走）
$router->get('/api/admin/sudo/state',       [AdminSudoController::class, 'state'], ['admin']);
$router->get('/api/admin/sudo/authorize/webauthn', [AdminSudoController::class, 'webauthnOptions'], ['admin']);
$router->get('/api/admin/sudo/authorize',   [AdminSudoController::class, 'authorizeState'], ['admin']);
$router->post('/admin/sudo/authorize/email',    [AdminSudoController::class, 'emailCode'], ['admin']);
$router->post('/admin/sudo/authorize/webauthn', [AdminSudoController::class, 'webauthnVerify'], ['admin']);
$router->post('/admin/sudo/authorize',      [AdminSudoController::class, 'authorizeSubmit'], ['admin']);
$router->post('/admin/sudo/cancel',         [AdminSudoController::class, 'cancel'], ['admin']);
$router->post('/admin/sudo/resume',         [AdminSudoController::class, 'resume'], ['admin']);
$router->post('/admin/sudo/run',            [AdminSudoController::class, 'run'], ['admin']);
$router->post('/admin/sudo/stop',           [AdminSudoController::class, 'stop'], ['admin']);
$router->get('/api/admin/apps',             [AdminAppsController::class, 'index'], ['can:apps.manage']);
$router->get('/api/admin/apps/create',      [AdminAppsController::class, 'create'], ['can:apps.manage']);
$router->get('/api/admin/apps/{clientId}',  [AdminAppsController::class, 'show'], ['can:apps.manage']);
$router->post('/admin/apps/create',         [AdminAppsController::class, 'store'], ['can:apps.manage']);
$router->post('/admin/apps/{clientId}/update',       [AdminAppsController::class, 'update'], ['can:apps.manage']);
$router->post('/admin/apps/{clientId}/reset-secret', [AdminAppsController::class, 'resetSecret'], ['can:apps.manage']);
$router->post('/admin/apps/{clientId}/toggle',       [AdminAppsController::class, 'toggle'], ['can:apps.manage']);
$router->post('/admin/apps/{clientId}/delete',       [AdminAppsController::class, 'delete'], ['can:apps.manage']);
$router->get('/api/admin/mounts',           [AdminMountsController::class, 'index'], ['can:mounts.manage']);
$router->post('/admin/mounts/{plugin}',     [AdminMountsController::class, 'updatePath'], ['can:mounts.manage']);
$router->get('/api/admin/recovery',         [AdminController::class, 'recovery'], ['can:recovery.review']);
$router->get('/api/admin/recovery/{id}',    [AdminController::class, 'recoveryDetail'], ['can:recovery.review']);
$router->post('/admin/recovery/approve',    [AdminController::class, 'recoveryApprove'], ['can:recovery.review']);
$router->post('/admin/recovery/reject',     [AdminController::class, 'recoveryReject'], ['can:recovery.review']);
$router->post('/admin/recovery/resend',     [AdminController::class, 'recoveryResend'], ['can:recovery.review']);
$router->get('/api/admin/appeals',           [AdminController::class, 'appeals'], ['can:users.manage']);
$router->post('/admin/appeals/approve',      [AdminController::class, 'appealApprove'], ['can:users.manage']);
$router->post('/admin/appeals/reject',       [AdminController::class, 'appealReject'], ['can:users.manage']);
$router->post('/admin/appeals/close',        [AdminController::class, 'appealClose'], ['can:users.manage']);
$router->post('/admin/appeals/reply',        [AdminController::class, 'appealReply'], ['can:users.manage']);
$router->post('/admin/appeals/note',         [AdminController::class, 'appealNote'], ['can:users.manage']);
$router->post('/admin/appeals/block',        [AdminController::class, 'appealBlock'], ['can:users.manage']);
$router->post('/admin/appeals/unblock',      [AdminController::class, 'appealUnblock'], ['can:users.manage']);
$router->get('/api/admin/logs',             [AdminController::class, 'logs'], ['can:logs.view']);
$router->get('/api/admin/logs/{id}',        [AdminController::class, 'logDetail'], ['can:logs.view']);
$router->get('/api/admin/settings',         [AdminSettingsController::class, 'index'], ['can:settings.manage']);
// 更新日志：先注册下载，免得被同前缀的列表路由吃掉
$router->get('/api/admin/update-log/download', [AdminController::class, 'updateLogDownload'], ['can:settings.manage']);
$router->get('/api/admin/update-log',        [AdminController::class, 'updateLog'], ['can:settings.manage']);
$router->get('/api/admin/site-health',      [SiteHealthController::class, 'index'], ['can:site-health.view']);
$router->post('/admin/site-health/ignore',   [SiteHealthController::class, 'ignore'], ['can:site-health.view']);
$router->post('/admin/site-health/unignore', [SiteHealthController::class, 'unignore'], ['can:site-health.view']);
$router->post('/admin/settings',            [AdminSettingsController::class, 'update'], ['can:settings.manage']);
$router->post('/admin/settings/cache/clear', [AdminSettingsController::class, 'clearCache'], ['can:settings.manage']);
$router->post('/admin/settings/schedule/run', [AdminSettingsController::class, 'scheduleRun'], ['can:schedule.run']);
$router->post('/admin/settings/update/check', [AdminSettingsController::class, 'checkUpdate'], ['can:updates.manage']);
$router->post('/admin/settings/update/run',   [AdminSettingsController::class, 'runUpdate'], ['can:updates.install']);
$router->post('/admin/settings/update/reset', [AdminSettingsController::class, 'resetUpdate'], ['can:updates.install']);
$router->get('/api/admin/homepage',         [AdminHomepageController::class, 'show'], ['can:homepage.manage']);
$router->post('/admin/homepage',            [AdminHomepageController::class, 'update'], ['can:homepage.manage']);
$router->get('/api/admin/identities',       [AdminIdentityController::class, 'index'], ['can:identities.manage']);
$router->post('/admin/identities/save',     [AdminIdentityController::class, 'save'], ['can:identities.manage']);
$router->post('/admin/identities/delete',   [AdminIdentityController::class, 'delete'], ['can:identities.manage']);
$router->post('/admin/identities/toggle',   [AdminIdentityController::class, 'toggle'], ['can:identities.manage']);
$router->post('/admin/identities/toggle-method', [AdminIdentityController::class, 'toggleMethod'], ['can:identities.manage']);
$router->post('/admin/identities/toggle-factor', [AdminIdentityController::class, 'toggleFactor'], ['can:identities.manage']);
$router->post('/admin/identities/default-method', [AdminIdentityController::class, 'defaultMethod'], ['can:identities.manage']);

// 开放平台

// 分发请求
$router->dispatch();
