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
 * 性别 / 出生日期的编辑规则：本人能不能改、家长是否接管、日期格式校验。
 *
 * 出生日期决定年龄与同意年龄的判断，所以家庭里改它必须走家长，
 * 不能让孩子自己改；站长也能用 config/profile.php 关掉本人修改。
 */
final class Profile
{
    public const FIELDS = ['gender', 'birth_date'];

    /** @var array<string, mixed>|null */
    private static ?array $config = null;

    /** @return array<string, mixed> */
    public static function config(): array
    {
        if (self::$config === null) {
            $file = dirname(__DIR__) . '/config/profile.php';
            $raw = is_file($file) ? require $file : [];
            $defaults = ['editable' => ['gender' => true, 'birth_date' => true]];
            self::$config = array_replace_recursive($defaults, is_array($raw) ? $raw : []);
        }

        return self::$config;
    }

    /**
     * 本人能不能改这个字段。管理员永远可以；普通用户先看 config，
     * 再看是否处在「家长已加入」的家庭里。
     */
    public static function editableByUser(string $field, array $user): bool
    {
        if (!in_array($field, self::FIELDS, true)) {
            return false;
        }
        if ((string)($user['role'] ?? '') === 'admin') {
            return true;
        }

        $editable = self::config()['editable'] ?? [];
        if (empty($editable[$field])) {
            return false;
        }

        return !FamilyHelper::guardianManagesProfile((int)($user['id'] ?? 0));
    }

    /**
     * 不能自己改的原因，给界面出提示：
     * family = 家长在管，site = 站长关掉了本人修改，空串 = 可以改。
     */
    public static function lockReason(string $field, array $user): string
    {
        if ((string)($user['role'] ?? '') === 'admin') {
            return '';
        }

        $editable = self::config()['editable'] ?? [];
        if (empty($editable[$field])) {
            return 'site';
        }

        return FamilyHelper::guardianManagesProfile((int)($user['id'] ?? 0)) ? 'family' : '';
    }

    /** 合法日期返回 Y-m-d，否则 null；范围与注册页一致（1920 - 今年） */
    public static function normalizeBirthDate(string $raw): ?string
    {
        $raw = trim($raw);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m)) {
            return null;
        }

        $year = (int)$m[1];
        $month = (int)$m[2];
        $day = (int)$m[3];
        if (!checkdate($month, $day, $year) || $year < 1920 || $year > (int)Time::localNow('Y')) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
}
