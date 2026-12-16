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
 * 移动端状态聚合结果。核心只规定外壳，具体 section 由插件经 mobile.status 钩子补；
 * 一个插件抛异常不能让整个端点失败，总响应也有大小上限。
 */
final class MobileStatus
{
    public const API_VERSION = 1;
    public const SCOPE = 'mobile.status';
    /** 空闲时建议客户端的轮询间隔（秒）。有活的插件在 section 里给更小的值。 */
    public const DEFAULT_POLL_AFTER = 15;
    /** 整个 JSON 响应的上限（字节）。超出时从后往前丢 section 并标 truncated。 */
    public const MAX_BYTES = 65536;
    /** section 自己给的 poll_after 上限（秒）。 */
    public const MAX_SECTION_POLL_AFTER = 300;

    /**
     * @param array{user_id?:int, scopes?:string[], via?:string, client_id?:?string, user_agent?:string, ip?:string} $context
     * @return array<string,mixed>
     */
    public static function build(array $context): array
    {
        $context += [
            'user_id' => 0,
            'scopes' => [],
            'via' => 'token',
            'client_id' => null,
            'user_agent' => '',
            'ip' => '',
        ];

        $raw = Hooks::filterIsolated('mobile.status', [], $context);
        $sections = [];
        if (is_array($raw)) {
            foreach ($raw as $key => $section) {
                if (!is_string($key) || !preg_match('/^[a-z0-9][a-z0-9_-]*$/', $key)) {
                    continue;
                }
                if (!is_array($section)) {
                    continue;
                }
                if (array_key_exists('poll_after', $section)) {
                    $poll = $section['poll_after'];
                    if (is_int($poll) || (is_string($poll) && ctype_digit($poll))) {
                        $poll = (int)$poll;
                        if ($poll < 1) {
                            unset($section['poll_after']);
                        } else {
                            $section['poll_after'] = min(self::MAX_SECTION_POLL_AFTER, $poll);
                        }
                    } else {
                        unset($section['poll_after']);
                    }
                }
                if (json_encode($section, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) === false) {
                    continue;
                }
                $sections[$key] = $section;
            }
        }

        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        $response = [
            'ok' => true,
            'api' => self::API_VERSION,
            'server_time' => gmdate('Y-m-d\TH:i:s\Z'),
            'poll_after' => self::DEFAULT_POLL_AFTER,
            'sections' => $sections,
        ];

        $truncated = false;
        while ($sections !== [] && strlen((string)json_encode($response, $flags)) > self::MAX_BYTES) {
            array_pop($sections);
            $response['sections'] = $sections;
            $truncated = true;
        }
        if ($truncated) {
            $response['truncated'] = true;
        }

        return $response;
    }
}
