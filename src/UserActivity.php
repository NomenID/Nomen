<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

use Throwable;

/**
 * 最后活跃时间与在线列表。
 *
 * 每个已登录请求都可能触发一次写入，所以按会话节流（默认 30 秒，见 config/activity.php）。
 * 单独放 user_activity 表：不碰 users.updated_at，SQLite 的 updated_at 触发器也不会
 * 因为一次活跃刷新把资料更新时间改掉。
 */
final class UserActivity
{
    /** @var array<string, mixed>|null */
    private static ?array $config = null;

    /** @return array<string, mixed> */
    public static function config(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        $defaults = [
            'active_throttle' => 30,
            'online_list'     => true,
            'online_window'   => 900,
        ];

        $file = dirname(__DIR__) . '/config/activity.php';
        $loaded = is_file($file) ? require $file : [];

        return self::$config = array_merge($defaults, is_array($loaded) ? $loaded : []);
    }

    /** 测试 / 配置热更新用 */
    public static function flush(): void
    {
        self::$config = null;
    }

    /** 写入节流（秒），0 = 每个请求都写 */
    public static function throttle(): int
    {
        return max(0, min(3600, (int)(self::config()['active_throttle'] ?? 30)));
    }

    public static function onlineEnabled(): bool
    {
        return filter_var(self::config()['online_list'] ?? true, FILTER_VALIDATE_BOOLEAN);
    }

    /** 多久内有心跳算在线（秒），限制在 30 秒 - 1 天之间 */
    public static function onlineWindow(): int
    {
        return max(30, min(86400, (int)(self::config()['online_window'] ?? 900)));
    }

    public static function touch(): void
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return;
        }

        $now = time();
        $last = (int)($_SESSION['_last_active_ping'] ?? 0);
        $throttle = self::throttle();

        if ($throttle > 0 && $last > 0 && $now - $last < $throttle) {
            return;
        }

        try {
            $db = Database::getInstance();
            $at = Time::now();
            $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
            $ip = $ip === '' ? null : mb_substr($ip, 0, 45, 'UTF-8');

            if (Database::dialectFor($db)->isSqlite()) {
                $sql = 'INSERT INTO user_activity (user_id, last_active_at, last_active_ip) VALUES (:u, :t, :ip)
                        ON CONFLICT (user_id) DO UPDATE SET last_active_at = excluded.last_active_at, last_active_ip = excluded.last_active_ip';
            } else {
                $sql = 'INSERT INTO user_activity (user_id, last_active_at, last_active_ip) VALUES (:u, :t, :ip)
                        ON DUPLICATE KEY UPDATE last_active_at = VALUES(last_active_at), last_active_ip = VALUES(last_active_ip)';
            }

            $db->prepare($sql)->execute([':u' => $userId, ':t' => $at, ':ip' => $ip]);
            $_SESSION['_last_active_ping'] = $now;
        } catch (Throwable $e) {
            // 最后活跃只是参考信息，写不进去不能影响正常请求
            error_log('[activity] 写入最后活跃失败：' . $e->getMessage());
        }
    }

    /**
     * 后台概览的在线用户卡片数据。
     *
     * @return array{enabled: bool, window: int, count: int, users: array<int, array<string, mixed>>}
     */
    public static function onlineSummary(): array
    {
        $window = self::onlineWindow();

        if (!self::onlineEnabled()) {
            return ['enabled' => false, 'window' => $window, 'count' => 0, 'users' => []];
        }

        try {
            $db = Database::getInstance();
            $since = Time::nowPlus(-$window);

            $stmt = $db->prepare(
                'SELECT u.id, u.unid, u.username, u.display_name, u.avatar, ua.last_active_at
                   FROM user_activity ua
                   JOIN users u ON u.id = ua.user_id
                  WHERE ua.last_active_at >= :since AND u.status = 1
                  ORDER BY ua.last_active_at DESC
                  LIMIT 50'
            );
            $stmt->execute([':since' => $since]);
            $users = Time::localizeRows($stmt->fetchAll());
            foreach ($users as &$user) {
                $user['avatar_url'] = \Nomen\Controllers\DashboardController::resolveAvatarUrl($user['avatar'] ?? null) ?? '';
            }
            unset($user);

            $countStmt = $db->prepare(
                'SELECT COUNT(*) FROM user_activity ua
                   JOIN users u ON u.id = ua.user_id
                  WHERE ua.last_active_at >= :since AND u.status = 1'
            );
            $countStmt->execute([':since' => $since]);
            $count = (int)$countStmt->fetchColumn();

            return ['enabled' => true, 'window' => $window, 'count' => $count, 'users' => $users];
        } catch (Throwable $e) {
            error_log('[activity] 读取在线用户失败：' . $e->getMessage());

            return ['enabled' => true, 'window' => $window, 'count' => 0, 'users' => []];
        }
    }
}
