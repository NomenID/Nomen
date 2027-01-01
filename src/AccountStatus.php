<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

final class AccountStatus
{
    public static function find(int $userId): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT id, unid, username, email, email_verified, status, role, locale,
                    disabled_reason, disabled_note, disabled_at, disabled_by
               FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        return is_array($user) ? $user : null;
    }

    public static function disable(int $userId, int $adminId, string $reason, string $note = ''): void
    {
        $db = Database::getInstance();
        $now = Database::dialectFor($db)->now();

        $db->prepare(
            'UPDATE users
                SET status = 0,
                    disabled_reason = :reason,
                    disabled_note = :note,
                    disabled_at = ' . $now . ',
                    disabled_by = :admin
              WHERE id = :id'
        )->execute([
            ':reason' => $reason,
            ':note'   => $note !== '' ? $note : null,
            ':admin'  => $adminId,
            ':id'     => $userId,
        ]);
    }

    public static function enable(int $userId): void
    {
        Database::getInstance()
            ->prepare(
                'UPDATE users
                    SET status = 1,
                        disabled_reason = NULL,
                        disabled_note = NULL,
                        disabled_at = NULL,
                        disabled_by = NULL
                  WHERE id = :id'
            )
            ->execute([':id' => $userId]);
    }
}
