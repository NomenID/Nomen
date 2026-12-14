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
 * 应用区（真 SPA）的数据源：模板首屏和 /api/app/* 端点共用同一份构建逻辑，
 * 两边永远不会漂。返回结构 = 各 Vue 页面组件的 props 契约。
 */
final class AppData
{
    /** 组装 SPA 首屏的完整 props：viewer + csrf + 语言表 + 当前页数据 */
    public static function shell(int $userId, array $page): array
    {
        $props = [
            'viewer' => self::viewer($userId),
            'brand' => [
                'name'      => (string)Brand::get('name'),
                'logo'      => (string)Brand::get('logo'),
                'url'       => (string)Brand::get('base_url'),
                'copyright' => (string)Brand::get('copyright'),
                'poweredBy' => (bool)Brand::get('powered_by', true),
                'poweredUrl' => \Nomen\Src\Special\Version::PROJECT_URL,
            ],
            'footerHtml' => Footer::html('app'),
            'csrf' => Csrf::getToken(),
            'locales' => array_map(static fn(array $entry): array => [
                'slug' => (string)$entry['slug'],
                'name' => (string)$entry['name'],
                'english' => (string)$entry['english'],
                'code' => (string)$entry['code'],
            ], I18n::registry()),
            'page' => $page,
        ];

        $filtered = Hooks::filter('app.shell.props', $props, $userId, $page);
        if (!is_array($filtered)) {
            error_log('[Hooks] app.shell.props 的返回值不是数组，按原始 props 处理');
            return $props;
        }

        return $filtered;
    }

    /** 头部 / 导航要用的当前用户信息 */
    public static function viewer(int $userId): array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT id, username, display_name, avatar, role FROM users WHERE id = :id'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        $unreadCount = NotificationHelper::unreadCount($userId);
        $latest = $unreadCount > 0 ? NotificationHelper::latestUnread($userId) : null;

        $viewer = [
            'id' => $userId,
            'username' => (string)($user['username'] ?? ''),
            'displayName' => (string)($user['display_name'] ?? $user['username'] ?? ''),
            'avatarUrl' => \Nomen\Controllers\DashboardController::avatarUrlForUser($userId) ?? '',
            'nav' => Nav::items($userId),
            'isAdmin' => \Nomen\Controllers\AdminController::isAdminUser($userId),
            'unreadCount' => $unreadCount,
            'latestUnread' => $latest ? [
                'id' => (int)$latest['id'],
                'title' => (string)$latest['title'],
                'link' => Url::to((string)($latest['link'] ?: ('/notifications/' . (int)$latest['id']))),
            ] : null,
        ];

