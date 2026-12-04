<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

use PDO;

/**
 * BotKey 的 audience / scope 目录。
 *
 * 核心只内置 local（本站）这一组；生态站点的 scope 由站点私有的
 * config/botkeys.php 或插件通过 bot.scopes 钩子提供，核心不认识 Space / XCC。
 *
 * 每个 scope 可以带 group（资源组）和 level（read / write），签发页面照 Cloudflare
 * 的令牌面板排成「资源 → 级别」；没写 group 的 scope 各占一行，保持老配置能用。
 */
final class BotScopes
{
    public const LOCAL = 'local';

    /** 隐式 scope：始终带在密钥上，只放宽「能碰到哪些资源」，不额外给能力 */
    public const OWN = 'own';
    public const OWN_LABEL = 'Content created by this key';

    private static ?array $catalog = null;
    private static ?array $config = null;

    public static function config(): array
    {
        if (self::$config === null) {
            $file = dirname(__DIR__) . '/config/botkeys.php';
            self::$config = is_file($file) ? (array)require $file : [];
        }

        return self::$config;
    }

    /** 丢掉目录和配置缓存；测试和长驻进程改了配置之后调用。 */
    public static function flush(): void
    {
        self::$catalog = null;
        self::$config = null;
    }

    /** @return array<string, array> audience => 元数据 */
    public static function catalog(): array
    {
        if (self::$catalog !== null) {
            return self::$catalog;
        }

        $audiences = [
            self::LOCAL => [
                'label' => 'This site',
                'site'  => '',
                'client_id' => '',
                'scopes' => self::localScopes(),
            ],
        ];

        foreach ((array)(self::config()['audiences'] ?? []) as $id => $meta) {
            $id = (string)$id;
            if ($id === '' || isset($audiences[$id])) {
                continue;
            }
            $audiences[$id] = [
                'label' => (string)($meta['label'] ?? $id),
                'site' => (string)($meta['site'] ?? ''),
                'client_id' => (string)($meta['client_id'] ?? ''),
                'scopes' => self::normalizeScopeCatalog((array)($meta['scopes'] ?? [])),
                'resources' => is_array($meta['resources'] ?? null) ? $meta['resources'] : null,
            ];
        }

        $audiences = (array)Hooks::filter('bot.scopes', $audiences);

        // own 在钩子之后注入：站点可以改目录，但不能把「自己建的东西自己碰不到」这个底线删掉。
        foreach ($audiences as $id => $meta) {
            if (!is_array($meta['scopes'] ?? null)) {
                $audiences[$id]['scopes'] = [];
            }
            $audiences[$id]['scopes'][self::OWN] = [
                'label' => self::OWN_LABEL,
                'description' => 'Always included. It only widens which resources the key can reach; it never adds a permission.',
                'risk' => 'write',
                'level' => 'write',
                'implicit' => true,
            ];
        }

        self::$catalog = $audiences;

        return self::$catalog;
    }

    /** @return array<string, array> */
    public static function localScopes(): array
    {
        return self::normalizeScopeCatalog([
            'site.authorizations.read' => [
                'label' => 'Read authorized apps',
                'description' => 'List the apps you have authorized on this site.',
                'risk' => 'read',
                'group' => 'Authorized apps',
                'level' => 'read',
            ],
            'site.authorizations.revoke' => [
                'label' => 'Revoke app access',
                'description' => 'Revoke an app’s access to your account and its tokens.',
                'risk' => 'write',
                'group' => 'Authorized apps',
                'level' => 'write',
            ],
            'site.apps.read' => [
                'label' => 'Read developer apps',
                'description' => 'List the OAuth apps you own.',
                'risk' => 'read',
                'group' => 'Developer apps',
                'level' => 'read',
            ],
            'site.apps.write' => [
                'label' => 'Manage developer apps',
                'description' => 'Create, update, and delete OAuth apps you own.',
                'risk' => 'write',
                'group' => 'Developer apps',
                'level' => 'write',
            ],
        ]);
    }

