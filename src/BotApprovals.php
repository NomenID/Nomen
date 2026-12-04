<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

/**
 * 本站 BotKey 的审批事件。
 *
 * payload_hash 绑定这次请求的完整输入；批准后执行的是库里存的那一份，
 * 机器人没法在批准之后把内容换掉。
 */
final class BotApprovals
{
    public const TTL = 600;

    /**
     * 审批有效期：站点配置 approval.ttl，再给插件一次调整机会；限制在 60–3600 秒。
     * 太短会让用户来不及看，太长等于把「刚刚验证过身份」的窗口拉长。
     */
    public static function ttl(array $key = [], string $scope = '', string $action = ''): int
    {
        $config = (array)(BotScopes::config()['approval'] ?? []);
        $ttl = (int)($config['ttl'] ?? self::TTL);
        $ttl = max(60, min(3600, $ttl));

        $filtered = Hooks::filter('bot.approval.ttl', $ttl, $key, $scope, $action);

        return max(60, min(3600, (int)$filtered));
    }

    public static function create(
        array $key,
        string $scope,
        string $action,
        array $summary,
        array $payload,
        string $ip,
        string $userAgent
    ): array {
        $payloadJson = (string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (strlen($payloadJson) > 60000) {
            throw new \InvalidArgumentException('请求内容过大');
        }
        $hash = hash('sha256', $action . "\n" . $payloadJson);

        // 同一个 key、同一个动作、同一份输入在 24 小时内只留一条，
        // 机器人重试不会把待批列表刷屏，也不会重复执行。
        $stmt = Database::getInstance()->prepare(
            'SELECT * FROM bot_approvals
             WHERE key_id = :kid AND action = :action AND payload_hash = :hash
               AND created_at >= :since
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([
            ':kid' => (int)$key['id'],
            ':action' => $action,
            ':hash' => $hash,
            ':since' => date('Y-m-d H:i:s', time() - 86400),
        ]);
        $existing = $stmt->fetch();
        if ($existing) {
            return $existing;
        }

        $uid = Unid::generate();
        $now = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + self::ttl($key, $scope, $action));

        Database::getInstance()->prepare(
            'INSERT INTO bot_approvals
             (approval_uid, key_id, key_uid, user_id, audience, scope, action, summary, payload,
              payload_hash, status, ip, user_agent, expires_at, created_at)
             VALUES (:uid, :kid, :kuid, :user, :aud, :scope, :action, :summary, :payload,
                     :hash, :status, :ip, :ua, :expires, :created)'
        )->execute([
            ':uid' => $uid,
            ':kid' => (int)$key['id'],
            ':kuid' => (string)$key['key_uid'],
            ':user' => (int)$key['user_id'],
            ':aud' => (string)$key['audience'],
            ':scope' => $scope,
            ':action' => $action,
            ':summary' => (string)json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':payload' => $payloadJson,
            ':hash' => $hash,
            ':status' => 'pending',
            ':ip' => mb_substr($ip, 0, 45),
            ':ua' => mb_substr($userAgent, 0, 255),
            ':expires' => $expires,
            ':created' => $now,
        ]);

        BotEvents::record([
            'key_id' => (int)$key['id'],
            'key_uid' => (string)$key['key_uid'],
            'user_id' => (int)$key['user_id'],
            'audience' => (string)$key['audience'],
            'scope' => $scope,
            'action' => $action,
            'status' => 'approval_pending',
            'detail' => ['approval' => $uid, 'summary' => $summary],
            'ip' => $ip,
            'user_agent' => $userAgent,
        ]);

        return self::findByUid($uid) ?? [];
    }

    public static function findByUid(string $uid): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT * FROM bot_approvals WHERE approval_uid = :uid LIMIT 1'
        );
        $stmt->execute([':uid' => $uid]);

