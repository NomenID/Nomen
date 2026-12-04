<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Controllers;

use Nomen\Src\{
    ActivityLog,
    BotActions,
    BotApprovals,
    BotKeys,
    BotScopes,
    Database,
    Features,
    Hooks,
    OAuthClients,
    Oidc,
    RateLimiter,
    Response
};
use PDO;

/**
 * /bot-api：给资源站校验密钥，给第一方应用签发密钥，给本站 BotKey 执行动作。
 *
 * 这个控制器不认 session cookie：认证只有两条路——OAuth Bearer（bot.keys）
 * 或 BotKey Bearer。页面操作在 BotController 里。
 */
final class BotApiController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        if (!Features::enabled('botkeys')) {
            Response::json(['error' => 'not_found'], 404);
        }
    }

    /** POST /bot-api/verify —— 资源站用 OAuth 客户端凭据校验一把密钥 */
    public function verify(): void
    {
        $client = $this->basicClient();
        if ($client === null) {
            Response::json(['error' => 'invalid_client'], 401);
            return;
        }

        $mapping = BotScopes::clientAudience((string)$client['client_id']);
        if ($mapping === null) {
            Response::json(['error' => 'client_not_allowed'], 403);
            return;
        }

        $ip = $this->ip();
        $rate = RateLimiter::check('bot:verify:client:' . $client['client_id'] . ':' . $ip, 600, 60);
        if (!$rate['allowed']) {
            $this->rateLimited($rate['retry_after']);
            return;
        }

        $body = $this->jsonBody();
        $token = trim((string)($body['key'] ?? ''));
        $scope = trim((string)($body['scope'] ?? ''));
        $resource = trim((string)($body['resource'] ?? ''));

        if ($token === '') {
            Response::json(['error' => 'missing_key'], 400);
            return;
        }

        $key = BotKeys::resolve($token, $mapping['audience']);
        if ($key === null) {
            $rate = RateLimiter::check('bot:verify:invalid:' . $ip, 20, 60);
            if (!$rate['allowed']) {
                $this->rateLimited($rate['retry_after']);
                return;
            }
            Response::json(['active' => false]);
            return;
        }

        $rate = RateLimiter::check('bot:verify:key:' . (int)$key['id'], 120, 60);
        if (!$rate['allowed']) {
            $this->rateLimited($rate['retry_after']);
            return;
        }

        $scopeOk = $scope === '' || BotKeys::hasScope($key, $scope, $mapping['audience']);
        $resourceOk = $resource === '' || BotScopes::resourceAllowed($key, $resource, $mapping['audience']);

        $sub = Oidc::subject($this->db, (int)$key['user_id'], (string)$client['client_id']);

        // 资源站只看它这个平台的 scope / 资源；「自己建的自己能动」由 own 声明
        $publicKey = BotKeys::publicRow($key);
        $publicKey['scopes'] = BotKeys::scopesOf($key, $mapping['audience']);
        $publicKey['resources'] = BotScopes::resourcesFor($key, $mapping['audience']);
        $publicKey['can_manage_own'] = in_array(BotScopes::OWN, $publicKey['scopes'], true);

        $result = [
            'active' => true,
            'user' => [
                'sub' => $sub,
                'id' => $sub,
                'username' => (string)($key['username'] ?? ''),
                'display_name' => (string)($key['display_name'] ?? ''),
            ],
            'key' => $publicKey,
            'scope_ok' => $scopeOk,
            'resource_ok' => $resourceOk,
        ];

        $result = (array)Hooks::filter('bot.verify', $result, $key, $client);

        Response::json($result);
    }

    /** POST /bot-api/keys —— 第一方应用用 bot.keys Bearer 为当前用户签一把 */
    public function createKey(): void
    {
        $auth = $this->oauthToken('bot.keys');
        if ($auth === null) {
            Response::json(['error' => 'invalid_token'], 401);
            return;
        }

        $mapping = BotScopes::clientAudience($auth['client_id']);
        if ($mapping === null || !$mapping['allow_key_creation']) {
            Response::json(['error' => 'client_not_allowed'], 403);
            return;
        }

        $rate = RateLimiter::check('bot:key:create:' . (int)$auth['user']['id'], 5, 3600);
        if (!$rate['allowed']) {
            $this->rateLimited($rate['retry_after']);
            return;
        }

        $body = $this->jsonBody();
        $body['audience'] = $mapping['audience'];
        // 应用只能为自己那个平台签；不接受一次签多平台
        unset($body['platforms']);

        try {
            $created = BotKeys::create($auth['user'], $body, (string)$auth['client_id']);
        } catch (\InvalidArgumentException $e) {
            Response::json(['error' => 'invalid_request', 'message' => $e->getMessage()], 400);
            return;
        }

        Response::json([
            'ok' => true,
            'key' => $created['token'],
            'bot_key' => $created['key'],
        ], 201);
    }

    /** GET /bot-api/keys —— 该应用能看到的密钥（按 audience 隔离） */
    public function listKeys(): void
    {
        $auth = $this->oauthToken('bot.keys');
        if ($auth === null) {
            Response::json(['error' => 'invalid_token'], 401);
            return;
        }

        $mapping = BotScopes::clientAudience($auth['client_id']);
        if ($mapping === null) {
            Response::json(['error' => 'client_not_allowed'], 403);
            return;
        }

        $keys = [];
        foreach (BotKeys::listForUser((int)$auth['user']['id']) as $row) {
            if (in_array($mapping['audience'], BotKeys::audiencesOf($row), true)) {
                $keys[] = BotKeys::publicRow($row);
            }
        }

        Response::json(['ok' => true, 'keys' => $keys]);
    }

    /** POST /bot-api/keys/{uid}/revoke */
    public function revokeKey(string $uid): void
    {
        $auth = $this->oauthToken('bot.keys');
        if ($auth === null) {
            Response::json(['error' => 'invalid_token'], 401);
            return;
        }

        $mapping = BotScopes::clientAudience($auth['client_id']);
        if ($mapping === null) {
            Response::json(['error' => 'client_not_allowed'], 403);
            return;
        }

        $key = BotKeys::findForUser((int)$auth['user']['id'], $uid);
        if ($key === null || !in_array($mapping['audience'], BotKeys::audiencesOf($key), true)) {
            Response::json(['error' => 'not_found'], 404);
            return;
        }

        BotKeys::revoke((int)$auth['user']['id'], $uid);
        Response::json(['ok' => true]);
    }

    /** GET /bot-api/scopes?audience=space —— scope 目录，页面和资源站共用 */
    public function scopes(): void
    {
        $audience = trim((string)($_GET['audience'] ?? BotScopes::LOCAL));
        $meta = BotScopes::audience($audience);
        if ($meta === null) {
            Response::json(['error' => 'unknown_audience'], 404);
            return;
        }

        Response::json([
            'ok' => true,
            'audience' => $audience,
            'label' => $meta['label'],
            'site' => $meta['site'],
            'scopes' => $meta['scopes'],
        ]);
    }

    /** POST /bot-api/v1/actions —— 本站 BotKey 执行动作 */
    public function actions(): void
    {
        $key = $this->botKey(BotScopes::LOCAL);
        if ($key === null) {
            Response::json(['error' => 'invalid_key'], 401);
            return;
        }

        $body = $this->jsonBody();
        $actionId = trim((string)($body['action'] ?? ''));
        $input = is_array($body['input'] ?? null) ? $body['input'] : [];

        $action = BotActions::find($actionId);
        if ($action === null) {
            Response::json(['error' => 'unknown_action'], 400);
            return;
        }

        $risk = (string)$action['risk'];
        $rate = $risk === 'read'
            ? RateLimiter::check('bot:act:read:' . (int)$key['id'], 120, 60)
            : RateLimiter::check('bot:act:write:' . (int)$key['id'], 20, 60);
        if (!$rate['allowed']) {
            $this->rateLimited($rate['retry_after']);
            return;
        }

        try {
            $result = BotActions::handle($key, $actionId, $input, $this->ip(), $this->userAgent());
        } catch (\InvalidArgumentException $e) {
            Response::json(['error' => 'invalid_request', 'message' => $e->getMessage()], 400);
            return;
        } catch (\Throwable $e) {
            Response::json(['error' => 'action_failed', 'message' => $e->getMessage()], 500);
            return;
        }

        if (($result['status'] ?? '') === 'approval_required') {
            $approval = $result['approval'] ?? [];
            Response::json([
                'ok' => true,
                'status' => 'approval_required',
                'approval' => $approval,
                'approval_url' => '/bot/approvals/' . (string)($approval['uid'] ?? ''),
            ], 202);
            return;
        }

        Response::json(['ok' => true] + $result);
    }

    /** GET /bot-api/v1/operations/{uid} —— 轮询审批 / 执行结果 */
    public function operation(string $uid): void
    {
        $key = $this->botKey(BotScopes::LOCAL);
        if ($key === null) {
            Response::json(['error' => 'invalid_key'], 401);
            return;
        }

        $approval = BotApprovals::findForKey($key, $uid);
        if ($approval === null) {
            Response::json(['error' => 'not_found'], 404);
            return;
        }

        Response::json([
            'ok' => true,
            'operation' => BotApprovals::publicRow($approval, true),
        ]);
    }

    // ---- 认证辅助 ----

    /** @return array|null OAuth 客户端行 */
    private function basicClient(): ?array
    {
        $user = $_SERVER['PHP_AUTH_USER'] ?? '';
        $pass = $_SERVER['PHP_AUTH_PW'] ?? '';

        if ($user === '' || $pass === '') {
            $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
            if (preg_match('/^Basic\s+(.+)$/i', (string)$header, $m)) {
                $decoded = base64_decode($m[1], true);
                if (is_string($decoded) && str_contains($decoded, ':')) {
                    [$user, $pass] = explode(':', $decoded, 2);
                }
            }
        }

        $user = trim((string)$user);
        if ($user === '') {
            return null;
        }

        $client = OAuthClients::find($user);
        if (!$client || (int)($client['status'] ?? 0) !== 1) {
            return null;
        }

        $config = require dirname(__DIR__) . '/config/app.php';
        foreach (array_unique([(string)($config['token_hash_algorithm'] ?? 'sha512'), 'sha256']) as $algo) {
            if (hash_equals((string)$client['client_secret'], hash($algo, (string)$pass))) {
                return $client;
            }
        }

        return null;
    }

    /** @return array{user:array,client_id:string}|null */
    private function oauthToken(?string $requiredScope = null): ?array
    {
        $token = $this->bearerToken();
        if ($token === null) {
            return null;
        }

        $config = require dirname(__DIR__) . '/config/app.php';
        foreach (array_unique([(string)($config['token_hash_algorithm'] ?? 'sha512'), 'sha256']) as $algo) {
            $stmt = $this->db->prepare(
                'SELECT t.*, u.id AS uid, u.username, u.display_name, u.status AS user_status
                 FROM oauth_access_tokens t JOIN users u ON u.id = t.user_id
                 WHERE t.token_hash = :hash AND t.revoked = 0 AND t.expires_at > :now
                 LIMIT 1'
            );
            $stmt->execute([':hash' => hash($algo, $token), ':now' => date('Y-m-d H:i:s')]);
            $row = $stmt->fetch();
            if (!$row || (int)($row['user_status'] ?? 0) !== 1) {
                continue;
            }

            $scopes = preg_split('/[\s,]+/', trim((string)($row['scopes'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ($requiredScope !== null && !in_array($requiredScope, $scopes, true)) {
                return null;
            }

            return [
                'user' => [
                    'id' => (int)$row['uid'],
                    'username' => (string)$row['username'],
                    'display_name' => (string)$row['display_name'],
                ],
                'client_id' => (string)$row['client_id'],
                'scopes' => $scopes,
            ];
        }

        return null;
    }

    private function botKey(string $audience): ?array
    {
        $token = $this->bearerToken();
        if ($token === null) {
            return null;
        }

        return BotKeys::resolve($token, $audience);
    }

    private function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/^Bearer\s+(.+)$/i', (string)$header, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    private function jsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (is_string($raw) && trim($raw) !== '') {
            $data = json_decode($raw, true);
            if (is_array($data)) {
                return $data;
            }
        }

        return $_POST;
    }

    private function ip(): string
    {
        return (string)($_SERVER['REMOTE_ADDR'] ?? '');
    }

    private function userAgent(): string
    {
        return mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    private function rateLimited(int $retry): void
    {
        header('Retry-After: ' . $retry);
        Response::json(['error' => 'rate_limited', 'retry_after' => $retry], 429);
    }
}
