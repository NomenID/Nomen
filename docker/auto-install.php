<?php
declare(strict_types=1);

use Nomen\Src\EmailPolicy;
use Nomen\Src\Installer\ConfigFile;
use Nomen\Src\Installer\Database as InstallDb;
use Nomen\Src\Plugins;
use Nomen\Src\Report;

function nomen_env(string $key, string $default = ''): string
{
    $value = getenv($key);

    return $value === false ? $default : trim($value);
}

function nomen_flag(string $key): bool
{
    return in_array(strtolower(nomen_env($key)), ['1', 'true', 'yes', 'on'], true);
}

function nomen_fail(string $message): never
{
    fwrite(STDERR, '[nomen] ' . $message . PHP_EOL);
    exit(1);
}

$root = rtrim(nomen_env('NOMEN_ROOT', '/var/www/html'), '/');
$dataDir = rtrim(nomen_env('NOMEN_DATA', '/var/lib/nomen'), '/');
$configPath = $root . '/config/installed.php';

if (is_file($configPath)) {
    echo '[nomen] already installed', PHP_EOL;
    exit(0);
}

require $root . '/src/bootstrap.php';

$baseUrl = rtrim(nomen_env('APP_URL', 'http://localhost:8080'), '/');
$siteName = nomen_env('BRAND_NAME', 'Nomen');
$supportEmail = nomen_env('SUPPORT_EMAIL');
$adminNotifyEmail = nomen_env('ADMIN_NOTIFY_EMAIL');
$language = nomen_env('APP_LANGUAGE', 'zh-hans');

$languages = require $root . '/locales/languages.php';
$slugs = array_column($languages, 'slug');
if (!in_array($language, $slugs, true)) {
    nomen_fail('APP_LANGUAGE "' . $language . '" is not a known language slug');
}

$driver = strtolower(nomen_env('DB_DRIVER', 'sqlite'));
if (!in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
    nomen_fail('DB_DRIVER must be mysql, mariadb or sqlite');
}

if ($driver === 'sqlite') {
    $db = ['driver' => 'sqlite', 'path' => nomen_env('DB_PATH', $dataDir . '/nomen.sqlite')];
} else {
    $db = [
        'driver' => $driver,
        'host' => nomen_env('DB_HOST', '127.0.0.1'),
        'port' => (int)nomen_env('DB_PORT', '3306'),
        'name' => nomen_env('DB_NAME', 'nomen'),
        'user' => nomen_env('DB_USER', 'nomen'),
        'pass' => nomen_env('DB_PASS'),
    ];
}

$username = nomen_env('NOMEN_ADMIN_USER', 'admin');
if (!preg_match('/^[a-z0-9_]{3,32}$/', $username)) {
    nomen_fail('NOMEN_ADMIN_USER must be 3-32 lowercase letters, digits or underscores');
}

$email = nomen_env('NOMEN_ADMIN_EMAIL', 'admin@nomenid.org');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    nomen_fail('NOMEN_ADMIN_EMAIL is not a valid email address');
}
if (EmailPolicy::isBlocked($email)) {
    nomen_fail('NOMEN_ADMIN_EMAIL is not accepted: ' . EmailPolicy::REJECT_MESSAGE);
}

$password = nomen_env('NOMEN_ADMIN_PASSWORD');
$generated = false;
if ($password === '') {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    do {
        $password = '';
        for ($i = 0; $i < 16; $i++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
    } while (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password));
    $generated = true;
}
if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    nomen_fail('NOMEN_ADMIN_PASSWORD must be at least 8 characters and contain letters and digits');
}

$pepper = bin2hex(random_bytes(32));

try {
    $pdo = InstallDb::connect($db, $driver !== 'sqlite');

    if (InstallDb::tables($pdo) !== []) {
        nomen_fail('the database already has tables; remove the data volume or set NOMEN_AUTO_INSTALL=0');
    }

    InstallDb::importSchema($pdo, $pdo->dialect()->schemaFile($root));
    InstallDb::markMigrationsApplied($pdo, $root . '/database/migrations');
    InstallDb::createAdmin($pdo, $username, $email, $password, $pepper);
} catch (PDOException $e) {
    nomen_fail('database error: ' . $e->getMessage());
}

$requestedPlugins = array_filter(array_map('trim', explode(',', nomen_env('NOMEN_PLUGINS', 'open-platform,pages,qr-login'))));
$availablePlugins = array_keys(Plugins::all());
$enabledPlugins = array_values(array_intersect($requestedPlugins, $availablePlugins));

$config = [
    'app' => [
        'name' => $siteName,
        'base_url' => $baseUrl,
        'support_email' => $supportEmail,
        'admin_notify_email' => $adminNotifyEmail,
        'logo' => '',
        'language_default' => $language,
        'language_allow_switch' => true,
        'features' => [
            'guardians' => nomen_flag('FEATURE_GUARDIANS'),
            'country' => nomen_flag('FEATURE_COUNTRY'),
        ],
    ],
    'pepper' => $pepper,
    'secret' => bin2hex(random_bytes(32)),
    'db' => $db,
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 1, 'password' => ''],
    'smtp' => [
        'host' => nomen_env('SMTP_HOST'),
        'port' => (int)nomen_env('SMTP_PORT', '587'),
        'username' => nomen_env('SMTP_USERNAME'),
        'password' => nomen_env('SMTP_PASSWORD'),
        'encryption' => nomen_env('SMTP_ENCRYPTION', 'tls'),
        'from_email' => nomen_env('SMTP_FROM_EMAIL'),
        'from_name' => nomen_env('SMTP_FROM_NAME', $siteName),
    ],
];

$installedContent = ConfigFile::render($config);
$pluginsContent = "<?php\nreturn [\n    // plugins/ 下的目录名。装插件不用改代码，改这里就行。\n"
    . "    'enabled' => [" . implode(', ', array_map(
        static fn(string $slug): string => "'" . addslashes($slug) . "'",
        $enabledPlugins
    )) . "],\n];\n";

if (@file_put_contents($configPath, $installedContent) === false) {
    nomen_fail('could not write ' . $configPath);
}
@chmod($configPath, 0640);
if (@file_put_contents($root . '/config/plugins.php', $pluginsContent) === false) {
    nomen_fail('could not write ' . $root . '/config/plugins.php');
}

@mkdir($dataDir, 0775, true);
@file_put_contents($dataDir . '/installed.php', $installedContent);
@chmod($dataDir . '/installed.php', 0600);
@file_put_contents($dataDir . '/plugins.php', $pluginsContent);
if ($generated) {
    @file_put_contents($dataDir . '/admin-password.txt', $password . PHP_EOL);
    @chmod($dataDir . '/admin-password.txt', 0600);
}

Report::install($baseUrl);

echo '[nomen] installed', PHP_EOL;
echo '[nomen] site: ' . $baseUrl, PHP_EOL;
echo '[nomen] admin: ' . $username . ' <' . $email . '>', PHP_EOL;
if ($generated) {
    echo '[nomen] generated admin password: ' . $password, PHP_EOL;
    echo '[nomen] saved to ' . $dataDir . '/admin-password.txt', PHP_EOL;
}
echo '[nomen] enabled plugins: ' . ($enabledPlugins === [] ? '(none)' : implode(', ', $enabledPlugins)), PHP_EOL;
