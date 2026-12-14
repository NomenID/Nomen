<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Controllers\AuthController;
use Nomen\Src\Brand;
use Nomen\Src\Database;
use Nomen\Src\EmailTemplate;
use Nomen\Src\Hooks;
use Nomen\Src\Settings;
use Nomen\Src\UserDeletion;
use Nomen\Src\UserDeletionBlocked;

function hooks_contract_root(): string
{
    return dirname(__DIR__, 2);
}

function hooks_contract_autoload(): string
{
    $root = var_export(hooks_contract_root(), true);

    return <<<PHP
\$root = {$root};
spl_autoload_register(static function (string \$class) use (\$root): void {
    \$map = ['Nomen\\\\Src\\\\' => '/src/', 'Nomen\\\\Controllers\\\\' => '/controllers/'];
    foreach (\$map as \$prefix => \$dir) {
        if (str_starts_with(\$class, \$prefix)) {
            \$file = \$root . \$dir . str_replace('\\\\', '/', substr(\$class, strlen(\$prefix))) . '.php';
            if (is_file(\$file)) {
                require \$file;
            }
            return;
        }
    }
});
PHP;
}

/** 起一个独立 PHP 进程跑脚本，返回 [退出码, 标准输出, 标准错误] */
function hooks_contract_run(string $script): array
{
    $file = sys_get_temp_dir() . '/nomen-hooks-contract-' . bin2hex(random_bytes(4)) . '.php';
    file_put_contents($file, $script);

    try {
        $proc = proc_open(
            [PHP_BINARY, '-d', 'display_errors=1', $file],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (!is_resource($proc)) {
            throw new RuntimeException('无法启动 PHP 子进程');
        }
        $out = (string)stream_get_contents($pipes[1]);
        $err = (string)stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);

        return [$code, $out, $err];
    } finally {
        @unlink($file);
    }
}

test('response.json 的 filter 能改数据并收到状态码和请求上下文', function (): void {
    $script = <<<'PHP'
<?php
namespace Nomen\Src {
    function header(string $value, bool $replace = true, int $code = 0): void { echo "HEADER|{$value}\n"; }
    function http_response_code(?int $code = null): int|bool { echo "STATUS|" . (int)$code . "\n"; return (int)$code; }
}
namespace {
    __AUTOLOAD__
    \Nomen\Src\Hooks::add('response.json', static function ($data, int $status, array $context): array {
        return [
            'hooked' => true,
            'status' => $status,
            'method' => $context['method'],
            'path' => $context['path'],
            'original' => $data,
        ];
    }, 1);
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/api/app/test?x=1';
    \Nomen\Src\Response::json(['ok' => 1], 201);
}
PHP;
    $script = str_replace('__AUTOLOAD__', hooks_contract_autoload(), $script);
    [$code, $out, $err] = hooks_contract_run($script);

    assertSame(0, $code, $err);
    assertTrue(str_contains($out, "STATUS|201\n"), $out);
    assertTrue(str_contains($out, "HEADER|Content-Type: application/json; charset=utf-8\n"), $out);
    $lines = preg_split('/\R/', trim($out)) ?: [];
    $decoded = json_decode((string)end($lines), true);
    assertSame(true, $decoded['hooked'] ?? null);
    assertSame(201, $decoded['status'] ?? null);
    assertSame('POST', $decoded['method'] ?? null);
    assertSame('/api/app/test', $decoded['path'] ?? null);
    assertSame(['ok' => 1], $decoded['original'] ?? null);
});

