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
    AppData,
    BotActions,
    BotApprovals,
    BotKeys,
    Csrf,
    Database,
    Features,
    RateLimiter,
    Response,
    Session
};
use PDO;

/**
 * /settings/bot：本站 BotKey 的管理、审批和事件日志。
 *
 * 页面是应用区 SPA 的一个子页（数据在 AppData::bot），这里是壳 + 动作端点。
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
        if ($this->user($userId) === null) {
            Response::redirect('/login');
            return;
        }

        $appProps = AppData::shell($userId, AppData::bot($userId));
        Response::view('app-shell', ['appProps' => $appProps, 'title' => t('Bot keys')], 'app');
    }

    public function createKey(): void
    {
        $this->requirePost();

        $userId = (int)Session::get('user_id');
        $user = $this->user($userId);
        if ($user === null) {
            Response::redirect('/login');
            return;
        }

        $rate = RateLimiter::check('bot:key:create:' . $userId, 5, 3600);
        if (!$rate['allowed']) {
            $this->fail('创建太频繁，请稍后再试');
            return;
        }

        try {
            $created = BotKeys::create($user, $this->input());
        } catch (\InvalidArgumentException $e) {
            $this->fail($e->getMessage());
            return;
        }

        Session::flash('bot_new_key', $created['token']);
        Session::flash('bot_new_key_name', (string)$created['key']['name']);

        $this->ok('密钥已创建，关闭页面后不再显示', [
            'token' => $created['token'],
            'key' => $created['key'],
        ]);
    }

    public function update(string $uid): void
    {
        $this->requirePost();
        $userId = (int)Session::get('user_id');

        $rate = RateLimiter::check('bot:key:update:' . $userId, 30, 3600);
        if (!$rate['allowed']) {
            $this->fail('修改太频繁，请稍后再试');
            return;
        }

        try {
            $key = BotKeys::update($userId, $uid, $this->input());
        } catch (\InvalidArgumentException $e) {
            $this->fail($e->getMessage());
            return;
        }

        $this->ok('已保存', ['key' => $key]);
    }

    public function revoke(string $uid): void
    {
        $this->requirePost();
        $userId = (int)Session::get('user_id');

        $ok = BotKeys::revoke($userId, $uid);
        if (!$ok) {
            $this->fail('密钥不存在或已经吊销');
            return;
        }

        $this->ok('密钥已吊销');
    }

    public function delete(string $uid): void
    {
        $this->requirePost();
        $userId = (int)Session::get('user_id');

        try {
            BotKeys::delete($userId, $uid);
        } catch (\InvalidArgumentException $e) {
            $this->fail($e->getMessage());
            return;
        }

        $this->ok('密钥已删除');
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
            'extraCss' => ['/css/bot.css?v=20261205'],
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

    /** 网页提交的 payload 是一段 JSON；OAuth 之外的老表单也能直接用 $_POST */
    private function input(): array
    {
        if (isset($_POST['payload'])) {
            $data = json_decode((string)$_POST['payload'], true);
            if (is_array($data)) {
                return $data;
            }
        }

        return $_POST;
    }

    private function ok(string $message, array $data = []): void
    {
        if ($this->isAjax()) {
            Response::json(['success' => true, 'message' => $message, 'data' => $data]);
            return;
        }

        Session::flash('success', $message);
        Response::redirect('/settings/bot');
    }

    private function fail(string $message): void
    {
        if ($this->isAjax()) {
            Response::json(['success' => false, 'message' => $message]);
            return;
        }

        Session::flash('error', $message);
        Response::redirect('/settings/bot');
    }

    private function isAjax(): bool
    {
        return strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }

    private function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            Response::error(405);
        }
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            $this->fail('请求无效，请重试');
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
