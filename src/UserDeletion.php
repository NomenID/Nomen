<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

use Nomen\Controllers\AuthController;
use PDO;

/**
 * 删号的实际动作：后台删号按钮和 sudo 终端都走这里，别各写一份。
 *
 * 授权判定不在这里——调用方先确认 actor 有没有 users.delete / users.delete.any、
 * 窗口和 created_by 对不对；这里只负责删干净并留日志。
 */
final class UserDeletion
{
    /**
     * @param array{id:int|string, username:string, email?:?string, country?:?string, birth_date?:?string, gender?:?string} $target
     */
    public static function delete(PDO $db, array $target, int $actorId, string $actorName = ''): void
    {
        $userId = (int)$target['id'];
        $username = (string)$target['username'];

        $screen = SecurityScreen::check('user.delete.pre', [
            'user_id'        => $userId,
            'username'       => $username,
            'email'          => (string)($target['email'] ?? ''),
            'actor_id'       => $actorId,
            'actor_username' => $actorName,
            'source'         => 'admin',
        ]);
        if ($screen !== null) {
            throw new UserDeletionBlocked(SecurityScreen::message($screen, I18n::t('Operation failed')));
        }

        // 删前留快照：日志里只剩一个不存在的 userId 就没法追溯了
        ActivityLog::record([
            'action'        => 'admin.user_delete',
            'category'      => ActivityLog::CAT_ADMIN,
            'actor_type'    => 'admin',
            'actor_id'      => $actorId,
            'actor_username' => $actorName,
            'target_type'   => 'user',
            'target_id'     => $userId,
            'target_name'   => $username,
            'summary'       => I18n::t('Deleted the account {:name}', ['name' => $username]),
            'changes'       => [
                'username'   => ['old' => $username, 'new' => null],
                'email'      => ['old' => $target['email'] ?? null, 'new' => null],
                'country'    => ['old' => $target['country'] ?? null, 'new' => null],
                'birth_date' => ['old' => $target['birth_date'] ?? null, 'new' => null],
                'gender'     => ['old' => $target['gender'] ?? null, 'new' => null],
            ],
        ]);

        // 家庭组成员行和几张运行期表没有外键，删主表不会连带清掉
        if (Features::guardians()) {
            FamilyHelper::removeChildMember($userId);
        }
        foreach (AuthController::ORPHAN_TABLES as $table) {
            $db->prepare("DELETE FROM {$table} WHERE user_id = :id")->execute([':id' => $userId]);
        }

        $avatar = $db->prepare('SELECT avatar FROM users WHERE id = :id');
        $avatar->execute([':id' => $userId]);
        Avatars::retire($avatar->fetchColumn() ?: null);

        Hooks::run('user.deleted', [$userId, $username, (string)($target['email'] ?? '')]);

        $db->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $userId]);

        // 还在登录状态的其他会话一并踢掉
        Session::destroyOtherSessionsFor($userId);
    }
}
