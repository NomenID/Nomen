<?php
namespace Nomen\Controllers;

use Nomen\Src\{AccountPolicy, ActivityLog, Admin, AutoUpdate, Brand, Cache, Csrf, Email, Gate, Hooks, Registration, Response, Schedule, SecurityPolicy, Settings};
use PDOException;

class AdminSettingsController
{
    public const LOGIN_2FA_OPTIONS = [
        'off'         => '关闭（只验密码）',
        'new_device'  => '仅新设备验证',
        'every_login' => '每次登录都验证',
    ];

    public const CACHE_OPTIONS = [
        'auto'  => '自动（Redis 可用就用，否则文件）',
        'redis' => 'Redis',
        'file'  => '文件',
        'db'    => '数据库',
    ];

    /** 内置选项 + 插件注册的驱动 */
    private static function cacheOptions(): array
    {
        return self::CACHE_OPTIONS + array_diff_key(Cache::available(), self::CACHE_OPTIONS);
    }

    /** 后台第二道闸：路由上的 can: 之外再按能力判一次。 */
    private static function requireAbility(string $ability): array
    {
        $admin = Admin::requireAdmin();
        if (!Gate::userCan((int)$admin['id'], $ability)) {
            Response::json(['success' => false, 'message' => '这个操作需要超级管理员权限（sudo）'], 403);
        }

        return $admin;
    }

    public function index(): void
    {
        $admin = Admin::requireAdmin();

        $policy = SecurityPolicy::mode();
        if (!isset(self::LOGIN_2FA_OPTIONS[$policy])) {
            $policy = 'off';
        }
        $securityPolicy = SecurityPolicy::effective();

        $backend = (string)Settings::get('cache.backend', 'auto');
        if (!isset(self::cacheOptions()[$backend])) {
            $backend = 'auto';
        }

        $registration = Registration::config();
        $registrationMethods = [];
        foreach (Registration::PRIMARY_METHODS as $method) {
            $registrationMethods[$method] = [
                'allowed' => !empty($registration['methods'][$method]),
                'capable' => Registration::capable($method),
            ];
        }

        Response::json(Hooks::filter('admin.settings.data', [
            'success'          => true,
            'policy'           => $policy,
            'securityPolicy'   => [
                'preset' => (string)$securityPolicy['preset'],
                'locked' => (bool)$securityPolicy['locked'],
            ],
            'login2faOptions'  => self::LOGIN_2FA_OPTIONS,
            'registration'     => [
                'email_required'                => (bool)$registration['email_required'],
                'email_optional_confirm'        => (bool)$registration['email_optional_confirm'],
                'email_required_for_privileged' => (bool)$registration['email_required_for_privileged'],
                'min_methods'                   => (int)$registration['min_methods'],
                'min_options'                   => range(1, Registration::MIN_METHODS_MAX),
                'methods'                       => $registrationMethods,
                'trust_oauth_email'             => (string)$registration['trust_oauth_email'],
                'trust_options'                 => Registration::TRUST_EMAIL,
            ],
            'account'          => [
                'show_disable_reason'  => AccountPolicy::showDisableReason(),
                'appeal_enabled'       => AccountPolicy::appealEnabled(),
                'appeal_user_replies'  => AccountPolicy::appealUserReplies(),
                'appeal_message_limit' => AccountPolicy::appealMessageLimit(),
            ],
            'backend'          => $backend,
            'cacheOptions'     => self::cacheOptions(),
            'effectiveBackend' => Cache::driverName(),
            'mailConfigured'   => Email::isConfigured(),
            'settingsReady'    => Settings::ready(),
            'schedule'         => Schedule::status(),
            'autoUpdate'       => AutoUpdate::status(),
            'apiEnabled'       => (string)Settings::get('api.nomen_api', '1') !== '0',
            'apiEndpoint'      => rtrim((string)Brand::get('base_url'), '/') . '/nomen-api',
            'policies'         => Brand::configuredPolicies(),
            'additionalTerms'  => Brand::additionalTerms(),
            'removedDashboardCards' => AdminController::removedDashboardCards((int)$admin['id']),
        ]));
    }