        return Hooks::filter('viewer.props', $viewer, $userId, $user);
    }

    /** @return array<int, array<string, mixed>> */
    private static function identitiesFor(int $userId): array
    {
        try {
            $stmt = Database::getInstance()->prepare(
                'SELECT ui.id, ui.provider_id, ui.display_name, ui.email, ui.created_at,
                        ip.slug AS provider_slug, ip.name AS provider_name
                 FROM user_identities ui
                 JOIN identity_providers ip ON ip.id = ui.provider_id
                 WHERE ui.user_id = :u
                 ORDER BY ip.sort_order ASC, ip.id ASC'
            );
            $stmt->execute([':u' => $userId]);

            return $stmt->fetchAll();
        } catch (\PDOException $e) {
            return [];
        }
    }

    private static function flash(): array
    {
        return [
            'error' => (string)(Session::getFlash('error') ?: ''),
            'success' => (string)(Session::getFlash('success') ?: ''),
        ];
    }

    private static function userRow(int $userId): array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT id, username, display_name, email, email_verified, avatar, bio, birth_date,
                    gender, country, two_factor_policy, status, role, created_at
               FROM users WHERE id = :id'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if (!$user) {
            Session::destroy();
            Response::redirect('/login');
        }
        return $user;
    }

    public static function dashboard(int $userId): array
    {
        $user = self::userRow($userId);
        $authorizations = \Nomen\Controllers\DashboardController::authorizationListFor($userId);
        $recentActivity = \Nomen\Controllers\DashboardController::activityFeedFor($userId);

        $flash = self::flash();

        return [
            'page' => 'dashboard',
            'data' => [
                'user' => [
                    'display_name' => (string)($user['display_name'] ?? $user['username']),
                    'username' => (string)$user['username'],
                    'avatar_url' => (string)(\Nomen\Controllers\DashboardController::avatarUrlForUser($userId) ?? ''),
                ],
                'authorizations' => $authorizations,
                'recentActivity' => $recentActivity,
                'success' => $flash['success'],
                'error' => $flash['error'],
            ],
        ];
    }

    public static function settings(int $userId): array
    {
        $user = self::userRow($userId);
        $emails = EmailSet::all($userId);
        $flash = self::flash();

        $gender = (string)($user['gender'] ?? '');
        $genderDisplay = $gender !== '' ? Gender::label($gender) : t('Not set');

        $verifiedEmails = array_values(array_filter($emails, static fn(array $row): bool => !empty($row['verified'])));

        $locationLabel = static function (array $row): string {
            $meta = 'IP: ' . ($row['ip_address'] ?: t('Unknown'));
            if (!empty($row['location'])) {
                $meta .= t(' · Location: ') . $row['location'];
            }
            return $meta;
        };

        $activeTokens = array_map(static function (array $token) use ($locationLabel): array {
            return [
                'deviceId' => (string)$token['device_id'],
                'deviceName' => (string)($token['device_name'] ?: t('Unknown device')),
                'isCurrent' => $token['device_id'] === ($_COOKIE['caellab_device_id'] ?? ''),
                'meta' => $locationLabel($token)
                    . t(' · First seen: ') . Time::display((string)$token['first_seen_at'])
                    . t(' · Last seen: ') . Time::display((string)$token['last_seen_at']),
            ];
        }, \Nomen\Controllers\DashboardController::activeTokensFor($userId));

        $currentDeviceId = $_COOKIE['caellab_device_id'] ?? '';
        $trustedDevices = array_map(static function (array $device) use ($locationLabel, $currentDeviceId): array {
            $meta = $locationLabel($device)
                . t(' · First seen: ') . Time::display((string)$device['first_seen_at'])
                . t(' · Last seen: ') . Time::display((string)$device['last_seen_at']);
            if (!empty($device['trusted_at'])) {
                $meta .= t(' · Trusted until: ') . Time::displayShifted((string)$device['trusted_at'], '+90 days');
            }
            return [
                'deviceId' => (string)$device['device_id'],
                'deviceName' => (string)($device['device_name'] ?: t('Unknown device')),
                'isCurrent' => $device['device_id'] === $currentDeviceId,
                'meta' => $meta,
            ];
        }, \Nomen\Controllers\DashboardController::trustedDevicesFor($userId));

        return [
            'page' => 'settings',
            'data' => [
                'features' => Features::all(),
                'user' => [
                    'username' => (string)$user['username'],
                    'email' => (string)($user['email'] ?? ''),
                    'displayName' => (string)($user['display_name'] ?? ''),
                    'bio' => (string)($user['bio'] ?? ''),
                    'avatarUrl' => (string)(\Nomen\Controllers\DashboardController::avatarUrlForUser($userId) ?? ''),
                    'birthDateDisplay' => $user['birth_date'] ? date(t('Y-m-d'), strtotime((string)$user['birth_date'])) : t('Not set'),
                    'genderDisplay' => t($genderDisplay),
                    'gender' => $gender,
                    'genderOptions' => Gender::translated(),
                    'birthDate' => $user['birth_date'] ? date('Y-m-d', strtotime((string)$user['birth_date'])) : '',
                    'canEditGender' => Profile::editableByUser('gender', $user),
                    'canEditBirthDate' => Profile::editableByUser('birth_date', $user),
                    'genderLockReason' => Profile::lockReason('gender', $user),
                    'birthDateLockReason' => Profile::lockReason('birth_date', $user),
                    'countryDisplay' => (string)($user['country'] ?: t('Not set')),
                    'createdAtDisplay' => Time::display((string)$user['created_at']),
                    'twoFactorPolicy' => (string)($user['two_factor_policy'] ?? 'new_device'),
                    'contactVerified' => !empty($user['email_verified'])
                        || EmailSet::hasVerified($userId)
                        || (Features::guardians() && FamilyHelper::guardianConfirmed($userId)),
                    'assistLabel' => t(RecoveryHelper::ASSIST_LABEL),
                    'error' => $flash['error'],
                    'success' => $flash['success'],
                ],
                'emails' => array_map(static fn(array $row): array => [
                    'id' => (int)$row['id'],
                    'email' => (string)$row['email'],
                    'is_primary' => !empty($row['is_primary']),
                    'verified' => !empty($row['verified']),
                ], $emails),
                'maxEmails' => EmailSet::MAX,
                'verifiedEmails' => array_map(static fn(array $row): array => [
                    'email' => (string)$row['email'],
                    'is_primary' => !empty($row['is_primary']),
                ], $verifiedEmails),
                'notifSettings' => NotificationHelper::getSettings($userId),
                'locales' => I18n::switchingAllowed() ? array_map(static fn(array $entry): array => [
                    'slug' => (string)$entry['slug'],
                    'name' => (string)$entry['name'],
                    'english' => (string)$entry['english'],
                ], I18n::registry()) : [],
                'currentLocale' => I18n::locale(),
                'skins' => array_map(static fn(array $entry): array => [
                    'slug' => (string)$entry['slug'],
                    'name' => (string)$entry['name'],
                    'description' => t((string)($entry['description'] ?? '')),
                ], array_values(Skins::available())),
                'currentSkin' => Skins::active(),
                'timeZone' => [
                    'allowed'   => Time::userTimeZoneAllowed(),
                    'current'   => Time::userTimeZoneAllowed() ? Time::storedZoneName($userId) : '',
                    'effective' => Time::zoneLabel(Time::zoneFor($userId)),
                    'site'      => Time::zoneLabel(Time::siteZone()),
                    'groups'    => Time::userTimeZoneAllowed() ? Time::timezoneOptions() : [],
                ],
                'activeTokens' => $activeTokens,
                'trustedDevices' => $trustedDevices,
                'identities' => self::identitiesFor($userId),
                'identityProviders' => IdentityProviders::publicList(),
                'urls' => [
                    'avatar' => '/settings/avatar',
                    'profile' => '/settings/profile',
                    'password' => '/settings/password',
                    'sendResetCode' => '/settings/password/send-code',
                    'resetCode' => '/settings/password/reset-code',
                    'revokeDevice' => '/settings/devices/revoke',
                    'tempKeys' => [
                        'list' => '/settings/temp-keys',
                        'create' => '/settings/temp-keys',
                        'remove' => '/settings/temp-keys/delete',
                        'generate' => '/settings/temp-keys/generate',
                    ],
                ],
            ],
        ];
    }

    public static function family(int $userId): array
    {
        $user = \Nomen\Controllers\FamilyController::userDataFor($userId);

        $membership = FamilyHelper::childMembership($userId);
        $groups = FamilyHelper::groupsOfGuardian($userId);

        $childrenByGroup = [];
        foreach ($groups as $group) {
            $childrenByGroup[(int)$group['id']] = FamilyHelper::childrenOf((int)$group['id']);
        }

        $invitations = !empty($user['email'])
            ? FamilyHelper::claimableGroupsForEmail((string)$user['email'])
            : [];

        $mapGuardian = static fn(array $g): array => [
            'username' => (string)($g['username'] ?: $g['email']),
            'email' => (string)$g['email'],
            'user_id' => (int)($g['user_id'] ?? 0),
            'relationship' => (string)($g['relationship'] ?? 'other'),
        ];

        $mapChild = static fn(array $child): array => [
            'user_id' => (int)$child['user_id'],
            'username' => (string)$child['username'],
            'age' => FamilyHelper::ageOf($child['birth_date'] ?? null),
            'birth_date' => (string)($child['birth_date'] ?? ''),
            'gender' => (string)($child['gender'] ?? ''),
            'status' => (string)$child['status'],
            'user_status' => (int)($child['user_status'] ?? 1),
        ];

        $groupsOut = [];
        foreach ($groups as $group) {
            $groupsOut[] = [
                'id' => (int)$group['id'],
                'guardian_email' => (string)($group['guardian_email'] ?? ''),
                'guardians' => array_values(array_map($mapGuardian, FamilyHelper::guardiansOf((int)$group['id']))),
                'children' => array_map($mapChild, $childrenByGroup[(int)$group['id']] ?? []),
            ];
        }

        $statusLabels = [
            FamilyHelper::MEMBER_PENDING => '邀请中',
            FamilyHelper::MEMBER_ACTIVE => '已加入',
            FamilyHelper::MEMBER_INDEPENDENT => '已停止监护',
            FamilyHelper::MEMBER_REMOVED => '已退出',
        ];

        $flash = self::flash();

        return [
            'page' => 'family',
            'data' => [
                'user' => [
                    'id' => $userId,
                    'age' => FamilyHelper::ageOf($user['birth_date'] ?? null),
                    'hasOwnEmail' => !empty($user['email']),
                    'accountAgeOk' => !empty($user['created_at']) && strtotime((string)$user['created_at']) <= strtotime('-' . FamilyHelper::MIN_ACCOUNT_DAYS . ' days'),
                    'claimPendingMasked' => RecoveryHelper::maskEmail((string)Session::get('family_claim_email', '')),
                ],
                'membership' => $membership ? [
                    'status' => (string)$membership['status'],
                    'label' => t($statusLabels[$membership['status']] ?? $membership['status']),
                ] : null,
                'guardians' => $membership ? array_values(array_map($mapGuardian, FamilyHelper::guardiansOf((int)$membership['group_id']))) : [],
                'groups' => $groupsOut,
                'childrenByGroup' => array_map(
                    static fn(array $rows): array => array_map($mapChild, $rows),
                    $childrenByGroup
                ),
                'invitations' => array_map(static fn(array $invite): array => [
                    'email' => (string)$invite['email'],
                    'child_names' => (string)($invite['child_names'] ?? ''),
                ], $invitations),
                'releaseCheck' => $membership ? (FamilyHelper::canRelease($user) ?: []) : [],
                'releaseReasons' => FamilyHelper::RELEASE_REASONS,
                'consentAge' => FamilyHelper::consentAgeFor($user['country'] ?? null),
                'minDays' => FamilyHelper::MIN_ACCOUNT_DAYS,
                'relationships' => FamilyHelper::RELATIONSHIPS,
                'genders' => Gender::translated(),
                'claimPending' => (string)Session::get('family_claim_email', ''),
                'resetChild' => (int)Session::get('family_reset_child', 0),
                'error' => $flash['error'],
                'success' => $flash['success'],
            ],
        ];
    }

    public static function notifications(int $userId, int $page = 1): array
    {
        $page = max(1, $page);
        $perPage = 20;

        ['items' => $items, 'total' => $total] = NotificationHelper::listFor($userId, $page, $perPage);
        $totalPages = max(1, (int)ceil($total / $perPage));

        $flash = self::flash();

        return [
            'page' => 'notifications',
            'data' => [
                'items' => array_map(static function (array $item): array {
                    $plain = mb_substr(strip_tags((string)$item['body']), 0, 80, 'UTF-8');
                    return [
                        'id' => (int)$item['id'],
                        'category' => (string)$item['category'],
                        'categoryLabel' => t(NotificationHelper::CATEGORY_LABELS[$item['category']] ?? 'System notice'),
                        'title' => (string)$item['title'],
                        'excerpt' => $plain . (mb_strlen(strip_tags((string)$item['body']), 'UTF-8') > 80 ? '…' : ''),
                        'read' => !empty($item['read_at']),
                        'createdAt' => Time::display((string)$item['created_at']),
                    ];
                }, $items),
                'page' => $page,
                'totalPages' => $totalPages,
                'total' => (int)$total,
                'unreadCount' => NotificationHelper::unreadCount($userId),
                'error' => $flash['error'],
                'success' => $flash['success'],
            ],
        ];
    }

    public static function notificationDetail(int $userId, int $id): array
    {
        $notification = NotificationHelper::get($userId, $id);
        if (!$notification) {
            return [];
        }

        NotificationHelper::markRead($userId, $id);
        $notification['read_at'] = $notification['read_at'] ?: Time::now();

        return [
            'page' => 'notification-detail',
            'data' => [
                'notification' => [
                    'id' => (int)$notification['id'],
                    'category' => (string)$notification['category'],
                    'categoryLabel' => t(NotificationHelper::CATEGORY_LABELS[$notification['category']] ?? 'System notice'),
                    'title' => (string)$notification['title'],
                    'body' => (string)$notification['body'],
                    'link' => (string)($notification['link'] ?? ''),
                    'linkText' => (string)($notification['link_text'] ?? ''),
                    'createdAt' => Time::display((string)$notification['created_at']),
                ],
            ],
        ];
    }

    /**
     * Bot keys 页：平台目录 + 密钥列表 + 待批 + 活动。
     * 目录里 group / level 是给「资源 → 级别」那张表用的；没写 group 的 scope 各自成行。
     */
    public static function bot(int $userId): array
    {
        $user = self::userRow($userId);
        $audiences = [];

        foreach (BotScopes::catalog() as $id => $meta) {
            $resources = ['label' => '', 'items' => [], 'error' => ''];
            if (is_array($meta['resources'] ?? null)) {
                $resources['label'] = (string)($meta['resources']['label'] ?? 'Sites');
                try {
                    $resources['items'] = BotScopes::resources($id, $user);
                } catch (\Throwable $e) {
                    $resources['error'] = $e->getMessage();
                }
            }

            $groups = [];
            foreach (BotScopes::scopeGroups($id) as $group) {
                $groups[] = [
                    'id' => (string)$group['id'],
                    'label' => t((string)$group['label']),
                    'scopes' => array_map(static fn(array $scope): array => [
                        'id' => (string)$scope['id'],
                        'label' => t((string)$scope['label']),
                        'description' => t((string)$scope['description']),
                        'level' => (string)$scope['level'],
                    ], $group['scopes']),
                ];
            }

            $implicit = BotScopes::implicitScope($id);
            $audiences[] = [
                'id' => $id,
                'label' => t((string)$meta['label']),
                'site' => (string)$meta['site'],
                'groups' => $groups,
                'implicit' => $implicit === null ? null : [
                    'id' => BotScopes::OWN,
                    'label' => t((string)$implicit['label']),
                    'description' => t((string)$implicit['description']),
                ],
                'resources' => $resources,
            ];
        }

        $keys = [];
        $keyNames = [];
        foreach (BotKeys::listForUser($userId) as $row) {
            $public = BotKeys::publicRow($row);
            $keyNames[$public['uid']] = $public['name'];

            $platforms = [];
            foreach ($public['scopes_by_audience'] as $audience => $scopes) {
                $meta = BotScopes::audience((string)$audience);
                $platforms[] = [
                    'id' => (string)$audience,
                    'label' => $meta !== null ? t((string)$meta['label']) : (string)$audience,
                    'scopes' => $scopes,
                    'permissions' => self::permissionSummary((string)$audience, $scopes),
                    'sites' => (array)($public['resources_by_audience'][$audience]['sites'] ?? []),
                ];
            }

            $status = (string)$public['status'];
            $keys[] = $public + [
                'platforms' => $platforms,
                'status_label' => t(self::STATUS_LABELS[$status] ?? $status),
                'expires_label' => $public['never_expires']
                    ? t('Never expires')
                    : Time::display((string)$public['expires_at']),
                'created_label' => Time::display((string)$public['created_at']),
                'last_used_label' => $public['last_used_at']
                    ? Time::display((string)$public['last_used_at'])
                    : '',
            ];
        }

        $pending = [];
        foreach (BotApprovals::pendingForUser($userId) as $row) {
            $item = BotApprovals::publicRow($row);
            $pending[] = [
                'uid' => (string)$item['uid'],
                'action' => (string)($item['summary']['action'] ?? $item['action']),
                'key_name' => $keyNames[(string)$item['key_uid']] ?? t('Deleted key'),
                'expires_label' => Time::display((string)$item['expires_at']),
                'url' => '/bot/approvals/' . $item['uid'],
            ];
        }

        $events = [];
        foreach (BotEvents::recentForUser($userId, 20) as $event) {
            $events[] = [
                'time' => Time::display((string)$event['created_at']),
                'action' => (string)$event['action'],
                'status' => (string)$event['status'],
                'ip' => (string)$event['ip'],
            ];
        }

        $ttl = BotScopes::ttl();

        return [
            'page' => 'bot',
            'data' => [
                'audiences' => $audiences,
                'keys' => $keys,
                'pending' => $pending,
                'events' => $events,
                'ttl' => [
                    'default' => $ttl['default_days'],
                    'max' => $ttl['max_days'],
                    'options' => $ttl['options'],
                    'allow_never' => $ttl['allow_never'],
                    'max_date' => date('Y-m-d', time() + $ttl['max_days'] * 86400),
                ],
                'urls' => [
                    'create' => '/bot/keys',
                    'update' => '/bot/keys/',
                    'revoke' => '/bot/keys/',
                    'delete' => '/bot/keys/',
                ],
                'flash' => self::flash(),
            ],
        ];
    }

    /** 「Developer apps · Write」这种摘要，给钥匙卡片用 */
    private static function permissionSummary(string $audience, array $scopes): array
    {
        $out = [];
        foreach (BotScopes::scopeGroups($audience) as $group) {
            $level = '';
            foreach ($group['scopes'] as $scope) {
                if (!in_array($scope['id'], $scopes, true)) {
                    continue;
                }
                if ($scope['level'] === 'write') {
                    $level = 'write';
                    break;
                }
                $level = $level === '' ? 'read' : $level;
            }
            if ($level !== '') {
                $out[] = [
                    'label' => t((string)$group['label']),
                    'level' => $level,
                    'level_label' => t($level === 'write' ? 'Write' : 'Read'),
                ];
            }
        }

        return $out;
    }

    private const STATUS_LABELS = [
        BotKeys::STATUS_ACTIVE => 'Active',
        BotKeys::STATUS_EXPIRED => 'Expired',
        BotKeys::STATUS_REVOKED => 'Revoked',
    ];
}
