<?php
require_once dirname(__DIR__) . '/src/Env.php';
\Nomen\Src\Env::load(dirname(__DIR__) . '/.env');

$brand = require __DIR__ . '/brand.php';
$installed = is_file(__DIR__ . '/installed.php') ? require __DIR__ . '/installed.php' : [];
$dbConf = $installed['db'] ?? [];
$redisConf = $installed['redis'] ?? [];
$appConf = $installed['app'] ?? [];

// Optional features: environment variable first, then the features section in installed.php, off otherwise
$feature = static function (string $envKey, string $configKey) use ($appConf): bool {
    $env = \Nomen\Src\Env::get($envKey);
    if ($env !== false && $env !== '') {
        return filter_var($env, FILTER_VALIDATE_BOOLEAN);
    }
    return (bool)($appConf['features'][$configKey] ?? false);
};

return [
    // Basics
    'name'         => $brand['name'],
    'version'      => '1.21.0+qb.202612192326',
    'base_url'     => $brand['base_url'],

    // Security
    // WARNING: the pepper is part of every password hash. Once live it must never change;
    // changing it makes every existing password unverifiable, with no rollback.
    'pepper'       => \Nomen\Src\Env::get('APP_PEPPER') ?: ($installed['pepper'] ?? 'change-me-to-another-random-string'),
    // Currently unused; kept for future use.
    'secret_key'   => \Nomen\Src\Env::get('APP_SECRET') ?: ($installed['secret'] ?? 'change-me-to-a-random-string'),
    'csrf_enabled' => true,

    // Session
    'session_lifetime' => 7200, // cookie lifetime for signed-out visitors: 2 hours
    'session_name'     => $brand['session_name'],
    // Default lifetime after sign-in: sign in again after 30 days of inactivity; each visit extends it.
    'login_ttl'        => 30 * 24 * 3600,
    // Hard cap from the moment of sign-in: 90 days, then a new sign-in is required.
    'login_max_ttl'    => 90 * 24 * 3600,

    // Login protection
    'login_captcha_threshold' => 5,  // per-IP login attempts per minute above which a captcha is required
    'login_ip_hard_limit'     => 20, // per-IP login attempts per minute hard limit; above this, reject
    'two_factor_pending_ttl'  => 600, // lifetime of a pending second-factor session (seconds)
    // How long the sign-in page remembers "already tried this method" (seconds);
    // after that the hint is dropped so returning the next day is not confusing.
    'login_failed_method_ttl' => 900,

    // Public contact address shown to users; do not use a personal admin mailbox here.
    'support_email' => $brand['support_email'],

    // Recipient for "new ticket" admin notices: the admin's own mailbox, separate from support_email.
    // Notices are batched according to admin_notify_window below; not one mail per ticket.
    'admin_notify_email' => $brand['admin_notify_email'],

    // Account recovery
    'recovery_ctx_ttl'         => 7200,        // lifetime of the account context on the appeal page (seconds)
    'recovery_submit_limit'    => 5,           // per-IP appeal submissions
    'recovery_submit_window'   => 3600,        // window for the limit above (seconds)
    'recovery_token_ttl'       => 7 * 24 * 3600, // lifetime of the recovery sign-in link (seconds)
    'recovery_attach_max_bytes' => 1048576,      // per-image proof limit (1MB; larger files are rejected)
    'recovery_attach_max_count' => 5,            // maximum images per appeal
    'recovery_attach_tmp_ttl'   => 7200,         // how long unsubmitted staged images are kept (seconds)
    'recovery_upload_limit'     => 40,           // per-IP uploads per hour
    'recovery_upload_window'    => 3600,
    // Throttle window for "new ticket" admin notices (seconds).
    // One window is shared site-wide: the first ticket in a window sends a summary mail immediately,
    // later tickets in the same window are stored without mail and included in the next window.
    // 86400 = at most one mail per day (the requested default); lower it for faster notices.
    'admin_notify_window'       => 86400,

    // OAuth
    'auth_code_ttl'      => 600,    // authorization code lifetime: 10 minutes
    'access_token_ttl'   => 3600,   // access token lifetime: 1 hour
    'refresh_token_ttl'  => 15552000, // refresh token lifetime: 180 days
    // 移动应用经 /api/mobile/device-token 换来的长期访问令牌（设备令牌）有效期：30 天
    'device_token_ttl'   => 2592000,
    'token_hash_algorithm' => 'sha512', // token hash algorithm (keeps old SHA-256 rows verifiable)
    // Extra redirect_uri schemes allowed for mobile apps (empty by default; https and loopback http are always allowed).
    'oauth_redirect_schemes' => $appConf['oauth_redirect_schemes'] ?? [],

    // Optional features: all off by default, so sites only opt in to what they need.
    //   guardians  family and minor supervision (parental consent, parent email, family page)
    //   country    ask for country / region at sign-up (with IP prefill)
    // The installer's "Extensions" step can enable them; afterwards edit the features section
    // in config/installed.php or use the environment variables.
    'features' => [
        'guardians' => $feature('FEATURE_GUARDIANS', 'guardians'),
        'country'   => $feature('FEATURE_COUNTRY', 'country'),
        'botkeys'   => $feature('FEATURE_BOTKEYS', 'botkeys'),
    ],

    // Languages
    // Fallback when signed out and the browser language matches nothing; the installer's "Site" step sets it.
    'language_default'      => \Nomen\Src\Env::get('APP_LANGUAGE') ?: ($appConf['language_default'] ?? 'zh-hans'),
    // When off, the site always uses the default language: language picker, ?lang=, and per-account preference stop working.
    'language_allow_switch' => filter_var($appConf['language_allow_switch'] ?? true, FILTER_VALIDATE_BOOLEAN),

    // Database: driver is mysql / mariadb / sqlite
    // SQLite uses path, relative to the project root; the other fields are ignored.
    'db' => [
        'driver' => strtolower(\Nomen\Src\Env::get('DB_DRIVER') ?: ($dbConf['driver'] ?? 'mysql')),
        'host' => \Nomen\Src\Env::get('DB_HOST') ?: ($dbConf['host'] ?? '127.0.0.1'),
        'port' => \Nomen\Src\Env::get('DB_PORT') ?: ($dbConf['port'] ?? '3306'),
        'name' => \Nomen\Src\Env::get('DB_NAME') ?: ($dbConf['name'] ?? 'nomen'),
        'user' => \Nomen\Src\Env::get('DB_USER') ?: ($dbConf['user'] ?? 'nomen'),
        'pass' => \Nomen\Src\Env::get('DB_PASS') ?: ($dbConf['pass'] ?? ''),
        'path' => \Nomen\Src\Env::get('DB_PATH') ?: ($dbConf['path'] ?? 'database/nomen.sqlite'),
    ],

    // Redis
    'redis' => [
        'host'     => \Nomen\Src\Env::get('REDIS_HOST') ?: ($redisConf['host'] ?? '127.0.0.1'),
        'port'     => \Nomen\Src\Env::get('REDIS_PORT') ?: ($redisConf['port'] ?? 6379),
        'db'       => ($env = \Nomen\Src\Env::get('REDIS_DB')) !== false && $env !== '' ? (int)$env : (int)($redisConf['db'] ?? 0),
        'password' => \Nomen\Src\Env::get('REDIS_PASSWORD') ?: ($redisConf['password'] ?? ''),
    ],

    // Cache
    'cache' => [
        // File cache directory limit; oldest entries are evicted first. 0 = unlimited.
        'file_max_mb' => ($env = \Nomen\Src\Env::get('CACHE_FILE_MAX_MB')) !== false && $env !== '' ? (int)$env : (int)($appConf['cache']['file_max_mb'] ?? 64),
    ],

    // Automatic update settings live in config/autoupdate.php (site-owned, not overwritten by updates)

    // Available OAuth scopes
    'scopes' => [
        'openid'    => 'Basic profile',
        'profile'   => 'username, display name, avatar',
        'email'     => 'Verified email',
        'gender'    => 'Gender',
        'birthdate' => 'Date of birth',
        'country'   => 'Country / Region',
        'bot.keys'  => 'Create and manage bot keys for you',
        'mobile.status' => 'Read summarized status for mobile apps',
    ],

    // 授权页的风险档位（low / medium / high）。没写的走核心默认（见 OAuthClients）：
    // 身份类低、联系方式和资料类中、能替用户动手的高。插件补的 scope 默认 high。
    'scope_risks' => [
        'email'     => 'medium',
        'gender'    => 'medium',
        'birthdate' => 'medium',
        'country'   => 'medium',
        'bot.keys'  => 'high',
        'mobile.status' => 'medium',
    ],

    'webauthn_origin' => $brand['base_url'],
    'webauthn_rp_name' => $brand['name'],
];