        return $stmt->fetch() ?: null;
    }

    public static function findForUser(int $userId, string $uid): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT * FROM bot_approvals WHERE user_id = :u AND approval_uid = :uid LIMIT 1'
        );
        $stmt->execute([':u' => $userId, ':uid' => $uid]);

        return $stmt->fetch() ?: null;
    }

    public static function findForKey(array $key, string $uid): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT * FROM bot_approvals WHERE key_id = :k AND approval_uid = :uid LIMIT 1'
        );
        $stmt->execute([':k' => (int)$key['id'], ':uid' => $uid]);

        return $stmt->fetch() ?: null;
    }

    /** @return array<int,array> */
    public static function pendingForUser(int $userId): array
    {
        self::expireOld();
        $stmt = Database::getInstance()->prepare(
            "SELECT * FROM bot_approvals
             WHERE user_id = :u AND status = 'pending' AND expires_at > :now
             ORDER BY id DESC LIMIT 50"
        );
        $stmt->execute([':u' => $userId, ':now' => date('Y-m-d H:i:s')]);

        return $stmt->fetchAll();
    }

    /** @return array{ok:bool,status:string,message:string} */
    public static function decide(string $uid, int $userId, bool $approve, string $ip): array
    {
        $row = self::findForUser($userId, $uid);
        if (!$row) {
            return ['ok' => false, 'status' => 'missing', 'message' => '审批事件不存在'];
        }
        if ((string)$row['status'] !== 'pending') {
            return ['ok' => false, 'status' => (string)$row['status'], 'message' => '这个审批已经处理过了'];
        }
        if (strtotime((string)$row['expires_at']) <= time()) {
            self::setStatus((int)$row['id'], 'expired');
            return ['ok' => false, 'status' => 'expired', 'message' => '审批已过期，请让机器人重新发起'];
        }

        $status = $approve ? 'approved' : 'rejected';
        Database::getInstance()->prepare(
            'UPDATE bot_approvals
             SET status = :status, decided_at = :now, decided_ip = :ip
             WHERE id = :id AND status = :pending'
        )->execute([
            ':status' => $status,
            ':now' => date('Y-m-d H:i:s'),
            ':ip' => mb_substr($ip, 0, 45),
            ':id' => (int)$row['id'],
            ':pending' => 'pending',
        ]);

        ActivityLog::record([
            'action' => $approve ? 'botkey.approve' : 'botkey.reject',
            'category' => ActivityLog::CAT_BOTKEY,
            'actor_type' => 'user',
            'actor_id' => $userId,
            'target_type' => 'bot_key',
            'target_id' => (string)$row['key_uid'],
            'target_name' => (string)$row['action'],
            'summary' => ($approve ? '批准' : '拒绝') . '机器人操作「' . (string)$row['action'] . '」',
        ]);

        Hooks::run('bot.approval.decide', [$row, $approve]);

        return ['ok' => true, 'status' => $status, 'message' => $approve ? '已批准' : '已拒绝'];
    }

    public static function markExecuted(int $id, array $result): void
    {
        Database::getInstance()->prepare(
            'UPDATE bot_approvals
             SET status = :status, executed_at = :now, result = :result
             WHERE id = :id'
        )->execute([
            ':status' => 'executed',
            ':now' => date('Y-m-d H:i:s'),
            ':result' => mb_substr((string)json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 16000),
            ':id' => $id,
        ]);
    }

    public static function markFailed(int $id, string $message): void
    {
        Database::getInstance()->prepare(
            'UPDATE bot_approvals
             SET status = :status, executed_at = :now, result = :result
             WHERE id = :id'
        )->execute([
            ':status' => 'failed',
            ':now' => date('Y-m-d H:i:s'),
            ':result' => mb_substr((string)json_encode(['error' => $message], JSON_UNESCAPED_UNICODE), 0, 16000),
            ':id' => $id,
        ]);
    }

    public static function expireOld(): void
    {
        try {
            Database::getInstance()->prepare(
                "UPDATE bot_approvals SET status = 'expired'
                 WHERE status IN ('pending', 'approved') AND expires_at <= :now"
            )->execute([':now' => date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {
            error_log('[BotApprovals] 过期清理失败: ' . $e->getMessage());
        }
    }

    private static function setStatus(int $id, string $status): void
    {
        Database::getInstance()->prepare(
            'UPDATE bot_approvals SET status = :status, decided_at = :now WHERE id = :id'
        )->execute([':status' => $status, ':now' => date('Y-m-d H:i:s'), ':id' => $id]);
    }

    public static function publicRow(array $row, bool $withPayload = false): array
    {
        $summary = json_decode((string)($row['summary'] ?? ''), true);
        $result = json_decode((string)($row['result'] ?? ''), true);

        $out = [
            'uid' => (string)$row['approval_uid'],
            'status' => (string)$row['status'],
            'action' => (string)$row['action'],
            'scope' => (string)$row['scope'],
            'audience' => (string)$row['audience'],
            'key_uid' => (string)$row['key_uid'],
            'summary' => is_array($summary) ? $summary : [],
            'ip' => (string)($row['ip'] ?? ''),
            'expires_at' => (string)$row['expires_at'],
            'created_at' => (string)$row['created_at'],
            'decided_at' => $row['decided_at'] ?? null,
            'executed_at' => $row['executed_at'] ?? null,
            'result' => is_array($result) ? $result : null,
        ];

        if ($withPayload) {
            $payload = json_decode((string)($row['payload'] ?? ''), true);
            $out['payload'] = is_array($payload) ? $payload : [];
        }

        return $out;
    }
}