test('response.redirect 的 filter 能改最终跳转地址', function (): void {
    $script = <<<'PHP'
<?php
namespace Nomen\Src {
    function header(string $value, bool $replace = true, int $code = 0): void { echo "HEADER|{$value}\n"; }
    function http_response_code(?int $code = null): int|bool { echo "STATUS|" . (int)$code . "\n"; return (int)$code; }
}
namespace {
    __AUTOLOAD__
    $seen = null;
    \Nomen\Src\Hooks::add('response.redirect', static function (string $url, int $status, array $context) use (&$seen): string {
        $seen = [$url, $status, $context['method'], $context['path']];
        return 'https://example.test/after-login';
    }, 1);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/login';
    \Nomen\Src\Response::redirect('/dashboard', 303);
}
PHP;
    $script = str_replace('__AUTOLOAD__', hooks_contract_autoload(), $script);
    [$code, $out, $err] = hooks_contract_run($script);

    assertSame(0, $code, $err);
    assertTrue(str_contains($out, "STATUS|303\n"), $out);
    assertTrue(str_contains($out, "HEADER|Location: https://example.test/after-login\n"), $out);
});

test('response.redirect 收到非法返回值时保留原地址', function (): void {
    $script = <<<'PHP'
<?php
namespace Nomen\Src {
    function header(string $value, bool $replace = true, int $code = 0): void { echo "HEADER|{$value}\n"; }
    function http_response_code(?int $code = null): int|bool { return (int)$code; }
}
namespace {
    __AUTOLOAD__
    \Nomen\Src\Hooks::add('response.redirect', static fn() => ['not-a-string'], 1);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/login';
    \Nomen\Src\Response::redirect('/dashboard');
}
PHP;
    $script = str_replace('__AUTOLOAD__', hooks_contract_autoload(), $script);
    [$code, $out, $err] = hooks_contract_run($script);

    assertSame(0, $code, $err);
    assertTrue(str_contains($out, "HEADER|Location: /dashboard\n"), $out);
});

test('view.data 的 filter 能改模板数据并收到模板 / 布局名', function (): void {
    $script = <<<'PHP'
<?php
namespace Nomen\Src {
    function header(string $value, bool $replace = true, int $code = 0): void {}
    function http_response_code(?int $code = null): int|bool { return 200; }
    class Skins {
        public static function template(string $template): ?string { return sys_get_temp_dir() . '/nomen-view-tpl-' . getmypid() . '.php'; }
        public static function layoutFile(string $layout): ?string { return sys_get_temp_dir() . '/nomen-view-layout-' . getmypid() . '.php'; }
    }
    class Meta { public static function setTitle(string $title): void {} }
    class Loading { public static function needed(): bool { return false; } }
}
namespace {
    __AUTOLOAD__
    $tpl = sys_get_temp_dir() . '/nomen-view-tpl-' . getmypid() . '.php';
    $layout = sys_get_temp_dir() . '/nomen-view-layout-' . getmypid() . '.php';
    file_put_contents($tpl, '<?php echo $greeting; ?>');
    file_put_contents($layout, '<main><?php echo $content; ?></main>');
    \Nomen\Src\Hooks::add('view.data', static function (array $data, string $template, string $layout): array {
        $data['greeting'] = $template . '|' . $layout . '|hooked';
        return $data;
    }, 1);
    try {
        \Nomen\Src\Response::view('demo', ['greeting' => 'plain'], 'custom');
    } finally {
        @unlink($tpl);
        @unlink($layout);
    }
}
PHP;
    $script = str_replace('__AUTOLOAD__', hooks_contract_autoload(), $script);
    [$code, $out, $err] = hooks_contract_run($script);

    assertSame(0, $code, $err);
    assertTrue(str_contains($out, 'demo|custom|hooked'), $out);
    assertTrue(!str_contains($out, 'plain'), $out);
});

test('error.page 的 filter 能改写报错页 HTML', function (): void {
    $script = <<<'PHP'
<?php
namespace Nomen\Src {
    function header(string $value, bool $replace = true, int $code = 0): void {}
    function http_response_code(?int $code = null): int|bool { return 404; }
}
namespace {
    __AUTOLOAD__
    \Nomen\Src\Hooks::add('error.page', static function (string $html, int $code, string $message, ?string $id): string {
        return "HOOKED|{$code}|{$message}|" . ($id ?? '') . "\n" . $html;
    }, 1);
    $render = new ReflectionMethod(\Nomen\Src\ErrorPage::class, 'render');
    $render->setAccessible(true);
    $render->invoke(null, 404, 'Missing page', null, null);
}
PHP;
    $script = str_replace('__AUTOLOAD__', hooks_contract_autoload(), $script);
    [$code, $out, $err] = hooks_contract_run($script);

    assertSame(0, $code, $err);
    assertTrue(str_starts_with($out, "HOOKED|404|Missing page|\n"), $out);
    assertTrue(str_contains($out, '404'), $out);
});

