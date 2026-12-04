<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Controllers;

use Nomen\Src\{
    BotActions,
    BotApprovals,
    BotEvents,
    BotKeys,
    BotScopes,
    Csrf,
    Database,
    Features,
    RateLimiter,
    Response,
    Session,
    Time
};
use PDO;

/**
 * /bot：本站 BotKey 的管理、审批和事件日志。
 *
 * 生态站点的操作不在这里——Space / XCC 自己校验、审批、记日志。
 */
final class BotController
{
    private PDO $db;

    public function __construct()
    {
        if (!Features::enabled('botkeys')) {
            Response::error(404);
        }
        $this->db = Database::getInstance();
    }

    public function index(): void
    {
        $userId = (int)Session::get('user_id');
        $user = $this->user($userId);
        if ($user === null) {
            Response::redirect('/login');
        }

        $audiences = [];
        foreach (BotScopes::catalog() as $id => $meta) {
            $resources = [];
            $resourceError = '';
            if (is_array($meta['resources'] ?? null)) {
                try {
                    $resources = BotScopes::remoteResources($id, $user);
                } catch (\Throwable $e) {
                    $resourceError = $e->getMessage();
                }
            }
            $audiences[$id] = $meta + [
                'resources_list' => $resources,
                'resource_error' => $resourceError,
            ];
        }

        $keys = array_map(
            static fn(array $row): array => BotKeys::publicRow($row),
            BotKeys::listForUser($userId)
        );

        $pending = array_map(
            static fn(array $row): array => BotApprovals::publicRow($row),
            BotApprovals::pendingForUser($userId)
        );

        $events = BotEvents::recentForUser($userId, 30);
        $newKey = (string)(Session::getFlash('bot_new_key') ?: '');
        $newKeyName = (string)(Session::getFlash('bot_new_key_name') ?: '');

        Response::view('bot/index', [
            'title' => 'Bot keys',
            'extraCss' => ['/css/bot.css?v=20261204'],
            'user' => $user,
            'audiences' => $audiences,
            'keys' => $keys,
            'pending' => $pending,
            'events' => $events,
            'newKey' => $newKey,
            'newKeyName' => $newKeyName,
            'ttl' => BotScopes::ttl(),
            'success' => (string)(Session::getFlash('success') ?: ''),
            'error' => (string)(Session::getFlash('error') ?: ''),
        ], 'default');
    }

    public function createKey(): void
    {
        $this->requirePost();
        $userId = (int)Session::get('user_id');
        $user = $this->user($userId);
        if ($user === null) {
            Response::redirect('/login');
        }

        $rate = RateLimiter::check('bot:key:create:' . $userId, 5, 3600);
        if (!$rate['allowed']) {
            Session::flash('error', '创建太频繁，请稍后再试');
            Response::redirect('/bot');
        }

        $scopes = array_values(array_filter((array)($_POST['scopes'] ?? []), 'is_string'));
        $sites = array_values(array_filter((array)($_POST['sites'] ?? []), 'is_string'));

        try {
            $created = BotKeys::create($user, [
                'audience' => (string)($_POST['audience'] ?? BotScopes::LOCAL),
                'name' => (string)($_POST['name'] ?? ''),
                'scopes' => $scopes,
                'resources' => ['sites' => $sites],
                'expires_in_days' => (int)($_POST['expires_in_days'] ?? 30),
            ]);
            Session::flash('bot_new_key', $created['token']);
            Session::flash('bot_new_key_name', (string)$created['key']['name']);
            Session::flash('success', '密钥已创建，关闭页面后不再显示');
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/bot');
    }

    public function revoke(string $uid): void
    {
        $this->requirePost();
        $userId = (int)Session::get('user_id');
        $ok = BotKeys::revoke($userId, $uid);
        Session::flash($ok ? 'success' : 'error', $ok ? '密钥已吊销' : '密钥不存在或已经吊销');

        Response::redirect('/bot');
    }

    public function approval(string $uid): void
    {
        $userId = (int)Session::get('user_id');
        $approval = BotApprovals::findForUser($userId, $uid);
        if ($approval === null) {
            Response::error(404);
        }

        $key = BotKeys::findByUid((string)$approval['key_uid']);

        Response::view('bot/approval', [
            'title' => 'Bot approval',
            'extraCss' => ['/css/bot.css?v=20261204'],
            'approval' => BotApprovals::publicRow($approval, true),
            'key' => $key ? BotKeys::publicRow($key) : null,
            'fresh' => $this->freshAuth(),
            'verifyUrl' => '/login?reauth=1&redirect_to=' . urlencode('/bot/approvals/' . $uid),
            'success' => (string)(Session::getFlash('success') ?: ''),
            'error' => (string)(Session::getFlash('error') ?: ''),
        ], 'default');
    }

    public function decide(string $uid): void
    {
        $this->requirePost();
        $userId = (int)Session::get('user_id');

        if (!$this->freshAuth()) {
            Session::flash('error', '请先重新验证身份');
            Response::redirect('/login?reauth=1&redirect_to=' . urlencode('/bot/approvals/' . $uid));
        }

        $decision = (string)($_POST['decision'] ?? '');
        $approve = $decision === 'approve';
        $result = BotApprovals::decide($uid, $userId, $approve, $this->ip());

        if (!$result['ok']) {
            Session::flash('error', $result['message']);
            Response::redirect('/bot/approvals/' . $uid);
        }

        if ($approve) {
            $approval = BotApprovals::findForUser($userId, $uid);
            if ($approval !== null) {
                $executed = BotActions::executeApproved($approval);
                Session::flash(
                    $executed['ok'] ? 'success' : 'error',
                    $executed['ok'] ? '已批准并执行' : ('已批准，但执行失败：' . (string)($executed['error'] ?? ''))
                );
            }
        } else {
            Session::flash('success', '已拒绝');
        }

        Response::redirect('/bot/approvals/' . $uid);
    }

    private function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            Response::error(405);
        }
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Session::flash('error', '请求无效，请重试');
            Response::redirect('/bot');
        }
    }

    private function freshAuth(): bool
    {
        $stamp = max((int)Session::get('2fa_at', 0), (int)Session::get('auth_at', 0));

        return $stamp > 0 && time() - $stamp <= 600;
    }

    private function user(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, display_name FROM users WHERE id = :id AND status = 1 LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);

        return $stmt->fetch() ?: null;
    }

    private function ip(): string
    {
        return (string)($_SERVER['REMOTE_ADDR'] ?? '');
    }
}
