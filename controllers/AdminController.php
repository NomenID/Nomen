<?php
namespace Nomen\Controllers;

use Nomen\Src\{AccountAppeal, AccountBlocked, AccountPolicy, AccountStatus, ActivityLog, Assets, AutoUpdate, Cache, Csrf, Database, Email, EmailPolicy, EmailSet, EmailTemplate, FamilyHelper, Features, Gate, Gender, Hooks, I18n, Password, Permissions, Plugins, RecoveryHelper, RedisClient, Registration, Response, SecurityScreen, Session, SiteHealth, TextDiff, Time, Unid, UpdateCheck, Upgrade, UserActivity, UserDeletion};
use PDO;

/**
 * 管理后台。每个方法首行都做一次 requireAdmin()：
 * Router 的 admin 中间件是第一道闸，这里是第二道，避免将来漏配中间件就裸奔。
 */
class AdminController
{
    private const PER_PAGE = 20;

    /** 后台删号的时间窗：只允许删当前管理员手动创建、且创建后 3 天内的账号 */
    private const DELETE_WINDOW = 3 * 86400;

    /** 管理员建号没填邮箱时的占位地址后缀（域名不存在，永不发件） */
    private const PLACEHOLDER_EMAIL_SUFFIX = '@0user.nomenid.org';

    /** 日志页把内部 id 换成 UNID 时的请求内缓存 */
    private static array $unidCache = [];