test('app.shell.props 的 filter 能改整份 SPA 首屏 props', function (): void {
    $script = <<<'PHP'
<?php
namespace Nomen\Src\Special {
    class Version { public const PROJECT_URL = 'https://example.test'; }
}
namespace Nomen\Controllers {
    class DashboardController { public static function avatarUrlForUser(int $userId): ?string { return '/avatars/x.png'; } }
    class AdminController { public static function isAdminUser(int $userId): bool { return false; } }
}
namespace Nomen\Src {
    class Database {
        public static function getInstance(): object {
            return new class {
                public function prepare(string $sql): object {
                    return new class {
                        public function execute(array $params = []): bool { return true; }
                        public function fetch(): array {
                            return ['id' => 7, 'username' => 'u', 'display_name' => 'U', 'avatar' => 'x.png', 'role' => 'user'];
                        }
                    };
                }
            };
        }
    }
    class NotificationHelper {
        public static function unreadCount(int $userId): int { return 0; }
        public static function latestUnread(int $userId): ?array { return null; }
    }
    class Nav { public static function items(int $userId): array { return []; } }
    class Brand {
        public static function get(string $key, mixed $default = null): mixed {
            return match ($key) {
                'name' => 'TestSite',
                'base_url' => 'https://example.test',
                default => $default,
            };
        }
    }
    class Footer { public static function html(string $where): string { return '<footer></footer>'; } }
    class Csrf { public static function getToken(): string { return 'csrf-token'; } }
    class I18n { public static function registry(): array { return []; } }
}
namespace {
    __AUTOLOAD__
    \Nomen\Src\Hooks::add('app.shell.props', static function (array $props, int $userId, array $page): array {
        $props['hooked'] = [$userId, $page['page'] ?? '', $props['brand']['name'], $props['viewer']['username']];
        return $props;
    }, 1);
    $shell = \Nomen\Src\AppData::shell(7, ['page' => 'dashboard', 'data' => []]);
    echo json_encode($shell, JSON_UNESCAPED_UNICODE);
}
PHP;
    $script = str_replace('__AUTOLOAD__', hooks_contract_autoload(), $script);
    [$code, $out, $err] = hooks_contract_run($script);

    assertSame(0, $code, $err);
    $decoded = json_decode($out, true);
    assertSame([7, 'dashboard', 'TestSite', 'u'], $decoded['hooked'] ?? null);
});

test('email.template.data 的 filter 能改邮件模板数据', function (): void {
    Hooks::add('email.template.data', static function (array $opts, string $locale): array {
        $opts['title'] = 'HOOKED-TITLE';
        return $opts;
    }, 1);

    try {
        $html = EmailTemplate::render(['title' => 'plain title', 'blocks' => []], 'en');
        assertTrue(str_contains($html, 'HOOKED-TITLE'), $html);
        assertTrue(!str_contains($html, 'plain title'), $html);
    } finally {
        Hooks::removeAll('email.template.data');
    }
});

test('brand.data 的 filter 能改品牌配置', function (): void {
    $prop = new ReflectionProperty(Brand::class, 'data');
    $prop->setAccessible(true);
    $before = $prop->getValue();
    $prop->setValue(null, null);

    Hooks::add('brand.data', static function (array $data): array {
        return ['name' => 'HookedBrand'] + $data;
    }, 1);

    try {
        assertSame('HookedBrand', Brand::get('name'));
    } finally {
        Hooks::removeAll('brand.data');
        $prop->setValue(null, $before);
    }
});