    public function update(): void
    {
        $admin = Admin::requireAdmin();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => '请求无效，请重试'], 422);
        }

        $policy = (string)($_POST['login_2fa'] ?? '');
        $backend = (string)($_POST['cache_backend'] ?? '');

        if (!isset(self::LOGIN_2FA_OPTIONS[$policy]) || !isset(self::cacheOptions()[$backend])) {
            Response::json(['success' => false, 'message' => '选项不在列表里，请重新选择'], 422);
        }

        // 注册策略：没提交的项沿用当前生效值，方便老插件只提交自己关心的字段
        $oldReg = Registration::config();
        $oldAccountShowReason = AccountPolicy::showDisableReason();
        $oldAccountAppeal = AccountPolicy::appealEnabled();
        $oldAccountReplies = AccountPolicy::appealUserReplies();
        $oldAccountLimit = AccountPolicy::appealMessageLimit();
        $accountShowReason = array_key_exists('account_show_disable_reason', $_POST)
            ? ((string)$_POST['account_show_disable_reason'] === '1' ? '1' : '0')
            : ($oldAccountShowReason ? '1' : '0');
        $accountAppeal = array_key_exists('account_appeal_enabled', $_POST)
            ? ((string)$_POST['account_appeal_enabled'] === '1' ? '1' : '0')
            : ($oldAccountAppeal ? '1' : '0');
        $accountReplies = array_key_exists('account_appeal_user_replies', $_POST)
            ? ((string)$_POST['account_appeal_user_replies'] === '1' ? '1' : '0')
            : ($oldAccountReplies ? '1' : '0');
        $accountLimitRaw = array_key_exists('account_appeal_message_limit', $_POST)
            ? trim((string)$_POST['account_appeal_message_limit'])
            : (string)$oldAccountLimit;
        if (!preg_match('/^\d+$/', $accountLimitRaw)
            || (int)$accountLimitRaw > AccountPolicy::MESSAGE_LIMIT_MAX) {
            Response::json([
                'success' => false,
                'message' => '消息条数必须是 0 到 ' . AccountPolicy::MESSAGE_LIMIT_MAX . ' 之间的整数',
            ], 422);
        }
        $accountLimit = (string)(int)$accountLimitRaw;
        $regEmailRequired = array_key_exists('registration_email_required', $_POST)
            ? ((string)$_POST['registration_email_required'] === '1' ? '1' : '0')
            : ($oldReg['email_required'] ? '1' : '0');
        $regEmailOptionalConfirm = array_key_exists('registration_email_optional_confirm', $_POST)
            ? ((string)$_POST['registration_email_optional_confirm'] === '1' ? '1' : '0')
            : (!empty($oldReg['email_optional_confirm']) ? '1' : '0');
        $regEmailForPrivileged = array_key_exists('registration_email_required_for_privileged', $_POST)
            ? ((string)$_POST['registration_email_required_for_privileged'] === '1' ? '1' : '0')
            : (!empty($oldReg['email_required_for_privileged']) ? '1' : '0');
        $regMin = array_key_exists('registration_min_methods', $_POST)
            ? (string)(int)$_POST['registration_min_methods']
            : (string)$oldReg['min_methods'];
        if (!in_array($regMin, array_map('strval', range(1, Registration::MIN_METHODS_MAX)), true)) {
            Response::json(['success' => false, 'message' => '选项不在列表里，请重新选择'], 422);
        }
        $regMethods = [];
        foreach (Registration::PRIMARY_METHODS as $method) {
            $key = 'registration_method_' . $method;
            $regMethods[$method] = array_key_exists($key, $_POST)
                ? ((string)$_POST[$key] === '1' ? '1' : '0')
                : (!empty($oldReg['methods'][$method]) ? '1' : '0');
        }
        $regTrust = array_key_exists('registration_trust_oauth_email', $_POST)
            ? (string)$_POST['registration_trust_oauth_email']
            : (string)$oldReg['trust_oauth_email'];
        if (!in_array($regTrust, Registration::TRUST_EMAIL, true)) {
            Response::json(['success' => false, 'message' => '选项不在列表里，请重新选择'], 422);
        }
        $capableCount = 0;
        foreach (Registration::PRIMARY_METHODS as $method) {
            if ($regMethods[$method] === '1' && Registration::capable($method)) {
                $capableCount++;
            }
        }
        if ((int)$regMin > max(1, $capableCount)) {
            Response::json(['success' => false, 'message' => '最少登录方式数超过了当前可用的注册方式数量，请先把对应方式打开'], 422);
        }

        $oldPolicy = SecurityPolicy::mode();
        if (SecurityPolicy::locked()) {
            // 站点用 config 把两步验证钉死时，后台表单只读，不能借保存其它设置绕过。
            $policy = $oldPolicy;
        }
        $oldBackend = (string)Settings::get('cache.backend', 'auto');
        $oldApi = (string)Settings::get('api.nomen_api', '1');
        $oldAuto = (string)Settings::get('update.auto', '1');
        $oldNotify = (string)Settings::get('update.notify_email', '');

        $apiEnabled = array_key_exists('api_nomen', $_POST)
            ? ((string)$_POST['api_nomen'] === '1' ? '1' : '0')
            : ($oldApi === '1' ? '1' : '0');

        $updateAuto = array_key_exists('update_auto', $_POST)
            ? ((string)$_POST['update_auto'] === '1' ? '1' : '0')
            : ($oldAuto === '1' ? '1' : '0');
        $updateNotify = array_key_exists('update_notify_email', $_POST)
            ? trim((string)$_POST['update_notify_email'])
            : $oldNotify;

        if ($updateNotify !== '' && !filter_var($updateNotify, FILTER_VALIDATE_EMAIL)) {
            Response::json(['success' => false, 'message' => '通知邮箱格式不正确'], 422);
        }

        $updates = [
            'security.login_2fa' => $policy,
            'cache.backend'      => $backend,
            'api.nomen_api'      => $apiEnabled,
            'update.auto'        => $updateAuto,
            'update.notify_email' => $updateNotify,
            'registration.email_required' => $regEmailRequired,
            'registration.email_optional_confirm' => $regEmailOptionalConfirm,
            'registration.email_required_for_privileged' => $regEmailForPrivileged,
            'registration.min_methods' => $regMin,
            'registration.method_password' => $regMethods['password'],
            'registration.method_email' => $regMethods['email'],
            'registration.method_oauth' => $regMethods['oauth'],
            'registration.trust_oauth_email' => $regTrust,
            'account.show_disable_reason' => $accountShowReason,
            'account.appeal_enabled' => $accountAppeal,
            'account.appeal_user_replies' => $accountReplies,
            'account.appeal_message_limit' => $accountLimit,
        ];

        if (array_key_exists('policies', $_POST)) {
            $list = self::decodeList($_POST['policies']);
            if ($list === null) {
                Response::json(['success' => false, 'message' => '政策链接格式不正确'], 422);
            }
            $updates['brand.policies'] = self::encodeList(self::normalizePolicies($list));
        }
        if (array_key_exists('additional_terms', $_POST)) {
            $list = self::decodeList($_POST['additional_terms']);
            if ($list === null) {
                Response::json(['success' => false, 'message' => '附加条款格式不正确'], 422);
            }
            $updates['brand.additional_terms'] = self::encodeList(self::normalizeTerms($list));
        }

        try {
            Settings::setMany($updates);
        } catch (PDOException $e) {
            error_log('[settings] 保存失败: ' . $e->getMessage());
            Response::json(['success' => false, 'message' => '数据库还没升级（缺 site_settings 表），先跑 php bin/nomen upgrade'], 500);
        }

        ActivityLog::record([
            'action'         => 'admin.site_settings',
            'category'       => ActivityLog::CAT_ADMIN,
            'actor_type'     => 'admin',
            'actor_id'       => (int)$admin['id'],
            'actor_username' => (string)$admin['username'],
            'summary'        => '修改站点设置',
            'changes'        => ActivityLog::diff(
                [
                    'login_2fa' => $oldPolicy,
                    'cache_backend' => $oldBackend,
                    'api_nomen' => $oldApi,
                    'update_auto' => $oldAuto,
                    'update_notify_email' => $oldNotify,
                    'registration_email_required' => $oldReg['email_required'] ? '1' : '0',
                    'registration_email_optional_confirm' => !empty($oldReg['email_optional_confirm']) ? '1' : '0',
                    'registration_email_required_for_privileged' => !empty($oldReg['email_required_for_privileged']) ? '1' : '0',
                    'registration_min_methods' => (string)$oldReg['min_methods'],
                    'registration_method_password' => !empty($oldReg['methods']['password']) ? '1' : '0',
                    'registration_method_email' => !empty($oldReg['methods']['email']) ? '1' : '0',
                    'registration_method_oauth' => !empty($oldReg['methods']['oauth']) ? '1' : '0',
                    'registration_trust_oauth_email' => (string)$oldReg['trust_oauth_email'],
                    'account_show_disable_reason' => $oldAccountShowReason ? '1' : '0',
                    'account_appeal_enabled' => $oldAccountAppeal ? '1' : '0',
                    'account_appeal_user_replies' => $oldAccountReplies ? '1' : '0',
                    'account_appeal_message_limit' => (string)$oldAccountLimit,
                ],
                [
                    'login_2fa' => $policy,
                    'cache_backend' => $backend,
                    'api_nomen' => $apiEnabled,
                    'update_auto' => $updateAuto,
                    'update_notify_email' => $updateNotify,
                    'registration_email_required' => $regEmailRequired,
                    'registration_email_optional_confirm' => $regEmailOptionalConfirm,
                    'registration_email_required_for_privileged' => $regEmailForPrivileged,
                    'registration_min_methods' => $regMin,
                    'registration_method_password' => $regMethods['password'],
                    'registration_method_email' => $regMethods['email'],
                    'registration_method_oauth' => $regMethods['oauth'],
                    'registration_trust_oauth_email' => $regTrust,
                    'account_show_disable_reason' => $accountShowReason,
                    'account_appeal_enabled' => $accountAppeal,
                    'account_appeal_user_replies' => $accountReplies,
                    'account_appeal_message_limit' => $accountLimit,
                ],
                [
                    'login_2fa', 'cache_backend', 'api_nomen', 'update_auto', 'update_notify_email',
                    'registration_email_required', 'registration_email_optional_confirm',
                    'registration_email_required_for_privileged', 'registration_min_methods',
                    'registration_method_password', 'registration_method_email', 'registration_method_oauth',
                    'registration_trust_oauth_email',
                    'account_show_disable_reason', 'account_appeal_enabled',
                    'account_appeal_user_replies', 'account_appeal_message_limit',
                ]
            ),
        ]);

        // 刚打开自动更新：把下一次检查排到最近一个心跳，不用等 12 小时
        if ($oldAuto !== '1' && $updateAuto === '1') {
            Schedule::requestNow('update.check');
        }

        Hooks::run('admin.settings.saved', [$policy, $backend, (int)$admin['id'], $apiEnabled]);

        Response::json(['success' => true, 'message' => '设置已保存，下次请求生效']);
    }

    /** POST /admin/settings/cache/clear - 只清本站前缀下的缓存 */
    public function clearCache(): void
    {
        $admin = Admin::requireAdmin();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => '请求无效，请重试'], 422);
        }

        $result = Cache::flush();
        Settings::forgetCache();

        if (!$result['supported']) {
            Response::json([
                'success'   => false,
                'supported' => false,
                'backend'   => $result['backend'],
            ], 422);
        }

        ActivityLog::record([
            'action'         => 'admin.cache_clear',
            'category'       => ActivityLog::CAT_ADMIN,
            'actor_type'     => 'admin',
            'actor_id'       => (int)$admin['id'],
            'actor_username' => (string)$admin['username'],
            'summary'        => '清空缓存（' . $result['backend'] . '，' . $result['deleted'] . ' 条）',
        ]);

        Response::json([
            'success'   => true,
            'supported' => true,
            'backend'   => $result['backend'],
            'deleted'   => (int)$result['deleted'],
        ]);
    }

    /** POST /admin/settings/schedule/run - 把任务排到下一次心跳，不在这个请求里执行 */
    public function scheduleRun(): void
    {
        $admin = self::requireAbility('schedule.run');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => '请求无效，请重试'], 422);
        }

        $task = trim((string)($_POST['task'] ?? ''));
        if (!Schedule::requestNow($task)) {
            Response::json(['success' => false, 'message' => '没有这个任务，或者数据库还没升级'], 422);
        }

        ActivityLog::record([
            'action'         => 'admin.schedule_run',
            'category'       => ActivityLog::CAT_ADMIN,
            'actor_type'     => 'admin',
            'actor_id'       => (int)$admin['id'],
            'actor_username' => (string)$admin['username'],
            'summary'        => '排入定时任务：' . $task,
        ]);

        Response::json(['success' => true, 'task' => $task]);
    }

    /** POST /admin/settings/update/check - 只查版本，不安装；结果直接回给后台 */
    public function checkUpdate(): void
    {
        self::requireAbility('updates.manage');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => '请求无效，请重试'], 422);
        }

        $result = AutoUpdate::check(false, true);

        Response::json([
            'success' => true,
            'result'  => $result,
            'status'  => AutoUpdate::status(),
        ]);
    }

    /** POST /admin/settings/update/run - 管理员点「立即更新」：排队，由调度器在下一分钟执行 */
    public function runUpdate(): void
    {
        $admin = self::requireAbility('updates.install');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => '请求无效，请重试'], 422);
        }

        $result = AutoUpdate::requestManual((int)$admin['id']);
        if (empty($result['success'])) {
            Response::json($result, 409);
        }

        ActivityLog::record([
            'action'         => 'admin.update_manual',
            'category'       => ActivityLog::CAT_ADMIN,
            'actor_type'     => 'admin',
            'actor_id'       => (int)$admin['id'],
            'actor_username' => (string)$admin['username'],
            'summary'        => '排入手动更新：' . (string)($result['version'] ?? ''),
        ]);

        Response::json([
            'success' => true,
            'message' => (string)($result['message'] ?? ''),
            'version' => (string)($result['version'] ?? ''),
        ]);
    }

    /** POST /admin/settings/update/reset - 清掉失败记忆，让同一版本可以再试 */
    public function resetUpdate(): void
    {
        $admin = self::requireAbility('updates.install');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => '请求无效，请重试'], 422);
        }

        AutoUpdate::resetFailure();

        ActivityLog::record([
            'action'         => 'admin.update_reset',
            'category'       => ActivityLog::CAT_ADMIN,
            'actor_type'     => 'admin',
            'actor_id'       => (int)$admin['id'],
            'actor_username' => (string)$admin['username'],
            'summary'        => '清除自动更新失败记录',
        ]);

        Response::json(['success' => true, 'message' => '失败记录已清除，下一次检查会重新尝试']);
    }

    /** @return array<int, array<string, mixed>>|null */
    private static function decodeList(mixed $raw): ?array
    {
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $data = json_decode($raw, true);

        return is_array($data) ? $data : null;
    }

    /** @param array<int, mixed> $list */
    private static function normalizePolicies(array $list): array
    {
        $out = [];
        foreach ($list as $policy) {
            if (!is_array($policy)) {
                continue;
            }
            $url = trim((string)($policy['url'] ?? ''));
            $label = trim((string)($policy['label'] ?? ''));
            $role = (string)($policy['role'] ?? 'other');
            if (!in_array($role, ['privacy', 'terms', 'other'], true)) {
                $role = 'other';
            }
            if ($url === '' || ($label === '' && $role === 'other')) {
                continue;
            }
            $out[] = ['role' => $role, 'label' => $label, 'url' => $url];
            if (count($out) === 3) {
                break;
            }
        }

        return $out;
    }

    /** @param array<int, mixed> $list */
    private static function normalizeTerms(array $list): array
    {
        $out = [];
        foreach ($list as $term) {
            if (!is_array($term)) {
                continue;
            }
            $label = trim((string)($term['label'] ?? ''));
            $url = trim((string)($term['url'] ?? ''));
            if ($label !== '' && $url !== '') {
                $out[] = ['label' => $label, 'url' => $url];
            }
        }

        return $out;
    }

    /** @param array<int, array<string, mixed>> $list */
    private static function encodeList(array $list): string
    {
        return $list === [] ? '' : (string)json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
