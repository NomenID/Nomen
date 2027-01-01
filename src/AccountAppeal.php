<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

final class AccountAppeal
{
    public const MESSAGE_MAX = 2000;
    public const BLOCK_REASON_MAX = 500;

    /** @var string[] */
    private const ACTIVE_STATUSES = ['pending'];

    public static function latestFor(int $userId, ?string $since = null): ?array
    {
        $sql = 'SELECT id, unid, user_id, message, status, admin_reply, reviewed_by, reviewed_at,
                       last_message_at, created_at
                  FROM account_appeals
                 WHERE user_id = :u';
        $params = [':u' => $userId];
        if ($since !== null && $since !== '') {
            $sql .= ' AND created_at >= :since';
            $params[':since'] = $since;
        }
        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT 1';

        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function pendingFor(int $userId): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT id, unid, user_id, message, status, admin_reply, reviewed_by, reviewed_at,
                    last_message_at, created_at
               FROM account_appeals
              WHERE user_id = :u AND status = \'pending\'
              ORDER BY id DESC
              LIMIT 1'
        );
        $stmt->execute([':u' => $userId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function normalizeMessage(string $message): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $message));
    }

    /**
     * @return array{ok: bool, error: string, appeal_id?: int, unid?: string}
     */
    public static function submit(int $userId, string $message, string $ip, string $userAgent): array
    {
        $db = Database::getInstance();
        $dialect = Database::dialectFor($db);
        $now = $dialect->now();

        $db->beginTransaction();
        try {
            $user = self::lockedUser($db, $dialect, $userId);
            if ($user === null) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'user'];
            }
            if ((int)$user['status'] === 1) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'status'];
            }
            if (($user['appeal_blocked_at'] ?? null) !== null) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'blocked'];
            }
            if (self::pendingFor($userId) !== null) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'pending'];
            }

            self::throwIfBlocked(SecurityScreen::check('account.appeal.submit.pre', [
                'user'         => self::hookUser($user),
                'message'      => $message,
                'ip'           => $ip,
                'user_agent'   => $userAgent,
            ]));

            $unid = Unid::generate();
            $db->prepare(
                'INSERT INTO account_appeals
                    (unid, user_id, message, status, ip_address, user_agent, created_at, last_message_at)
                 VALUES (:unid, :u, :m, \'pending\', :ip, :ua, ' . $now . ', ' . $now . ')'
            )->execute([
                ':unid' => $unid,
                ':u'    => $userId,
                ':m'    => $message,
                ':ip'   => $ip !== '' ? $ip : null,
                ':ua'   => $userAgent !== '' ? $userAgent : null,
            ]);

            $id = (int)$db->lastInsertId();
            $db->commit();

            Hooks::run('account.appeal.submitted', [$id, $userId, $unid]);

            return ['ok' => true, 'error' => '', 'appeal_id' => $id, 'unid' => $unid];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * 用户在当前工单里继续回复。消息数按「上一轮管理员回复之后的用户消息」计算。
     *
     * @return array{ok: bool, error: string, message_id?: int}
     */
    public static function reply(
        string $appealUnid,
        int $userId,
        string $message,
        string $ip,
        string $userAgent
    ): array {
        $db = Database::getInstance();
        $dialect = Database::dialectFor($db);
        $now = $dialect->now();

        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'SELECT * FROM account_appeals WHERE unid = :unid AND user_id = :u' . $dialect->forUpdate()
            );
            $stmt->execute([':unid' => $appealUnid, ':u' => $userId]);
            $appeal = $stmt->fetch();
            if (!is_array($appeal)) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'notfound'];
            }
            if (!in_array((string)$appeal['status'], self::ACTIVE_STATUSES, true)) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'status'];
            }

            $user = self::lockedUser($db, $dialect, $userId);
            if ($user === null) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'user'];
            }
            if ((int)$user['status'] === 1) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'status'];
            }
            if (($user['appeal_blocked_at'] ?? null) !== null) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'blocked'];
            }
            if (!AccountPolicy::appealUserReplies()) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'disabled'];
            }

            $limit = self::messageLimit($userId, (int)$appeal['id']);
            $used = self::roundUsed((int)$appeal['id']);
            if ($limit > 0 && $used >= $limit) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'limit'];
            }

            self::throwIfBlocked(SecurityScreen::check('account.appeal.reply.pre', [
                'user'       => self::hookUser($user),
                'appeal'     => self::hookAppeal($appeal),
                'message'    => $message,
                'limit'      => $limit,
                'used'       => $used,
                'ip'         => $ip,
                'user_agent' => $userAgent,
            ]));

            $messageUnid = Unid::generate();
            $db->prepare(
                'INSERT INTO account_appeal_messages
                    (unid, appeal_id, user_id, author_type, author_id, author_name, body, ip_address, user_agent, created_at)
                 VALUES (:unid, :appeal, :u, \'user\', :author, :name, :body, :ip, :ua, ' . $now . ')'
            )->execute([
                ':unid'   => $messageUnid,
                ':appeal' => (int)$appeal['id'],
                ':u'      => $userId,
                ':author' => $userId,
                ':name'   => (string)$user['username'],
                ':body'   => $message,
                ':ip'     => $ip !== '' ? $ip : null,
                ':ua'     => $userAgent !== '' ? $userAgent : null,
            ]);
            $messageId = (int)$db->lastInsertId();

            $db->prepare(
                'UPDATE account_appeals SET last_message_at = ' . $now . ' WHERE id = :id'
            )->execute([':id' => (int)$appeal['id']]);

            $db->commit();

            Hooks::run('account.appeal.replied', [(int)$appeal['id'], $userId, $messageId, $message]);

            return ['ok' => true, 'error' => '', 'message_id' => $messageId];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * 管理员在工单里发消息，不改变工单状态。管理员可以一直发，用户下一轮额度从此重置。
     *
     * @return array{ok: bool, error: string, message_id?: int}
     */
    public static function adminReply(
        int $appealId,
        int $adminId,
        string $message,
        string $adminName = '',
        string $ip = '',
        string $userAgent = ''
    ): array {
        $db = Database::getInstance();
        $dialect = Database::dialectFor($db);
        $now = $dialect->now();
        $adminName = $adminName !== '' ? $adminName : self::adminUsername($adminId);

        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT * FROM account_appeals WHERE id = :id' . $dialect->forUpdate());
            $stmt->execute([':id' => $appealId]);
            $appeal = $stmt->fetch();
            if (!is_array($appeal)) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'notfound'];
            }
            if (!in_array((string)$appeal['status'], self::ACTIVE_STATUSES, true)) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'status'];
            }

            $user = self::lockedUser($db, $dialect, (int)$appeal['user_id']);
            if ($user === null) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'user'];
            }

            self::throwIfBlocked(SecurityScreen::check('account.appeal.admin_reply.pre', [
                'appeal'         => self::hookAppeal($appeal),
                'user'           => self::hookUser($user),
                'admin_id'       => $adminId,
                'admin_username' => $adminName,
                'message'        => $message,
                'ip'             => $ip !== '' ? $ip : (string)($_SERVER['REMOTE_ADDR'] ?? ''),
                'user_agent'     => $userAgent !== '' ? $userAgent : (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
            ]));

            $messageId = self::insertMessage(
                $db,
                $now,
                (int)$appeal['id'],
                (int)$appeal['user_id'],
                'admin',
                $adminId,
                $adminName,
                $message,
                $ip,
                $userAgent
            );
            self::touch($db, $now, (int)$appeal['id']);

            $db->commit();

            Hooks::run('account.appeal.admin_replied', [$appealId, $adminId, $messageId, $message]);

            return ['ok' => true, 'error' => '', 'message_id' => $messageId];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * 管理员内部备注：只给后台看，不计入用户额度，也不会重置用户的轮次。
     *
     * @return array{ok: bool, error: string, message_id?: int}
     */
    public static function addNote(int $appealId, int $adminId, string $note, string $adminName = ''): array
    {
        $db = Database::getInstance();
        $dialect = Database::dialectFor($db);
        $now = $dialect->now();
        $adminName = $adminName !== '' ? $adminName : self::adminUsername($adminId);

        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT * FROM account_appeals WHERE id = :id' . $dialect->forUpdate());
            $stmt->execute([':id' => $appealId]);
            $appeal = $stmt->fetch();
            if (!is_array($appeal)) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'notfound'];
            }

            $messageId = self::insertMessage(
                $db,
                $now,
                (int)$appeal['id'],
                (int)$appeal['user_id'],
                'note',
                $adminId,
                $adminName,
                $note,
                '',
                ''
            );
            self::touch($db, $now, (int)$appeal['id']);

            $db->commit();

            Hooks::run('account.appeal.note_added', [$appealId, $adminId, $messageId, $note]);

            return ['ok' => true, 'error' => '', 'message_id' => $messageId];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<string,mixed>|null null when the appeal is missing or no longer pending
     */
    public static function approve(int $appealId, int $adminId, string $reply = '', string $adminName = ''): ?array
    {
        $action = 'approve';
        $db = Database::getInstance();
        $dialect = Database::dialectFor($db);
        $now = $dialect->now();
        $reply = trim($reply);
        $adminName = $adminName !== '' ? $adminName : self::adminUsername($adminId);

        $db->beginTransaction();
        try {
            $appeal = self::lockedAppeal($db, $dialect, $appealId);
            if ($appeal === null || (string)$appeal['status'] !== 'pending') {
                $db->rollBack();
                return null;
            }
            $user = self::lockedUser($db, $dialect, (int)$appeal['user_id']);
            if ($user === null) {
                $db->rollBack();
                return null;
            }

            self::throwIfBlocked(SecurityScreen::check('account.appeal.review.pre', [
                'action'         => $action,
                'appeal'         => self::hookAppeal($appeal),
                'user'           => self::hookUser($user),
                'admin_id'       => $adminId,
                'admin_username' => $adminName,
                'reply'          => $reply,
                'ip'             => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
                'user_agent'     => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
            ]));

            self::finishAppeal($db, $now, $appeal, $action, $adminId, $reply, $adminName);

            // 这里只更新账号；account.enabled 等事务提交后再发，避免回滚后插件已经收到事件
            AccountStatus::enable((int)$appeal['user_id'], $adminId, 'appeal', false);

            $db->prepare(
                'UPDATE account_appeals
                    SET status = \'approved\', reviewed_by = :by, reviewed_at = ' . $now . '
                  WHERE user_id = :u AND status = \'pending\''
            )->execute([
                ':by' => $adminId,
                ':u'  => (int)$appeal['user_id'],
            ]);

            $db->commit();

            Hooks::run('account.enabled', [(int)$appeal['user_id'], $adminId, 'appeal']);
            Hooks::run('account.appeal.approved', [$appealId, (int)$appeal['user_id'], $adminId, $reply]);

            return $appeal;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<string,mixed>|null null when the appeal is missing or no longer pending
     */
    public static function reject(int $appealId, int $adminId, string $reply = '', string $adminName = ''): ?array
    {
        return self::finishLocked($appealId, $adminId, $reply, 'reject', $adminName);
    }

    /**
     * 关闭工单：只结束当前工单，不恢复账号，也不阻止用户之后另开新工单。
     *
     * @return array<string,mixed>|null null when the appeal is missing or no longer pending
     */
    public static function close(int $appealId, int $adminId, string $reply = '', string $adminName = ''): ?array
    {
        return self::finishLocked($appealId, $adminId, $reply, 'close', $adminName);
    }

    /**
     * @return array<string,mixed>|null
     */
    private static function finishLocked(
        int $appealId,
        int $adminId,
        string $reply,
        string $action,
        string $adminName
    ): ?array {
        $db = Database::getInstance();
        $dialect = Database::dialectFor($db);
        $now = $dialect->now();
        $reply = trim($reply);
        $adminName = $adminName !== '' ? $adminName : self::adminUsername($adminId);

        $db->beginTransaction();
        try {
            $appeal = self::lockedAppeal($db, $dialect, $appealId);
            if ($appeal === null || (string)$appeal['status'] !== 'pending') {
                $db->rollBack();
                return null;
            }
            $user = self::lockedUser($db, $dialect, (int)$appeal['user_id']);
            if ($user === null) {
                $db->rollBack();
                return null;
            }

            self::throwIfBlocked(SecurityScreen::check('account.appeal.review.pre', [
                'action'         => $action,
                'appeal'         => self::hookAppeal($appeal),
                'user'           => self::hookUser($user),
                'admin_id'       => $adminId,
                'admin_username' => $adminName,
                'reply'          => $reply,
                'ip'             => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
                'user_agent'     => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
            ]));

            self::finishAppeal($db, $now, $appeal, $action, $adminId, $reply, $adminName);

            $db->commit();

            if ($action === 'reject') {
                Hooks::run('account.appeal.rejected', [
                    $appealId,
                    (int)$appeal['user_id'],
                    $adminId,
                    $reply,
                ]);
            } else {
                Hooks::run('account.appeal.closed', [
                    $appealId,
                    (int)$appeal['user_id'],
                    $adminId,
                    $reply,
                ]);
            }

            return $appeal;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * 在已加锁的事务里写入最终状态和可选的最终回复。
     *
     * @param array<string, mixed> $appeal
     */
    private static function finishAppeal(
        \PDO $db,
        string $now,
        array $appeal,
        string $action,
        int $adminId,
        string $reply,
        string $adminName
    ): void {
        $status = match ($action) {
            'approve' => 'approved',
            'reject'  => 'rejected',
            'close'   => 'closed',
            default   => throw new \InvalidArgumentException('Unknown appeal action'),
        };

        $db->prepare(
            'UPDATE account_appeals
                SET status = :status, admin_reply = :r, reviewed_by = :by, reviewed_at = ' . $now . '
              WHERE id = :id AND status = \'pending\''
        )->execute([
            ':status' => $status,
            ':r'      => $reply !== '' ? $reply : null,
            ':by'     => $adminId,
            ':id'     => (int)$appeal['id'],
        ]);

        if ($reply !== '') {
            self::insertMessage(
                $db,
                $now,
                (int)$appeal['id'],
                (int)$appeal['user_id'],
                'admin',
                $adminId,
                $adminName,
                $reply,
                '',
                ''
            );
            self::touch($db, $now, (int)$appeal['id']);
        }
    }

    public static function closePendingOnEnable(int $userId, ?int $adminId = null): void
    {
        $db = Database::getInstance();
        $now = Database::dialectFor($db)->now();

        $db->prepare(
            'UPDATE account_appeals
                SET status = \'approved\', reviewed_by = :by, reviewed_at = ' . $now . '
              WHERE user_id = :u AND status = \'pending\''
        )->execute([
            ':by' => $adminId,
            ':u'  => $userId,
        ]);
    }

    /**
     * 停止接受这个账号的申诉，直到管理员手动解除。已有工单保持现状，管理员仍可处理。
     *
     * @return bool false when the user does not exist
     */
    public static function block(int $userId, int $adminId, string $reason, string $adminName = ''): bool
    {
        $db = Database::getInstance();
        $dialect = Database::dialectFor($db);
        $user = self::lockedUser($db, $dialect, $userId);
        if ($user === null) {
            return false;
        }
        $adminName = $adminName !== '' ? $adminName : self::adminUsername($adminId);
        $now = $dialect->now();

        self::throwIfBlocked(SecurityScreen::check('account.appeal.block.pre', [
            'user'           => self::hookUser($user),
            'admin_id'       => $adminId,
            'admin_username' => $adminName,
            'reason'         => $reason,
            'ip'             => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent'     => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        ]));

        $db->prepare(
            'UPDATE users
                SET appeal_blocked_at = ' . $now . ', appeal_blocked_by = :by, appeal_block_reason = :reason
              WHERE id = :id'
        )->execute([
            ':by'     => $adminId,
            ':reason' => $reason !== '' ? $reason : null,
            ':id'     => $userId,
        ]);

        Hooks::run('account.appeal.blocked', [$userId, $adminId, $reason]);

        return true;
    }

    public static function unblock(int $userId, int $adminId): bool
    {
        $db = Database::getInstance();
        $dialect = Database::dialectFor($db);
        $user = self::lockedUser($db, $dialect, $userId);
        if ($user === null) {
            return false;
        }

        $stmt = $db->prepare(
            'UPDATE users
                SET appeal_blocked_at = NULL, appeal_blocked_by = NULL, appeal_block_reason = NULL
              WHERE id = :id'
        );
        $stmt->execute([':id' => $userId]);

        if ($stmt->rowCount() > 0) {
            Hooks::run('account.appeal.unblocked', [$userId, $adminId]);
        }

        return true;
    }

    /**
     * 当前这一轮已经用掉多少条用户消息；首次提交本身算 1 条，管理员回复后重新计数。
     */
    public static function roundUsed(int $appealId): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT MAX(id) FROM account_appeal_messages
              WHERE appeal_id = :id AND author_type = \'admin\''
        );
        $stmt->execute([':id' => $appealId]);
        $lastAdmin = $stmt->fetchColumn();

        if ($lastAdmin === null || $lastAdmin === false || (int)$lastAdmin <= 0) {
            $stmt = $db->prepare(
                'SELECT COUNT(*) FROM account_appeal_messages
                  WHERE appeal_id = :id AND author_type = \'user\''
            );
            $stmt->execute([':id' => $appealId]);

            return 1 + (int)$stmt->fetchColumn();
        }

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM account_appeal_messages
              WHERE appeal_id = :id AND author_type = \'user\' AND id > :last'
        );
        $stmt->execute([':id' => $appealId, ':last' => (int)$lastAdmin]);

        return (int)$stmt->fetchColumn();
    }

    public static function messageLimit(int $userId, int $appealId): int
    {
        $limit = AccountPolicy::appealMessageLimit();
        $filtered = Hooks::filter('account.appeal.limit', $limit, $userId, $appealId);

        return max(0, (int)$filtered);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function threadFor(array $appeal, bool $includeNotes = true): array
    {
        return self::buildThread(
            $appeal,
            self::messagesFor((int)$appeal['id'], $includeNotes)
        );
    }

    /**
     * @param array<int, array<string, mixed>> $appeals
     * @return array<int, array<int, array<string, mixed>>> appeal id => messages
     */
    public static function threadsFor(array $appeals, bool $includeNotes = true): array
    {
        if ($appeals === []) {
            return [];
        }

        $ids = array_values(array_unique(array_map(
            static fn(array $appeal): int => (int)$appeal['id'],
            $appeals
        )));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = 'SELECT id, unid, appeal_id, user_id, author_type, author_id, author_name,
                       body, ip_address, user_agent, created_at
                  FROM account_appeal_messages
                 WHERE appeal_id IN (' . $placeholders . ')';
        if (!$includeNotes) {
            $sql .= ' AND author_type <> \'note\'';
        }
        $sql .= ' ORDER BY id ASC';

        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($ids);
        $grouped = [];
        foreach ($stmt->fetchAll() as $message) {
            $grouped[(int)$message['appeal_id']][] = $message;
        }

        $threads = [];
        foreach ($appeals as $appeal) {
            $threads[(int)$appeal['id']] = self::buildThread(
                $appeal,
                $grouped[(int)$appeal['id']] ?? []
            );
        }

        return $threads;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function messagesFor(int $appealId, bool $includeNotes = true): array
    {
        $sql = 'SELECT id, unid, appeal_id, user_id, author_type, author_id, author_name,
                       body, ip_address, user_agent, created_at
                  FROM account_appeal_messages
                 WHERE appeal_id = :id';
        if (!$includeNotes) {
            $sql .= ' AND author_type <> \'note\'';
        }
        $sql .= ' ORDER BY id ASC';

        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute([':id' => $appealId]);

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $appeal
     * @param array<int, array<string, mixed>> $messages
     * @return array<int, array<string, mixed>>
     */
    private static function buildThread(array $appeal, array $messages): array
    {
        $entries = [[
            'id'          => null,
            'unid'        => '',
            'appeal_id'   => (int)$appeal['id'],
            'user_id'     => (int)$appeal['user_id'],
            'author_type' => 'user',
            'author_id'   => (int)$appeal['user_id'],
            'author_name' => (string)($appeal['username'] ?? ''),
            'body'        => (string)($appeal['message'] ?? ''),
            'ip_address'  => $appeal['ip_address'] ?? null,
            'user_agent'  => $appeal['user_agent'] ?? null,
            'created_at'  => (string)($appeal['created_at'] ?? ''),
            'initial'     => true,
        ]];

        $hasAdmin = false;
        foreach ($messages as $message) {
            if ((string)($message['author_type'] ?? '') === 'admin') {
                $hasAdmin = true;
            }
            $entries[] = $message;
        }

        // 升级前的旧工单只有 admin_reply 一列，没有消息行；补成一条历史回复展示。
        $legacyReply = trim((string)($appeal['admin_reply'] ?? ''));
        if (!$hasAdmin && $legacyReply !== '') {
            $entries[] = [
                'id'          => null,
                'unid'        => '',
                'appeal_id'   => (int)$appeal['id'],
                'user_id'     => (int)$appeal['user_id'],
                'author_type' => 'admin',
                'author_id'   => $appeal['reviewed_by'] ?? null,
                'author_name' => '',
                'body'        => $legacyReply,
                'ip_address'  => null,
                'user_agent'  => null,
                'created_at'  => (string)($appeal['reviewed_at'] ?? $appeal['created_at'] ?? ''),
                'legacy'      => true,
            ];
        }

        usort($entries, static function (array $a, array $b): int {
            $ta = (string)($a['created_at'] ?? '');
            $tb = (string)($b['created_at'] ?? '');
            if ($ta !== $tb) {
                return $ta <=> $tb;
            }
            if (!empty($a['initial'])) {
                return -1;
            }
            if (!empty($b['initial'])) {
                return 1;
            }

            return (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0);
        });

        return $entries;
    }

    /** @param array<string, mixed> $user */
    private static function insertMessage(
        \PDO $db,
        string $now,
        int $appealId,
        int $userId,
        string $authorType,
        int $authorId,
        string $authorName,
        string $body,
        string $ip,
        string $userAgent
    ): int {
        $unid = Unid::generate();
        $db->prepare(
            'INSERT INTO account_appeal_messages
                (unid, appeal_id, user_id, author_type, author_id, author_name, body, ip_address, user_agent, created_at)
             VALUES (:unid, :appeal, :u, :type, :author, :name, :body, :ip, :ua, ' . $now . ')'
        )->execute([
            ':unid'   => $unid,
            ':appeal' => $appealId,
            ':u'      => $userId,
            ':type'   => $authorType,
            ':author' => $authorId > 0 ? $authorId : null,
            ':name'   => $authorName !== '' ? $authorName : null,
            ':body'   => $body,
            ':ip'     => $ip !== '' ? $ip : null,
            ':ua'     => $userAgent !== '' ? $userAgent : null,
        ]);

        return (int)$db->lastInsertId();
    }

    private static function touch(\PDO $db, string $now, int $appealId): void
    {
        $db->prepare('UPDATE account_appeals SET last_message_at = ' . $now . ' WHERE id = :id')
            ->execute([':id' => $appealId]);
    }

    /** @return array<string, mixed>|null */
    private static function lockedAppeal(\PDO $db, object $dialect, int $appealId): ?array
    {
        $stmt = $db->prepare('SELECT * FROM account_appeals WHERE id = :id' . $dialect->forUpdate());
        $stmt->execute([':id' => $appealId]);
        $appeal = $stmt->fetch();

        return is_array($appeal) ? $appeal : null;
    }

    /** @return array<string, mixed>|null */
    private static function lockedUser(\PDO $db, object $dialect, int $userId): ?array
    {
        $stmt = $db->prepare(
            'SELECT id, unid, username, email, role, status, disabled_reason, disabled_note,
                    disabled_at, appeal_blocked_at
               FROM users WHERE id = :id' . $dialect->forUpdate()
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        return is_array($user) ? $user : null;
    }

    /** @param array<string, mixed> $user */
    private static function hookUser(array $user): array
    {
        return [
            'id'               => (int)$user['id'],
            'unid'             => (string)($user['unid'] ?? ''),
            'username'         => (string)($user['username'] ?? ''),
            'email'            => (string)($user['email'] ?? ''),
            'role'             => (string)($user['role'] ?? ''),
            'status'           => (int)($user['status'] ?? 0),
            'disabled_reason'  => $user['disabled_reason'] ?? null,
            'disabled_note'    => $user['disabled_note'] ?? null,
            'disabled_at'      => $user['disabled_at'] ?? null,
            'appeal_blocked_at'=> $user['appeal_blocked_at'] ?? null,
        ];
    }

    /** @param array<string, mixed> $appeal */
    private static function hookAppeal(array $appeal): array
    {
        return [
            'id'         => (int)$appeal['id'],
            'unid'       => (string)($appeal['unid'] ?? ''),
            'user_id'    => (int)($appeal['user_id'] ?? 0),
            'status'     => (string)($appeal['status'] ?? ''),
            'message'    => (string)($appeal['message'] ?? ''),
            'created_at' => (string)($appeal['created_at'] ?? ''),
        ];
    }

    /** @param array<string, mixed>|null $screen */
    private static function throwIfBlocked(?array $screen): void
    {
        if ($screen !== null) {
            throw new AccountBlocked(
                SecurityScreen::message($screen, I18n::t('Blocked by a security policy'))
            );
        }
    }

    private static function adminUsername(int $adminId): string
    {
        if ($adminId <= 0) {
            return '';
        }

        $stmt = Database::getInstance()->prepare('SELECT username FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $adminId]);
        $name = $stmt->fetchColumn();

        return is_string($name) ? $name : '';
    }
}