test('site.settings.get 的 filter 能改单个站点设置', function (): void {
    $pdo = new PDO('sqlite::memory:');
    $pdo->exec('CREATE TABLE site_settings (k TEXT PRIMARY KEY, v TEXT)');
    $pdo->exec("INSERT INTO site_settings (k, v) VALUES ('demo.key', 'stored')");

    $settingsProp = new ReflectionProperty(Settings::class, 'data');
    $settingsProp->setAccessible(true);
    $beforeSettings = $settingsProp->getValue();
    $settingsProp->setValue(null, null);

    Database::setInstance($pdo);
    Hooks::add('site.settings.get', static function (mixed $value, string $key, mixed $default): ?string {
        return $key === 'demo.key' ? 'hooked' : null;
    }, 1);

    try {
        assertSame('hooked', Settings::get('demo.key', 'fallback'));
        assertSame(null, Settings::get('missing.key'));
    } finally {
        Hooks::removeAll('site.settings.get');
        Database::setInstance(null);
        $settingsProp->setValue(null, $beforeSettings);
    }
});

test('auth.login.accounts 只收到公开字段，可按 id 过滤和重排候选', function (): void {
    $pdo = new PDO('sqlite::memory:');
    Database::setInstance($pdo);

    $seen = null;
    $seenIdentifier = null;
    Hooks::add('auth.login.accounts', static function (array $accounts, string $identifier) use (&$seen, &$seenIdentifier): array {
        $seen = $accounts;
        $seenIdentifier = $identifier;
        return array_merge(array_reverse($accounts), [['id' => 999], ['id' => 2]]);
    }, 1);

    try {
        $controller = new AuthController();
        $method = new ReflectionMethod(AuthController::class, 'filterLoginAccounts');
        $method->setAccessible(true);
        $rows = [
            ['id' => 2, 'username' => 'b', 'password_hash' => 'HASH_B', 'display_name' => 'B', 'email' => 'b@example.test', 'status' => 1, 'role' => 'user', 'email_verified' => 1, 'two_factor_policy' => 'new_device', 'two_factor_disabled' => 0, 'locale' => 'en', 'skin' => ''],
            ['id' => 1, 'username' => 'a', 'password_hash' => 'HASH_A', 'display_name' => 'A', 'email' => 'a@example.test', 'status' => 1, 'role' => 'user', 'email_verified' => 1, 'two_factor_policy' => 'new_device', 'two_factor_disabled' => 0, 'locale' => 'en', 'skin' => ''],
        ];

        $result = $method->invoke($controller, $rows, 'a@example.test');
        assertSame([1, 2], array_column($result, 'id'));
        assertSame('HASH_A', $result[0]['password_hash']);
        assertTrue(!array_key_exists('password_hash', $seen[0]), '插件不该拿到密码哈希');
        assertSame('a@example.test', $seen[1]['email']);
        assertSame('a@example.test', $seenIdentifier, '标识符应通过 hook 参数传入');
    } finally {
        Hooks::removeAll('auth.login.accounts');
        Database::setInstance(null);
    }
});

test('user.delete.pre 返回 block 时抛 UserDeletionBlocked', function (): void {
    Hooks::add('user.delete.pre', static function (array $screen, array $context): array {
        assertSame('admin', $context['source'] ?? null);
        return ['decision' => 'block', 'message' => 'keep this account', 'payload' => []];
    }, 1);

    try {
        $thrown = null;
        try {
            UserDeletion::delete(new PDO('sqlite::memory:'), ['id' => 5, 'username' => 'keep', 'email' => 'k@example.test'], 1, 'admin');
        } catch (UserDeletionBlocked $e) {
            $thrown = $e;
        }
        assertTrue($thrown instanceof UserDeletionBlocked, '应当抛出 UserDeletionBlocked');
        assertSame('keep this account', $thrown->getMessage());
    } finally {
        Hooks::removeAll('user.delete.pre');
    }
});
