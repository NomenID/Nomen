<?php
namespace Nomen\Controllers;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\I18n;
use Nomen\Src\Response;
use Nomen\Src\Sudo;
use Nomen\Src\Sudo\Commander;

/**
 * 后台 sudo 终端的数据接口。
 *
 * 页面只做输入输出，真正的权限、复核、命令解析和审计都在 Sudo / Commander 里。
 * Web 终端不收密码：`sudo` 给一条 /admin/sudo/authorize 链接，验证页复核完，
 * 终端轮询到 sudo 已开启再把排队的那条命令接着跑。
 * 这里的每个方法都要求 admin.access + sudo.access；普通管理员连菜单都看不到。
 */
class AdminSudoController
{
    /** 首次打开终端 / 轮询：提示符、sudo 状态、待验证的链接。 */
    public function state(): void
    {
        $admin = self::requireRoot();
        $commander = self::commander($admin);

        if (($commander->pending()['kind'] ?? '') === 'auth' && !Sudo::active((int)$admin['id'])) {
            Sudo::requestAuthorize((int)$admin['id']);
        }

        Response::json(self::payload($admin, self::promptFor($commander->pending())));
    }

    /** 验证链接打开时读状态：token 还有效吗、能用哪些方式。 */
    public function authorizeState(): void
    {
        $admin = self::requireRoot();
        $userId = (int)$admin['id'];

        if (Sudo::active($userId)) {
            Response::json(['success' => true, 'active' => true]);
        }

        $request = Sudo::authorizeRequest($userId);
        if ($request === null || !hash_equals((string)$request['token'], (string)($_GET['t'] ?? ''))) {
            Response::json(['success' => false, 'message' => I18n::t('The link expired. Run sudo again.')]);
        }

        Response::json([
            'success' => true,
            'active'  => false,
            'user'    => (string)$admin['username'],
            'host'    => Sudo::host(),
            'methods' => Sudo::authorizeMethods($userId),
        ]);
    }

    /** 验证页提交：TOTP 或密码。 */
    public function authorizeSubmit(): void
    {
        $admin = self::requireRoot();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $result = Sudo::verifyAuthorize(
            (int)$admin['id'],
            (string)($_POST['t'] ?? ''),
            (string)($_POST['method'] ?? ''),
            (string)($_POST['secret'] ?? ''),
            (string)($_SERVER['REMOTE_ADDR'] ?? '')
        );

        if (empty($result['ok'])) {
            Response::json([
                'success'    => false,
                'error'      => (string)($result['error'] ?? 'auth_failed'),
                'message'    => (string)($result['message'] ?? ''),
                'retryAfter' => (int)($result['retry_after'] ?? 0),
            ]);
        }

        Response::json(['success' => true]);
    }

    /** 终端轮询到验证通过后调用：把之前排队的 `sudo <command>` 接着跑。 */
    public function resume(): void
    {
        $admin = self::requireRoot();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $userId = (int)$admin['id'];
        if (!Sudo::active($userId)) {
            Response::json(['success' => false, 'message' => I18n::t('Nomen Sudo Mode is required. Run sudo first.')], 403);
        }

        $lines = [];
        $prompt = null;
        $pending = Sudo::pending();
        Sudo::setPending(null);

        if (is_array($pending) && ($pending['kind'] ?? '') === 'auth') {
            $line = trim((string)($pending['line'] ?? ''));
            if ($line !== '') {
                $commander = new Commander($userId, (string)$admin['username']);
                $run = $commander->run($line);
                Sudo::setPending($commander->pending());
                $lines = (array)$run['lines'];
                $prompt = $run['prompt'];
            }
        }

        if ($lines === []) {
            $lines[] = ['text' => I18n::t('Nomen Sudo Mode: active'), 'class' => 'ok'];
        }

        $payload = self::payload($admin, $prompt);
        $payload['lines'] = $lines;

        Response::json($payload);
    }

    /** 一条普通命令，或者二次输入（confirm / secret）。 */
    public function run(): void
    {
        $admin = self::requireRoot();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $commander = self::commander($admin);
        $result = $commander->run((string)($_POST['command'] ?? ''));
        Sudo::setPending($commander->pending());

        // `sudo` 本身只排队（sudoRequired 为 false），也要把验证链接发出去
        $needsAuth = !empty($result['sudoRequired']) || ($commander->pending()['kind'] ?? '') === 'auth';
        if ($needsAuth && !Sudo::active((int)$admin['id'])) {
            Sudo::requestAuthorize((int)$admin['id']);
        }

        $payload = self::payload($admin, $result['prompt']);
        $payload['lines'] = $result['lines'];
        $payload['clear'] = $result['clear'];
        $payload['close'] = $result['close'];
        $payload['sudoRequired'] = $result['sudoRequired'];

        Response::json($payload);
    }

    /** `sudo -k` 的按钮版本。 */
    public function stop(): void
    {
        self::requireRoot();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        Sudo::stop();
        Response::json(['success' => true]);
    }

    // =============== 内部 ===============

    private static function requireRoot(): array
    {
        $admin = Admin::requireAdmin();
        if (!Sudo::isRoot((int)$admin['id'])) {
            Response::json(['success' => false, 'message' => I18n::t('This account cannot use Nomen Sudo Mode.')], 403);
        }

        return $admin;
    }

    private static function commander(array $admin): Commander
    {
        $commander = new Commander((int)$admin['id'], (string)$admin['username']);
        $commander->setPending(Sudo::pending());

        return $commander;
    }

    private static function payload(array $admin, ?array $prompt): array
    {
        $userId = (int)$admin['id'];
        $active = Sudo::active($userId);
        $request = $active ? null : Sudo::authorizeRequest($userId);

        return [
            'success'     => true,
            'user'        => (string)$admin['username'],
            'host'        => Sudo::host(),
            'sudo'        => ['active' => $active],
            'sudoRequest' => $request === null ? null : [
                'url'     => (string)$request['url'],
                'expires' => (int)$request['expires'],
            ],
            'prompt'      => $prompt,
        ];
    }

    private static function promptFor(?array $pending): ?array
    {
        if (!is_array($pending)) {
            return null;
        }

        return match ($pending['kind'] ?? '') {
            'secret' => ['kind' => 'secret', 'label' => (string)($pending['label'] ?? '')],
            'confirm' => ['kind' => 'confirm', 'label' => (string)($pending['label'] ?? '')],
            default => null,
        };
    }
}