    /** 允许简写：['scope.id', ...] 或 ['scope.id' => ['label' => ...]] */
    private static function normalizeScopeCatalog(array $scopes): array
    {
        $out = [];
        foreach ($scopes as $id => $meta) {
            if (is_int($id)) {
                $id = (string)$meta;
                $meta = [];
            }
            $id = trim((string)$id);
            if ($id === '') {
                continue;
            }
            $meta = is_array($meta) ? $meta : [];
            $risk = (string)($meta['risk'] ?? 'write');
            if (!in_array($risk, ['read', 'write', 'destructive'], true)) {
                $risk = 'write';
            }

            $level = (string)($meta['level'] ?? '');
            if (!in_array($level, ['read', 'write'], true)) {
                $level = $risk === 'read' ? 'read' : 'write';
            }

            $out[$id] = [
                'label' => (string)($meta['label'] ?? $id),
                'description' => (string)($meta['description'] ?? ''),
                'risk' => $risk,
                'group' => trim((string)($meta['group'] ?? '')),
                'level' => $level,
                'implicit' => !empty($meta['implicit']),
            ];
        }

        return $out;
    }

    public static function audience(string $id): ?array
    {
        return self::catalog()[$id] ?? null;
    }

    public static function scope(string $audience, string $scope): ?array
    {
        return self::audience($audience)['scopes'][$scope] ?? null;
    }

    /**
     * 权限表要用的分组：同一 group 的 scope 排一行，按 level 归并。
     *
     * @return array<int, array{id:string,label:string,scopes:array<int,array>}>
     */
    public static function scopeGroups(string $audience): array
    {
        $meta = self::audience($audience);
        $groups = [];

        foreach ((array)($meta['scopes'] ?? []) as $id => $scope) {
            if (!empty($scope['implicit'])) {
                continue;
            }
            $label = (string)$scope['group'] !== '' ? (string)$scope['group'] : (string)$scope['label'];
            $key = (string)$scope['group'] !== '' ? 'g:' . $label : 's:' . $id;

            if (!isset($groups[$key])) {
                $groups[$key] = ['id' => $key, 'label' => $label, 'scopes' => []];
            }
            $groups[$key]['scopes'][] = [
                'id' => (string)$id,
                'label' => (string)$scope['label'],
                'description' => (string)$scope['description'],
                'level' => (string)$scope['level'],
                'risk' => (string)$scope['risk'],
            ];
        }

        return array_values($groups);
    }

    /** 该 audience 的隐式 scope 定义；没有就返回 null */
    public static function implicitScope(string $audience): ?array
    {
        $scope = self::audience($audience)['scopes'][self::OWN] ?? null;

        return is_array($scope) ? $scope : null;
    }

    /**
     * 只保留该 audience 认识的 scope；unknown 原样返回给调用方报错。
     *
     * @return array{0: array<int,string>, 1: array<int,string>} [valid, unknown]
     */
    public static function checkScopes(string $audience, array $scopes): array
    {
        $known = self::audience($audience)['scopes'] ?? [];
        $valid = [];
        $unknown = [];

        foreach ($scopes as $scope) {
            if (!is_string($scope) || trim($scope) === '') {
                continue;
            }
            $scope = trim($scope);
            if (isset($known[$scope])) {
                $valid[] = $scope;
            } else {
                $unknown[] = $scope;
            }
        }

        return [array_values(array_unique($valid)), array_values(array_unique($unknown))];
    }

