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
 * 头像文件的保留与清理。换头像时旧文件先留着，避免已经发出去的地址直接 404；
 * 清理只删没有任何账号在引用、且超过保留天数的文件。
 */
final class Avatars
{
    public static function directory(): string
    {
        return dirname(__DIR__) . '/public/assets/avatars';
    }

    /** 每日清理的保留天数；0 表示不自动清理 */
    public static function retentionDays(): int
    {
        $file = dirname(__DIR__) . '/config/assets.php';
        $config = is_file($file) ? require $file : [];

        return max(0, (int)($config['avatar_retention_days'] ?? 0));
    }

    /** 记下旧头像「从这一刻开始不再被当前账号使用」，mtime 就是保留期的起点 */
    public static function retire(?string $avatar, ?string $directory = null): void
    {
        $path = self::path($avatar, $directory ?? self::directory());
        if ($path !== null && is_file($path)) {
            @touch($path);
        }
    }

    /**
     * @return array{scanned:int,orphans:int,eligible:int,deleted:int,bytes:int,days:int,applied:bool,files:array<int,string>}
     */
    public static function prune(int $days, bool $apply = false, ?string $directory = null): array
    {
        $days = max(0, $days);
        $directory = $directory ?? self::directory();
        $now = time();

        $stmt = Database::getInstance()->query(
            "SELECT avatar FROM users WHERE avatar IS NOT NULL AND avatar <> ''"
        );
        $current = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $avatar) {
            $avatar = trim((string)$avatar);
            if ($avatar === '' || preg_match('#^(https?:)?//#i', $avatar) === 1) {
                continue;
            }
            $current[self::relative($avatar)] = true;
        }

        $summary = [
            'scanned' => 0,
            'orphans' => 0,
            'eligible' => 0,
            'deleted' => 0,
            'bytes' => 0,
            'days' => $days,
            'applied' => $apply,
            'files' => [],
        ];

        if (!is_dir($directory)) {
            return $summary;
        }

        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                continue;
            }
            $name = $file->getFilename();
            if ($name === '' || $name[0] === '.') {
                continue;
            }
            $summary['scanned']++;
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($directory) + 1));
            if (isset($current[$relative])) {
                continue;
            }

            $summary['orphans']++;
            $mtime = $file->getMTime();
            if ($days > 0 && $mtime > $now - $days * 86400) {
                continue;
            }

            $summary['eligible']++;
            $summary['bytes'] += $file->getSize();
            $summary['files'][] = $relative;

            if ($apply && @unlink($file->getPathname())) {
                $summary['deleted']++;
                Assets::deleted('avatars', $relative, ['reason' => 'avatar_retention']);
            }
        }

        sort($summary['files']);

        return $summary;
    }

    private static function path(?string $avatar, string $directory): ?string
    {
        if ($avatar === null || trim($avatar) === '' || preg_match('#^(https?:)?//#i', $avatar) === 1) {
            return null;
        }
        $relative = self::relative($avatar);

        return $relative === '' ? null : rtrim($directory, '/\\') . '/' . $relative;
    }

    private static function relative(string $avatar): string
    {
        $relative = ltrim(str_replace('\\', '/', trim($avatar)), '/');
        if ($relative === '' || preg_match('#(^|/)\.\.(/|$)#', $relative) === 1) {
            return '';
        }

        return $relative;
    }
}
