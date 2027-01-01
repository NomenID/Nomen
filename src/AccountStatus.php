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
                    disabled_reason, disabled_note, disabled_at, disabled_by,
                    appeal_blocked_at, appeal_blocked_by, appeal_block_reason
               FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        return is_array($user) ? $user : null;
    }

    /**
     * @param string $source admin / appeal / system
     * @param bool   $emit   是否由这里触发 account.enabled；申诉通过时等事务提交后再发
     */
    public static function disable(
        int $userId,
        int $adminId,
        string $reason,
        string $note = '',
        string $source = 'admin',
        bool $emit = true
    ): void {
        $user = self::find($userId);
        if ($user === null) {
            return;
        }

        self::throwIfBlocked(SecurityScreen::check(
            'account.disable.pre',
            self::hookContext($user, $adminId, $source, [
                'reason' => $reason,
                'note'   => $note,
            ])
        ));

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

        if ($emit) {
            Hooks::run('account.disabled', [$userId, $adminId, $reason, $note, $source]);
        }
    }

    /**
     * @param string $source admin / appeal / system
     * @param bool   $emit   是否由这里触发 account.enabled；申诉通过时等事务提交后再发
     */
    public static function enable(
        int $userId,
        ?int $adminId = null,
        string $source = 'admin',
        bool $emit = true
    ): void {
        $adminId = (int)($adminId ?? 0);
        $user = self::find($userId);
        if ($user === null) {
            return;
        }

        self::throwIfBlocked(SecurityScreen::check(
            'account.enable.pre',
            self::hookContext($user, $adminId, $source)
        ));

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

        if ($emit) {
            Hooks::run('account.enabled', [$userId, $adminId, $source]);
        }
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

    /**
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private static function hookContext(array $user, int $adminId, string $source, array $extra = []): array
    {
        return [
            'user' => [
                'id'      => (int)$user['id'],
                'unid'    => (string)($user['unid'] ?? ''),
                'username' => (string)($user['username'] ?? ''),
                'email'   => (string)($user['email'] ?? ''),
                'role'    => (string)($user['role'] ?? ''),
                'status'  => (int)($user['status'] ?? 0),
            ],
            'admin_id'       => $adminId,
            'admin_username' => self::adminUsername($adminId),
            'source'         => $source,
            'ip'             => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent'     => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        ] + $extra;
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