    /** OAuth 客户端 → 它能签发的 audience（站点私有配置或 bot.clients 钩子） */
    public static function clientAudience(string $clientId): ?array
    {
        $clients = Hooks::filter('bot.clients', (array)(self::config()['clients'] ?? []));
        $entry = is_array($clients) ? ($clients[$clientId] ?? null) : null;
        if (!is_array($entry)) {
            return null;
        }

        $audience = (string)($entry['audience'] ?? '');
        if ($audience === '' || self::audience($audience) === null) {
            return null;
        }

        return [
            'audience' => $audience,
            'allow_key_creation' => (bool)($entry['allow_key_creation'] ?? false),
        ];
    }

    /** @return array{default_days:int,max_days:int,options:array<int,int>,allow_never:bool} */
    public static function ttl(): array
    {
        $ttl = (array)(self::config()['ttl'] ?? []);
        $default = (int)($ttl['default_days'] ?? 30);
        $max = (int)($ttl['max_days'] ?? 90);
        $max = max(1, min(365, $max));
        $default = max(1, min($max, $default));

        $options = [];
        foreach ((array)($ttl['options'] ?? [1, 7, 30, 90]) as $days) {
            $days = (int)$days;
            if ($days >= 1 && $days <= $max) {
                $options[] = $days;
            }
        }
        $options = array_values(array_unique($options));
        sort($options);
        if ($options === []) {
            $options = [$max];
        }
        if (!in_array($default, $options, true)) {
            $default = $options[0];
        }

        return [
            'default_days' => $default,
            'max_days' => $max,
            'options' => $options,
            'allow_never' => (bool)($ttl['allow_never'] ?? true),
        ];
    }

    /**
     * bot_events 保留多少天；0 表示不自动删。默认 90 天，最少 7 天。
     */
    public static function retentionDays(): int
    {
        $events = (array)(self::config()['events'] ?? []);
        $days = (int)($events['retention_days'] ?? 90);

        if ($days <= 0) {
            return 0;
        }

        return max(7, min(3650, $days));
    }

    /**
     * 签发页某个平台要显示的「可勾选资源」。
     *
     * 插件先用 bot.resources 接管：返回数组就用它（空数组表示「没有资源」，也不再问 provider）；
     * 返回 null 才走站点配置的 provider。这样插件自己的资源类型不用等 5 秒网络超时。
     *
     * @return array<int, array{id:string,name:string}>
     */
    public static function resources(string $audience, array $user): array
    {
        $meta = self::audience($audience);
        if ($meta === null) {
            return [];
        }

        $provided = Hooks::filter('bot.resources', null, $audience, $user, $meta);
        if ($provided !== null) {
            if (!is_array($provided)) {
                error_log('[BotScopes] bot.resources 必须返回数组或 null（' . $audience . '）');
                return [];
            }

            return self::normalizeResourceItems($provided);
        }

        $spec = is_array($meta['resources'] ?? null) ? $meta['resources'] : null;
        if ($spec === null || empty($spec['provider'])) {
            return [];
        }

        return self::remoteResources($audience, $user);
    }

