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
 * 管理后台 SPA 的首屏数据：导航、当前管理员、CSRF。
 * 各页面的数据走 /api/admin/*，这里只保证外壳能先画出来。
 */
final class AdminShell
{
    public static function render(): void
    {
        $userId = (int)Session::get('user_id');

        // 覆盖文件却没跑 migrate 时的兜底：至少把 superadmin 引导出来
        Sudo::bootstrap(Database::getInstance());

        $stmt = Database::getInstance()->prepare(
            'SELECT id, username, display_name, avatar, role FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch() ?: [];

        $menu = [];
        foreach (Admin::menuItems() as $key => $item) {
            $menu[] = [
                'key'   => $key,
                'href'  => Url::to((string)$item['href']),
                'label' => I18n::t((string)$item['label']),
                'group' => I18n::t((string)($item['group'] ?? '')),
            ];
        }

        $props = Hooks::filter('admin.shell.props', [
            'viewer' => [
                'id'          => $userId,
                'username'    => (string)($user['username'] ?? ''),
                'displayName' => (string)($user['display_name'] ?? $user['username'] ?? ''),
                'avatarUrl'   => \Nomen\Controllers\DashboardController::avatarUrlForUser($userId) ?? '',
                'role'        => (string)($user['role'] ?? ''),
                'timeZone'    => self::timeZone($userId),
                'canSudo'     => Sudo::isRoot($userId),
                'can'         => [
                    'updates.install'  => Gate::userCan($userId, 'updates.install'),
                    'schedule.run'     => Gate::userCan($userId, 'schedule.run'),
                    'logs.clear'       => Gate::userCan($userId, 'logs.clear'),
                    'users.delete.any' => Gate::userCan($userId, 'users.delete.any'),
                ],
            ],
            'brand' => [
                'name' => (string)Brand::get('name'),
                'logo' => (string)Brand::get('logo'),
                'url'  => (string)Brand::get('base_url'),
            ],
            'csrf'  => Csrf::getToken(),
            'menu'  => $menu,
            'schedule' => Schedule::banner(),
            'pages' => Admin::pageMeta(),
        ], $userId);

        Response::view('admin-shell', ['appProps' => $props], 'admin-app');
    }

    /** @return array{name: string, offsetMinutes: int} */
    private static function timeZone(int $userId): array
    {
        $zone = Time::zoneFor($userId);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return [
            'name'          => $zone->getName(),
            'offsetMinutes' => intdiv($zone->getOffset($now), 60),
        ];
    }
}
