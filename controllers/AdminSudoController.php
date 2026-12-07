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
 * 页面只做输入输出，真正的权限、密码复核、命令解析和审计都在 Sudo / Commander 里。
 * 这里的每个方法都要求 admin.access + sudo.access；普通管理员连菜单都看不到。
 */
class AdminSudoController
{
    /** 首次打开终端：欢迎语、提示符、sudo 状态、未完成的二次输入。 */
    public function state(): void
    {
        $admin = self::requireRoot();
        $commander = self::commander($admin);
        $pending = $commander->pending();
        $active = Sudo::active((int)$admin['id']);

        $payload = self::payload($admin, self::promptFor($pending, $admin));
        $payload['banner'] = [
            ['text' => I18n::t('Nomen sudo shell · {:host}', ['host' => Sudo::host()]), 'class' => 'dim'],
            ['text' => I18n::t('Type help for commands. Run sudo to elevate.'), 'class' => 'dim'],
        ];

        $config = Sudo::config();
        $payload['lecture'] = !$active && !empty($config['lecture_once']) && !Sudo::lectureSeen((int)$admin['id']);
        if ($payload['lecture']) {
            $payload['lectureLines'] = self::lectureLines();
        }

        Response::json($payload);
    }

    /** 输入 sudo 密码；成功后如果之前排了一条命令，顺手执行。 */
    public function auth(): void
    {
        $admin = self::requireRoot();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $result = Sudo::start(
            (int)$admin['id'],
            (string)($_POST['password'] ?? ''),
            (string)($_SERVER['REMOTE_ADDR'] ?? '')
        );

        if (empty($result['ok'])) {
            $payload = self::payload($admin, self::passwordPrompt($admin));
            $payload['success'] = false;
            $payload['error'] = (string)($result['error'] ?? 'auth_failed');
            $payload['message'] = (string)($result['message'] ?? '');
            $payload['retryAfter'] = (int)($result['retry_after'] ?? 0);
            $payload['lines'] = [['text' => (string)($result['message'] ?? ''), 'class' => 'err']];

            Response::json($payload);
        }

        $lines = [[
            'text'  => I18n::t('Sudo session opened. You have {:seconds} seconds.', ['seconds' => (int)($result['remaining'] ?? 0)]),
            'class' => 'ok',
        ]];

        // `sudo <command>`：密码过了再跑那条命令
        $pending = Sudo::pending();
        Sudo::setPending(null);
        $prompt = null;

        if (is_array($pending) && ($pending['kind'] ?? '') === 'auth') {
            $line = trim((string)($pending['line'] ?? ''));
            if ($line !== '') {
                $commander = new Commander((int)$admin['id'], (string)$admin['username']);
                $run = $commander->run($line);
                Sudo::setPending($commander->pending());
                $lines = array_merge($lines, (array)$run['lines']);
                $prompt = $run['prompt'];
            }
        }

        $payload = self::payload($admin, $prompt);
        $payload['lines'] = $lines;
        $payload['lecture'] = false;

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
            Response::json(['success' => false, 'message' => I18n::t('This account cannot use sudo.')], 403);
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
        $active = Sudo::active((int)$admin['id']);

        return [
            'success' => true,
            'user'    => (string)$admin['username'],
            'host'    => Sudo::host(),
            'sudo'    => [
                'active'    => $active,
                'remaining' => Sudo::remaining(),
            ],
            'prompt'  => $prompt,
        ];
    }

    private static function promptFor(?array $pending, array $admin): ?array
    {
        if (!is_array($pending)) {
            return null;
        }

        return match ($pending['kind'] ?? '') {
            'auth' => self::passwordPrompt($admin),
            'secret' => ['kind' => 'secret', 'label' => (string)($pending['label'] ?? '')],
            'confirm' => ['kind' => 'confirm', 'label' => (string)($pending['label'] ?? '')],
            default => null,
        };
    }

    private static function passwordPrompt(array $admin): array
    {
        return [
            'kind'  => 'password',
            'label' => I18n::t('[sudo] password for {:user}:', ['user' => (string)$admin['username']]),
        ];
    }

    private static function lectureLines(): array
    {
        return [
            ['text' => I18n::t('We trust you have received the usual lecture from the site administrator.'), 'class' => 'dim'],
            ['text' => I18n::t('It usually boils down to these three things:'), 'class' => 'dim'],
            ['text' => '', 'class' => 'dim'],
            ['text' => I18n::t('#1) Respect the privacy of others.'), 'class' => 'dim'],
            ['text' => I18n::t('#2) Think before you type.'), 'class' => 'dim'],
            ['text' => I18n::t('#3) With great power comes great responsibility.'), 'class' => 'dim'],
        ];
    }
}