    /**
     * 站点私有配置里声明的资源提供方（例如 Space 的站点列表）。
     * 只给本站在签发页面用；资源站自己创建 key 时不需要。
     *
     * @return array<int, array{id:string,name:string}>
     */
    public static function remoteResources(string $audience, array $user): array
    {
        $meta = self::audience($audience);
        $resources = is_array($meta['resources'] ?? null) ? $meta['resources'] : null;
        if ($resources === null || empty($resources['provider'])) {
            return [];
        }

        $clientId = (string)($meta['client_id'] ?? '');
        if ($clientId === '') {
            throw new \RuntimeException('资源提供方缺少 client_id');
        }

        $db = Database::getInstance();
        $sub = Oidc::subject($db, (int)$user['id'], $clientId);

        $url = (string)$resources['provider'];
        $sep = str_contains($url, '?') ? '&' : '?';
        $url .= $sep . http_build_query(['sub' => $sub]);

        $key = '';
        if (!empty($resources['provider_key_env'])) {
            $key = (string)(getenv((string)$resources['provider_key_env']) ?: '');
        }
        if ($key === '' && !empty($resources['provider_key'])) {
            $key = (string)$resources['provider_key'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTPHEADER => $key !== '' ? ['X-Bot-Key: ' . $key] : [],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if (!is_string($body) || $code !== 200) {
            throw new \RuntimeException('读取站点列表失败');
        }

        $data = json_decode($body, true);
        $items = is_array($data) ? ($data['items'] ?? $data['sites'] ?? []) : [];

        return self::normalizeResourceItems($items);
    }

    /**
     * 资源列表统一成 [{id,name}]：接受 "site-a" 和 {"id":"a","name":"Site A"} 两种写法。
     *
     * @return array<int, array{id:string,name:string}>
     */
    private static function normalizeResourceItems(mixed $items): array
    {
        $out = [];

        foreach ((array)$items as $item) {
            if (is_string($item) && trim($item) !== '') {
                $out[] = ['id' => trim($item), 'name' => trim($item)];
                continue;
            }
            if (is_array($item) && !empty($item['name'])) {
                $out[] = [
                    'id' => (string)($item['id'] ?? $item['name']),
                    'name' => (string)$item['name'],
                ];
            }
        }

        return $out;
    }

    /** 校验 resources 结构；返回清理后的数组，非法时抛异常 */
    public static function normalizeResources(string $audience, array $resources): array
    {
        $meta = self::audience($audience);
        $spec = is_array($meta['resources'] ?? null) ? $meta['resources'] : null;

        if ($spec === null) {
            return [];
        }

        $sites = $resources['sites'] ?? [];
        if ($sites === '*' || $sites === ['*']) {
            return ['sites' => ['*']];
        }
        if (!is_array($sites)) {
            throw new \InvalidArgumentException('站点列表格式不正确');
        }

        $out = [];
        foreach ($sites as $site) {
            if (!is_string($site) || !preg_match('/^[a-z0-9][a-z0-9-]{0,29}$/', $site)) {
                throw new \InvalidArgumentException('站点名不合法');
            }
            $out[] = $site;
        }

        $out = array_values(array_unique($out));
        if (count($out) > 100) {
            throw new \InvalidArgumentException('站点数量过多');
        }

        return ['sites' => $out];
    }

    /**
     * 把密钥行上的 resources 读成「按平台分组」的结构。
     * 老行是 {"sites":[...]}，归到它当时的 audience 名下。
     *
     * @return array<string, array>
     */
    public static function resourcesByAudience(array $key): array
    {
        $raw = json_decode((string)($key['resources'] ?? ''), true);
        if (!is_array($raw) || $raw === []) {
            return [];
        }

        if (isset($raw['sites']) || array_is_list($raw)) {
            $audience = (string)($key['audience'] ?? '');

            return $audience !== '' ? [$audience => $raw] : [];
        }

        return $raw;
    }

    /** @return array 该平台的资源白名单；没有就空数组 */
    public static function resourcesFor(array $key, ?string $audience = null): array
    {
        $map = self::resourcesByAudience($key);
        $audience = $audience ?? (string)($key['audience'] ?? '');

        return is_array($map[$audience] ?? null) ? $map[$audience] : [];
    }

    /** 该 key 是否允许操作某个资源 */
    public static function resourceAllowed(array $key, string $resource, ?string $audience = null): bool
    {
        $audience = $audience ?? (string)($key['audience'] ?? '');
        $resources = self::resourcesFor($key, $audience);
        $sites = $resources['sites'] ?? [];
        $allowed = false;

        if (is_array($sites) && $sites !== []) {
            $allowed = in_array('*', $sites, true) || in_array($resource, $sites, true);
        }

        // 非 sites 的资源类型交给插件：返回 true 就是放行，false 兜底拒绝
        return (bool)Hooks::filter('bot.resource.allowed', $allowed, $key, $resource, $audience);
    }

    public static function json(array $data): string
    {
        return (string)json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