    /** 日志里缺用户名时按 id 回查的请求内缓存 */
    private static array $nameCache = [];
    private const LOGS_PER_PAGE = 50;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }

    private static function config(): array
    {
        return require __DIR__ . '/../config/app.php';
    }

    private function requireAdmin(): array
    {
        $userId = (int)Session::get('user_id');

        // 判定走能力体系（实时查库），不认 session 里可能过期的 role 快照
        if ($userId <= 0 || !Gate::userCan($userId, 'admin.access')) {
            Response::error(403);
        }

        $stmt = $this->db->prepare('SELECT id, username, role FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $admin = $stmt->fetch();

        if (!$admin) {
            Response::error(403);
        }
        return $admin;
    }

    private function requireAbility(string $ability): array
    {
        $admin = $this->requireAdmin();
        if (!Gate::can($ability)) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }
        return $admin;
    }

    /** @param string[] $abilities */
    private function requireAnyAbility(array $abilities): array
    {
        $admin = $this->requireAdmin();
        if (!Gate::canAny($abilities)) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }
        return $admin;
    }

    private static function canViewPrivate(): bool
    {
        return Gate::can('users.view.private');
    }

    /** 账号是不是管理员（administrator 组或旧的 role 快照），用于保护管理员不被降权/停用/删除。 */
    private static function isAdministratorAccount(int $userId, string $role = ''): bool
    {
        return $role === 'admin' || in_array(Permissions::ADMIN_GROUP, Permissions::assignedGroups($userId), true);
    }

    /** 操作者能不能改目标账号：目标已有的能力必须都被操作者覆盖，防止低权限管理员动高权限账号。 */
    private static function canManageUser(int $actorId, int $targetId): bool
    {
        return Permissions::canManageTarget($actorId, $targetId);
    }

    private static function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * 是否管理员（查库判定，供导航等处复用）
     */
    public static function isAdminUser(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }
        return Gate::userCan($userId, 'admin.access');
    }

    // ========== 概览 ==========

    public function index(): void
    {
        $admin = $this->requireAdmin();

        // 「今天」按站点时区的 00:00 算，再换成 UTC 去比库里的 created_at
        $todayStart = Time::siteDayStartUtc();
        $today = $this->db->quote($todayStart);
        $stats = $this->db->query(
            'SELECT
                (SELECT COUNT(*) FROM users) AS total_users,
                (SELECT COUNT(*) FROM users WHERE created_at >= ' . $today . ') AS new_users_today,
                (SELECT COUNT(*) FROM users WHERE email_verified = 1) AS verified_users,
                (SELECT COUNT(*) FROM users WHERE status != 1) AS disabled_users,
                (SELECT COUNT(*) FROM users WHERE role = \'admin\') AS admins,
                (SELECT COUNT(*) FROM account_recovery_requests WHERE status = \'pending\') AS pending_recovery,
                (SELECT COUNT(*) FROM account_recovery_requests WHERE status = \'approved\') AS approved_recovery,
                (SELECT COUNT(*) FROM user_devices WHERE last_seen_at >= ' . Database::dialectFor($this->db)->nowMinusDays(30) . ') AS active_devices,
                (SELECT COUNT(*) FROM oauth_clients WHERE status = 1) AS active_apps,
                (SELECT COUNT(*) FROM family_groups WHERE status = \'unclaimed\') AS unclaimed_families,
                (SELECT COUNT(*) FROM family_members WHERE kind = \'child\' AND status IN (\'pending\', \'active\')) AS managed_children,
                (SELECT COUNT(*) FROM user_authorizations) AS total_authorizations'
        )->fetch();

        $filtered = Hooks::filter('admin.dashboard.stats', $stats, ['today' => $todayStart]);
        if (is_array($filtered)) {
            $stats = $filtered;
        }

        $payload = [
            'success'          => true,
            'stats'            => $stats,
            'cards'            => Hooks::filter('admin.dashboard.cards', self::statCards($stats), $stats),
            'redis'            => Gate::can('settings.manage') ? self::redisHealth() : null,
            'recentLogs'       => Gate::can('logs.view')
                ? Hooks::filter('admin.dashboard.recent_logs', self::logRows(ActivityLog::listFor([], 1, 10)['items']))
                : null,
            'upgradePending'   => Upgrade::mismatch($this->db),
            'plugins'          => self::pluginSummary(),
            'health'           => Gate::can('site-health.view') ? self::healthSummary() : null,
            'online'           => Gate::canAny(['users.view', 'users.manage', 'users.groups'])
                ? Hooks::filter('admin.dashboard.online', UserActivity::onlineSummary())
                : ['enabled' => false, 'window' => 0, 'count' => 0, 'users' => []],
            'news'             => Hooks::filter('admin.dashboard.news', self::newsItems(), []),
            'dashboardOrder'   => self::dashboardOrder((int)$admin['id']),
            'dashboardHidden'  => self::dashboardHidden((int)$admin['id']),
            'site'             => Hooks::filter('admin.dashboard.site', [
                'version' => (string)(self::config()['version'] ?? ''),
            ]),
        ];

        Response::json(Hooks::filter('admin.dashboard.data', $payload, $admin));
    }

    /** 概览页可上下移动的卡片；数字统计固定在最上面 */
    private const DASHBOARD_SECTIONS = ['health', 'redis', 'plugins', 'online', 'news', 'activity'];

    /** 概览卡片标题；和概览页模板里的卡片标题保持一致 */
    private const DASHBOARD_SECTION_LABELS = [
        'health'   => 'Site Health',
        'redis'    => 'Redis',
        'plugins'  => 'Plugin',
        'online'   => 'Online users',
        'news'     => 'News',
        'activity' => 'Activity',
    ];

    /** @return string[] */
    private static function defaultDashboardOrder(): array
    {
        return self::DASHBOARD_SECTIONS;
    }

    /** @return string[] */
    private function dashboardOrder(int $userId): array
    {
        $default = self::defaultDashboardOrder();
        try {
            $stmt = $this->db->prepare('SELECT dashboard_order FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
            $raw = $stmt->fetchColumn();
        } catch (\PDOException) {
            return $default;
        }

        $saved = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($saved)) {
            return $default;
        }

        $order = [];
        foreach ($saved as $id) {
            $id = (string)$id;
            if (in_array($id, $default, true) && !in_array($id, $order, true)) {
                $order[] = $id;
            }
        }
        foreach ($default as $id) {
            if (!in_array($id, $order, true)) {
                $order[] = $id;
            }
        }

        return $order;
    }

    /** POST /admin/dashboard/order - 保存当前管理员的卡片顺序，只认白名单里的 id */
    public function saveDashboardOrder(): void
    {
        $admin = $this->requireAdmin();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => '请求无效，请重试'], 422);
        }

        $raw = $_POST['order'] ?? '';
        $list = is_array($raw) ? $raw : json_decode((string)$raw, true);
        if (!is_array($list) || $list === []) {
            Response::json(['success' => false, 'message' => '卡片顺序格式不正确'], 422);
        }

        $order = [];
        foreach ($list as $id) {
            $id = (string)$id;
            if (in_array($id, self::DASHBOARD_SECTIONS, true) && !in_array($id, $order, true)) {
                $order[] = $id;
            }
        }
        if ($order === []) {
            Response::json(['success' => false, 'message' => '卡片顺序里没有可识别的卡片'], 422);
        }

        try {
            $this->db->prepare('UPDATE users SET dashboard_order = :order WHERE id = :id')
                ->execute([':order' => json_encode($order, JSON_UNESCAPED_SLASHES), ':id' => (int)$admin['id']]);
        } catch (\PDOException $e) {
            error_log('[admin] 保存概览顺序失败: ' . $e->getMessage());
            Response::json(['success' => false, 'message' => '数据库还没升级，先跑 php bin/nomen upgrade'], 500);
        }

        Response::json(['success' => true, 'order' => $order]);
    }

    /** @return string[] 当前管理员从概览移除的卡片 id */
    public static function dashboardHidden(int $userId): array
    {
        try {
            $stmt = Database::getInstance()->prepare('SELECT dashboard_hidden FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
            $raw = $stmt->fetchColumn();
        } catch (\PDOException) {
            return [];
        }

        $saved = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($saved)) {
            return [];
        }

        $hidden = [];
        foreach (self::DASHBOARD_SECTIONS as $id) {
            if (in_array($id, $saved, true)) {
                $hidden[] = $id;
            }
        }

        return $hidden;
    }

    /** @return array<int, array{id: string, label: string}> */
    public static function removedDashboardCards(int $userId): array
    {
        $out = [];
        foreach (self::dashboardHidden($userId) as $id) {
            $key = self::DASHBOARD_SECTION_LABELS[$id] ?? $id;
            $out[] = [
                'id'    => $id,
                'label' => $key === 'Redis' ? 'Redis' : I18n::t($key),
            ];
        }

        return $out;
    }

    /** POST /admin/dashboard/hidden - 保存当前管理员移除的概览卡片，空数组表示全部恢复 */
    public function saveDashboardHidden(): void
    {
        $admin = $this->requireAdmin();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => '请求无效，请重试'], 422);
        }

        $raw = $_POST['hidden'] ?? '';
        $list = is_array($raw) ? $raw : json_decode((string)$raw, true);
        if (!is_array($list)) {
            Response::json(['success' => false, 'message' => '已移除卡片格式不正确'], 422);
        }

        $hidden = [];
        foreach ($list as $id) {
            $id = (string)$id;
            if (in_array($id, self::DASHBOARD_SECTIONS, true) && !in_array($id, $hidden, true)) {
                $hidden[] = $id;
            }
        }
        if ($list !== [] && $hidden === []) {
            Response::json(['success' => false, 'message' => '已移除卡片里没有可识别的卡片'], 422);
        }

        try {
            $this->db->prepare('UPDATE users SET dashboard_hidden = :hidden WHERE id = :id')
                ->execute([':hidden' => json_encode($hidden, JSON_UNESCAPED_SLASHES), ':id' => (int)$admin['id']]);
        } catch (\PDOException $e) {
            error_log('[admin] 保存已移除概览卡片失败: ' . $e->getMessage());
            Response::json(['success' => false, 'message' => '数据库还没升级，先跑 php bin/nomen upgrade'], 500);
        }

        Response::json(['success' => true, 'hidden' => $hidden]);
    }

    /** @return array{status: string, counts: array<string, int>, generatedAt: int} */
    private static function healthSummary(): array
    {
        try {
            $health = Cache::remember('admin.site_health.summary.' . I18n::locale(), 60, static fn(): array => SiteHealth::run());
        } catch (\Throwable $e) {
            error_log('[admin] 站点健康摘要失败: ' . $e->getMessage());
            $health = ['tests' => [], 'status' => 'recommended', 'generatedAt' => time()];
        }
        $counts = ['critical' => 0, 'recommended' => 0, 'good' => 0];
        foreach ($health['tests'] as $test) {
            $status = (string)($test['status'] ?? 'good');
            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        return [
            'status'      => (string)$health['status'],
            'counts'      => $counts,
            'generatedAt' => (int)$health['generatedAt'],
        ];
    }

    /** @return array<int, array<string, string>> 概览页「新闻」卡；插件可以用 admin.dashboard.news 追加 */
    private static function newsItems(): array
    {
        $latest = UpdateCheck::cached();
        if ($latest === null) {
            return [];
        }

        $current = (string)(self::config()['version'] ?? '');
        if (!UpdateCheck::isNewer((string)($latest['version'] ?? ''), $current)) {
            return [];
        }

        return [[
            'id'       => 'release-' . (string)($latest['version'] ?? ''),
            'title'    => I18n::t('Nomen {:version} is available', ['version' => (string)($latest['version'] ?? '')]),
            'date'     => (string)($latest['released_at'] ?? ''),
            'url'      => (string)($latest['notes'] ?? $latest['url'] ?? ''),
            'priority' => (string)($latest['priority'] ?? 'normal'),
            'summary'  => I18n::t('See the changelog for details.'),
        ]];
    }

    /** @return array<int, array{label: string, value: int, hint: string, alert?: bool}> */
    private static function statCards(array $stats): array
    {
        $cards = [];
        $canViewUsers = Gate::canAny(['users.view', 'users.manage', 'users.groups']);

        if ($canViewUsers) {
            $cards[] = ['label' => I18n::t('Registered users'), 'value' => (int)$stats['total_users'], 'hint' => I18n::t('{:count} today', ['count' => (int)$stats['new_users_today']])];
            $cards[] = ['label' => I18n::t('Verified email'), 'value' => (int)$stats['verified_users'], 'hint' => I18n::t('{:count} not verified', ['count' => (int)$stats['total_users'] - (int)$stats['verified_users']])];
            $cards[] = ['label' => I18n::t('Administrators'), 'value' => (int)$stats['admins'], 'hint' => I18n::t('Including yourself')];
            $cards[] = ['label' => I18n::t('Disabled accounts'), 'value' => (int)$stats['disabled_users'], 'hint' => I18n::t('Turned off')];
            $cards[] = ['label' => I18n::t('Active devices (30 days)'), 'value' => (int)$stats['active_devices'], 'hint' => I18n::t('Active in the last 30 days')];
        }

        if (Gate::can('recovery.review')) {
            $cards[] = ['label' => I18n::t('Pending recovery requests'), 'value' => (int)$stats['pending_recovery'], 'hint' => $stats['pending_recovery'] > 0 ? I18n::t('Requests waiting for review') : I18n::t('Nothing pending'), 'alert' => $stats['pending_recovery'] > 0];
            $cards[] = ['label' => I18n::t('Approved, not completed'), 'value' => (int)$stats['approved_recovery'], 'hint' => I18n::t('Link sent, the user has not finished yet')];
        }

        if (Gate::can('apps.manage')) {
            $cards[] = ['label' => I18n::t('Enabled apps'), 'value' => (int)$stats['active_apps'], 'hint' => I18n::t('{:count} authorizations so far', ['count' => (int)$stats['total_authorizations']])];
        }

        if (Features::guardians() && $canViewUsers) {
            // 家庭在等家长注册，站长插不了手，别做成告警框
            $cards[] = ['label' => I18n::t('Families pending'), 'value' => (int)$stats['unclaimed_families'], 'hint' => $stats['unclaimed_families'] > 0 ? I18n::t('Waiting for the guardian to join with an account') : I18n::t('All handled')];
            $cards[] = ['label' => I18n::t('Children in families'), 'value' => (int)$stats['managed_children'], 'hint' => I18n::t('Accounts shared with a guardian')];
        }

        return $cards;
    }

    /** @return array{loaded: int, bundled: string[], missingExt: string[]} */
    private static function pluginSummary(): array
    {
        return [
            'loaded'     => count(Plugins::loaded()),
            'bundled'    => array_values(array_map(static fn(array $p): string => (string)$p['name'], Plugins::all())),
            'missingExt' => array_values(array_filter(
                ['gd', 'fileinfo', 'redis'],
                static fn(string $ext): bool => !extension_loaded($ext)
            )),
        ];
    }

    /**
     * Redis 状态。
     *
     * 限流和会话都压在它身上，而它出问题时恰恰是「静默」的 —— 限流退回本机文件计数、
     * 登录状态丢失，页面上看不到任何异常。所以把关键几项摆到概览页上。
     */
    private static function redisHealth(): array
    {
        $client = RedisClient::get();
        if ($client === null) {
            return ['ok' => false, 'error' => I18n::t('Could not connect, or the phpredis extension is not installed (the log has the details)')];
        }

        try {
            $memory = $client->info('memory');
            $server = $client->info('server');

            $used = (int)($memory['used_memory'] ?? 0);
            $max  = (int)($memory['maxmemory'] ?? 0);
            $percent = $max > 0 ? (int)round($used / $max * 100) : null;

            return [
                'ok'      => true,
                'warning' => $percent !== null && $percent >= 80,
                'version' => (string)($server['redis_version'] ?? I18n::t('Unknown')),
                'used'    => (string)($memory['used_memory_human'] ?? ''),
                'max'     => $max > 0 ? (string)($memory['maxmemory_human'] ?? '') : I18n::t('Unlimited'),
                'percent' => $percent,
                'policy'  => (string)($memory['maxmemory_policy'] ?? ''),
                'keys'    => (int)$client->dbSize(),
                'index'   => Session::indexReady(),
            ];
        } catch (\Throwable $e) {
            error_log('[redis] 后台状态读取失败: ' . $e->getMessage());
            return ['ok' => false, 'error' => I18n::t('Could not read the status: {:message}', ['message' => $e->getMessage()])];
        }
    }

    /**
     * GET /api/admin/version - 概览页「插件」卡显示版本。
     * 读自动更新的状态（它按 update.check 的计划更新），不再单独拉发布源：
     * 否则会出现「后台已经显示新版本、自动更新还没扫到」的错觉。
     */
    public function version(): void
    {
        $this->requireAdmin();

        $status = AutoUpdate::status();
        $newer = (string)$status['latest'] !== ''
            && UpdateCheck::isNewer((string)$status['latest'], (string)$status['currentVersion']);
        $latest = $newer ? [
            'version'     => (string)$status['latest'],
            'url'         => (string)$status['latestUrl'] !== '' ? (string)$status['latestUrl'] : '/w/download',
            'priority'    => (string)$status['latestPriority'],
            'released_at' => (string)$status['latestReleasedAt'],
        ] : null;

        Response::json([
            'success'         => true,
            'latest'          => $latest,
            'updateAvailable' => $newer && (string)$status['pending'] !== '',
            'pending'         => (string)$status['pending'],
            'pendingAuto'     => (bool)$status['pendingAuto'],
            'lastCheckAt'     => (int)$status['lastCheckAt'],
            'lastCheckOk'     => (bool)$status['lastCheckOk'],
            'lastCheckError'  => (string)$status['lastCheckError'],
            'nextCheckAt'     => (int)$status['nextCheckAt'],
            'running'         => ($status['running'] ?? null) !== null,
            'manualQueued'    => (bool)($status['manualQueued'] ?? false),
            'failed'          => $status['failed'] ?? null,
            'lastRun'         => $status['lastRun'] ?? null,
        ]);
    }

    /** 更新日志：默认 100 条一页，新的在前；可按级别和关键字过滤 */
    public function updateLog(): void
    {
        $this->requireAdmin();

        $level = strtolower(trim((string)($_GET['level'] ?? '')));
        if (!in_array($level, ['', 'error', 'warning', 'info'], true)) {
            $level = '';
        }

        $keyword = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80, 'UTF-8');
        $page = max(1, (int)($_GET['page'] ?? 1));

        Response::json(['success' => true] + AutoUpdate::readLog($level, $keyword, $page, 100));
    }

    /** 原始 update.log 下载：页面上筛不动的时候直接拿去 grep */
    public function updateLogDownload(): void
    {
        $this->requireAdmin();

        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="nomen-update.log"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        // 轮转出去的 .1 也一起给：两份接起来才是完整的历史
        $file = AutoUpdate::logFile();
        foreach ([$file . '.1', $file] as $part) {
            if (is_file($part)) {
                readfile($part);
            }
        }
        exit;
    }

    // ========== 用户 ==========

    /** 用户列表可配置的列，按显示顺序；user / actions 固定存在，不允许关闭 */
    private const USER_COLUMNS = ['user', 'email', 'role', 'methods', 'created', 'last_login', 'last_active', 'actions'];
    private const USER_COLUMNS_LOCKED = ['user', 'actions'];

    /** @return string[] */
    private static function defaultUserColumns(): array
    {
        return array_values(array_filter(
            self::USER_COLUMNS,
            static fn(string $id): bool => $id !== 'last_login'
        ));
    }

    /** 用户列表内置排序；插件可以在 admin.users.sorts 里追加，再用 admin.users.query 处理 order */
    private const USER_SORTS = ['created', 'active', 'login'];

    /**
     * 插件提供的筛选项 / 排序项：只收 value + label，value 限定成安全字符。
     *
     * @return array<int, array{value: string, label: string}>
     */
    private static function optionList(mixed $options): array
    {
        if (!is_array($options)) {
            return [];
        }

        $seen = [];
        $out = [];
        foreach ($options as $option) {
            if (!is_array($option)) {
                continue;
            }
            $value = $option['value'] ?? null;
            $label = $option['label'] ?? null;
            if (!is_string($value) || !is_string($label) || $value === '' || $label === '') {
                continue;
            }
            if (!preg_match('/^[a-z0-9._-]{1,32}$/i', $value) || isset($seen[$value])) {
                continue;
            }
            $seen[$value] = true;
            $out[] = ['value' => $value, 'label' => $label];
        }

        return $out;
    }

    /** @return string[] 当前管理员选中的列，永远包含 user / actions */
    private function userColumns(int $userId): array
    {
        $default = self::defaultUserColumns();
        try {
            $stmt = $this->db->prepare('SELECT admin_columns FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
            $raw = $stmt->fetchColumn();
        } catch (\PDOException) {
            return $default;
        }

        $saved = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($saved)) {
            return $default;
        }

        $visible = [];
        foreach (self::USER_COLUMNS as $id) {
            if (in_array($id, self::USER_COLUMNS_LOCKED, true) || in_array($id, $saved, true)) {
                $visible[] = $id;
            }
        }

        return $visible;
    }

    /** POST /admin/users/columns - 保存当前管理员看到的用户列表列 */
    public function saveUserColumns(): void
    {
        $admin = $this->requireAdmin();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => '请求无效，请重试'], 422);
        }

        $raw = $_POST['columns'] ?? '';
        $list = is_array($raw) ? $raw : json_decode((string)$raw, true);
        if (!is_array($list)) {
            Response::json(['success' => false, 'message' => '列设置格式不正确'], 422);
        }

        $visible = [];
        foreach (self::USER_COLUMNS as $id) {
            if (in_array($id, self::USER_COLUMNS_LOCKED, true) || in_array($id, $list, true)) {
                $visible[] = $id;
            }
        }

        try {
            $this->db->prepare('UPDATE users SET admin_columns = :cols WHERE id = :id')
                ->execute([':cols' => json_encode($visible, JSON_UNESCAPED_SLASHES), ':id' => (int)$admin['id']]);
        } catch (\PDOException $e) {
            error_log('[admin] 保存用户列表列设置失败: ' . $e->getMessage());
            Response::json(['success' => false, 'message' => '数据库还没升级，先跑 php bin/nomen upgrade'], 500);
        }

        Response::json(['success' => true, 'columns' => $visible]);
    }

    public function users(): void
    {
        $admin = $this->requireAnyAbility(['users.view', 'users.manage', 'users.groups']);
        $canViewPrivate = self::canViewPrivate();

        $search = trim((string)($_GET['q'] ?? ''));
        $filter = (string)($_GET['filter'] ?? '');
        $sort   = (string)($_GET['sort'] ?? 'created');
        $page   = max(1, (int)($_GET['page'] ?? 1));

        // 插件追加的筛选项 / 排序项：服务端只负责列出来，具体查询由插件在 admin.users.query 里改
        $extraFilters = array_values(array_filter(
            self::optionList(Hooks::filter('admin.users.filters', [], ['filter' => $filter])),
            static fn(array $item): bool => !in_array($item['value'], ['admin', 'disabled', 'unverified'], true)
        ));
        $extraSorts = array_values(array_filter(
            self::optionList(Hooks::filter('admin.users.sorts', [], ['sort' => $sort])),
            static fn(array $item): bool => !in_array($item['value'], self::USER_SORTS, true)
        ));

        $allowedSorts = array_merge(self::USER_SORTS, array_column($extraSorts, 'value'));
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'created';
        }

        $orderBy = match ($sort) {
            'active' => 'ua.last_active_at DESC, users.created_at DESC',
            'login'  => 'users.last_login_at DESC, users.created_at DESC',
            default  => 'users.created_at DESC',
        };

        $where = ['1=1'];
        $params = [];
        if ($search !== '') {
            if ($canViewPrivate) {
                $where[] = '(username LIKE :kw OR display_name LIKE :kw2 OR email LIKE :kw3)';
                $kw = '%' . $search . '%';
                $params[':kw'] = $kw;
                $params[':kw2'] = $kw;
                $params[':kw3'] = $kw;
            } else {
                $where[] = '(username LIKE :kw OR display_name LIKE :kw2)';
                $kw = '%' . $search . '%';
                $params[':kw'] = $kw;
                $params[':kw2'] = $kw;
            }
        }
        if ($filter === 'admin') {
            $where[] = "role = 'admin'";
        } elseif ($filter === 'disabled') {
            $where[] = 'status != 1';
        } elseif ($filter === 'unverified') {
            $where[] = 'email_verified = 0';
        }

        $select = "users.id, users.unid, users.username, users.display_name, users.email, users.email_verified,
                    users.avatar, users.role, users.status, users.country, users.birth_date, users.gender,
                    users.created_at, users.last_login_at, users.last_login_ip, ua.last_active_at,
                    (SELECT COUNT(*) FROM user_biometrics b WHERE b.user_id = users.id AND b.revoked = 0) AS biometric_count,
                    (SELECT COUNT(*) FROM user_totp_secrets t WHERE t.user_id = users.id AND t.verified = 1) AS totp_count,
                    (SELECT COUNT(*) FROM user_recovery_codes c WHERE c.user_id = users.id AND c.used_at IS NULL) AS recovery_code_count,
                    (SELECT COUNT(*) FROM user_authorizations a WHERE a.user_id = users.id) AS app_count";
        $from = 'users LEFT JOIN user_activity ua ON ua.user_id = users.id';
        $offset = ($page - 1) * self::PER_PAGE;

        $query = Hooks::filter('admin.users.query', [
            'select' => $select,
            'from'   => $from,
            'where'  => $where,
            'params' => $params,
            'order'  => $orderBy,
            'limit'  => self::PER_PAGE,
            'offset' => $offset,
            'search' => $search,
            'filter' => $filter,
            'sort'   => $sort,
            'page'   => $page,
        ], $admin);

        if (!is_array($query)) {
            $query = [];
        }
        $select = is_string($query['select'] ?? null) && trim($query['select']) !== '' ? $query['select'] : $select;
        $from = is_string($query['from'] ?? null) && trim($query['from']) !== '' ? $query['from'] : $from;
        if (is_array($query['where'] ?? null)) {
            $where = array_values(array_filter($query['where'], 'is_string'));
            if ($where === []) {
                $where = ['1=1'];
            }
        }
        if (is_array($query['params'] ?? null)) {
            $params = $query['params'];
        }
        if (is_string($query['order'] ?? null) && trim($query['order']) !== '') {
            $orderBy = $query['order'];
        }
        $perPage = max(1, min(200, (int)($query['limit'] ?? self::PER_PAGE)));
        $offset = max(0, (int)($query['offset'] ?? $offset));

        $whereSql = implode(' AND ', $where);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$from} WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT {$select}
             FROM {$from}
             WHERE {$whereSql}
             ORDER BY {$orderBy} LIMIT :lim OFFSET :off"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll();

        foreach ($users as &$user) {
            // 生物识别是快速辅助验证方式，不计入登录方式数量
            $user['login_method_count'] = array_sum([
                !empty($user['email_verified']) ? 1 : 0,
                (int)$user['totp_count'] > 0 ? 1 : 0,
                (int)$user['recovery_code_count'] > 0 ? 1 : 0,
                1, // 密码恒定存在
            ]);
            $user['avatar_url'] = DashboardController::resolveAvatarUrl($user['avatar'] ?? null) ?? '';
        }
        unset($user);

        if (!$canViewPrivate) {
            foreach ($users as &$user) {
                foreach ([
                    'email', 'email_verified', 'country', 'birth_date', 'gender', 'last_login_ip',
                    'biometric_count', 'totp_count', 'recovery_code_count', 'app_count', 'login_method_count',
                ] as $field) {
                    unset($user[$field]);
                }
            }
            unset($user);
        }

        $users = Time::localizeRows($users);

        $payload = [
            'success'       => true,
            'users'         => Hooks::filter('admin.users.rows', $users),
            'search'        => $search,
            'filter'        => $filter,
            'sort'          => $sort,
            'columns'       => $this->userColumns((int)$admin['id']),
            'filters'       => $extraFilters,
            'sorts'         => $extraSorts,
            'pagination'    => ['page' => $page, 'pages' => max(1, (int)ceil($total / $perPage)), 'total' => $total],
            'query'         => array_filter(['q' => $search, 'filter' => $filter, 'sort' => $sort === 'created' ? '' : $sort]),
            'canViewPrivate' => $canViewPrivate,
            'canManageUsers' => Gate::can('users.manage'),
            'canManageGroups' => Gate::can('users.groups'),
        ];

        Response::json(Hooks::filter('admin.users.data', $payload, $admin));
    }

    public function userDetail(string $id): void
    {
        $admin = $this->requireAnyAbility(['users.view', 'users.manage', 'users.groups']);
        $canViewPrivate = self::canViewPrivate();
        $canViewLogs = Gate::can('logs.view');

        $stmt = $this->db->prepare(
            'SELECT users.id, users.unid, users.username, users.display_name, users.email, users.email_verified,
                    users.avatar, users.email_send_disabled, users.two_factor_disabled,
                    users.role, users.status, users.disabled_reason, users.disabled_note, users.disabled_at, users.disabled_by,
                    users.country, users.birth_date, users.gender,
                    users.created_at, users.created_by, users.last_login_at, users.last_login_ip, users.two_factor_policy,
                    ua.last_active_at, ua.last_active_ip
             FROM users LEFT JOIN user_activity ua ON ua.user_id = users.id
             WHERE users.unid = :unid LIMIT 1'
        );
        $stmt->execute([':unid' => $id]);
        $user = $stmt->fetch();
        if (!$user) {
            Response::error(404, I18n::t('User not found'));
        }
        $userId = (int)$user['id'];

        $actorIsRoot = Permissions::canManageProtected((int)$admin['id']);
        $targetIsRoot = Gate::userCan($userId, 'sudo.access');
        $canDelete = self::canDeleteTarget($admin, $user);
        $canManageUsers = Gate::can('users.manage') && self::canManageUser((int)$admin['id'], $userId);
        $canManageGroups = Gate::can('users.groups')
            && (int)$admin['id'] !== $userId
            && self::canManageUser((int)$admin['id'], $userId);

        $groups = RecoveryHelper::groupedMethods($userId);

        $stmt = $this->db->prepare(
            'SELECT ua.created_at, oc.name AS client_name, ua.client_id, ua.scopes
             FROM user_authorizations ua
             LEFT JOIN oauth_clients oc ON oc.client_id = ua.client_id
             WHERE ua.user_id = :u ORDER BY ua.created_at DESC'
        );
        $stmt->execute([':u' => $userId]);
        $authorizations = $stmt->fetchAll();

        $stmt = $this->db->prepare(
            'SELECT * FROM account_recovery_requests WHERE user_id = :u ORDER BY created_at DESC'
        );
        $stmt->execute([':u' => $userId]);
        $recoveryHistory = $stmt->fetchAll();

        // 家庭组：这个账号的孩子视角（它在哪个组）和监护人视角（它管着哪些组）
        $membership = Features::guardians() ? FamilyHelper::childMembership($userId) : null;
        $familyChildren = [];
        $familyChildrenByGroup = [];
        if (Features::guardians()) {
            foreach (FamilyHelper::groupsOfGuardian($userId) as $familyGroup) {
                $familyChildren[] = $familyGroup;
                $familyChildrenByGroup[(int)$familyGroup['id']] = FamilyHelper::childrenOf((int)$familyGroup['id']);
            }
        }

        $user['avatar_url'] = DashboardController::resolveAvatarUrl($user['avatar'] ?? null) ?? '';
        $user = Time::localizeRow($user);
        $authorizations = Time::localizeRows($authorizations);
        $recoveryHistory = Time::localizeRows($recoveryHistory);

        // 普通管理员看不到、也发不出 superadmin；超级管理员可以；并且只能发自己覆盖得了的组
        $assignableGroups = [];
        if (Gate::can('users.groups')) {
            foreach (array_keys(Permissions::groups()) as $groupName) {
                $groupName = (string)$groupName;
                if (in_array($groupName, Permissions::IMPLICIT_GROUPS, true)) {
                    continue;
                }
                if (Permissions::canGrantGroup((int)$admin['id'], $groupName)) {
                    $assignableGroups[] = $groupName;
                }
            }
        }

        $guardianEmail = Features::guardians() ? FamilyHelper::guardianEmailFor($userId) : null;
        $familyGuardians = $membership ? FamilyHelper::guardiansOf((int)$membership['group_id']) : [];
        $recentLogs = $canViewLogs ? self::logRows(ActivityLog::recentFor($userId, 20)) : null;

        if (!$canViewPrivate) {
            foreach ([
                'email', 'email_verified', 'email_send_disabled', 'country', 'birth_date', 'gender',
                'last_login_ip', 'last_active_ip', 'two_factor_disabled', 'two_factor_policy',
            ] as $field) {
                $user[$field] = null;
            }
            $groups = ['login' => [], 'assist' => []];
            $authorizations = [];
            $recoveryHistory = [];
            $membership = null;
            $familyGuardians = [];
            $familyChildren = [];
            $familyChildrenByGroup = [];
            $guardianEmail = null;
        }

        Response::json(Hooks::filter('admin.user.detail', [
            'success'             => true,
            'user'                => $user,
            'methods'             => $groups['login'],
            'assistMethods'       => $groups['assist'],
            // 权限组：已指派的 + 站点里可指派的（隐式组除外）
            'groups'              => Permissions::assignedGroups($userId),
            'assignableGroups'    => $assignableGroups,
            'isSuperAdmin'        => $targetIsRoot,
            'canViewPrivate'      => $canViewPrivate,
            'canViewLogs'         => $canViewLogs,
            'canManageUsers'      => $canManageUsers,
            'canManageGroups'     => $canManageGroups,
            'canManageProtected'  => $actorIsRoot,
            'authorizations'      => $authorizations,
            'recoveryHistory'     => $recoveryHistory,
            'membership'          => $membership,
            'familyGuardians'     => $familyGuardians,
            'ownedGroups'         => $familyChildren,
            'ownedGroupsChildren' => $familyChildrenByGroup,
            'guardianEmail'       => $guardianEmail,
            'recentLogs'          => $recentLogs,
            'isSelf'              => (int)$user['id'] === (int)$admin['id'],
            'canDelete'           => $canDelete,
        ], $userId, $user, $admin));
    }

    /** 新建用户页的下拉选项：国家 / 性别，以及站点是否开了对应字段 */
    public function createUserOptions(): void
    {
        $this->requireAdmin();

        $countries = [];
        $useZh = str_starts_with(I18n::locale(), 'zh');
        foreach (FamilyHelper::countries() as $code => $entry) {
            $name = is_array($entry)
                ? (string)($useZh ? ($entry['zh'] ?? $code) : ($entry['en'] ?? $code))
                : (string)$entry;
            $countries[] = ['code' => (string)$code, 'name' => $name];
        }
        usort($countries, static fn(array $a, array $b): int => strcmp($a['name'], $b['name']));

        $genders = [];
        foreach (Gender::all() as $entry) {
            $genders[] = ['value' => $entry['value'], 'label' => I18n::t($entry['label'])];
        }

        Response::json([
            'success'   => true,
            'countries' => $countries,
            'genders'   => $genders,
            'features'  => [
                'country'   => Features::country(),
                'guardians' => Features::guardians(),
            ],
        ]);
    }

    /**
     * 后台直接建号。管理员担保的账号不需要再走邮箱验证，建完就能登录。
     */
    public function createUser(): void
    {
        $admin = $this->requireAdmin();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $username = strtolower(trim((string)($_POST['username'] ?? '')));
        $email = EmailPolicy::normalize((string)($_POST['email'] ?? ''));
        $displayName = trim((string)($_POST['display_name'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $neverSend = !empty($_POST['never_send']);
        $country = strtoupper(trim((string)($_POST['country'] ?? '')));
        $gender = trim((string)($_POST['gender'] ?? ''));
        $birthDate = trim((string)($_POST['birth_date'] ?? ''));

        if (!preg_match('/^[a-z0-9_]{3,32}$/', $username)) {
            Response::json(['success' => false, 'message' => I18n::t('Username: lowercase letters, digits, underscore; 3-32 characters')]);
        }

        // 授权方会要 email，库里的 email 不能空着；没填就给个占位地址，并强制永不发件
        $placeholderEmail = false;
        if ($email === '') {
            $email = $username . self::PLACEHOLDER_EMAIL_SUFFIX;
            $placeholderEmail = true;
            $neverSend = true;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid email format')]);
        }
        if ($country !== '' && !isset(FamilyHelper::countries()[$country])) {
            Response::json(['success' => false, 'message' => I18n::t('Pick a country/region')]);
        }
        if ($gender !== '' && !Gender::has($gender)) {
            Response::json(['success' => false, 'message' => I18n::t('Pick a gender')]);
        }
        if ($birthDate !== '') {
            $bd = explode('-', $birthDate);
            $validBirth = preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate)
                && count($bd) === 3
                && checkdate((int)$bd[1], (int)$bd[2], (int)$bd[0])
                && (int)$bd[0] >= 1920
                && (int)$bd[0] <= (int)Time::localNow('Y');
            if (!$validBirth) {
                Response::json(['success' => false, 'message' => I18n::t('Pick a valid date of birth')]);
            }
        }

        $stmt = $this->db->prepare(
            'SELECT id FROM users WHERE LOWER(username) = LOWER(:u) OR LOWER(email) = LOWER(:e) LIMIT 1'
        );
        $stmt->execute([':u' => $username, ':e' => $email]);
        if ($stmt->fetchColumn()) {
            Response::json(['success' => false, 'message' => I18n::t('That username or email is already registered.')]);
        }

        $generated = false;
        if ($password === '') {
            $password = Password::generate();
            $generated = true;
        } elseif (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            Response::json(['success' => false, 'message' => I18n::t('New password needs 8+ characters with letters and digits')]);
        }

        $config = require __DIR__ . '/../config/app.php';
        $unid = Unid::generate();

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO users (unid, username, email, password_hash, display_name, email_verified, email_send_disabled, locale, country, gender, birth_date, created_by)
                 VALUES (:unid, :u, :e, :p, :d, 1, :nd, NULL, :c, :g, :bd, :cb)'
            );
            $stmt->execute([
                ':unid' => $unid,
                ':u'    => $username,
                ':e'    => $email,
                ':p'    => Password::hash($password, (string)($config['pepper'] ?? '')),
                ':d'    => $displayName !== '' ? $displayName : $username,
                ':nd'   => $neverSend ? 1 : 0,
                ':c'    => $country !== '' ? $country : null,
                ':g'    => $gender !== '' ? $gender : null,
                ':bd'   => $birthDate !== '' ? $birthDate : null,
                ':cb'   => (int)$admin['id'],
            ]);
        } catch (\PDOException $e) {
            // 并发下唯一索引兜底，别把 SQL 细节抛给前端
            error_log('[admin] 创建用户失败: ' . $e->getMessage());
            Response::json(['success' => false, 'message' => I18n::t('Operation failed')], 500);
        }

        $userId = (int)$this->db->lastInsertId();

        EmailSet::syncPrimaryFromUsers($userId);

        ActivityLog::record([
            'action'   => 'admin.user_create',
            'category' => ActivityLog::CAT_ADMIN,
            'target_type' => 'user',
            'target_id' => $userId,
            'target_name' => $username,
            'summary'  => I18n::t('Created the account {:name}', ['name' => $username]),
            'changes'  => array_filter([
                'username' => ['old' => null, 'new' => $username],
                'display_name' => ['old' => null, 'new' => $displayName !== '' ? $displayName : $username],
                'email' => ['old' => null, 'new' => $email],
                'email_verified' => ['old' => null, 'new' => 1],
                'email_send_disabled' => ['old' => null, 'new' => $neverSend ? 1 : 0],
                'country' => $country !== '' ? ['old' => null, 'new' => $country] : null,
                'gender' => $gender !== '' ? ['old' => null, 'new' => $gender] : null,
                'birth_date' => $birthDate !== '' ? ['old' => null, 'new' => $birthDate] : null,
            ], static fn($v): bool => $v !== null),
        ]);

        Hooks::run('admin.user.created', [$userId, (int)$admin['id']]);

        Response::json([
            'success'   => true,
            'message'   => I18n::t('User created'),
            'user'      => ['unid' => $unid, 'username' => $username, 'email' => $email],
            'password'  => $password,
            'generated' => $generated,
            'placeholderEmail' => $placeholderEmail,
        ]);
    }

    /**
     * 管理员重置密码。勾了「把新密码发到邮箱」也不一定发得出去：
     * 没地址、或者地址被标成永不发件时，只把原因带回去。
     */
    public function resetUserPassword(): void
    {
        $admin = $this->requireAdmin();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $stmt = $this->db->prepare(
            'SELECT id, username, email, email_send_disabled FROM users WHERE unid = :unid LIMIT 1'
        );
        $stmt->execute([':unid' => (string)($_POST['user_unid'] ?? '')]);
        $target = $stmt->fetch();
        if (!$target) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')]);
        }

        $userId = (int)$target['id'];
        if (!self::canManageUser((int)$admin['id'], $userId)) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }
        $password = (string)($_POST['password'] ?? '');
        $generated = false;
        if ($password === '') {
            $password = Password::generate();
            $generated = true;
        } elseif (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            Response::json(['success' => false, 'message' => I18n::t('New password needs 8+ characters with letters and digits')]);
        }

        $screen = SecurityScreen::check('user.password.change.pre', [
            'user_id'        => $userId,
            'username'       => (string)$target['username'],
            'source'         => 'admin',
            'new_password'   => $password,
            'admin_id'       => (int)($admin['id'] ?? 0),
            'admin_username' => (string)($admin['username'] ?? ''),
            'ip'             => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent'     => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        ]);
        if ($screen !== null) {
            Response::json([
                'success' => false,
                'message' => SecurityScreen::message($screen, I18n::t('Blocked by a security policy')),
            ] + $screen['payload']);
        }

        $config = require __DIR__ . '/../config/app.php';
        $this->db->prepare('UPDATE users SET password_hash = :p WHERE id = :id')
            ->execute([':p' => Password::hash($password, (string)($config['pepper'] ?? '')), ':id' => $userId]);

        // 密码换了，旧凭据全部作废；当前会话不在清理范围内
        DashboardController::revokeAllUserTokens($userId);
        Session::destroyOtherSessionsFor($userId);

        ActivityLog::record([
            'action'   => 'admin.password_reset',
            'category' => ActivityLog::CAT_ADMIN,
            'target_type' => 'user',
            'target_id' => $userId,
            'target_name' => $target['username'],
            'summary'  => I18n::t('Reset the password for {:name}', ['name' => $target['username']]),
        ]);

        Hooks::run('user.password.changed', [$userId, 'admin']);

        $email = ['requested' => false, 'sent' => false, 'reason' => ''];
        if (!empty($_POST['send_email'])) {
            $email['requested'] = true;
            $recipient = FamilyHelper::contactEmail($target);

            if ($recipient === null || $recipient === '') {
                $email['reason'] = 'no_address';
            } elseif ((int)$target['email_send_disabled'] === 1 || Email::isSuppressed($recipient)) {
                // 「永不发件」压过「把新密码发给 Ta」
                $email['reason'] = 'never_send';
            } else {
                $email['sent'] = $this->sendPasswordResetEmail($target, $password, $recipient);
                $email['reason'] = $email['sent'] ? 'sent' : 'failed';
            }
        }

        Response::json([
            'success'   => true,
            'message'   => I18n::t('Password reset'),
            'password'  => $password,
            'generated' => $generated,
            'email'     => $email,
        ]);
    }

    /** 账号级的邮件投递开关：打开就是「永不发件」，同时视为邮箱已激活 */
    public function userMailPolicy(): void
    {
        $admin = $this->requireAdmin();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $stmt = $this->db->prepare('SELECT id, username, email, email_send_disabled FROM users WHERE unid = :unid LIMIT 1');
        $stmt->execute([':unid' => (string)($_POST['user_unid'] ?? '')]);
        $target = $stmt->fetch();
        if (!$target) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')]);
        }
        if (!self::canManageUser((int)$admin['id'], (int)$target['id'])) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        $neverSend = !empty($_POST['never_send']);
        if ($neverSend && trim((string)$target['email']) === '') {
            Response::json(['success' => false, 'message' => I18n::t('This account has no email address.')]);
        }

        if ($neverSend) {
            $this->db->prepare('UPDATE users SET email_send_disabled = 1, email_verified = 1, email_verify_token = NULL, email_verify_token_expires_at = NULL WHERE id = :id')
                ->execute([':id' => (int)$target['id']]);
            EmailSet::syncPrimaryFromUsers((int)$target['id']);
        } else {
            $this->db->prepare('UPDATE users SET email_send_disabled = 0 WHERE id = :id')
                ->execute([':id' => (int)$target['id']]);
        }

        ActivityLog::record([
            'action'   => 'admin.user_mail_policy',
            'category' => ActivityLog::CAT_ADMIN,
            'target_type' => 'user',
            'target_id' => (int)$target['id'],
            'target_name' => $target['username'],
            'summary'  => $neverSend
                ? I18n::t('Stopped sending mail to {:name}', ['name' => $target['username']])
                : I18n::t('Allowed mail to {:name}', ['name' => $target['username']]),
            'changes'  => ['email_send_disabled' => [
                'old' => (int)$target['email_send_disabled'] === 1 ? 1 : 0,
                'new' => $neverSend ? 1 : 0,
            ]],
        ]);

        Response::json([
            'success' => true,
            'message' => $neverSend ? I18n::t('Mail to this address is now disabled') : I18n::t('Mail to this address is now allowed'),
            'emailSendDisabled' => $neverSend ? 1 : 0,
        ]);
    }

    /** 管理员设置某个账号的两步验证策略；off 是账号级覆盖，连站点策略一起压过 */
    public function userTwoFactorPolicy(): void
    {
        $admin = $this->requireAdmin();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $stmt = $this->db->prepare(
            'SELECT id, username, two_factor_policy, two_factor_disabled FROM users WHERE unid = :unid LIMIT 1'
        );
        $stmt->execute([':unid' => (string)($_POST['user_unid'] ?? '')]);
        $target = $stmt->fetch();
        if (!$target) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')]);
        }
        if (!self::canManageUser((int)$admin['id'], (int)$target['id'])) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        $policy = (string)($_POST['policy'] ?? '');
        if (!in_array($policy, ['off', 'new_device', 'every_login'], true)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid policy option')]);
        }

        $userId = (int)$target['id'];
        if ($policy === 'off') {
            $this->db->prepare('UPDATE users SET two_factor_disabled = 1 WHERE id = :id')->execute([':id' => $userId]);
        } else {
            $this->db->prepare('UPDATE users SET two_factor_disabled = 0, two_factor_policy = :p WHERE id = :id')
                ->execute([':p' => $policy, ':id' => $userId]);
        }

        ActivityLog::record([
            'action'   => 'admin.user_2fa_policy',
            'category' => ActivityLog::CAT_ADMIN,
            'target_type' => 'user',
            'target_id' => $userId,
            'target_name' => $target['username'],
            'summary'  => I18n::t('Changed the two-step verification policy for {:name}', ['name' => $target['username']]),
            'changes'  => ['two_factor_policy' => [
                'old' => (int)$target['two_factor_disabled'] === 1 ? 'off' : (string)$target['two_factor_policy'],
                'new' => $policy,
            ]],
        ]);

        Response::json([
            'success' => true,
            'message' => $policy === 'off'
                ? I18n::t('Two-step verification is now off for this account')
                : I18n::t('Two-step verification policy updated'),
            'policy'  => $policy,
        ]);
    }

    /**
     * 删号：普通管理员只能删自己手动创建、3 天内的账号；
     * 其他账号要 users.delete.any（默认只有拿到 sudo.access 的人有），走 sudo。
     */
    public function deleteUser(): void
    {
        $admin = $this->requireAdmin();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $stmt = $this->db->prepare(
            'SELECT id, username, email, role, created_at, created_by, country, birth_date, gender
             FROM users WHERE unid = :unid LIMIT 1'
        );
        $stmt->execute([':unid' => (string)($_POST['user_unid'] ?? '')]);
        $target = $stmt->fetch();
        if (!$target) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')]);
        }

        if (!self::canDeleteTarget($admin, $target)) {
            Response::json(['success' => false, 'message' => self::deleteDeniedMessage($admin, $target)]);
        }

        try {
            UserDeletion::delete($this->db, $target, (int)$admin['id'], (string)$admin['username']);
        } catch (\Nomen\Src\UserDeletionBlocked $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()]);
        }

        Response::json([
            'success' => true,
            'message' => I18n::t('Account deleted'),
        ]);
    }

    /** 后台删号的授权：sudo 权限、创建人、3 天窗口、最后一名 root。 */
    private static function canDeleteTarget(array $admin, array $target): bool
    {
        $userId = (int)$target['id'];
        if ($userId === (int)$admin['id']) {
            return false;
        }
        if (!self::canManageUser((int)$admin['id'], $userId)) {
            return false;
        }
        if (Permissions::isLastRootUser($userId)) {
            return false;
        }
        if (Gate::userCan((int)$admin['id'], 'users.delete.any')) {
            return true;
        }
        if (!Gate::userCan((int)$admin['id'], 'users.delete')) {
            return false;
        }
        if (self::isAdministratorAccount($userId, (string)($target['role'] ?? ''))) {
            return false;
        }
        if ((int)($target['created_by'] ?? 0) !== (int)$admin['id']) {
            return false;
        }

        $createdTs = strtotime((string)$target['created_at'] . ' UTC');

        return $createdTs !== false && $createdTs >= time() - self::DELETE_WINDOW;
    }

    private static function deleteDeniedMessage(array $admin, array $target): string
    {
        $userId = (int)$target['id'];
        if ($userId === (int)$admin['id']) {
            return I18n::t('You cannot delete your own account');
        }
        if (!self::canManageUser((int)$admin['id'], $userId)) {
            return I18n::t('You do not have permission');
        }
        if (Permissions::isLastRootUser($userId)) {
            return I18n::t('The last super administrator cannot be deleted.');
        }
        if (!Gate::userCan((int)$admin['id'], 'users.delete.any') && self::isAdministratorAccount($userId, (string)($target['role'] ?? ''))) {
            return I18n::t('You cannot delete another administrator. Revoke their administrator role first.');
        }

        return I18n::t('Only accounts you created within the last 3 days can be deleted here.') . ' ' . I18n::t('Use Nomen Sudo Mode to delete this account.');
    }

    private function sendPasswordResetEmail(array $user, string $password, string $to): bool
    {
        $locale = I18n::emailLocale((int)$user['id']);
        $x = fn(string $k, array $p = []): string => I18n::tIn($locale, $k, $p);
        $title = $x('Your password was reset');

        return Email::send($to, EmailTemplate::subjectPrefix() . $x('Password reset by an administrator'), EmailTemplate::render([
            'preheader' => $title,
            'badge'     => ['text' => $x('Account security'), 'tone' => 'warning'],
            'title'     => $title,
            'blocks'    => [
                ['type' => 'paragraph', 'text' => $x('An administrator reset the password for your account "{:name}".', ['name' => $user['username']])],
                ['type' => 'info', 'items' => [
                    ['label' => $x('Username'), 'value' => $user['username']],
                    ['label' => $x('New password'), 'value' => $password],
                ]],
                ['type' => 'paragraph', 'text' => $x('Sign in with the new password, then change it in settings.')],
                ['type' => 'alert', 'tone' => 'info', 'text' => $x('If you did not expect this, contact the site administrator.')],
            ],
            'button'    => ['text' => $x('Sign in'), 'url' => EmailTemplate::url('/login')],
        ], $locale));
    }

    public function toggleStatus(): void
    {
        $admin = $this->requireAdmin();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $stmt = $this->db->prepare(
            'SELECT id, username, role, status, disabled_reason, disabled_note
               FROM users WHERE unid = :unid LIMIT 1'
        );
        $stmt->execute([':unid' => (string)($_POST['user_unid'] ?? '')]);
        $target = $stmt->fetch();
        $userId = $target ? (int)$target['id'] : 0;

        if (!$target) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')]);
        }
        if ((int)$target['id'] === (int)$admin['id']) {
            Response::json(['success' => false, 'message' => I18n::t('You cannot disable your own account')]);
        }

        $actorIsRoot = Permissions::canManageProtected((int)$admin['id']);
        $targetIsRoot = Gate::userCan($userId, 'sudo.access');
        if ($targetIsRoot && !$actorIsRoot) {
            Response::json(['success' => false, 'message' => I18n::t('Only a super administrator can change another super administrator')]);
        }
        if (!self::canManageUser((int)$admin['id'], $userId)) {
            Response::json(['success' => false, 'message' => I18n::t('You cannot disable another administrator. Revoke their administrator role first.')]);
        }
        if ((int)$target['status'] === 1 && self::isAdministratorAccount($userId, (string)$target['role']) && !$actorIsRoot) {
            Response::json(['success' => false, 'message' => I18n::t('You cannot disable another administrator. Revoke their administrator role first.')]);
        }
        if ((int)$target['status'] === 1 && Permissions::isLastRootUser($userId)) {
            Response::json(['success' => false, 'message' => I18n::t('The last super administrator cannot be disabled.')]);
        }

        $newStatus = (int)$target['status'] === 1 ? 0 : 1;
        $reason = trim((string)($_POST['reason'] ?? ''));
        $note = trim((string)($_POST['note'] ?? ''));

        try {
            if ($newStatus === 0) {
                if ($reason === '') {
                    Response::json(['success' => false, 'message' => I18n::t('A reason is required')], 422);
                }
                if (mb_strlen($reason, 'UTF-8') > 500 || mb_strlen($note, 'UTF-8') > 2000) {
                    Response::json(['success' => false, 'message' => I18n::t('Invalid request, try again')], 422);
                }
                AccountStatus::disable($userId, (int)$admin['id'], $reason, $note);
            } else {
                AccountStatus::enable($userId);
                AccountAppeal::closePendingOnEnable($userId, (int)$admin['id']);
            }
        } catch (AccountBlocked $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $changes = [
            'status' => [
                'old' => (int)$target['status'] === 1 ? I18n::t('Enabled') : I18n::t('Disabled'),
                'new' => $newStatus === 1 ? I18n::t('Enabled') : I18n::t('Disabled'),
            ],
        ];
        if ($newStatus === 0) {
            $changes['disabled_reason'] = ['old' => $target['disabled_reason'] ?? null, 'new' => $reason];
            if ($note !== '') {
                $changes['disabled_note'] = ['old' => $target['disabled_note'] ?? null, 'new' => $note];
            }
        } else {
            if (($target['disabled_reason'] ?? null) !== null) {
                $changes['disabled_reason'] = ['old' => $target['disabled_reason'], 'new' => null];
            }
            if (($target['disabled_note'] ?? null) !== null) {
                $changes['disabled_note'] = ['old' => $target['disabled_note'], 'new' => null];
            }
        }

        ActivityLog::record([
            'action'   => $newStatus === 1 ? 'admin.user_enable' : 'admin.user_disable',
            'category' => ActivityLog::CAT_ADMIN,
            'target_type' => 'user',
            'target_id' => $userId,
            'target_name' => $target['username'],
            'summary'  => I18n::t('{:action} user {:name}', ['action' => $newStatus === 1 ? I18n::t('Enabled') : I18n::t('Disabled'), 'name' => $target['username']]),
            'changes'  => $changes,
        ]);

        Hooks::run('admin.user.status_changed', [(int)$userId, $newStatus, (int)$admin['id']]);

        Response::json([
            'success' => true,
            'message' => $newStatus === 1 ? I18n::t('Account enabled') : I18n::t('Account disabled'),
            'status'  => $newStatus,
        ]);
    }

    public function toggleAdmin(): void
    {
        $admin = $this->requireAbility('users.groups');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $stmt = $this->db->prepare('SELECT id, username, role FROM users WHERE unid = :unid LIMIT 1');
        $stmt->execute([':unid' => (string)($_POST['user_unid'] ?? '')]);
        $target = $stmt->fetch();
        $userId = $target ? (int)$target['id'] : 0;

        if (!$target) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')]);
        }
        if ((int)$target['id'] === (int)$admin['id']) {
            Response::json(['success' => false, 'message' => I18n::t('You cannot change your own administrator role')]);
        }

        $actorIsRoot = Permissions::canManageProtected((int)$admin['id']);
        if (Gate::userCan($userId, 'sudo.access') && !$actorIsRoot) {
            Response::json(['success' => false, 'message' => I18n::t('Only a super administrator can change another super administrator')]);
        }
        if (!self::canManageUser((int)$admin['id'], $userId)) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        $assigned = Permissions::assignedGroups($userId);
        $isAdminGroup = in_array(Permissions::ADMIN_GROUP, $assigned, true) || $target['role'] === 'admin';
        $newRole = $isAdminGroup ? 'user' : 'admin';

        if ($newRole === 'admin'
            && Registration::emailRequiredForPrivileged()
            && !EmailSet::hasVerifiedOwn($userId)) {
            Response::json([
                'success' => false,
                'message' => I18n::t('This account must bind and verify an email before it can be granted permission groups or the administrator role.'),
            ], 422);
        }

        if ($isAdminGroup) {
            if (!Permissions::removeGroup($userId, Permissions::ADMIN_GROUP, (int)$admin['id'])) {
                Response::json(['success' => false, 'message' => I18n::t('Could not save these groups: the last super administrator must keep sudo access.')], 422);
            }
        } elseif (!Permissions::assignGroup($userId, Permissions::ADMIN_GROUP, (int)$admin['id'])) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        ActivityLog::record([
            'action'   => $newRole === 'admin' ? 'admin.role_grant' : 'admin.role_revoke',
            'category' => ActivityLog::CAT_ADMIN,
            'target_type' => 'user',
            'target_id' => $userId,
            'target_name' => $target['username'],
            'summary'  => I18n::t('{:action}: {:name}', ['action' => $newRole === 'admin' ? I18n::t('Granted administrator') : I18n::t('Revoked administrator'), 'name' => $target['username']]),
            'changes'  => ['role' => [
                'old' => $isAdminGroup ? I18n::t('Administrator') : I18n::t('Regular user'),
                'new' => $newRole === 'admin' ? I18n::t('Administrator') : I18n::t('Regular user'),
            ]],
        ]);

        Hooks::run('admin.user.role_changed', [(int)$userId, $newRole, (int)$admin['id']]);

        Response::json([
            'success' => true,
            'message' => $newRole === 'admin' ? I18n::t('Administrator role granted') : I18n::t('Administrator role revoked'),
            'role'    => $newRole,
        ]);
    }

    // ========== 权限网格 ==========

    /** GET /api/admin/permissions：能力清单 + 组 × 能力矩阵（后台「权限」页首屏） */
    public function permissions(): void
    {
        $admin = $this->requireAbility('permissions.manage');
        $actorIsRoot = Permissions::canManageProtected((int)$admin['id']);

        $abilities = [];
        foreach (Permissions::abilities() as $name => $meta) {
            $abilities[] = [
                'name'        => $name,
                'label'       => I18n::t($meta['label']),
                'description' => I18n::t($meta['description']),
                'core'        => $meta['core'],
                'protected'   => Permissions::isProtectedAbility($name),
                'conditional' => $meta['checker'] !== null,
            ];
        }
        usort($abilities, static fn(array $a, array $b): int => [$a['core'] ? 0 : 1, $a['name']] <=> [$b['core'] ? 0 : 1, $b['name']]);

        $groups = [];
        foreach (Permissions::groups() as $group) {
            // superadmin 组只给拿到 sudo.access 的人看；普通管理员连选项都不该有
            if ($group['name'] === Permissions::SUPERADMIN_GROUP && !$actorIsRoot) {
                continue;
            }

            $isCustom = !empty($group['custom']);
            $members = $group['implicit'] ? null : Permissions::groupMemberCount($group['name']);
            $row = [
                'name'      => $group['name'],
                'label'     => $isCustom ? $group['label'] : I18n::t($group['label']),
                'implicit'  => $group['implicit'],
                'members'   => $members,
                'fixed'     => $group['name'] === Permissions::SUPERADMIN_GROUP,
                'custom'    => $isCustom,
                'removable' => $isCustom && (int)$members === 0,
                'abilities' => [],
            ];

            if (!$group['implicit']) {
                foreach (Permissions::abilities() as $name => $_meta) {
                    $row['abilities'][$name] = [
                        'allowed'  => Permissions::groupAbility($group['name'], $name),
                        'override' => Permissions::hasDbRule($group['name'], $name),
                    ];
                }
            }

            $groups[] = $row;
        }

        $roles = [];
        foreach (Permissions::roles() as $name => $role) {
            $roles[] = [
                'name'      => $name,
                'label'     => I18n::t($role['label']),
                'abilities' => array_keys(array_filter($role['abilities'])),
            ];
        }

        Response::json(Hooks::filter('admin.permissions.grid', [
            'success'            => true,
            'abilities'          => $abilities,
            'groups'             => $groups,
            'roles'              => $roles,
            'canManageProtected' => $actorIsRoot,
        ]));
    }

    /** POST /admin/permissions/rule：网格单元格三态切换（allow / deny / default） */
    public function permissionRule(): void
    {
        $admin = $this->requireAbility('permissions.manage');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $group = (string)($_POST['group'] ?? '');
        $ability = (string)($_POST['ability'] ?? '');
        $state = (string)($_POST['state'] ?? '');

        $allowed = match ($state) {
            'allow'   => true,
            'deny'    => false,
            'default' => null,
            default   => null,
        };

        if ($group === Permissions::SUPERADMIN_GROUP) {
            Response::json(['success' => false, 'message' => I18n::t('The super administrator group is fixed')], 422);
        }
        if (Permissions::isProtectedAbility($ability) && !Permissions::canManageProtected((int)$admin['id'])) {
            Response::json(['success' => false, 'message' => I18n::t('Only a super administrator can change this ability')], 403);
        }

        $beforeAllowed = Permissions::groupAbility($group, $ability);
        $beforeOverride = Permissions::hasDbRule($group, $ability);
        $label = static fn(?bool $value): string => $value === null ? 'default' : ($value ? 'allow' : 'deny');

        if (!Permissions::setRule($group, $ability, $allowed, (int)$admin['id'])) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        $afterAllowed = Permissions::groupAbility($group, $ability);
        ActivityLog::record([
            'action'     => $allowed === null ? 'admin.permission_reset' : ($allowed ? 'admin.permission_allow' : 'admin.permission_deny'),
            'category'   => ActivityLog::CAT_ADMIN,
            'target_type' => 'group',
            'target_id'  => $group,
            'target_name' => $group,
            'summary'    => $ability . ' → ' . $label($allowed),
            'changes'    => ['rule' => [
                'old' => $label($beforeAllowed) . ($beforeOverride ? ' (override)' : ''),
                'new' => $label($afterAllowed),
            ]],
        ]);

        Response::json([
            'success' => true,
            'group'   => $group,
            'ability' => $ability,
            'allowed' => $afterAllowed,
            'override' => Permissions::hasDbRule($group, $ability),
        ]);
    }

    /** POST /admin/permissions/role：把一个预设角色的能力套用到组 */
    public function permissionRole(): void
    {
        $admin = $this->requireAbility('permissions.manage');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $group = (string)($_POST['group'] ?? '');
        $role = (string)($_POST['role'] ?? '');

        if ($group === Permissions::SUPERADMIN_GROUP) {
            Response::json(['success' => false, 'message' => I18n::t('The super administrator group is fixed')], 422);
        }
        if (!in_array($group, array_column(Permissions::groups(), 'name'), true)) {
            Response::json(['success' => false, 'message' => I18n::t('Unknown group')], 422);
        }

        $roleDef = Permissions::roles()[$role] ?? null;
        if ($roleDef === null) {
            Response::json(['success' => false, 'message' => I18n::t('Unknown role')], 422);
        }

        $before = [];
        foreach ($roleDef['abilities'] as $ability => $allowed) {
            if ($allowed) {
                $before[(string)$ability] = Permissions::groupAbility($group, (string)$ability);
            }
        }

        $written = Permissions::applyRole($group, $role, (int)$admin['id']);
        if ($written === 0) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        $changes = [];
        foreach ($before as $ability => $old) {
            $new = Permissions::groupAbility($group, $ability);
            if ($old !== $new) {
                $encode = static fn(?bool $value): string => $value === null ? 'default' : ($value ? 'allow' : 'deny');
                $changes[$ability] = ['old' => $encode($old), 'new' => $encode($new)];
            }
        }

        ActivityLog::record([
            'action'     => 'admin.permission_role',
            'category'   => ActivityLog::CAT_ADMIN,
            'target_type' => 'group',
            'target_id'  => $group,
            'target_name' => $group,
            'summary'    => $role . ' → ' . $group . ' (' . $written . ')',
            'changes'    => $changes,
        ]);

        $abilities = [];
        foreach (Permissions::abilities() as $name => $_meta) {
            $abilities[$name] = [
                'allowed'  => Permissions::groupAbility($group, $name),
                'override' => Permissions::hasDbRule($group, $name),
            ];
        }

        Response::json(['success' => true, 'written' => $written, 'abilities' => $abilities]);
    }

    /** POST /admin/permissions/groups/create：新建自定义权限组 */
    public function permissionGroupCreate(): void
    {
        $admin = $this->requireAbility('permissions.manage');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $name = strtolower(trim((string)($_POST['name'] ?? '')));
        $label = trim((string)($_POST['label'] ?? ''));

        if (!Permissions::createGroup($name, $label, (int)$admin['id'])) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 422);
        }

        ActivityLog::record([
            'action'      => 'admin.permission_group_create',
            'category'    => ActivityLog::CAT_ADMIN,
            'target_type' => 'group',
            'target_id'   => $name,
            'target_name' => $label,
            'summary'     => I18n::t('Created permission group {:name}', ['name' => $label . ' (' . $name . ')']),
            'changes'     => ['label' => ['old' => null, 'new' => $label]],
        ]);

        Response::json(['success' => true, 'group' => ['name' => $name, 'label' => $label]]);
    }

    /** POST /admin/permissions/groups/update：改自定义权限组的显示名 */
    public function permissionGroupUpdate(): void
    {
        $admin = $this->requireAbility('permissions.manage');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $name = strtolower(trim((string)($_POST['name'] ?? '')));
        $label = trim((string)($_POST['label'] ?? ''));

        if (!Permissions::isCustomGroup($name)) {
            Response::json(['success' => false, 'message' => I18n::t('Unknown group')], 422);
        }

        $oldLabel = (string)(Permissions::groups()[$name]['label'] ?? $name);
        if (!Permissions::renameGroup($name, $label, (int)$admin['id'])) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 422);
        }

        ActivityLog::record([
            'action'      => 'admin.permission_group_update',
            'category'    => ActivityLog::CAT_ADMIN,
            'target_type' => 'group',
            'target_id'   => $name,
            'target_name' => $label,
            'summary'     => I18n::t('Renamed permission group {:name}', ['name' => $name]),
            'changes'     => ['label' => ['old' => $oldLabel, 'new' => $label]],
        ]);

        Response::json(['success' => true]);
    }

    /** POST /admin/permissions/groups/delete：删自定义权限组（空组才可删） */
    public function permissionGroupDelete(): void
    {
        $admin = $this->requireAbility('permissions.manage');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $name = strtolower(trim((string)($_POST['name'] ?? '')));

        if (!Permissions::isCustomGroup($name)) {
            Response::json(['success' => false, 'message' => I18n::t('Unknown group')], 422);
        }
        if (Permissions::groupMemberCount($name) > 0) {
            Response::json(['success' => false, 'message' => I18n::t('The group is not empty. Remove its members first.')], 422);
        }
        if (!Permissions::deleteGroup($name, (int)$admin['id'])) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 422);
        }

        ActivityLog::record([
            'action'      => 'admin.permission_group_delete',
            'category'    => ActivityLog::CAT_ADMIN,
            'target_type' => 'group',
            'target_id'   => $name,
            'target_name' => $name,
            'summary'     => I18n::t('Deleted permission group {:name}', ['name' => $name]),
        ]);

        Response::json(['success' => true]);
    }

    /** POST /admin/users/groups：全量替换某用户的组（用户详情页「组」区块） */
    public function userGroups(): void
    {
        $admin = $this->requireAbility('users.groups');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $stmt = $this->db->prepare('SELECT id, username FROM users WHERE unid = :unid LIMIT 1');
        $stmt->execute([':unid' => (string)($_POST['user_unid'] ?? '')]);
        $target = $stmt->fetch();

        if (!$target) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')]);
        }

        $userId = (int)$target['id'];
        $actorId = (int)$admin['id'];
        if ($userId === $actorId) {
            // 自己的组不改：把自己关在门外没人能从后台救
            Response::json(['success' => false, 'message' => I18n::t('You cannot change your own groups')]);
        }

        $actorIsRoot = Permissions::canManageProtected($actorId);
        $oldGroups = Permissions::assignedGroups($userId);
        if (Gate::userCan($userId, 'sudo.access') && !$actorIsRoot) {
            Response::json(['success' => false, 'message' => I18n::t('Only a super administrator can change another super administrator')]);
        }
        if (!self::canManageUser($actorId, $userId)) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        $groups = array_values(array_filter(
            (array)($_POST['groups'] ?? []),
            static fn($g): bool => is_string($g) && Permissions::validGroupName($g) && !in_array($g, Permissions::IMPLICIT_GROUPS, true)
        ));
        if (in_array(Permissions::SUPERADMIN_GROUP, $groups, true) && !$actorIsRoot) {
            Response::json(['success' => false, 'message' => I18n::t('Only a super administrator can grant super administrator')]);
        }
        foreach ($groups as $group) {
            if (!Permissions::canGrantGroup($actorId, $group)) {
                Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
            }
        }

        if (Registration::emailRequiredForPrivileged()
            && array_values(array_diff($groups, $oldGroups)) !== []
            && !EmailSet::hasVerifiedOwn($userId)) {
            Response::json([
                'success' => false,
                'message' => I18n::t('This account must bind and verify an email before it can be granted permission groups or the administrator role.'),
            ], 422);
        }

        if (!Permissions::assignGroups($userId, $groups, $actorId)) {
            Response::json([
                'success' => false,
                'message' => I18n::t('Could not save these groups: the last super administrator must keep sudo access.'),
            ], 422);
        }

        ActivityLog::record([
            'action'     => 'admin.user_groups',
            'category'   => ActivityLog::CAT_ADMIN,
            'target_type' => 'user',
            'target_id'  => $userId,
            'target_name' => $target['username'],
            'summary'    => I18n::t('{:action}: {:name}', ['action' => I18n::t('Updated groups'), 'name' => $target['username']]),
            'changes'    => ['groups' => [
                'old' => implode(', ', $oldGroups) ?: '—',
                'new' => implode(', ', $groups) ?: '—',
            ]],
        ]);

        Hooks::run('admin.user.groups_changed', [$userId, $groups, $oldGroups, (int)$admin['id']]);

        Response::json([
            'success' => true,
            'groups'  => $groups,
            'role'    => (in_array(Permissions::ADMIN_GROUP, $groups, true)
                || in_array(Permissions::SUPERADMIN_GROUP, $groups, true)) ? 'admin' : 'user',
        ]);
    }

    // ========== 恢复工单 ==========

    public function recovery(): void
    {
        $admin = $this->requireAdmin();

        $status = (string)($_GET['status'] ?? '');
        $search = trim((string)($_GET['q'] ?? ''));
        $page   = max(1, (int)($_GET['page'] ?? 1));

        $where = ['1=1'];
        $params = [];
        if (in_array($status, ['pending', 'approved', 'rejected', 'completed'], true)) {
            $where[] = 'r.status = :st';
            $params[':st'] = $status;
        }
        if ($search !== '') {
            $where[] = '(r.username LIKE :kw OR r.contact_email LIKE :kw2 OR r.account_email LIKE :kw3)';
            $kw = '%' . $search . '%';
            $params[':kw'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
        }
        $whereSql = implode(' AND ', $where);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM account_recovery_requests r WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT r.* FROM account_recovery_requests r WHERE {$whereSql}
             ORDER BY (r.status = 'pending') DESC, r.created_at DESC LIMIT :lim OFFSET :off"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':lim', self::PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(':off', ($page - 1) * self::PER_PAGE, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        $userUnids = self::unidsFor('users', array_column($rows, 'user_id'));
        foreach ($rows as &$row) {
            $row['user_unid'] = $userUnids[(int)$row['user_id']] ?? '';
        }
        unset($row);

        $rows = Time::localizeRows($rows);

        Response::json([
            'success'    => true,
            'requests'   => $rows,
            'status'     => $status,
            'search'     => $search,
            'pagination' => ['page' => $page, 'pages' => max(1, (int)ceil($total / self::PER_PAGE)), 'total' => $total],
            'query'      => array_filter(['status' => $status, 'q' => $search]),
        ]);
    }

    public function recoveryDetail(string $id): void
    {
        $admin = $this->requireAdmin();

        $stmt = $this->db->prepare('SELECT * FROM account_recovery_requests WHERE unid = :unid LIMIT 1');
        $stmt->execute([':unid' => $id]);
        $request = $stmt->fetch();
        if (!$request) {
            Response::error(404, I18n::t('Request not found'));
        }

        $stmt = $this->db->prepare(
            'SELECT id, unid, username, email, email_verified, status, birth_date, gender, created_at, last_login_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => (int)$request['user_id']]);
        $user = $stmt->fetch() ?: [];

        // 工单时间线只看得出「谁在什么时候用哪个应用登录过」这类信息；
        // oauth.token_issued 是接入方服务器换令牌记录的，会带出源站 IP，别放这儿（全局审计在 /admin/logs）
        $recentLogs = array_values(array_filter(
            ActivityLog::recentFor((int)$request['user_id'], 20),
            static fn(array $row) => $row['action'] !== 'oauth.token_issued'
        ));

        $request = Time::localizeRow($request);
        $user = Time::localizeRow($user);

        $requirement = RecoveryHelper::siteRequirement((int)$request['user_id']);

        Response::json(Hooks::filter('admin.recovery.detail', [
            'success'     => true,
            'request'     => $request,
            'user'        => $user,
            'attachments' => RecoveryHelper::listAttachments((int)$request['id']),
            'recentLogs'  => self::logRows($recentLogs),
            'requirement' => [
                'mode'    => $requirement['mode'],
                'min'     => $requirement['min'],
                'current' => $requirement['current'],
                'waived'  => (int)($request['skip_extra_methods'] ?? 0) === 1,
            ],
            'linkTtlDays' => (int)ceil(((int)(self::config()['recovery_token_ttl'] ?? 604800)) / 86400),
        ], $request, $user));
    }

    public function recoveryApprove(): void
    {
        $admin = $this->requireAdmin();
        $this->reviewRequest($admin, 'approve');
    }

    public function recoveryReject(): void
    {
        $admin = $this->requireAdmin();
        $this->reviewRequest($admin, 'reject');
    }

    public function recoveryResend(): void
    {
        $admin = $this->requireAdmin();
        $this->reviewRequest($admin, 'resend');
    }

    private function reviewRequest(array $admin, string $mode): void
    {
        $isAjax = self::isAjax();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            $this->reviewFail($isAjax, I18n::t('Invalid request'));
        }

        $note = trim((string)($_POST['admin_note'] ?? ''));
        // 审核通过时可对单个工单豁免「补充验证方式」；恢复页读到这个标记就不再拦
        $skipExtraMethods = !empty($_POST['skip_extra_methods']) ? 1 : 0;

        $stmt = $this->db->prepare('SELECT * FROM account_recovery_requests WHERE unid = :unid LIMIT 1');
        $stmt->execute([':unid' => (string)($_POST['request_unid'] ?? '')]);
        $request = $stmt->fetch();

        if (!$request) {
            $this->reviewFail($isAjax, I18n::t('Request not found'));
        }
        $requestId = (int)$request['id'];

        // 审核动作交给插件复核：可疑工单可以在这里被拦下，避免管理员误批。
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int)$request['user_id']]);
        $requestUser = $stmt->fetch() ?: [];

        $screen = SecurityScreen::check('recovery.review.pre', [
            'action'         => $mode,
            'request'        => $request,
            'user'           => $requestUser,
            'admin_id'       => (int)($admin['id'] ?? 0),
            'admin_username' => (string)($admin['username'] ?? ''),
            'note'           => $note,
            'ip'             => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent'     => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        ]);
        if ($screen !== null) {
            $this->reviewFail($isAjax, SecurityScreen::message($screen, I18n::t('Blocked by a security policy')));
        }

        if ($mode === 'reject') {
            if ($note === '') {
                $this->reviewFail($isAjax, I18n::t('Give a reason when rejecting (it is stored on the request and not sent to the user)'));
            }

            $this->db->prepare(
                "UPDATE account_recovery_requests
                 SET status = 'rejected', admin_note = :note, reviewed_by = :by, reviewed_at = NOW(),
                     recovery_token_hash = NULL, recovery_token_expires_at = NULL
                 WHERE id = :id"
            )->execute([':note' => $note, ':by' => (int)$admin['id'], ':id' => $requestId]);

            ActivityLog::record([
                'action'   => 'recovery.rejected',
                'category' => ActivityLog::CAT_RECOVERY,
                'target_type' => 'recovery_request',
                'target_id' => $requestId,
                'target_name' => (string)$request['username'],
                'summary'  => I18n::t('Rejected recovery request: {:note}', ['note' => mb_substr($note, 0, 120, 'UTF-8')]),
            ]);

            $this->sendOutcomeEmail($request, 'reject');

            Response::json([
                'success'    => true,
                'message'    => I18n::t('Request rejected and the requester notified'),
                'request_id' => $requestId,
                'status'     => 'rejected',
            ]);
        }

        // approve / resend 都是重新签发一次性恢复链接（旧链接立刻失效）
        $ttl = (int)(self::config()['recovery_token_ttl'] ?? 604800);
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + $ttl);

        $this->db->prepare(
            "UPDATE account_recovery_requests
             SET status = 'approved', admin_note = :note, reviewed_by = :by, reviewed_at = NOW(),
                 skip_extra_methods = :skip,
                 recovery_token_hash = :hash, recovery_token_expires_at = :expires, recovery_token_used_at = NULL
             WHERE id = :id"
        )->execute([
            ':note' => $note !== '' ? $note : ($request['admin_note'] ?? null),
            ':by' => (int)$admin['id'],
            ':skip' => $skipExtraMethods,
            ':hash' => hash('sha512', $token),
            ':expires' => $expiresAt,
            ':id' => $requestId,
        ]);

        ActivityLog::record([
            'action'   => $mode === 'resend' ? 'recovery.link_resent' : 'recovery.approved',
            'category' => ActivityLog::CAT_RECOVERY,
            'target_type' => 'recovery_request',
            'target_id' => $requestId,
            'target_name' => (string)$request['username'],
            'summary'  => $mode === 'resend'
                ? I18n::t('Resent the recovery link to {:name}', ['name' => (string)$request['username']])
                : I18n::t('Approved recovery request: {:name}', ['name' => (string)$request['username']]),
        ]);

        $this->sendOutcomeEmail($request, 'approve', $token, $expiresAt);

        Response::json([
            'success'    => true,
            'message'    => $mode === 'resend'
                ? I18n::t('Recovery link sent again; the old link no longer works')
                : I18n::t('Request approved and the recovery link sent'),
            'request_id' => $requestId,
            'status'     => 'approved',
            'expires_at' => $expiresAt,
        ]);
    }

    private function reviewFail(bool $isAjax, string $message): void
    {
        Response::json(['success' => false, 'message' => $message], 422);
    }

    // ========== 账号申诉 ==========

    public function appeals(): void
    {
        $admin = $this->requireAbility('users.manage');

        $status = (string)($_GET['status'] ?? '');
        $search = trim((string)($_GET['q'] ?? ''));
        $page   = max(1, (int)($_GET['page'] ?? 1));

        $where = ['1=1'];
        $params = [];
        if (in_array($status, ['pending', 'approved', 'rejected', 'closed'], true)) {
            $where[] = 'a.status = :st';
            $params[':st'] = $status;
        }
        if ($search !== '') {
            $where[] = '(u.username LIKE :kw OR u.display_name LIKE :kw2)';
            $kw = '%' . $search . '%';
            $params[':kw'] = $kw;
            $params[':kw2'] = $kw;
        }
        $whereSql = implode(' AND ', $where);

        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
               FROM account_appeals a
               JOIN users u ON u.id = a.user_id
              WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT a.*, u.unid AS user_unid, u.username, u.display_name, u.status AS user_status,
                    u.disabled_reason, u.disabled_note, u.disabled_at,
                    u.appeal_blocked_at, u.appeal_blocked_by, u.appeal_block_reason
               FROM account_appeals a
               JOIN users u ON u.id = a.user_id
              WHERE {$whereSql}
              ORDER BY (a.status = 'pending') DESC,
                       COALESCE(a.last_message_at, a.created_at) DESC,
                       a.id DESC
              LIMIT :lim OFFSET :off"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':lim', self::PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(':off', ($page - 1) * self::PER_PAGE, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $threads = AccountAppeal::threadsFor($rows, true);
        foreach ($rows as &$row) {
            $appealId = (int)$row['id'];
            $row['messages'] = Time::localizeRows($threads[$appealId] ?? []);
            $row['message_limit'] = AccountAppeal::messageLimit((int)$row['user_id'], $appealId);
            $row['user_message_count'] = AccountAppeal::roundUsed($appealId);
        }
        unset($row);

        $rows = Time::localizeRows($rows);
        $rows = Hooks::filter('admin.appeals.rows', $rows);

        $payload = [
            'success'    => true,
            'appeals'    => $rows,
            'status'     => $status,
            'search'     => $search,
            'pagination' => ['page' => $page, 'pages' => max(1, (int)ceil($total / self::PER_PAGE)), 'total' => $total],
            'query'      => array_filter(['status' => $status, 'q' => $search]),
        ];

        Response::json(Hooks::filter('admin.appeals.data', $payload, $admin));
    }

    public function appealApprove(): void
    {
        $this->reviewAppeal('approve');
    }

    public function appealReject(): void
    {
        $this->reviewAppeal('reject');
    }

    public function appealClose(): void
    {
        $this->reviewAppeal('close');
    }

    private function reviewAppeal(string $mode): void
    {
        $admin = $this->requireAbility('users.manage');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $reply = trim((string)($_POST['admin_reply'] ?? ''));
        if (mb_strlen($reply, 'UTF-8') > AccountAppeal::MESSAGE_MAX) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request, try again')], 422);
        }

        $row = $this->findAppealByUnid((string)($_POST['appeal_unid'] ?? ''));
        if ($row === null) {
            Response::json(['success' => false, 'message' => I18n::t('Request not found')], 404);
        }

        $userId = (int)$row['user_id'];
        $target = $this->findUserForAppeal($userId);
        if ($target === null) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')], 404);
        }
        if (!self::canManageAppealTarget($admin, $target)) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        try {
            $appeal = match ($mode) {
                'approve' => AccountAppeal::approve(
                    (int)$row['id'],
                    (int)$admin['id'],
                    $reply,
                    (string)$admin['username']
                ),
                'close' => AccountAppeal::close(
                    (int)$row['id'],
                    (int)$admin['id'],
                    $reply,
                    (string)$admin['username']
                ),
                default => AccountAppeal::reject(
                    (int)$row['id'],
                    (int)$admin['id'],
                    $reply,
                    (string)$admin['username']
                ),
            };
        } catch (AccountBlocked $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        if ($appeal === null) {
            Response::json(['success' => false, 'message' => I18n::t('Operation failed')], 409);
        }

        $action = match ($mode) {
            'approve' => 'account.appeal_approved',
            'close'   => 'account.appeal_closed',
            default   => 'account.appeal_rejected',
        };
        $summary = match ($mode) {
            'approve' => I18n::t('Approve account appeal'),
            'close'   => I18n::t('Close ticket'),
            default   => I18n::t('Reject account appeal'),
        };

        ActivityLog::record([
            'action'      => $action,
            'category'    => ActivityLog::CAT_RECOVERY,
            'target_type' => 'user',
            'target_id'   => $userId,
            'target_name' => (string)$target['username'],
            'summary'     => $summary . ' · ' . (string)$target['username'],
            'changes'     => $mode === 'approve'
                ? ['status' => ['old' => I18n::t('Disabled'), 'new' => I18n::t('Enabled')]]
                : null,
        ]);

        if ($mode === 'approve') {
            Hooks::run('admin.user.status_changed', [$userId, 1, (int)$admin['id']]);
        }

        if ($mode === 'close') {
            $this->sendAppealClosedEmail($userId, $reply);
        } else {
            $this->sendAppealDecisionEmail($userId, $mode === 'approve', $reply);
        }

        Response::json([
            'success' => true,
            'message' => match ($mode) {
                'approve' => I18n::t('Account enabled'),
                'close'   => I18n::t('Closed'),
                default   => I18n::t('Appeal rejected'),
            },
        ]);
    }

    public function appealReply(): void
    {
        $admin = $this->requireAbility('users.manage');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $message = trim((string)($_POST['message'] ?? ''));
        if ($message === '' || mb_strlen($message, 'UTF-8') > AccountAppeal::MESSAGE_MAX) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request, try again')], 422);
        }

        $row = $this->findAppealByUnid((string)($_POST['appeal_unid'] ?? ''));
        if ($row === null) {
            Response::json(['success' => false, 'message' => I18n::t('Request not found')], 404);
        }
        $target = $this->findUserForAppeal((int)$row['user_id']);
        if ($target === null) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')], 404);
        }
        if (!self::canManageAppealTarget($admin, $target)) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        try {
            $result = AccountAppeal::adminReply(
                (int)$row['id'],
                (int)$admin['id'],
                $message,
                (string)$admin['username'],
                (string)($_SERVER['REMOTE_ADDR'] ?? ''),
                (string)($_SERVER['HTTP_USER_AGENT'] ?? '')
            );
        } catch (AccountBlocked $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        if (!$result['ok']) {
            Response::json([
                'success' => false,
                'message' => $result['error'] === 'status'
                    ? I18n::t('Operation failed')
                    : I18n::t('Request not found'),
            ], $result['error'] === 'status' ? 409 : 404);
        }

        $this->sendAppealReplyEmail((int)$row['user_id'], $message);

        Response::json(['success' => true, 'message' => I18n::t('Saved')]);
    }

    public function appealNote(): void
    {
        $admin = $this->requireAbility('users.manage');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $note = trim((string)($_POST['note'] ?? ''));
        if ($note === '' || mb_strlen($note, 'UTF-8') > AccountAppeal::MESSAGE_MAX) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request, try again')], 422);
        }

        $row = $this->findAppealByUnid((string)($_POST['appeal_unid'] ?? ''));
        if ($row === null) {
            Response::json(['success' => false, 'message' => I18n::t('Request not found')], 404);
        }
        $target = $this->findUserForAppeal((int)$row['user_id']);
        if ($target === null) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')], 404);
        }
        if (!self::canManageAppealTarget($admin, $target)) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        $result = AccountAppeal::addNote((int)$row['id'], (int)$admin['id'], $note, (string)$admin['username']);
        if (!$result['ok']) {
            Response::json(['success' => false, 'message' => I18n::t('Operation failed')], 409);
        }

        Response::json(['success' => true, 'message' => I18n::t('Saved')]);
    }

    public function appealBlock(): void
    {
        $admin = $this->requireAbility('users.manage');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $target = $this->findUserByUnid((string)($_POST['user_unid'] ?? ''));
        if ($target === null) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')], 404);
        }
        if (!self::canManageAppealTarget($admin, $target)) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        $reason = trim((string)($_POST['reason'] ?? ''));
        if ($reason === '') {
            Response::json(['success' => false, 'message' => I18n::t('A reason is required')], 422);
        }
        if (mb_strlen($reason, 'UTF-8') > AccountAppeal::BLOCK_REASON_MAX) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request, try again')], 422);
        }

        try {
            $ok = AccountAppeal::block((int)$target['id'], (int)$admin['id'], $reason, (string)$admin['username']);
        } catch (AccountBlocked $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        if (!$ok) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')], 404);
        }

        ActivityLog::record([
            'action'      => 'account.appeal_blocked',
            'category'    => ActivityLog::CAT_RECOVERY,
            'target_type' => 'user',
            'target_id'   => (int)$target['id'],
            'target_name' => (string)$target['username'],
            'summary'     => I18n::t('Stop accepting appeals') . ' · ' . (string)$target['username'],
            'changes'     => ['appeal_blocked' => ['old' => false, 'new' => true]],
        ]);

        Response::json(['success' => true, 'message' => I18n::t('Saved')]);
    }

    public function appealUnblock(): void
    {
        $admin = $this->requireAbility('users.manage');

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $target = $this->findUserByUnid((string)($_POST['user_unid'] ?? ''));
        if ($target === null) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')], 404);
        }
        if (!self::canManageAppealTarget($admin, $target)) {
            Response::json(['success' => false, 'message' => I18n::t('You do not have permission')], 403);
        }

        $ok = AccountAppeal::unblock((int)$target['id'], (int)$admin['id']);
        if (!$ok) {
            Response::json(['success' => false, 'message' => I18n::t('User not found')], 404);
        }

        ActivityLog::record([
            'action'      => 'account.appeal_unblocked',
            'category'    => ActivityLog::CAT_RECOVERY,
            'target_type' => 'user',
            'target_id'   => (int)$target['id'],
            'target_name' => (string)$target['username'],
            'summary'     => I18n::t('Accept appeals again') . ' · ' . (string)$target['username'],
            'changes'     => ['appeal_blocked' => ['old' => true, 'new' => false]],
        ]);

        Response::json(['success' => true, 'message' => I18n::t('Saved')]);
    }

    private function findAppealByUnid(string $unid): ?array
    {
        $stmt = $this->db->prepare('SELECT id, unid, user_id, status FROM account_appeals WHERE unid = :unid LIMIT 1');
        $stmt->execute([':unid' => $unid]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    private function findUserForAppeal(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, unid, username, role, status, appeal_blocked_at, appeal_blocked_reason
               FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        return is_array($user) ? $user : null;
    }

    private function findUserByUnid(string $unid): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, unid, username, role, status, appeal_blocked_at, appeal_blocked_reason
               FROM users WHERE unid = :unid LIMIT 1'
        );
        $stmt->execute([':unid' => $unid]);
        $user = $stmt->fetch();

        return is_array($user) ? $user : null;
    }

    /** @param array<string, mixed> $admin @param array<string, mixed> $target */
    private static function canManageAppealTarget(array $admin, array $target): bool
    {
        $actorIsRoot = Permissions::canManageProtected((int)$admin['id']);
        $targetIsAdmin = self::isAdministratorAccount((int)$target['id'], (string)($target['role'] ?? ''))
            || in_array(Permissions::SUPERADMIN_GROUP, Permissions::assignedGroups((int)$target['id']), true);

        return !$targetIsAdmin || $actorIsRoot;
    }

    private function sendAppealDecisionEmail(int $userId, bool $approved, string $reply): void
    {
        $this->sendAppealEmail($userId, $approved ? 'approved' : 'rejected', $reply);
    }

    private function sendAppealReplyEmail(int $userId, string $reply): void
    {
        $this->sendAppealEmail($userId, 'reply', $reply);
    }

    private function sendAppealClosedEmail(int $userId, string $reply): void
    {
        $this->sendAppealEmail($userId, 'closed', $reply);
    }

    private function sendAppealEmail(int $userId, string $kind, string $reply): void
    {
        if (!Email::isConfigured()) {
            return;
        }

        $stmt = $this->db->prepare('SELECT email, email_verified FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if (!$user || empty($user['email_verified']) || (string)$user['email'] === '') {
            return;
        }

        $locale = I18n::emailLocale($userId);
        $x = static fn(string $key): string => I18n::tIn($locale, $key);

        $title = match ($kind) {
            'approved' => $x('Account enabled'),
            'rejected' => $x('Appeal rejected'),
            'reply'    => $x('New reply to your account appeal'),
            'closed'   => $x('Your account appeal was closed'),
            default    => $x('Account appeals'),
        };
        $bodyText = match ($kind) {
            'approved' => $x('Your appeal has been approved. You can now sign in.'),
            'rejected' => $x('Your appeal has been rejected. Sign in to view the reply.'),
            'reply'    => $x('An administrator replied to your account appeal:'),
            'closed'   => $x('An administrator closed your account appeal.'),
            default    => '',
        };
        $tone = match ($kind) {
            'approved' => 'success',
            'rejected' => 'danger',
            'closed'   => 'neutral',
            default    => 'general',
        };

        $blocks = [
            ['type' => 'paragraph', 'text' => $bodyText],
        ];
        if ($reply !== '') {
            $blocks[] = ['type' => 'info', 'items' => [['label' => $x('Reply'), 'value' => $reply]]];
        }

        Email::send(
            (string)$user['email'],
            EmailTemplate::subjectPrefix() . $title,
            EmailTemplate::render([
                'preheader' => $title,
                'badge'     => ['text' => $x('Account appeals'), 'tone' => $tone],
                'title'     => $title,
                'blocks'    => $blocks,
                'button'    => ['text' => $x('Sign in'), 'url' => EmailTemplate::url('/login')],
            ], $locale)
        );
    }

    // ========== 活动日志 ==========

    public function logs(): void
    {
        $admin = $this->requireAdmin();
        $filter = self::logFilter();

        $page = max(1, (int)($_GET['page'] ?? 1));
        $result = ActivityLog::listFor($filter, $page, self::LOGS_PER_PAGE);

        $query = $filter;
        if (isset($query['keyword'])) {
            $query['q'] = $query['keyword'];
            unset($query['keyword']);
        }

        Response::json([
            'success'    => true,
            'logs'       => Hooks::filter('admin.logs.rows', self::logRows($result['items'])),
            'filter'     => $filter,
            'pagination' => ['page' => $result['page'], 'pages' => $result['pages'], 'total' => $result['total']],
            'query'      => $query,
            'categories' => array_map(static fn($v) => I18n::t($v), ActivityLog::CATEGORIES),
            'actions'    => array_map(static fn($v) => I18n::t($v), ActivityLog::ACTIONS),
            'levels'     => ActivityLog::LEVELS,
            'level_counts' => ActivityLog::levelCounts($filter),
        ]);
    }

    public function logDetail(string $id): void
    {
        $admin = $this->requireAdmin();
        $log = ActivityLog::findByUnid($id);

        if ($log === null) {
            Response::error(404, I18n::t('That log entry does not exist'));
        }

        Response::json([
            'success' => true,
            'log'     => self::logRows([$log], true)[0],
        ]);
    }

    public function logExport(): void
    {
        $this->requireAdmin();

        $rows = ActivityLog::allFor(self::logFilter());

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="nomen-logs-' . Time::localNow('Ymd-His') . '.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            I18n::t('ID'), I18n::t('Time'), I18n::t('Actor type'), I18n::t('Actor ID'), I18n::t('Actor'),
            I18n::t('Category'), I18n::t('Level'), I18n::t('Action'), I18n::t('Action code'),
            I18n::t('Target type'), I18n::t('Target ID'), I18n::t('Target name'),
            I18n::t('Summary'), I18n::t('Changes'), 'IP', I18n::t('Device'), 'User-Agent',
        ], ',', '"', '\\');

        $userUnids = self::unidsFor('users', array_column($rows, 'actor_id'));
        $nameIds = array_column($rows, 'actor_id');
        foreach ($rows as $row) {
            if (($row['target_type'] ?? '') === 'user') {
                $nameIds[] = $row['target_id'];
            }
        }
        $userNames = self::usernamesFor($nameIds);
        $requestUnids = self::unidsFor(
            'account_recovery_requests',
            array_map(
                static fn(array $row): int => ($row['target_type'] ?? '') === 'recovery_request' ? (int)($row['target_id'] ?? 0) : 0,
                $rows
            )
        );

        foreach ($rows as $row) {
            $targetType = (string)($row['target_type'] ?? '');
            $targetId = (int)($row['target_id'] ?? 0);
            $targetUnid = $targetType === 'user'
                ? ($userUnids[$targetId] ?? '')
                : ($targetType === 'recovery_request' ? ($requestUnids[$targetId] ?? '') : (string)($row['target_id'] ?? ''));

            $actorId = (int)($row['actor_id'] ?? 0);
            $actorName = (string)($row['actor_username'] ?? '');
            if ($actorName === '' && $actorId > 0) {
                $actorName = (string)($userNames[$actorId] ?? '');
            }
            $actorType = (string)($row['actor_type'] ?? '');
            if ($actorType === 'system' && $actorId > 0 && $actorName !== '') {
                $row['actor_type'] = 'user';
            }

            $targetName = (string)($row['target_name'] ?? '');
            if ($targetName === '' && $targetType === 'user') {
                $targetName = (string)($userNames[$targetId] ?? '');
            }

            fputcsv($out, array_map(static fn($value): string => self::csvCell($value), [
                $row['unid'] ?? '',
                Time::display((string)$row['created_at'], 'Y-m-d H:i:s'),
                I18n::t(ActivityLog::actorLabel($row)),
                $userUnids[$actorId] ?? '',
                $actorName,
                I18n::t(ActivityLog::categoryLabel((string)$row['category'])),
                ActivityLog::LEVELS[(string)($row['level'] ?? '')] ?? ActivityLog::LEVELS[ActivityLog::LEVEL_BLUE],
                I18n::t(ActivityLog::actionLabel((string)$row['action'])),
                $row['action'],
                $row['target_type'] ? self::targetTypeLabel((string)$row['target_type']) : '',
                $targetUnid,
                $targetName,
                $row['summary'],
                self::changesText($row['changes'] ?? null),
                $row['ip_address'],
                $row['device_name'],
                $row['user_agent'],
            ]), ',', '"', '\\');
        }

        fclose($out);
        exit;
    }

    /**
     * 日志行 → SPA 契约：补上展示用的标签和可点链接。
     * $full 为 true 时 changes 解码成字段对照，否则给一段纯文本摘要。
     *
     * @return array<int, array<string, mixed>>
     */
    private static function logRows(array $rows, bool $full = false): array
    {
        $userIds = [];
        $requestIds = [];
        foreach ($rows as $row) {
            $userIds[] = (int)($row['actor_id'] ?? 0);
            if (($row['target_type'] ?? '') === 'user') {
                $userIds[] = (int)($row['target_id'] ?? 0);
            } elseif (($row['target_type'] ?? '') === 'recovery_request') {
                $requestIds[] = (int)($row['target_id'] ?? 0);
            }
        }
        $userUnids = self::unidsFor('users', $userIds);
        $requestUnids = self::unidsFor('account_recovery_requests', $requestIds);
        $userNames = self::usernamesFor($userIds);

        return array_map(static function (array $row) use ($full, $userUnids, $requestUnids, $userNames): array {
            $targetType = (string)($row['target_type'] ?? '');
            $targetId = (int)($row['target_id'] ?? 0);
            $actorId = (int)($row['actor_id'] ?? 0);
            $actorUnid = $userUnids[$actorId] ?? '';
            $targetUnid = '';
            if ($targetType === 'user') {
                $targetUnid = $userUnids[$targetId] ?? '';
            } elseif ($targetType === 'recovery_request') {
                $targetUnid = $requestUnids[$targetId] ?? '';
            }

            // 老记录里有些用户动作写成了 system，又不带用户名；展示时按 actor_id 补回来
            $actorType = (string)($row['actor_type'] ?? '');
            $actorName = (string)($row['actor_username'] ?? '');
            if ($actorName === '' && $actorId > 0) {
                $actorName = (string)($userNames[$actorId] ?? '');
            }
            if ($actorType === 'system' && $actorId > 0 && $actorName !== '') {
                $actorType = 'user';
            }
            $row['actor_type'] = $actorType;

            $targetName = (string)($row['target_name'] ?? '');
            if ($targetName === '' && $targetType === 'user') {
                $targetName = (string)($userNames[$targetId] ?? '');
            }

            return [
                'unid'             => (string)($row['unid'] ?? ''),
                'created_at'       => Time::display((string)$row['created_at']),
                'actor_type'       => $actorType,
                'actor_unid'       => $actorUnid,
                'actor_username'   => $actorName,
                'actor_label'      => I18n::t(ActivityLog::actorLabel($row)),
                'actor_url'        => $actorUnid !== '' ? '/admin/users/' . $actorUnid : null,
                'category'         => (string)$row['category'],
                'category_label'   => I18n::t(ActivityLog::categoryLabel((string)$row['category'])),
                'level'            => (string)($row['level'] ?? ActivityLog::LEVEL_BLUE),
                'level_label'      => ActivityLog::LEVELS[(string)($row['level'] ?? '')] ?? ActivityLog::LEVELS[ActivityLog::LEVEL_BLUE],
                'action'           => (string)$row['action'],
                'action_label'     => I18n::t(ActivityLog::actionLabel((string)$row['action'])),
                'target_type'      => $targetType,
                'target_type_label' => $targetType !== '' ? self::targetTypeLabel($targetType) : '',
                'target_unid'      => $targetUnid,
                'target_name'      => $targetName,
                'target_url'       => self::targetUrl($row, $targetUnid),
                'summary'          => (string)($row['summary'] ?? ''),
                'ip_address'       => (string)($row['ip_address'] ?? ''),
                'device_name'      => (string)($row['device_name'] ?? ''),
                'user_agent'       => (string)($row['user_agent'] ?? ''),
                'changes'          => $full
                    ? self::changesArray($row['changes'] ?? null)
                    : self::changesText($row['changes'] ?? null),
            ];
        }, $rows);
    }

    /**
     * 一批内部 id → UNID。日志只存了内部 id，展示前统一换掉，别让自增号露到界面上。
     *
     * @param  int[] $ids
     * @return array<int, string>
     */
    private static function unidsFor(string $table, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }

        $known = self::$unidCache[$table] ?? [];
        $missing = array_values(array_diff($ids, array_keys($known)));
        if (!$missing) {
            return $known;
        }

        $db = Database::getInstance();
        foreach (array_chunk($missing, 900) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $stmt = $db->prepare("SELECT id, unid FROM {$table} WHERE id IN ({$in})");
            $stmt->execute($chunk);
            foreach ($stmt->fetchAll() as $row) {
                $known[(int)$row['id']] = (string)$row['unid'];
            }
        }

        self::$unidCache[$table] = $known;

        return $known;
    }

    /**
     * 一批用户 id → 用户名。老日志的 actor_username / target_name 可能是空的，
     * 展示时按 id 回查，别让后台把真实用户显示成「系统」。
     *
     * @param  int[] $ids
     * @return array<int, string>
     */
    private static function usernamesFor(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }

        $known = self::$nameCache;
        $missing = array_values(array_diff($ids, array_keys($known)));
        if (!$missing) {
            return $known;
        }

        $db = Database::getInstance();
        foreach (array_chunk($missing, 900) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $stmt = $db->prepare("SELECT id, username FROM users WHERE id IN ({$in})");
            $stmt->execute($chunk);
            foreach ($stmt->fetchAll() as $row) {
                $known[(int)$row['id']] = (string)$row['username'];
            }
        }

        self::$nameCache = $known;

        return $known;
    }

    /** @return array<int, array{field: string, label: string, old: string, new: string}> */
    private static function changesArray(?string $changes): array
    {
        if (!$changes) {
            return [];
        }

        $decoded = json_decode($changes, true);
        if (!is_array($decoded)) {
            return [];
        }

        $out = [];
        foreach ($decoded as $field => $pair) {
            if (!is_array($pair)) {
                continue;
            }
            $out[] = [
                'field' => (string)$field,
                'label' => I18n::t(self::FIELD_LABELS[$field] ?? (string)$field),
                'old'   => self::valueText($pair['old'] ?? null),
                'new'   => self::valueText($pair['new'] ?? null),
            ];
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private static function logFilter(): array
    {
        $from = (string)($_GET['from'] ?? '');
        $to   = (string)($_GET['to'] ?? '');
        $isDate = static function (string $value): bool {
            return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) === 1
                && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
        };

        return array_filter([
            'actor_type' => (string)($_GET['actor_type'] ?? ''),
            'category'   => (string)($_GET['category'] ?? ''),
            'level'      => (string)($_GET['level'] ?? ''),
            'action'     => (string)($_GET['action'] ?? ''),
            'actor_id'   => (int)($_GET['actor_id'] ?? 0),
            'actor'      => trim((string)($_GET['actor'] ?? '')),
            'target'     => trim((string)($_GET['target'] ?? '')),
            'keyword'    => trim((string)($_GET['q'] ?? '')),
            'hide_actions' => array_values(array_filter(array_map('trim', explode(',', (string)($_GET['hide'] ?? ''))))),
            'from'       => $isDate($from) ? $from : '',
            'to'         => $isDate($to) ? $to : '',
            'dir'        => ($_GET['dir'] ?? '') === 'newer' ? 'newer' : '',
            // 日期筛选按当前管理员的时区解释成 UTC 边界
            'zone'       => Time::zoneFor((int)Session::get('user_id')),
        ], static fn($v) => $v !== '' && $v !== 0 && $v !== []);
    }

    // ========== 模板辅助（供 admin 模板直接调用） ==========

    /**
     * 静默比对结果渲染：null 表示账号当时没有这项记录，不是填错
     */
    public static function matchBadge($value): string
    {
        if ($value === null || $value === '') {
            return '<span class="admin-badge admin-badge--muted">' . htmlspecialchars(I18n::t('No record on the account'), ENT_QUOTES, 'UTF-8') . '</span>';
        }
        return (int)$value === 1
            ? '<span class="admin-badge admin-badge--success">' . htmlspecialchars(I18n::t('Matches'), ENT_QUOTES, 'UTF-8') . '</span>'
            : '<span class="admin-badge admin-badge--danger">' . htmlspecialchars(I18n::t('Does not match'), ENT_QUOTES, 'UTF-8') . '</span>';
    }

    private const FIELD_LABELS = [
        'username'           => 'Username',
        'display_name'       => 'Display name',
        'bio'                => 'Bio',
        'email'              => 'Email',
        'email_verified'     => 'Email verified',
        'email_send_disabled' => 'Mail delivery',
        'country'            => 'Country / Region',
        'birth_date'         => 'Date of birth',
        'gender'             => 'Gender',
        'avatar'             => 'Avatar',
        'two_factor_policy'  => 'Two-step verification policy',
        'notify_system_important' => 'Notifications: important system messages',
        'notify_system_general'   => 'Notifications: general system messages',
        'notify_system_interact'  => 'Notifications: system interactions',
        'name'               => 'Name',
        'icon'               => 'Icon',
        'description'        => 'Description',
        'homepage_url'       => 'Homepage',
        'redirect_uris'      => 'Redirect URIs',
        'scopes'             => 'Scopes',
        'client_type'        => 'Client type',
        'pkce_required'      => 'PKCE required',
        'status'             => 'Status',
        'role'               => 'Role',
        'slug'               => 'Path',
        'title'              => 'Title',
        'summary'            => 'Summary',
        'sort_order'         => 'Sort order',
        'body'               => 'Body',
    ];

    private const TARGET_LABELS = [
        'user'             => 'User',
        'oauth_client'     => 'App',
        'recovery_request' => 'Recovery request',
        'user_email'       => 'Email',
        'temp_key'         => 'Temp key',
        'family_group'     => 'Family',
        'developer'        => 'Developer',
        'recovery_code'    => 'Recovery code',
        'guardian_email'   => 'Guardian email',
        'device'           => 'Device',
        'biometric'        => 'Biometric',
        'plugin_mount'     => 'Mount point',
        'avatar'           => 'Avatar',
        'page'             => 'Page',
    ];

    public static function targetTypeLabel(string $type): string
    {
        return I18n::t(self::TARGET_LABELS[$type] ?? $type);
    }

    public static function targetUrl(array $log, string $targetUnid = ''): ?string
    {
        $type = (string)($log['target_type'] ?? '');
        $id   = (string)($log['target_id'] ?? '');
        $name = (string)($log['target_name'] ?? '');

        if ($type === 'user' && $targetUnid !== '') {
            return '/admin/users/' . $targetUnid;
        }
        if ($type === 'oauth_client' && $id !== '') {
            return '/admin/apps/' . rawurlencode($id);
        }
        if ($type === 'recovery_request' && $targetUnid !== '') {
            return '/admin/recovery/' . $targetUnid;
        }
        if ($type === 'page' && $name !== '') {
            $base = Plugins::mountUrl('pages');
            if ($base !== null) {
                return $base . '/' . rawurlencode($name);
            }
        }

        return null;
    }

    /**
     * 变更明细。默认紧凑模式（列表用），$full 为 true 时输出完整对照。
     * 内容全部转义，原始数据来自用户输入。
     */
    public static function changesHtml(?string $changes, bool $full = false): string
    {
        if (!$changes) {
            return '—';
        }

        $decoded = json_decode($changes, true);
        if (!is_array($decoded) || !$decoded) {
            return '—';
        }

        $blocks = [];
        foreach ($decoded as $field => $pair) {
            if (!is_array($pair)) {
                continue;
            }
            $field = (string)$field;
            $label = self::FIELD_LABELS[$field] ?? $field;
            $old = $pair['old'] ?? null;
            $new = $pair['new'] ?? null;
            $blocks[] = $full
                ? self::diffBlockHtml($field, $label, $old, $new)
                : self::diffPreviewHtml($field, $label, $old, $new);
        }

        if (!$blocks) {
            return '—';
        }

        return '<div class="admin-diff ' . ($full ? 'admin-diff--full' : 'admin-diff--compact') . '">'
            . implode('', $blocks) . '</div>';
    }

    private static function diffPreviewHtml(string $field, string $label, $old, $new): string
    {
        $oldText = self::plainString($old);
        $newText = self::plainString($new);

        if (self::isLongText($oldText, $newText)) {
            $oldPart = self::textStats($oldText);
            $newPart = self::textStats($newText);
        } else {
            $inline = TextDiff::inline($oldText, $newText);
            $oldPart = self::segmentsHtml($inline['old'], 'old');
            $newPart = self::segmentsHtml($inline['new'], 'new');
        }

        return '<div class="admin-diff__row">'
            . '<span class="admin-diff__field">' . self::e($label) . '</span>'
            . '<span class="admin-diff__old">' . $oldPart . '</span>'
            . '<span class="admin-diff__arrow">→</span>'
            . '<span class="admin-diff__new">' . $newPart . '</span>'
            . '</div>';
    }

    private static function diffBlockHtml(string $field, string $label, $old, $new): string
    {
        $head = '<div class="admin-diff__block"><div class="admin-diff__legend">' . self::e($label) . '</div>';

        if ($field === 'avatar') {
            return $head . self::imageDiffHtml(self::plainString($old), self::plainString($new), 'avatars', I18n::t('Old avatar'), I18n::t('New avatar')) . '</div>';
        }
        if ($field === 'icon') {
            return $head . self::imageDiffHtml(self::plainString($old), self::plainString($new), 'develops', I18n::t('Old icon'), I18n::t('New icon')) . '</div>';
        }

        $oldText = self::plainString($old);
        $newText = self::plainString($new);

        if (self::isLongText($oldText, $newText)) {
            return $head . self::textDiffTable($oldText, $newText) . '</div>';
        }

        $inline = TextDiff::inline($oldText, $newText);

        return $head
            . '<div class="admin-diff__pair">'
            . '<div class="admin-diff__side admin-diff__side--old">' . self::segmentsHtml($inline['old'], 'old') . '</div>'
            . '<div class="admin-diff__arrow">→</div>'
            . '<div class="admin-diff__side admin-diff__side--new">' . self::segmentsHtml($inline['new'], 'new') . '</div>'
            . '</div></div>';
    }

    private static function imageDiffHtml(string $old, string $new, string $dir, string $oldCaption, string $newCaption): string
    {
        $figure = static function (string $file, string $caption) use ($dir): string {
            if ($file === '') {
                $body = '<span class="admin-avatar-diff__missing">' . self::e(I18n::t('Not set')) . '</span>';
            } else {
                $url = self::imageUrl($file, $dir);
                $body = $url !== null
                    ? '<img src="' . self::e($url) . '" alt="" loading="lazy">'
                    : '<span class="admin-avatar-diff__missing">' . self::e(I18n::t('The file has been deleted')) . '</span>';
                $body .= '<span class="admin-avatar-diff__name">' . self::e($file) . '</span>';
            }

            return '<figure class="admin-avatar-diff__item">' . $body
                . '<figcaption>' . self::e($caption) . '</figcaption></figure>';
        };

        return '<div class="admin-avatar-diff' . ($dir === 'avatars' ? '' : ' admin-avatar-diff--icon') . '">'
            . $figure($old, $oldCaption)
            . '<span class="admin-avatar-diff__arrow">→</span>'
            . $figure($new, $newCaption)
            . '</div>';
    }

    private static function imageUrl(string $file, string $dir): ?string
    {
        if ($file === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $file)) {
            return $file;
        }

        $file = ltrim($file, '/');
        if (str_contains($file, '..')) {
            return null;
        }
        $url = Assets::url($dir, implode('/', array_map('rawurlencode', explode('/', $file))));
        if (str_starts_with($url, '/assets/' . $dir . '/')
            && !is_file(dirname(__DIR__) . '/public/assets/' . $dir . '/' . $file)
        ) {
            return null;
        }

        return $url;
    }

    private static function textDiffTable(string $old, string $new): string
    {
        $ops = TextDiff::lines($old, $new);
        if (!$ops) {
            return '<p class="admin-diff__blank">' . self::e(I18n::t('Both sides are identical.')) . '</p>';
        }

        $rows = '';
        $total = count($ops);
        $hidden = 0;
        if ($total > 3000) {
            $hidden = $total - 3000;
            $ops = array_slice($ops, 0, 3000);
        }
        $count = count($ops);
        $i = 0;

        while ($i < $count) {
            if ($ops[$i]['type'] === 'same') {
                $rows .= self::diffRow($ops[$i], $ops[$i]);
                $i++;
                continue;
            }

            $dels = [];
            $adds = [];
            while ($i < $count && $ops[$i]['type'] !== 'same') {
                if ($ops[$i]['type'] === 'del') {
                    $dels[] = $ops[$i];
                } else {
                    $adds[] = $ops[$i];
                }
                $i++;
            }

            $pairs = min(count($dels), count($adds));
            for ($p = 0; $p < $pairs; $p++) {
                $rows .= self::diffRow($dels[$p], $adds[$p], true);
            }
            for ($p = $pairs; $p < count($dels); $p++) {
                $rows .= self::diffRow($dels[$p], null);
            }
            for ($p = $pairs; $p < count($adds); $p++) {
                $rows .= self::diffRow(null, $adds[$p]);
            }
        }

        if ($hidden > 0) {
            $rows .= '<tr><td colspan="4" class="admin-difftable__more">' . self::e(I18n::t('{:count} more lines not shown', ['count' => $hidden])) . '</td></tr>';
        }

        return '<div class="admin-difftable-wrap"><table class="admin-difftable">'
            . '<thead><tr><th colspan="2">' . self::e(I18n::t('Old version')) . '</th><th colspan="2">' . self::e(I18n::t('New version')) . '</th></tr></thead>'
            . '<tbody>' . $rows . '</tbody></table></div>';
    }

    private static function diffRow(?array $old, ?array $new, bool $paired = false): string
    {
        $oldText = $old['text'] ?? null;
        $newText = $new['text'] ?? null;

        if ($paired && $oldText !== null && $newText !== null) {
            $inline = TextDiff::inline($oldText, $newText);
            $oldCell = self::segmentsHtml($inline['old'], 'old');
            $newCell = self::segmentsHtml($inline['new'], 'new');
        } else {
            $oldCell = $oldText === null ? '' : self::e($oldText);
            $newCell = $newText === null ? '' : self::e($newText);
        }

        $oldClass = 'admin-difftable__side'
            . (($old['type'] ?? '') === 'del' ? ' is-del' : '')
            . ($oldText === null ? ' is-blank' : '');
        $newClass = 'admin-difftable__side'
            . (($new['type'] ?? '') === 'add' ? ' is-add' : '')
            . ($newText === null ? ' is-blank' : '');

        return '<tr>'
            . '<td class="admin-difftable__ln">' . ($old !== null ? (int)$old['old'] + 1 : '') . '</td>'
            . '<td class="' . $oldClass . '">' . ($oldCell === '' ? '&nbsp;' : $oldCell) . '</td>'
            . '<td class="admin-difftable__ln">' . ($new !== null ? (int)$new['new'] + 1 : '') . '</td>'
            . '<td class="' . $newClass . '">' . ($newCell === '' ? '&nbsp;' : $newCell) . '</td>'
            . '</tr>';
    }

    private static function segmentsHtml(array $segments, string $side): string
    {
        if (!$segments) {
            return '<span class="admin-diff__blank">' . self::e(I18n::t('(empty)')) . '</span>';
        }

        $html = '';
        foreach ($segments as $segment) {
            if ($side === 'old' && $segment['type'] === 'add') {
                continue;
            }
            if ($side === 'new' && $segment['type'] === 'del') {
                continue;
            }

            $text = self::e($segment['text']);
            if ($segment['type'] === 'del') {
                $html .= '<del>' . $text . '</del>';
            } elseif ($segment['type'] === 'add') {
                $html .= '<ins>' . $text . '</ins>';
            } else {
                $html .= $text;
            }
        }

        return $html === '' ? '<span class="admin-diff__blank">' . self::e(I18n::t('(empty)')) . '</span>' : $html;
    }

    private static function isLongText(string $old, string $new): bool
    {
        return str_contains($old, "\n") || str_contains($new, "\n")
            || mb_strlen($old) > 160 || mb_strlen($new) > 160;
    }

    private static function textStats(string $text): string
    {
        if ($text === '') {
            return I18n::t('(empty)');
        }

        $lines = count(preg_split('/\R/u', $text) ?: []);

        return I18n::t('{:lines} lines · {:chars} characters', ['lines' => $lines, 'chars' => mb_strlen($text)]);
    }

    private static function plainString($value): string
    {
        if (is_array($value)) {
            return (string)json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return (string)($value ?? '');
    }

    private static function valueText($value): string
    {
        if ($value === null || $value === '') {
            return I18n::t('(empty)');
        }
        if (is_bool($value)) {
            return $value ? I18n::t('Yes') : I18n::t('No');
        }
        if (is_array($value)) {
            return (string)json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return (string)$value;
    }

    private static function changesText(?string $changes): string
    {
        if (!$changes) {
            return '';
        }

        $decoded = json_decode($changes, true);
        if (!is_array($decoded) || !$decoded) {
            return '';
        }

        $parts = [];
        foreach ($decoded as $field => $pair) {
            if (!is_array($pair)) {
                continue;
            }
            $label = I18n::t(self::FIELD_LABELS[$field] ?? (string)$field);
            $parts[] = $label . ': ' . self::valueText($pair['old'] ?? null) . ' → ' . self::valueText($pair['new'] ?? null);
        }

        return implode("\n", $parts);
    }

    private static function csvCell($value): string
    {
        $value = (string)($value ?? '');

        // 防止表格软件把用户填的内容当公式执行
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    private static function e($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    // ========== 邮件 ==========

    private function sendOutcomeEmail(array $request, string $mode, ?string $token = null, ?string $expiresAt = null): void
    {
        $config = self::config();
        $support = (string)($config['support_email'] ?? '');
        $username = (string)$request['username'];
        // 收件人是申请人（不是管理员）：按账号语言出，和后台界面语言无关
        $x = fn(string $k, array $p = []): string => I18n::tIn(I18n::emailLocale((int)($request['user_id'] ?? 0)), $k, $p);
        $disclaimer = $x('You received this email because someone provided this address as the contact email when submitting an appeal. If you did not submit any appeal, you can ignore this email.');

        if ($mode === 'reject') {
            $title = $x('Your {:sitename} account recovery appeal — result');
            $blocks = [
                ['type' => 'paragraph', 'text' => $x('Thank you for reaching out about regaining access to your {:sitename}.')],
                ['type' => 'paragraph', 'text' => $x('After review, we could not approve this appeal for now, so access to the account “{:name}” has not been restored.', ['name' => $username])],
                ['type' => 'paragraph', 'text' => $x('If you believe this was a mistake, or you can provide more material proving the account is yours, reply to this email directly or contact {:support}.', ['support' => $support])],
                ['type' => 'alert', 'tone' => 'info', 'text' => $disclaimer],
            ];
            $button = null;
        } else {
            $url = EmailTemplate::url('/recovery/ticket?token=' . (string)$token);
            $days = max(1, (int)ceil(((int)($config['recovery_token_ttl'] ?? 604800)) / 86400));
            $title = $x('Your {:sitename} account recovery appeal was approved');

            $blocks = [
                ['type' => 'paragraph', 'text' => $x('Your {:sitename} account recovery appeal has been approved.')],
                ['type' => 'paragraph', 'text' => $x('Within {:days} days, click the link below (usable once) to sign in directly. After signing in you will be asked to change your password, or to add, replace or verify an email (this is most likely why you could not sign in); and if the account has only 2 sign-in methods left, you will be asked to add a third.', ['days' => $days])],
                ['type' => 'alert', 'tone' => 'warning', 'text' => $x('This link can be used once — do not forward it to anyone. If it has expired, reply to this email and we will issue a new one.')],
                ['type' => 'alert', 'tone' => 'info', 'text' => $disclaimer],
            ];
            $button = ['text' => $x('Sign in and secure the account'), 'url' => $url];
        }

        // 审核结果连同恢复链接只发给「申请时留下的联系邮箱」。
        // 不再抄送账号主邮箱：一是收到的人本来就是申请人，那句"如果不是您本人提交"纯属多余；
        // 二是这条一次性登录链接没必要再往账号邮箱多铺一份。
        $to = (string)($request['contact_email'] ?? '');
        if ($to !== '') {
            $locale = I18n::emailLocale((int)($request['user_id'] ?? 0));
            Email::send($to, EmailTemplate::subjectPrefix() . $title, EmailTemplate::render([
                'preheader' => $title,
                'badge'     => ['text' => $x('Account recovery'), 'tone' => $mode === 'reject' ? 'neutral' : 'success'],
                'title'     => $title,
                'blocks'    => $blocks,
                'button'    => $button,
            ], $locale));
        }
    }
}
