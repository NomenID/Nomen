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
 * 安全决策钩子的公共入口：把插件返回的值收成固定形状，放行时返回 null。
 *
 * 核心密码 / 恢复流程只认 allow / block / degraded；登录、注册另外支持
 * challenge（要求一次人机验证），所以允许清单由调用方传入。
 *
 * 插件返回非数组、未知 decision 时按放行处理并记 error_log：插件的 bug
 * 不能把站点锁死。block 的 message 留空时由调用方给兜底文案。
 */
final class SecurityScreen
{
    /** 密码 / 恢复流程能用的 decision：这两个流程没有人机验证入口 */
    public const DECISIONS = ['allow', 'block', 'degraded'];

    /**
     * 跑一个 filter 钩子并收成固定形状；allow 返回 null。
     *
     * @param array<string, mixed> $context
     * @return array{decision: string, message: string, payload: array}|null
     */
    public static function check(string $event, array $context): ?array
    {
        return self::normalize($event, Hooks::filter($event, [
            'decision' => 'allow',
            'message'  => '',
            'payload'  => [],
        ], $context), self::DECISIONS);
    }

    /**
     * @param array<int, string> $allowed
     * @return array{decision: string, message: string, payload: array}|null
     */
    public static function normalize(
        string $event,
        mixed $result,
        array $allowed = ['allow', 'block', 'challenge', 'degraded']
    ): ?array {
        if (!is_array($result)) {
            error_log('[Hooks] ' . $event . ' 的返回值不是数组，按放行处理');
            return null;
        }

        $decision = strtolower(trim((string)($result['decision'] ?? 'allow')));
        if (!in_array($decision, $allowed, true)) {
            error_log('[Hooks] ' . $event . ' 返回了未知的 decision：' . $decision);
            return null;
        }
        if ($decision === 'allow') {
            return null;
        }

        return [
            'decision' => $decision,
            'message'  => trim((string)($result['message'] ?? '')),
            'payload'  => is_array($result['payload'] ?? null) ? $result['payload'] : [],
        ];
    }

    /**
     * 取钩子给的成品文案；留空时用调用方的兜底文案。
     *
     * @param array{message: string} $screen
     */
    public static function message(array $screen, string $fallback): string
    {
        return $screen['message'] !== '' ? $screen['message'] : $fallback;
    }
}
