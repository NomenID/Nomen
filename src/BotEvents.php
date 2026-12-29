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
 * BotKey 的轻量事件日志。写入永远不抛异常：日志失败不能打挂密钥调用。
 */
final class BotEvents
{
    public static function record(array $data): void
    {
        try {
            $detail = $data['detail'] ?? null;
            if (is_array($detail)) {
                $detail = json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            Database::getInstance()->prepare(
                'INSERT INTO bot_events
                 (key_id, key_uid, user_id, audience, scope, action, status, detail, ip, user_agent, created_at)
                 VALUES (:kid, :kuid, :uid, :aud, :scope, :action, :status, :detail, :ip, :ua, :created)'
            )->execute([
                ':kid' => isset($data['key_id']) ? (int)$data['key_id'] : null,
                ':kuid' => $data['key_uid'] ?? null,
                ':uid' => isset($data['user_id']) ? (int)$data['user_id'] : null,
                ':aud' => (string)($data['audience'] ?? ''),
                ':scope' => (string)($data['scope'] ?? ''),
                ':action' => (string)($data['action'] ?? ''),
                ':status' => (string)($data['status'] ?? ''),
                ':detail' => is_string($detail) ? mb_substr($detail, 0, 16000) : null,
                ':ip' => mb_substr((string)($data['ip'] ?? ''), 0, 45),
                ':ua' => mb_substr((string)($data['user_agent'] ?? ''), 0, 255),
                ':created' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('[BotEvents] ' . $e->getMessage());
        }

        Hooks::run('bot.event', [$data]);
    }

    /** @return array<int,array> */
    public static function recentForUser(int $userId, int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));
        $stmt = Database::getInstance()->prepare(
            'SELECT id, key_id, key_uid, user_id, audience, scope, action, status, detail, created_at
               FROM bot_events WHERE user_id = :u ORDER BY id DESC LIMIT ' . $limit
        );
        $stmt->execute([':u' => $userId]);

        return $stmt->fetchAll();
    }

    /** @return array<int,array> */
    public static function recentForKey(int $keyId, int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));
        $stmt = Database::getInstance()->prepare(
            'SELECT * FROM bot_events WHERE key_id = :k ORDER BY id DESC LIMIT ' . $limit
        );
        $stmt->execute([':k' => $keyId]);

        return $stmt->fetchAll();
    }
}
