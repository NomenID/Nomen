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

    public static function latestFor(int $userId, ?string $since = null): ?array
    {
        $sql = 'SELECT id, unid, user_id, message, status, admin_reply, reviewed_by, reviewed_at, created_at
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
            'SELECT id, unid, user_id, message, status, admin_reply, reviewed_by, reviewed_at, created_at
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
            $stmt = $db->prepare('SELECT id FROM users WHERE id = :id' . $dialect->forUpdate());
            $stmt->execute([':id' => $userId]);
            if (!$stmt->fetch()) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'user'];
            }

            if (self::pendingFor($userId) !== null) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'pending'];
            }

            $unid = Unid::generate();
            $db->prepare(
                'INSERT INTO account_appeals
                    (unid, user_id, message, status, ip_address, user_agent, created_at)
                 VALUES (:unid, :u, :m, \'pending\', :ip, :ua, ' . $now . ')'
            )->execute([
                ':unid' => $unid,
                ':u'    => $userId,
                ':m'    => $message,
                ':ip'   => $ip !== '' ? $ip : null,
                ':ua'   => $userAgent !== '' ? $userAgent : null,
            ]);

            $id = (int)$db->lastInsertId();
            $db->commit();

            return ['ok' => true, 'error' => '', 'appeal_id' => $id, 'unid' => $unid];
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
    public static function approve(int $appealId, int $adminId, string $reply = ''): ?array
    {
        $db = Database::getInstance();
        $dialect = Database::dialectFor($db);
        $now = $dialect->now();
        $reply = trim($reply);

        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT * FROM account_appeals WHERE id = :id' . $dialect->forUpdate());
            $stmt->execute([':id' => $appealId]);
            $appeal = $stmt->fetch();
            if (!is_array($appeal) || $appeal['status'] !== 'pending') {
                $db->rollBack();
                return null;
            }

            $stmt = $db->prepare(
                'UPDATE account_appeals
                    SET status = \'approved\', admin_reply = :r, reviewed_by = :by, reviewed_at = ' . $now . '
                  WHERE id = :id AND status = \'pending\''
            );
            $stmt->execute([
                ':r'  => $reply !== '' ? $reply : null,
                ':by' => $adminId,
                ':id' => $appealId,
            ]);
            if ($stmt->rowCount() === 0) {
                $db->rollBack();
                return null;
            }

            AccountStatus::enable((int)$appeal['user_id']);

            $db->prepare(
                'UPDATE account_appeals
                    SET status = \'approved\', reviewed_by = :by, reviewed_at = ' . $now . '
                  WHERE user_id = :u AND status = \'pending\''
            )->execute([
                ':by' => $adminId,
                ':u'  => (int)$appeal['user_id'],
            ]);

            $db->commit();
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
    public static function reject(int $appealId, int $adminId, string $reply = ''): ?array
    {
        $db = Database::getInstance();
        $dialect = Database::dialectFor($db);
        $now = $dialect->now();
        $reply = trim($reply);

        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT * FROM account_appeals WHERE id = :id' . $dialect->forUpdate());
            $stmt->execute([':id' => $appealId]);
            $appeal = $stmt->fetch();
            if (!is_array($appeal) || $appeal['status'] !== 'pending') {
                $db->rollBack();
                return null;
            }

            $stmt = $db->prepare(
                'UPDATE account_appeals
                    SET status = \'rejected\', admin_reply = :r, reviewed_by = :by, reviewed_at = ' . $now . '
                  WHERE id = :id AND status = \'pending\''
            );
            $stmt->execute([
                ':r'  => $reply !== '' ? $reply : null,
                ':by' => $adminId,
                ':id' => $appealId,
            ]);
            if ($stmt->rowCount() === 0) {
                $db->rollBack();
                return null;
            }

            $db->commit();
            return $appeal;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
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
}
