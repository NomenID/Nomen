<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Controllers;

use Nomen\Src\Database;
use Nomen\Src\MobileStatus;
use Nomen\Src\OAuthClients;
use Nomen\Src\OAuthTokens;
use Nomen\Src\RateLimiter;
use Nomen\Src\Response;
use Nomen\Src\Session;

final class MobileController
{
    public const RATE_PER_SECOND = 10;
    public const RATE_PER_MINUTE = 240;

    /**
     * GET /api/mobile/status —— 手机端状态聚合。
     *
     * 双鉴权：Authorization: Bearer（OAuth 访问令牌或设备令牌，需带 mobile.status）
     * 或同源浏览器会话（确认页）。不接受 query 里的 access_token。
     */
    public function status(): void
    {
        header('Cache-Control: no-store');
        $ip = $this->ip();
        $bearer = OAuthTokens::bearer();

        if ($bearer !== null) {
            $auth = OAuthTokens::authenticate($bearer);
            if ($auth === null) {
                Response::json(['ok' => false, 'error' => 'unauthorized', 'error_description' => t('Access token invalid or expired')], 401);
                return;
            }
            if (!OAuthTokens::hasScope($auth['scopes'], MobileStatus::SCOPE)) {
                Response::json([
                    'ok' => false,
                    'error' => 'insufficient_scope',
                    'error_description' => t('The access token is missing a required permission'),
                    'missing_scope' => [MobileStatus::SCOPE],
                ], 403);
                return;
            }
            $userId = (int)$auth['user']['id'];
            $scopes = $auth['scopes'];
            $via = 'token';
            $clientId = (string)($auth['token']['client_id'] ?? '');
            $identity = 'token:' . $auth['hash'];
        } else {
            $userId = (int)Session::get('user_id');
            if ($userId <= 0) {
                Response::json(['ok' => false, 'error' => 'unauthorized', 'error_description' => t('Missing access token')], 401);
                return;
            }
            $user = $this->activeUser($userId);
            if ($user === null) {
                Response::json(['ok' => false, 'error' => 'unauthorized', 'error_description' => t('Access token invalid or expired')], 401);
                return;
            }
            $scopes = array_keys(OAuthClients::scopes());
            $via = 'session';
            $clientId = '';
            $identity = 'session:' . $userId . ':' . $ip;
        }

        $retry = $this->rateLimit('mobile.status:' . $identity);
        if ($retry !== null) {
            header('Retry-After: ' . $retry);
            Response::json(['ok' => false, 'error' => 'rate_limited', 'poll_after' => $retry], 429);
            return;
        }

        $payload = MobileStatus::build([
            'user_id' => $userId,
            'scopes' => $scopes,
            'via' => $via,
            'client_id' => $clientId,
            'user_agent' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'ip' => $ip,
        ]);
        if ($payload['sections'] === []) {
            // 契约里 sections 是对象；空 PHP 数组会被编码成 []
            $payload['sections'] = new \stdClass();
        }
        Response::json($payload);
    }

    /**
     * POST /api/mobile/device-token —— 应用服务端拿自己的 OAuth 访问令牌，
     * 给移动 App 换一张较长期限的设备令牌。范围只能是父令牌已经有的。
     */
    public function deviceToken(): void
    {
        header('Cache-Control: no-store');
        $ip = $this->ip();

        $limit = RateLimiter::check('api:mobile-device-token:' . $ip, 30, 60);
        if (empty($limit['allowed'])) {
            header('Retry-After: ' . (int)($limit['retry_after'] ?? 60));
            Response::json(['ok' => false, 'error' => 'rate_limited', 'error_description' => t('Too many requests, try again later')], 429);
            return;
        }

        $bearer = OAuthTokens::bearer();
        if ($bearer === null) {
            Response::json(['ok' => false, 'error' => 'unauthorized', 'error_description' => t('Missing access token')], 401);
            return;
        }
        $auth = OAuthTokens::authenticate($bearer);
        if ($auth === null) {
            Response::json(['ok' => false, 'error' => 'unauthorized', 'error_description' => t('Access token invalid or expired')], 401);
            return;
        }

        $input = $this->input();
        $rawScope = trim((string)($input['scope'] ?? ''));
        $catalog = array_keys(OAuthClients::scopes());
        $requested = $rawScope === ''
            ? array_values(array_intersect($auth['scopes'], $catalog))
            : OAuthTokens::parseScopes($rawScope);

        $unknown = array_values(array_diff($requested, $catalog));
        if ($unknown !== []) {
            Response::json(['ok' => false, 'error' => 'invalid_scope', 'error_description' => t('Invalid request'), 'invalid_scope' => $unknown], 400);
            return;
        }
        $missing = array_values(array_diff($requested, $auth['scopes']));
        if ($missing !== []) {
            Response::json([
                'ok' => false,
                'error' => 'insufficient_scope',
                'error_description' => t('The access token is missing a required permission'),
                'missing_scope' => $missing,
            ], 403);
            return;
        }
        if ($requested === []) {
            Response::json(['ok' => false, 'error' => 'invalid_scope', 'error_description' => t('Invalid request')], 400);
            return;
        }

        $config = require dirname(__DIR__) . '/config/app.php';
        $ttl = max(60, (int)($config['device_token_ttl'] ?? 2592000));
        $issued = OAuthTokens::issueDeviceToken($auth['token'], $requested, $ttl);

        Response::json([
            'ok' => true,
            'token' => $issued['token'],
            'token_type' => 'Bearer',
            'expires_in' => $issued['expires_in'],
            'scope' => implode(' ', $requested),
        ]);
    }

    private function activeUser(int $userId): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT id, username, status FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        return is_array($user) && (int)($user['status'] ?? 0) === 1 ? $user : null;
    }

    private function rateLimit(string $key): ?int
    {
        $perSecond = RateLimiter::check($key . ':second', self::RATE_PER_SECOND, 1);
        if (empty($perSecond['allowed'])) {
            return max(1, (int)($perSecond['retry_after'] ?? 1));
        }

        $perMinute = RateLimiter::check($key . ':minute', self::RATE_PER_MINUTE, 60);
        if (empty($perMinute['allowed'])) {
            return max(1, (int)($perMinute['retry_after'] ?? 60));
        }

        return null;
    }

    /** @return array<string,mixed> */
    private function input(): array
    {
        $input = $_POST;
        $type = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($type, 'application/json')) {
            $raw = (string)file_get_contents('php://input');
            $data = json_decode($raw, true);
            if (is_array($data)) {
                $input = array_merge($input, $data);
            }
        }

        return $input;
    }

    private function ip(): string
    {
        $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));

        return $ip !== '' ? mb_substr($ip, 0, 45, 'UTF-8') : '0.0.0.0';
    }
}
