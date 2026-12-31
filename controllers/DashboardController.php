<?php
namespace Nomen\Controllers;

use Nomen\Src\{ActivityLog, AppData, Assets, Database, Session, Csrf, Response, Email, EmailTemplate, EmailPolicy, EmailSet, I18n, RateLimiter, GeoIP, NotificationHelper, RecoveryHelper, FamilyHelper, Gender, Profile, Skins, Password, Hooks, Time, Gate, SecurityScreen, VerifyCode};
use Nomen\Controllers\DeviceController;
use PDO;

class DashboardController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        // 需要登录
        if (!Session::get('user_id')) {
            Response::redirect('/login?redirect_to=' . urlencode($_SERVER['REQUEST_URI']));
        }
    }

    private static function postString(string $key): string
    {
        $value = $_POST[$key] ?? null;
        return is_string($value) ? trim($value) : '';
    }

    /**
     * 仪表盘首页
     */
    public function index(): void
    {
        $userId = (int)Session::get('user_id');

        // 真 SPA：壳只出挂载点 + props（AppData 与 /api/app 端点共用同一份构建）
        $appProps = AppData::shell($userId, AppData::dashboard($userId));
        Response::view('app-shell', ['appProps' => $appProps, 'title' => t('Dashboard')], 'app');
    }

    /**
     * 个人设置页面
     */
    public function settings(): void
    {
        $userId = (int)Session::get('user_id');

        // 临时密钥登录不可访问设置
        if (Session::get('temp_key_login')) {
            Response::redirect('/dashboard');
            return;
        }

        // 真 SPA：壳只出挂载点 + props（AppData 与 /api/app 端点共用同一份构建）
        $appProps = AppData::shell($userId, AppData::settings($userId));
        Response::view('app-shell', ['appProps' => $appProps, 'title' => t('Settings')], 'app');
    }

    /** GET /api/me/abilities：当前用户能看到自己按组授权拿到的能力 */
    public function myAbilities(): void
    {
        $userId = (int)Session::get('user_id');
        $abilities = array_map(static function (array $row): array {
            return [
                'name'        => $row['name'],
                'label'       => t($row['label']),
                'description' => t($row['description']),
                'conditional' => $row['conditional'],
            ];
        }, Gate::abilitiesFor($userId));

        Response::json(['success' => true, 'abilities' => $abilities]);
    }

    /**
     * 更新个人资料
     */
    public function updateProfile(): void
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request, try again')]);
            Session::flash('error', t('Invalid request, try again'));
            Response::redirect('/settings/profile#sec-profile');
        }

        $userId = (int)Session::get('user_id');

        $stmt = $this->db->prepare(
            'SELECT id, username, role, display_name, bio, gender, birth_date FROM users WHERE id = :id'
        );
        $stmt->execute([':id' => $userId]);
        $before = $stmt->fetch() ?: [];

        $displayName = self::postString('display_name');
        $bio = self::postString('bio');

        // 性别 / 出生日期只在提交了才动；没提交就保留原值（旧客户端不受影响）。
        $gender = array_key_exists('gender', $_POST)
            ? self::postString('gender')
            : (string)($before['gender'] ?? '');
        $birthDate = array_key_exists('birth_date', $_POST)
            ? self::postString('birth_date')
            : (string)($before['birth_date'] ?? '');

        $genderChanged = $gender !== (string)($before['gender'] ?? '');
        $birthChanged = $birthDate !== (string)($before['birth_date'] ?? '');

        $error = '';
        if ($genderChanged) {
            $reason = Profile::lockReason('gender', $before);
            if ($reason === 'family') {
                $error = t('Ask a parent to change this on the Family page.');
            } elseif ($reason === 'site') {
                $error = t('This site does not allow changing this field yourself.');
            } elseif ($gender !== '' && !Gender::has($gender)) {
                $error = t('Pick a gender');
            }
        }

        if ($error === '' && $birthChanged) {
            $reason = Profile::lockReason('birth_date', $before);
            if ($reason === 'family') {
                $error = t('Ask a parent to change this on the Family page.');
            } elseif ($reason === 'site') {
                $error = t('This site does not allow changing this field yourself.');
            } elseif ($birthDate !== '') {
                $normalized = Profile::normalizeBirthDate($birthDate);
                if ($normalized === null) {
                    $error = t('Enter a valid date of birth');
                } else {
                    $birthDate = $normalized;
                }
            }
        }

        if ($error !== '') {
            if ($isAjax) Response::json(['success' => false, 'message' => $error]);
            Session::flash('error', $error);
            Response::redirect('/settings/profile#sec-profile');
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE users SET display_name = :d, bio = :b, gender = :g, birth_date = :bd WHERE id = :id'
        );
        $stmt->execute([
            ':d'  => $displayName,
            ':b'  => $bio,
            ':g'  => $gender !== '' ? $gender : null,
            ':bd' => $birthDate !== '' ? $birthDate : null,
            ':id' => $userId,
        ]);

        $targetName = (string)Session::get('username', '');
        ActivityLog::record([
            'action'   => 'profile.update',
            'category' => ActivityLog::CAT_PROFILE,
            'target_type' => 'user',
            'target_id' => $userId,
            'target_name' => $targetName,
            'changes'  => ActivityLog::diff($before, ['display_name' => $displayName, 'bio' => $bio], ['display_name', 'bio']),
            'summary'  => '更新个人资料',
        ]);

        if ($genderChanged) {
            ActivityLog::record([
                'action'   => 'profile.gender_changed',
                'category' => ActivityLog::CAT_PROFILE,
                'target_type' => 'user',
                'target_id' => $userId,
                'target_name' => $targetName,
                'changes'  => ['gender' => ['old' => $before['gender'] ?? null, 'new' => $gender !== '' ? $gender : null]],
                'summary'  => '修改性别',
            ]);
        }

        if ($birthChanged) {
            ActivityLog::record([
                'action'   => 'profile.birth_date_changed',
                'category' => ActivityLog::CAT_PROFILE,
                'target_type' => 'user',
                'target_id' => $userId,
                'target_name' => $targetName,
                'changes'  => ['birth_date' => ['old' => $before['birth_date'] ?? null, 'new' => $birthDate !== '' ? $birthDate : null]],
                'summary'  => '修改出生日期',
            ]);
        }

        Hooks::run('user.profile.changed', [
            $userId,
            [
                'display_name' => $displayName,
                'bio' => $bio,
                'gender' => $gender !== '' ? $gender : null,
                'birth_date' => $birthDate !== '' ? $birthDate : null,
            ],
            $before,
        ]);

        if ($isAjax) {
            Response::json(['success' => true, 'message' => t('Profile updated')]);
        }
        Session::flash('success', t('Profile updated'));
        Response::redirect('/settings/profile#sec-profile');
    }

    /**
     * 修改密码
     */
    public function changePassword(): void
    {
        $recoveryMode = RecoveryHelper::isActiveFor((int)Session::get('user_id'));
        $fallback = $recoveryMode ? '/recovery/secure#sec-password' : '/settings/security#sec-password';
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request, try again')]);
            Session::flash('error', t('Invalid request, try again'));
            Response::redirect($fallback);
        }

        $userId = Session::get('user_id');
        $currentPassword = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $newPassword = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

        // 恢复模式下旧密码正是「进不来」的原因，不要求提供
        if ((!$currentPassword && !$recoveryMode) || !$newPassword) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Please fill in all fields')]);
            Session::flash('error', t('Please fill in all fields'));
            Response::redirect($fallback);
        }

        if (strlen($newPassword) < 8 || !preg_match('/[a-zA-Z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('New password needs 8+ characters with letters and digits')]);
            Session::flash('error', t('New password needs 8+ characters with letters and digits'));
            Response::redirect($fallback);
        }

        if ($newPassword !== $confirmPassword) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('The two new passwords don\'t match')]);
            Session::flash('error', t('The two new passwords don\'t match'));
            Response::redirect($fallback);
        }

        $stmt = $this->db->prepare('SELECT username, password_hash FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        $config = require __DIR__ . '/../config/app.php';
        $pepper = $config['pepper'] ?? '';

        if (!$recoveryMode
            && !Password::verify($currentPassword, (string)$user['password_hash'], $pepper)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Wrong current password')]);
            Session::flash('error', t('Wrong current password'));
            Response::redirect($fallback);
        }

        // 恢复模式下不校验旧密码，若允许改回原密码，恢复流程等于原地打转
        if (Password::verify($newPassword, (string)$user['password_hash'], $pepper)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('New password must differ from the current one')]);
            Session::flash('error', t('New password must differ from the current one'));
            Response::redirect($fallback);
        }

        // 核心校验都过了，交给插件做最后一道决策（弱密码、泄露库比对、二次确认……）。
        // new_password 是明文，插件拿它做比对，别写日志。
        $screen = SecurityScreen::check('user.password.change.pre', [
            'user_id'      => (int)$userId,
            'username'     => (string)($user['username'] ?? ''),
            'source'       => $recoveryMode ? 'recovery' : 'settings',
            'new_password' => $newPassword,
            'ip'           => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent'   => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        ]);
        if ($screen !== null) {
            $message = SecurityScreen::message($screen, t('Blocked by a security policy'));
            if ($isAjax) {
                Response::json(['success' => false, 'message' => $message] + $screen['payload']);
            }
            Session::flash('error', $message);
            Response::redirect($fallback);
        }

        $newHash = Password::hash($newPassword, $pepper);
        $stmt = $this->db->prepare('UPDATE users SET password_hash = :p WHERE id = :id');
        $stmt->execute([':p' => $newHash, ':id' => $userId]);

        // 密码变更 = 旧凭据全部作废
        self::revokeAllUserTokens((int)$userId);
        Session::destroyOtherSessionsFor((int)$userId);

        ActivityLog::record([
            'action'   => 'security.password_change',
            'category' => ActivityLog::CAT_SECURITY,
            'summary'  => $recoveryMode ? '恢复流程中修改密码' : '修改密码',
        ]);

        Hooks::run('user.password.changed', [(int)$userId, $recoveryMode ? 'recovery' : 'settings']);

        if ($isAjax) {
            Response::json(['success' => true, 'message' => t('Password changed, other devices signed out')]);
        }
        Session::flash('success', t('Password changed, other devices signed out'));
        Response::redirect($fallback);
    }

    /**
     * 密码变更后作废该用户全部令牌与未使用的授权码
     *
     * 保留 user_authorizations（应用连接）与设备信任记录，
     * 与应用连接语义保持一致：令牌失效，但已授权的应用无需重新征求同意
     */
    public static function revokeAllUserTokens(int $userId): void
    {
        $db = Database::getInstance();

        $db->prepare('UPDATE oauth_access_tokens SET revoked = 1 WHERE user_id = :u')
            ->execute([':u' => $userId]);

        $db->prepare('UPDATE oauth_refresh_tokens SET revoked = 1 WHERE user_id = :u')
            ->execute([':u' => $userId]);

        $db->prepare('DELETE FROM oauth_authorization_codes WHERE user_id = :u')
            ->execute([':u' => $userId]);
    }

    /**
     * 撤销该用户全部第三方应用授权，返回被撤销的应用名
     *
     * 与 revokeAllUserTokens 的区别：这里把 user_authorizations 一起删掉，
     * 应用必须重新征求授权 —— 账号恢复的邮件就是这么承诺的，所以恢复流程必须调这个。
     * 普通改密码只作废令牌，仍走 revokeAllUserTokens，授权关系保留。
     *
     * @return string[]
     */
    public static function revokeAllUserAuthorizations(int $userId, string $username = ''): array
    {
        $db = Database::getInstance();

        $stmt = $db->prepare(
            'SELECT ua.client_id, oc.name FROM user_authorizations ua
             JOIN oauth_clients oc ON ua.client_id = oc.client_id
             WHERE ua.user_id = :u'
        );
        $stmt->execute([':u' => $userId]);
        $apps = $stmt->fetchAll();

        if (!$apps) {
            return [];
        }

        $db->prepare('DELETE FROM user_authorizations WHERE user_id = :u')->execute([':u' => $userId]);

        $names = [];
        foreach ($apps as $app) {
            $name = (string)$app['name'];
            $names[] = $name;

            // actor 显式传：恢复流程的调用点在会话建立之前，靠会话会被记成 system
            ActivityLog::record([
                'action'   => 'oauth.revoke',
                'category' => ActivityLog::CAT_OAUTH,
                'actor_type' => 'user',
                'actor_id' => $userId,
                'actor_username' => $username,
                'target_type' => 'oauth_client',
                'target_id' => (string)$app['client_id'],
                'target_name' => $name,
                'summary'  => '账号恢复：撤销应用「' . $name . '」的授权',
            ]);
        }

        return $names;
    }

    /**
     * 撤销应用授权
     */
    public function revokeAuthorization(string $clientId): void
    {
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Session::flash('error', t('Invalid request, try again'));
            Response::redirect('/dashboard');
        }

        $userId = Session::get('user_id');

        $stmt = $this->db->prepare('SELECT name FROM oauth_clients WHERE client_id = :c LIMIT 1');
        $stmt->execute([':c' => $clientId]);
        $clientName = (string)($stmt->fetchColumn() ?: '');

        // 删除授权记录
        $stmt = $this->db->prepare(
            'DELETE FROM user_authorizations WHERE user_id = :u AND client_id = :c'
        );
        $stmt->execute([':u' => $userId, ':c' => $clientId]);

        // 撤销相关 token
        $stmt = $this->db->prepare(
            'UPDATE oauth_access_tokens SET revoked = 1 WHERE user_id = :u AND client_id = :c'
        );
        $stmt->execute([':u' => $userId, ':c' => $clientId]);

        $stmt = $this->db->prepare(
            'UPDATE oauth_refresh_tokens SET revoked = 1 WHERE user_id = :u AND client_id = :c'
        );
        $stmt->execute([':u' => $userId, ':c' => $clientId]);

        ActivityLog::record([
            'action'   => 'oauth.revoke',
            'category' => ActivityLog::CAT_OAUTH,
            'target_type' => 'oauth_client',
            'target_id' => $clientId,
            'target_name' => $clientName,
            'summary'  => '撤销应用「' . $clientName . '」的授权',
        ]);

        Session::flash('success', t('App authorization revoked'));

        // 真 SPA：AJAX 撤销直接回 JSON + 最新授权列表，前端原地更新
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        if ($isAjax) {
            $userId = (int)$userId;
            Response::json([
                'success' => true,
                'message' => t('App authorization revoked'),
                'data' => ['authorizations' => self::authorizationListFor($userId)],
            ]);
        }
        Response::redirect('/dashboard');
    }

    /** ==== AppData（真 SPA 数据源）用的静态查询，不依赖控制器实例（构造函数有登录守卫）==== */

    public static function activeTokensFor(int $userId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT id, device_id, device_name, ip_address, first_seen_at, last_seen_at, trusted_at
             FROM user_devices
             WHERE user_id = :u AND last_seen_at > ' . Database::dialectFor($db)->nowMinusDays(30) . '
             ORDER BY last_seen_at DESC'
        );
        $stmt->execute([':u' => $userId]);
        $devices = $stmt->fetchAll();
        foreach ($devices as &$d) {
            $d['location'] = GeoIP::getLocation($d['ip_address'] ?? '');
        }
        return $devices;
    }

    public static function trustedDevicesFor(int $userId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT id, device_id, device_name, ip_address, first_seen_at, last_seen_at, trusted_at
             FROM user_devices
             WHERE user_id = :u
             ORDER BY last_seen_at DESC'
        );
        $stmt->execute([':u' => $userId]);
        $devices = $stmt->fetchAll();
        foreach ($devices as &$d) {
            $d['location'] = GeoIP::getLocation($d['ip_address'] ?? '');
        }
        return $devices;
    }

    public static function authorizationListFor(int $userId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT ua.*, oc.name AS client_name, oc.logo_url, oc.icon, oc.homepage_url, d.icon AS developer_icon
             FROM user_authorizations ua
             JOIN oauth_clients oc ON ua.client_id = oc.client_id
             LEFT JOIN developers d ON oc.developer_id = d.id
             WHERE ua.user_id = :u
             ORDER BY ua.updated_at DESC'
        );
        $stmt->execute([':u' => $userId]);

        return array_map(static function (array $row): array {
            $icon = (string)($row['icon'] ?? '');
            $developerIcon = (string)($row['developer_icon'] ?? '');
            $row['icon_url'] = $icon !== '' ? Assets::url('develops', $icon) : '';
            $row['developer_icon_url'] = $developerIcon !== '' ? Assets::url('develops', $developerIcon) : '';

            return $row;
        }, Time::localizeRows($stmt->fetchAll()));
    }

    public static function activityFeedFor(int $userId, int $limit = 10): array
    {
        // 用户自己的「最近活动」不展示白档噪音（文档重定向、彩蛋），
        // 登录过程里的 2FA 通过和令牌交换也不展示
        $hidden = ['auth.2fa_passed', 'oauth.token_issued'];
        $rows = ActivityLog::recentFor($userId, $limit * 2, [ActivityLog::LEVEL_WHITE]);
        $rows = array_filter($rows, static fn(array $row) => !in_array($row['action'], $hidden, true));

        return array_map(static function (array $row): array {
            return [
                'id'          => (int)$row['id'],
                'label'       => (string)($row['summary'] ?: t(ActivityLog::actionLabel((string)$row['action']))),
                'action'      => (string)$row['action'],
                'icon'        => ActivityLog::iconFor((string)$row['category']),
                'device_name' => (string)($row['device_name'] ?? ''),
                'created_at'  => Time::display((string)$row['created_at']),
            ];
        }, array_slice(array_values($rows), 0, $limit));
    }

    /**
     * POST /settings/devices/revoke - 撤销设备信任
     */
    public function revokeDevice(): void
    {
        $userId = Session::get('user_id');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request')]);
            Session::flash('error', t('Invalid request'));
            Response::redirect('/settings/access#sec-devices');
        }

        $deviceId = self::postString('device_id');

        if (!$deviceId) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Missing device ID')]);
            Session::flash('error', t('Missing device ID'));
            Response::redirect('/settings/access#sec-devices');
        }

        $currentDeviceId = $_COOKIE['caellab_device_id'] ?? '';
        if ($deviceId === $currentDeviceId) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('The current device can\'t be revoked')]);
            Session::flash('error', t('The current device can\'t be revoked'));
            Response::redirect('/settings/access#sec-devices');
        }

        $stmt = $this->db->prepare('SELECT device_name FROM user_devices WHERE user_id = :u AND device_id = :d LIMIT 1');
        $stmt->execute([':u' => $userId, ':d' => $deviceId]);
        $deviceName = (string)($stmt->fetchColumn() ?: $deviceId);

        $stmt = $this->db->prepare(
            'DELETE FROM user_devices WHERE user_id = :u AND device_id = :d'
        );
        $stmt->execute([':u' => $userId, ':d' => $deviceId]);

        // 一并撤销该设备相关的所有 OAuth Token，实现踢登
        $stmt = $this->db->prepare(
            'UPDATE oauth_access_tokens SET revoked = 1 WHERE user_id = :u'
        );
        $stmt->execute([':u' => $userId]);

        $stmt = $this->db->prepare(
            'UPDATE oauth_refresh_tokens SET revoked = 1 WHERE user_id = :u'
        );
        $stmt->execute([':u' => $userId]);

        if ($isAjax) {
            Response::json(['success' => true, 'message' => t('Device trust revoked, related Tokens invalidated')]);
        }
        ActivityLog::record([
            'action'   => 'device.revoke',
            'category' => ActivityLog::CAT_DEVICE,
            'target_type' => 'device',
            'target_name' => $deviceName,
            'summary'  => '移除设备「' . $deviceName . '」',
        ]);
        Session::flash('success', t('Device trust revoked, related Tokens invalidated'));
        Response::redirect('/settings/access#sec-devices');
    }

    public function revokeAllDevices(): void
    {
        $userId = Session::get('user_id');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request')]);
            Session::flash('error', t('Invalid request'));
            Response::redirect('/settings/access#sec-devices');
        }

        $currentDeviceId = $_COOKIE['caellab_device_id'] ?? '';

        $stmt = $this->db->prepare(
            'DELETE FROM user_devices WHERE user_id = :u AND device_id != :cd'
        );
        $stmt->execute([':u' => $userId, ':cd' => $currentDeviceId]);

        // 撤销所有 Token
        $this->db->prepare('UPDATE oauth_access_tokens SET revoked = 1 WHERE user_id = :u')->execute([':u' => $userId]);
        $this->db->prepare('UPDATE oauth_refresh_tokens SET revoked = 1 WHERE user_id = :u')->execute([':u' => $userId]);

        if ($isAjax) {
            Response::json(['success' => true, 'message' => t('All other devices revoked, related Tokens invalidated')]);
        }
        ActivityLog::record([
            'action'   => 'device.revoke_all',
            'category' => ActivityLog::CAT_DEVICE,
            'summary'  => '移除其他全部设备',
        ]);
        Session::flash('success', t('All other devices revoked, related Tokens invalidated'));
        Response::redirect('/settings/access#sec-devices');
    }

    /**
     * POST /settings/two-factor/policy - 更新两步验证策略
     */
    public function updateTwoFactorPolicy(): void
    {
        $userId = Session::get('user_id');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request')]);
            Session::flash('error', t('Invalid request'));
            Response::redirect('/settings/security#sec-2fa');
        }

        $policy = $_POST['policy'] ?? '';
        if (!in_array($policy, ['new_device', 'every_login'], true)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid policy option')]);
            Session::flash('error', t('Invalid policy option'));
            Response::redirect('/settings/security#sec-2fa');
        }

        // 防止自我锁死：「每次登录都验证」必须至少有一个第二因素可用
        if ($policy === 'every_login') {
            $stmt = $this->db->prepare(
                'SELECT email_verified,
                        (SELECT COUNT(*) FROM user_totp_secrets t WHERE t.user_id = users.id AND t.verified = 1) AS totp_count
                 FROM users WHERE id = :id'
            );
            $stmt->execute([':id' => $userId]);
            $row = $stmt->fetch();

            if (!$row || (empty($row['email_verified']) && (int)$row['totp_count'] === 0)) {
                $msg = t('Verify an email or set up an authenticator app before turning on “Verify at every sign-in”');
                if ($isAjax) Response::json(['success' => false, 'message' => $msg]);
                Session::flash('error', $msg);
                Response::redirect('/settings/security#sec-2fa');
            }
        }

        $stmt = $this->db->prepare('SELECT two_factor_policy FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $oldPolicy = (string)($stmt->fetchColumn() ?: '');

        // 用户自己改策略就取消管理员的「始终不启用」覆盖
        $stmt = $this->db->prepare('UPDATE users SET two_factor_policy = :p, two_factor_disabled = 0 WHERE id = :id');
        $stmt->execute([':p' => $policy, ':id' => $userId]);

        ActivityLog::record([
            'action'   => 'security.2fa_policy',
            'category' => ActivityLog::CAT_SECURITY,
            'changes'  => ActivityLog::diff(
                ['two_factor_policy' => $oldPolicy],
                ['two_factor_policy' => $policy],
                ['two_factor_policy']
            ),
            'summary'  => '两步验证策略改为' . ($policy === 'every_login' ? '每次登录都验证' : '仅新设备验证'),
        ]);

        if ($isAjax) {
            Response::json(['success' => true, 'message' => t('Two-step verification policy updated')]);
        }
        Session::flash('success', t('Two-step verification policy updated'));
        Response::redirect('/settings/security#sec-2fa');
    }

    /**
     * POST /settings/locale - 设置页的「语言」下拉。cookie 由语言选择器那套负责，
     * 这里把账号级的写进库 + 会话，登出后语言照旧。
     */
    public function changeLocale(): void
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request, try again')]);
            Session::flash('error', t('Invalid request, try again'));
            Response::redirect('/settings/prefs#sec-locale');
            return;
        }

        if (!I18n::switchingAllowed()) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('This site does not allow switching languages')]);
            Session::flash('error', t('This site does not allow switching languages'));
            Response::redirect('/settings/prefs#sec-locale');
            return;
        }

        $userId = (int)Session::get('user_id');
        $slug = (string)($_POST['locale'] ?? '');
        if (!I18n::isValid($slug)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Unsupported language')]);
            Session::flash('error', t('Unsupported language'));
            Response::redirect('/settings/prefs#sec-locale');
            return;
        }

        $stmt = $this->db->prepare('SELECT locale FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $oldLocale = (string)($stmt->fetchColumn() ?: '');

        $stmt = $this->db->prepare('UPDATE users SET locale = :l WHERE id = :id');
        $stmt->execute([':l' => $slug, ':id' => $userId]);
        Session::set('user_locale', $slug);
        setcookie(I18n::COOKIE, $slug, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);

        ActivityLog::record([
            'action'   => 'security.locale',
            'category' => ActivityLog::CAT_SECURITY,
            'changes'  => ActivityLog::diff(['locale' => $oldLocale], ['locale' => $slug], ['locale']),
            'summary'  => '界面语言设为 ' . $slug,
        ]);

        if ($isAjax) {
            Response::json(['success' => true, 'message' => t('Language updated')]);
        }
        Session::flash('success', t('Language updated'));
        Response::redirect('/settings/prefs#sec-locale');
    }

    /**
     * POST /settings/skin - 设置页的「外观」。只改自己的账号和这台浏览器，
     * 没登录的设备走 config/skins.php 里的默认皮肤。
     */
    public function changeSkin(): void
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request, try again')]);
            Session::flash('error', t('Invalid request, try again'));
            Response::redirect('/settings/prefs#sec-skin');
            return;
        }

        $userId = (int)Session::get('user_id');
        $slug = (string)($_POST['skin'] ?? '');
        if (!Skins::exists($slug)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Unknown skin')]);
            Session::flash('error', t('Unknown skin'));
            Response::redirect('/settings/prefs#sec-skin');
            return;
        }

        $stmt = $this->db->prepare('SELECT skin FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $oldSkin = (string)($stmt->fetchColumn() ?: '');

        $stmt = $this->db->prepare('UPDATE users SET skin = :s WHERE id = :id');
        $stmt->execute([':s' => $slug, ':id' => $userId]);
        Session::set('user_skin', $slug);
        setcookie('nomen_skin', $slug, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);

        ActivityLog::record([
            'action'   => 'security.skin',
            'category' => ActivityLog::CAT_SECURITY,
            'changes'  => ActivityLog::diff(['skin' => $oldSkin], ['skin' => $slug], ['skin']),
            'summary'  => '外观设为 ' . $slug,
        ]);

        if ($isAjax) {
            Response::json(['success' => true, 'message' => t('Appearance updated')]);
        }
        Session::flash('success', t('Appearance updated'));
        Response::redirect('/settings/prefs#sec-skin');
    }

    /**
     * POST /settings/timezone - 个人时区。留空 = 跟随站点。
     */
    public function changeTimezone(): void
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request, try again')]);
            Session::flash('error', t('Invalid request, try again'));
            Response::redirect('/settings/prefs#sec-timezone');
            return;
        }

        if (!Time::userTimeZoneAllowed()) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('This site does not allow changing the time zone')]);
            Session::flash('error', t('This site does not allow changing the time zone'));
            Response::redirect('/settings/prefs#sec-timezone');
            return;
        }

        $userId = (int)Session::get('user_id');
        $value = self::postString('timezone');

        if ($value !== '' && !Time::isValidZone($value)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Unsupported time zone')]);
            Session::flash('error', t('Unsupported time zone'));
            Response::redirect('/settings/prefs#sec-timezone');
            return;
        }

        $old = Time::storedZoneName($userId);
        $this->db->prepare('UPDATE users SET timezone = :tz WHERE id = :id')
            ->execute([':tz' => $value === '' ? null : $value, ':id' => $userId]);
        Time::forgetUserZone($userId);

        ActivityLog::record([
            'action'   => 'security.timezone',
            'category' => ActivityLog::CAT_SECURITY,
            'changes'  => ActivityLog::diff(
                ['timezone' => $old],
                ['timezone' => $value],
                ['timezone']
            ),
            'summary'  => '时区设为 ' . ($value === '' ? '站点默认' : $value),
        ]);

        if ($isAjax) {
            Response::json(['success' => true, 'message' => t('Time zone updated')]);
        }
        Session::flash('success', t('Time zone updated'));
        Response::redirect('/settings/prefs#sec-timezone');
    }

    /**
     * POST /settings/notifications - 消息偏好（勾选的类别才投递到消息中心）
     */
    public function updateNotificationSettings(): void
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request, try again')]);
            Session::flash('error', t('Invalid request, try again'));
            Response::redirect('/settings/prefs#sec-notifications');
            return;
        }

        $userId = (int)Session::get('user_id');
        if (!EmailSet::contactVerified($userId)) {
            $message = t('Bind and verify an email before turning on email notifications.');
            if ($isAjax) {
                Response::json(['success' => false, 'message' => $message]);
            }
            Session::flash('error', $message);
            Response::redirect('/settings/prefs#sec-notifications');
            return;
        }

        // checkbox 未勾选时浏览器不提交该字段，按 0 处理
        $settings = [
            'notify_system_important' => (int)($_POST['notify_system_important'] ?? 0) === 1,
            'notify_system_general'   => (int)($_POST['notify_system_general'] ?? 0) === 1,
            'notify_system_interact'  => (int)($_POST['notify_system_interact'] ?? 0) === 1,
        ];
        $before = NotificationHelper::getSettings($userId);
        NotificationHelper::updateSettings($userId, $settings);

        ActivityLog::record([
            'action'   => 'security.notification_settings',
            'category' => ActivityLog::CAT_SECURITY,
            'changes'  => ActivityLog::diff($before, [
                'notify_system_important' => (int)$settings['notify_system_important'],
                'notify_system_general'   => (int)$settings['notify_system_general'],
                'notify_system_interact'  => (int)$settings['notify_system_interact'],
            ], ['notify_system_important', 'notify_system_general', 'notify_system_interact']),
            'summary'  => '更新消息偏好',
        ]);

        if ($isAjax) {
            Response::json(['success' => true, 'message' => t('Notification preferences updated')]);
        }
        Session::flash('success', t('Notification preferences updated'));
        Response::redirect('/settings/prefs#sec-notifications');
    }

    /**
     * 添加邮箱（AJAX）：先发一封验证邮件到新地址，点链接确认后才算数。
     *
     * 这一步既不设首选也不写 users.email —— 换首选是单独的动作，
     * 而且只有已验证的地址才能当首选（见 EmailSet）。
     */
    public function addEmail(): void
    {
        $userId = (int)Session::get('user_id');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        $user = $this->getAuthRow($userId);
        if (!$user || !$this->emailActionGuard($user, $isAjax)) {
            return;
        }

        $email = EmailPolicy::normalize((string)($_POST['new_email'] ?? ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->emailBack($isAjax, t('Invalid email format'));
        }
        if (EmailPolicy::isBlocked($email)) {
            $this->emailBack($isAjax, t(EmailPolicy::REJECT_MESSAGE));
        }
        if (EmailSet::belongsTo($userId, $email)) {
            $this->emailBack($isAjax, t('This email is already on your account'));
        }
        if (EmailSet::count($userId) >= EmailSet::MAX) {
            $this->emailBack($isAjax, t('An account can bind at most {:max} email addresses', ['max' => EmailSet::MAX]));
        }
        // 加进来的是「备选」，所以只跟别人的备选位比 —— 别人的**主邮箱**是可以收作自己备选的
        // （一个地址最多一主一备，两个位各自唯一，见 EmailSet 类注释）
        if (EmailSet::secondaryTakenByOther($email, $userId)) {
            $this->emailBack($isAjax, t('This email is already a backup address on another account'));
        }

        $rateCheck = RateLimiter::checkEmailRate($userId);
        if (!$rateCheck['allowed']) {
            $this->emailBack($isAjax, $rateCheck['message'], false, (int)($rateCheck['retry_after'] ?? 0));
        }

        $added = EmailSet::add($userId, $email);
        if ($added === null) {
            $this->emailBack($isAjax, t('Could not add — please try again later'));
        }

        ActivityLog::record([
            'action'      => 'security.email_added',
            'category'    => ActivityLog::CAT_SECURITY,
            'target_type' => 'user_email',
            'target_id'   => $added['id'],
            'target_name' => $email,
            'summary'     => '添加邮箱 ' . $email . '（待新邮箱确认）',
        ]);

        $locale = I18n::locale();
        if (Email::send($email, EmailTemplate::subjectPrefix() . I18n::tIn($locale, 'Email verification'), $this->getEmailVerifyEmailHtml($email, $this->emailVerifyUrl($added['token']), $locale))) {
            $this->emailBack($isAjax, t('A verification email was sent to {:email} — follow the link inside to confirm it', ['email' => $email]), true);
        }
        $this->emailBack($isAjax, t('Could not send the verification email — please try again later'));
    }

    /**
     * 重发某条待验证邮箱的验证邮件（AJAX）
     */
    public function resendEmailVerify(): void
    {
        $userId = (int)Session::get('user_id');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        $user = $this->getAuthRow($userId);
        if (!$user || !$this->emailActionGuard($user, $isAjax, false)) {
            return;
        }

        $row = EmailSet::findRow($userId, (int)($_POST['email_id'] ?? 0));
        if ($row === null) {
            $this->emailBack($isAjax, t('This address doesn\'t exist'));
        }
        if (!empty($row['verified'])) {
            $this->emailBack($isAjax, t('This email is already verified'), true);
        }

        $rateCheck = RateLimiter::checkEmailRate($userId);
        if (!$rateCheck['allowed']) {
            $this->emailBack($isAjax, $rateCheck['message'], false, (int)($rateCheck['retry_after'] ?? 0));
        }

        $token = bin2hex(random_bytes(32));
        $this->db->prepare(
            'UPDATE user_emails SET verify_token = :t, verify_token_expires_at = :exp WHERE id = :id AND user_id = :u'
        )->execute([
            ':t'   => $token,
            ':exp' => date('Y-m-d H:i:s', time() + EmailSet::VERIFY_TTL),
            ':id'  => (int)$row['id'],
            ':u'   => $userId,
        ]);

        $email = (string)$row['email'];
        $locale = I18n::locale();
        if (Email::send($email, EmailTemplate::subjectPrefix() . I18n::tIn($locale, 'Email verification'), $this->getEmailVerifyEmailHtml($email, $this->emailVerifyUrl($token), $locale))) {
            $this->emailBack($isAjax, t('The verification email was sent again to {:email}', ['email' => $email]), true);
        }
        $this->emailBack($isAjax, t('Could not send the verification email — please try again later'));
    }

    /**
     * 设为首选（AJAX）。首选地址就是 users.email —— 通知、登录标识、找回都优先用它
     */
    public function setPrimaryEmail(): void
    {
        $userId = (int)Session::get('user_id');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        $user = $this->getAuthRow($userId);
        if (!$user || !$this->emailActionGuard($user, $isAjax)) {
            return;
        }

        $row = EmailSet::findRow($userId, (int)($_POST['email_id'] ?? 0));
        if ($row === null) {
            $this->emailBack($isAjax, t('This address doesn\'t exist'));
        }
        if (!empty($row['is_primary'])) {
            $this->emailBack($isAjax, t('This is already the primary email'), true);
        }
        $error = EmailSet::setPrimary($userId, (int)$row['id']);
        if ($error !== '') {
            $this->emailBack($isAjax, $error);
        }

        $email = (string)$row['email'];
        ActivityLog::record([
            'action'      => 'security.email_changed',
            'category'    => ActivityLog::CAT_SECURITY,
            'target_type' => 'user_email',
            'target_id'   => (int)$row['id'],
            'target_name' => $email,
            'changes'     => ActivityLog::diff(['email' => (string)$user['email']], ['email' => $email], ['email']),
            'summary'     => '首选邮箱更换为 ' . $email,
        ]);

        Hooks::run('user.email.changed', [(int)$userId, (string)$user['email'], $email]);

        $this->emailBack($isAjax, t('Primary email changed to {:email}', ['email' => $email]), true);
    }

    /**
     * 移除一个邮箱（AJAX）
     */
    public function removeEmail(): void
    {
        $userId = (int)Session::get('user_id');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        $user = $this->getAuthRow($userId);
        if (!$user || !$this->emailActionGuard($user, $isAjax)) {
            return;
        }

        $row = EmailSet::findRow($userId, (int)($_POST['email_id'] ?? 0));
        if ($row === null) {
            $this->emailBack($isAjax, t('This address doesn\'t exist'));
        }

        $error = EmailSet::remove($userId, (int)$row['id']);
        if ($error !== '') {
            $this->emailBack($isAjax, $error);
        }

        $email = (string)$row['email'];
        ActivityLog::record([
            'action'      => 'security.email_removed',
            'category'    => ActivityLog::CAT_SECURITY,
            'target_type' => 'user_email',
            'target_id'   => (int)$row['id'],
            'target_name' => $email,
            'summary'     => '移除邮箱 ' . $email,
        ]);

        $this->emailBack($isAjax, t('Removed {:email}', ['email' => $email]), true);
    }

    /**
     * 邮箱管理动作共用的身份确认：CSRF + 当前密码。
     * 恢复模式下旧密码正是用户进不来的原因，跳过（与改密码那几处同一口径）。
     */
    private function emailActionGuard(array $user, bool $isAjax, bool $needPassword = true): bool
    {
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            $this->emailBack($isAjax, t('Invalid request, try again'));
        }

        if (!$needPassword || RecoveryHelper::isActiveFor((int)$user['id'])) {
            return true;
        }

        $password = (string)($_POST['password'] ?? '');
        $config = require __DIR__ . '/../config/app.php';
        $pepper = (string)($config['pepper'] ?? '');

        if ($password === ''
            || !Password::verify($password, (string)$user['password_hash'], $pepper)) {
            $this->emailBack($isAjax, t('Wrong current password'));
        }

        return true;
    }

    private function emailBack(bool $isAjax, string $message, bool $success = false, ?int $retryAfter = null): void
    {
        if ($isAjax) {
            $payload = ['success' => $success, 'message' => $message];
            if ($retryAfter !== null && $retryAfter > 0) {
                $payload['retry_after'] = $retryAfter;
            }
            if ($success) {
                $userId = (int)Session::get('user_id');
                // emails 给 Vue 用（结构化数据）；html 留给还没迁的旧页面
                $payload['emails'] = EmailSet::all($userId);
                $payload['html'] = Response::viewPartial('_email_list', [
                    'emails'       => EmailSet::all($userId),
                    'maxEmails'    => EmailSet::MAX,
                    'recoveryMode' => RecoveryHelper::isActiveFor($userId),
                ]);
            }
            Response::json($payload);
        }

        Session::flash($success ? 'success' : 'error', $message);
        Response::redirect($this->backFromEmail((int)Session::get('user_id')) . '#sec-emails');
    }

    /** 邮箱相关动作该回哪个页面：恢复模式下回修复页，否则回设置页 */
    private function backFromEmail(int $userId): string
    {
        return RecoveryHelper::isActiveFor($userId) ? '/recovery/secure' : '/settings/security';
    }

    private function emailVerifyUrl(string $token): string
    {
        $config = require __DIR__ . '/../config/app.php';
        return rtrim($config['base_url'], '/') . '/settings/emails/verify?token=' . $token;
    }

    private function getEmailVerifyEmailHtml(string $email, string $verifyUrl, string $locale = 'zh-hans'): string
    {
        return EmailTemplate::render([
            'preheader' => I18n::tIn($locale, 'Confirm adding {:email} to your {:sitename} account', ['email' => $email]),
            'badge'     => ['text' => 'Account security', 'tone' => 'general'],
            'title'     => 'Confirm this address',
            'subtitle'  => 'After confirming, the address works for sign-in and can become your contact address',
            'blocks'    => [
                ['type' => 'info', 'items' => [['label' => 'New email', 'value' => $email]]],
                ['type' => 'link', 'label' => 'Confirmation link', 'url' => $verifyUrl],
                ['type' => 'alert', 'tone' => 'warning', 'text' => 'The link is valid for 24 hours. If this wasn\'t you, ignore this email — the address won\'t be added to any account.'],
            ],
            'button'    => ['text' => 'Confirm email', 'url' => $verifyUrl],
        ], $locale);
    }

    /** 身份确认用：带 password_hash 的那一行（getUser() 不带） */
    private function getAuthRow(int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT id, username, email, password_hash FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ========== 私有方法 ==========

    private function getUser(int $userId): array
    {
        // 临时密钥过期/撤销检查
        if (Session::get('temp_key_id')) {
            $stmt = $this->db->prepare(
                'SELECT id FROM user_temp_keys WHERE id = :id AND expires_at > NOW()'
            );
            $stmt->execute([':id' => Session::get('temp_key_id')]);
            if (!$stmt->fetch()) {
                Session::destroy();
                Session::flash('error', t('Temp key expired or revoked'));
                Response::redirect('/login');
            }
        }

        $stmt = $this->db->prepare(
            'SELECT id, username, email, display_name, avatar, bio, email_verified, pending_email, role, two_factor_policy, created_at, birth_date, gender, country FROM users WHERE id = :id'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if ($user) {
            $user['avatar_url'] = self::resolveAvatarUrl($user['avatar']);
        }
        return $user;
    }

    /**
     * 将头像值解析为完整的 URL
     */
    public static function resolveAvatarUrl(?string $avatar): ?string
    {
        if (empty($avatar)) return null;
        if (str_starts_with($avatar, 'http')) return $avatar;
        return Assets::url('avatars', $avatar);
    }

    /**
     * 某个账号的头像 URL（导航栏这类模板里直接调；没头像返回 null）
     */
    public static function avatarUrlForUser(int $userId): ?string
    {
        if ($userId <= 0) {
            return null;
        }
        $stmt = Database::getInstance()->prepare('SELECT avatar FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        return self::resolveAvatarUrl($stmt->fetchColumn() ?: null);
    }

    /**
     * 发送重置密码验证码（AJAX）
     */
    public function sendPasswordResetCode(): void
    {
        $userId = Session::get('user_id');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request')]);
            Session::flash('error', t('Invalid request'));
            Response::redirect('/settings/security#sec-reset-code');
        }

        // 频率限制（共用邮箱限速池）
        $rateCheck = RateLimiter::checkEmailRate($userId);
        if (!$rateCheck['allowed']) {
            if ($isAjax) Response::json(['success' => false, 'message' => $rateCheck['message'], 'retry_after' => $rateCheck['retry_after']]);
            Session::flash('error', $rateCheck['message']);
            Response::redirect('/settings/security#sec-reset-code');
        }

        // 获取用户邮箱（未成年账号落的是监护人邮箱）
        $stmt = $this->db->prepare('SELECT id, email FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        // 有多个已验证邮箱时页面上可以挑一个收码（默认首选）
        $sendTo = $_POST['send_to'] ?? null;
        $contact = EmailSet::resolveRecipient($user ?: [], is_string($sendTo) ? $sendTo : null);
        if ($contact === null) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('The account has no usable mailbox — contact support')]);
            Session::flash('error', t('The account has no usable mailbox — contact support (id@caellab.com)'));
            Response::redirect('/settings/security#sec-reset-code');
        }

        // 生成6位验证码
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        if (!VerifyCode::issue(VerifyCode::PASSWORD_RESET, (int)$userId, $code)) {
            $message = t('Service temporarily unavailable, try again later');
            if ($isAjax) Response::json(['success' => false, 'message' => $message]);
            Session::flash('error', $message);
            Response::redirect('/settings/security#sec-reset-code');
        }

        // 旧版本留下的明文码不再使用，顺手清掉
        $this->db->prepare('UPDATE users SET password_reset_code = NULL, password_reset_code_expires_at = NULL WHERE id = :id')
            ->execute([':id' => $userId]);

        // 发送验证码邮件
        $locale = I18n::locale();
        $subject = EmailTemplate::subjectPrefix() . I18n::tIn($locale, '重置密码验证码');
        $htmlBody = $this->getPasswordResetCodeEmailHtml((string)$contact, $code, $locale);

        if (Email::send($contact, $subject, $htmlBody)) {
            if ($isAjax) Response::json(['success' => true, 'message' => t('Code sent — check your inbox (valid for 10 minutes)')]);
            Session::flash('success', t('Code sent — check your inbox (valid for 10 minutes)'));
        } else {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Email failed to send, try again later')]);
            Session::flash('error', t('Email failed to send, try again later'));
        }

        Response::redirect('/settings/security#sec-reset-code');
    }

    /**
     * 使用验证码重置密码（AJAX）
     */
    public function resetPasswordWithCode(): void
    {
        $userId = Session::get('user_id');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request')]);
            Session::flash('error', t('Invalid request'));
            Response::redirect('/settings/security#sec-reset-code');
        }

        $verifyRate = RateLimiter::check("settings:reset-code:verify:{$userId}", 5, 600);
        if (!$verifyRate['allowed']) {
            $message = t('Too many verification attempts — retry in {:n}s', ['n' => $verifyRate['retry_after']]);
            if ($isAjax) Response::json(['success' => false, 'message' => $message, 'retry_after' => $verifyRate['retry_after']]);
            Session::flash('error', $message);
            Response::redirect('/settings/security#sec-reset-code');
        }

        $code = is_string($_POST['reset_code'] ?? null) ? trim($_POST['reset_code']) : '';
        $newPassword = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

        if (!$code || !$newPassword || !$confirmPassword) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Please fill in all fields')]);
            Session::flash('error', t('Please fill in all fields'));
            Response::redirect('/settings/security#sec-reset-code');
        }

        if (strlen($newPassword) < 8 || !preg_match('/[a-zA-Z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('New password needs 8+ characters with letters and digits')]);
            Session::flash('error', t('New password needs 8+ characters with letters and digits'));
            Response::redirect('/settings/security#sec-reset-code');
        }

        if ($newPassword !== $confirmPassword) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('The two new passwords don\'t match')]);
            Session::flash('error', t('The two new passwords don\'t match'));
            Response::redirect('/settings/security#sec-reset-code');
        }

        // 查找用户
        $stmt = $this->db->prepare(
            'SELECT id, username, password_hash FROM users WHERE id = :id'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        // 验证验证码（成功即原子消费）
        switch (VerifyCode::check(VerifyCode::PASSWORD_RESET, (int)$userId, $code)) {
            case 'unavailable':
                $message = t('Service temporarily unavailable, try again later');
                if ($isAjax) Response::json(['success' => false, 'message' => $message]);
                Session::flash('error', $message);
                Response::redirect('/settings/security#sec-reset-code');
            case 'expired':
                $message = t('The code expired — send a new one');
                if ($isAjax) Response::json(['success' => false, 'message' => $message]);
                Session::flash('error', $message);
                Response::redirect('/settings/security#sec-reset-code');
            case 'mismatch':
                $message = t('Wrong code');
                if ($isAjax) Response::json(['success' => false, 'message' => $message]);
                Session::flash('error', $message);
                Response::redirect('/settings/security#sec-reset-code');
        }

        // 重置密码
        $config = require __DIR__ . '/../config/app.php';
        $pepper = $config['pepper'] ?? '';

        if (Password::verify($newPassword, (string)$user['password_hash'], $pepper)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('New password must differ from the current one')]);
            Session::flash('error', t('New password must differ from the current one'));
            Response::redirect('/settings/security#sec-reset-code');
        }

        $screen = SecurityScreen::check('user.password.change.pre', [
            'user_id'      => (int)$userId,
            'username'     => (string)($user['username'] ?? ''),
            'source'       => 'email_code',
            'new_password' => $newPassword,
            'ip'           => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent'   => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        ]);
        if ($screen !== null) {
            $message = SecurityScreen::message($screen, t('Blocked by a security policy'));
            if ($isAjax) {
                Response::json(['success' => false, 'message' => $message] + $screen['payload']);
            }
            Session::flash('error', $message);
            Response::redirect('/settings/security#sec-reset-code');
        }

        $newHash = Password::hash($newPassword, $pepper);
        $stmt = $this->db->prepare(
            'UPDATE users SET password_hash = :p, password_reset_code = NULL, password_reset_code_expires_at = NULL WHERE id = :id'
        );
        $stmt->execute([':p' => $newHash, ':id' => $userId]);

        // 密码变更 = 旧凭据全部作废
        self::revokeAllUserTokens((int)$userId);
        Session::destroyOtherSessionsFor((int)$userId);

        ActivityLog::record([
            'action'   => 'security.password_reset',
            'category' => ActivityLog::CAT_SECURITY,
            'summary'  => '使用邮箱验证码重置密码',
        ]);

        Hooks::run('user.password.changed', [(int)$userId, 'email_code']);

        if ($isAjax) Response::json(['success' => true, 'message' => t('Password reset, other devices signed out')]);
        Session::flash('success', t('Password reset, other devices signed out'));
        Response::redirect('/settings/security#sec-reset-code');
    }

    /**
     * 上传头像（AJAX）
     */
    public function uploadAvatar(): void
    {
        $userId = Session::get('user_id');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Invalid request')]);
            Response::redirect('/settings/profile#sec-avatar');
        }

        if (empty($_FILES['avatar'])) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Pick an avatar to upload')]);
            Response::redirect('/settings/profile#sec-avatar');
        }

        // 新头像文件名用 UNID 前缀，顺便取旧头像以便删除
        $stmt = $this->db->prepare('SELECT unid, avatar FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $userRow = $stmt->fetch() ?: [];
        $prefix = (string)($userRow['unid'] ?? '') !== '' ? (string)$userRow['unid'] : 'u' . $userId;

        $filename = $this->processAvatarUpload($_FILES['avatar'], $prefix);

        if ($filename === null) {
            if ($isAjax) Response::json(['success' => false, 'message' => t('Avatar upload failed — check the file format and size')]);
            Response::redirect('/settings/profile#sec-avatar');
        }

        $oldAvatar = $userRow['avatar'] ?? null;

        // 更新数据库
        $stmt = $this->db->prepare('UPDATE users SET avatar = :avatar WHERE id = :id');
        $stmt->execute([':avatar' => $filename, ':id' => $userId]);

        // 旧头像先留着：签名、缓存和别的站点可能还引用旧地址，清理交给后台任务
        if ($oldAvatar && !str_starts_with($oldAvatar, 'http')) {
            \Nomen\Src\Avatars::retire($oldAvatar);
        }

        // 必须写在 Response::json 之前：那个方法会 exit，日志会整条丢掉
        ActivityLog::record([
            'action'      => 'profile.avatar',
            'category'    => ActivityLog::CAT_PROFILE,
            'target_type' => 'avatar',
            'target_name' => $filename,
            'changes'     => ActivityLog::diff(
                ['avatar' => $oldAvatar ?: null],
                ['avatar' => $filename],
                ['avatar']
            ),
            'summary'     => '更换头像',
        ]);

        Assets::stored('avatars', $filename, [
            'user_id'  => (int)$userId,
            'previous' => $oldAvatar ?: null,
        ]);
        Hooks::run('user.avatar.changed', [(int)$userId, $oldAvatar ?: null, $filename]);

        if ($isAjax) {
            Response::json(['success' => true, 'message' => t('Avatar updated'), 'avatar_url' => self::resolveAvatarUrl($filename)]);
        }
        Session::flash('success', t('Avatar updated'));
        Response::redirect('/settings/profile#sec-avatar');
    }

    /**
     * 处理头像文件上传
     */
    private function processAvatarUpload(array $file, string $prefix): ?string
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            error_log("Avatar upload error: file error code " . $file['error']);
            return null;
        }

        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $uploadContext = ['user_id' => (int)Session::get('user_id')];
        $filteredTypes = Hooks::filter('upload.allowed_mimes', $allowedTypes, 'avatars', $uploadContext);
        $normalizedTypes = is_array($filteredTypes) ? array_values(array_filter($filteredTypes, 'is_string')) : [];
        if ($normalizedTypes !== []) {
            $allowedTypes = $normalizedTypes;
        } else {
            error_log('[Hooks] upload.allowed_mimes 的返回值不是非空数组，按默认类型处理');
        }

        if (!function_exists('finfo_open')) {
            error_log('Avatar upload error: fileinfo extension missing');
            return null;
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);

        if (!in_array($mimeType, $allowedTypes, true)) {
            error_log("Avatar upload error: invalid mime type " . $mimeType);
            return null;
        }

        $maxBytes = 2 * 1024 * 1024;
        $filteredMax = Hooks::filter('upload.max_bytes', $maxBytes, 'avatars', $uploadContext);
        if (is_numeric($filteredMax) && (int)$filteredMax > 0) {
            $maxBytes = (int)$filteredMax;
        } else {
            error_log('[Hooks] upload.max_bytes 的返回值不是正整数，按默认上限处理');
        }

        if ((int)$file['size'] > $maxBytes) {
            error_log("Avatar upload error: file too large " . $file['size']);
            return null;
        }

        // 解码前先看尺寸：小体积大像素的图片能把 GD 的内存吃满
        $info = @getimagesize($file['tmp_name']);
        if (!is_array($info) || ($info[0] ?? 0) < 1 || ($info[1] ?? 0) < 1
            || ($info[0] ?? 0) > 4096 || ($info[1] ?? 0) > 4096) {
            error_log("Avatar upload error: invalid image dimensions");
            return null;
        }

        if (!function_exists('imagecreatetruecolor') || !function_exists('imagewebp')) {
            error_log("Avatar upload error: GD library not available");
            return null;
        }

        $src = null;
        switch ($mimeType) {
            case 'image/jpeg': $src = @imagecreatefromjpeg($file['tmp_name']); break;
            case 'image/png':  $src = @imagecreatefrompng($file['tmp_name']);  break;
            case 'image/gif':  $src = @imagecreatefromgif($file['tmp_name']);  break;
            case 'image/webp': $src = @imagecreatefromwebp($file['tmp_name']); break;
        }

        if (!$src) {
            error_log("Avatar upload error: failed to create image from " . $mimeType);
            return null;
        }

        $srcWidth = imagesx($src);
        $srcHeight = imagesy($src);
        $targetSize = 135;

        if ($srcWidth > $srcHeight) {
            $cropSize = $srcHeight;
            $cropX = (int)(($srcWidth - $cropSize) / 2);
            $cropY = 0;
        } else {
            $cropSize = $srcWidth;
            $cropX = 0;
            $cropY = (int)(($srcHeight - $cropSize) / 2);
        }

        $dst = imagecreatetruecolor($targetSize, $targetSize);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);

        imagecopyresampled(
            $dst, $src,
            0, 0, $cropX, $cropY,
            $targetSize, $targetSize,
            $cropSize, $cropSize
        );

        $base = $prefix . '-' . bin2hex(random_bytes(6));

        $uploadDir = __DIR__ . '/../public/assets/avatars/';

        // 传上来的就是 webp 才留 webp，其余一律存 PNG；135×135 的 PNG 极少压不进 80KB，超了才退回 webp
        $savePng = $mimeType !== 'image/webp';
        $filename = $base . ($savePng ? '.png' : '.webp');
        $relative = Assets::storePath('avatars', $filename);
        $destPath = $uploadDir . $relative;
        $bucketDir = dirname($destPath);
        if (!is_dir($bucketDir) && !mkdir($bucketDir, 0755, true) && !is_dir($bucketDir)) {
            error_log("Avatar upload error: failed to create directory " . $bucketDir);
            return null;
        }

        $result = $savePng ? @imagepng($dst, $destPath, 9) : @imagewebp($dst, $destPath, 85);

        if ($result && $savePng && filesize($destPath) > 80 * 1024) {
            $webpRelative = Assets::storePath('avatars', $base . '.webp');
            $webpPath = $uploadDir . $webpRelative;
            $webpDir = dirname($webpPath);
            if (!is_dir($webpDir) && !mkdir($webpDir, 0755, true) && !is_dir($webpDir)) {
                $webpPath = null;
            }
            if ($webpPath !== null && @imagewebp($dst, $webpPath, 85)) {
                @unlink($destPath);
                $relative = $webpRelative;
            }
        }

        if (!$result) {
            error_log("Avatar upload error: failed to save image " . $destPath);
            return null;
        }

        return $relative;
    }

    /**
     * 重置密码验证码邮件 HTML
     */
    private function getPasswordResetCodeEmailHtml(string $email, string $code, string $locale = 'zh-hans'): string
    {
        return EmailTemplate::render([
            'preheader' => I18n::tIn($locale, 'Your {:sitename} password reset code is {:code}, valid for 10 minutes', ['code' => $code]),
            'badge'     => ['text' => 'Security verification', 'tone' => 'general'],
            'title'     => 'Reset password',
            'subtitle'  => 'Reset your {:sitename} password with a code',
            'blocks'    => [
                ['type' => 'info', 'items' => [['label' => 'Account email', 'value' => $email]]],
                ['type' => 'code', 'label' => 'Code', 'value' => $code],
                ['type' => 'alert', 'tone' => 'warning', 'text' => 'The code is valid for 10 minutes. If this wasn\'t you, ignore this email — your password won\'t be changed.'],
            ],
        ], $locale);
    }

    public function getTempKeys(): void
    {
        $userId = (int)Session::get('user_id');
        $stmt = $this->db->prepare(
            'SELECT id, label, expires_at, last_used_at, created_at FROM user_temp_keys 
             WHERE user_id = :u ORDER BY expires_at DESC'
        );
        $stmt->execute([':u' => $userId]);
        $keys = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($keys as &$key) {
            $key['expired'] = empty($key['expires_at'])
                || strtotime((string)$key['expires_at'] . ' UTC') <= time();
        }
        unset($key);
        $keys = Time::localizeRows($keys);

        $stmt = $this->db->prepare('SELECT COUNT(*) AS cnt FROM user_temp_keys WHERE user_id = :u AND expires_at > NOW()');
        $stmt->execute([':u' => $userId]);
        $count = $stmt->fetch()['cnt'];

        Response::json([
            'success' => true,
            'keys' => $keys,
            'count' => (int)$count,
            'max_count' => 5,
        ]);
    }

    public function createTempKey(): void
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? '')) {
            Response::json(['success' => false, 'message' => t('Invalid request')]);
        }

        $userId = (int)Session::get('user_id');
        $label = self::postString('label');
        $keyValue = self::postString('key_value');
        $expiresAt = self::postString('expires_at');

        if (!$label || !$keyValue || !$expiresAt) {
            Response::json(['success' => false, 'message' => t('Please fill in all fields')]);
        }

        if (!preg_match('/^[a-zA-Z0-9]{10,}$/', $keyValue)) {
            Response::json(['success' => false, 'message' => t('Temp keys need at least 10 characters, letters and digits only')]);
        }

        if (!preg_match('/[A-Z]/', $keyValue) || !preg_match('/[a-z]/', $keyValue) || !preg_match('/[0-9]/', $keyValue)) {
            Response::json(['success' => false, 'message' => t('Temp keys need upper case, lower case and digits')]);
        }

        // 用户填的是他所在时区的本地时间，按同一时区转成 UTC 再入库
        $expiresAt = Time::parseLocal($expiresAt, $userId);
        if ($expiresAt === null) {
            Response::json(['success' => false, 'message' => t('Invalid expiry format')]);
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) AS cnt FROM user_temp_keys WHERE user_id = :u AND expires_at > NOW()');
        $stmt->execute([':u' => $userId]);
        $count = $stmt->fetch()['cnt'];
        if ($count >= 5) {
            Response::json(['success' => false, 'message' => t('At most 5 temp keys at a time')]);
        }

        $maxExpires = Time::nowPlus(14 * 24 * 3600);
        if ($expiresAt > $maxExpires) {
            Response::json(['success' => false, 'message' => t('Temp keys last at most 14 days')]);
        }

        $keyHash = Password::hash($keyValue, '');

        $stmt = $this->db->prepare(
            'INSERT INTO user_temp_keys (user_id, key_hash, label, expires_at) VALUES (:u, :k, :l, :e)'
        );
        $stmt->execute([':u' => $userId, ':k' => $keyHash, ':l' => $label, ':e' => $expiresAt]);

        ActivityLog::record([
            'action'   => 'security.temp_key_create',
            'category' => ActivityLog::CAT_SECURITY,
            'target_type' => 'temp_key',
            'target_id' => (int)$this->db->lastInsertId(),
            'target_name' => $label,
            'summary'  => '创建临时密钥「' . $label . '」，' . Time::display($expiresAt) . ' 到期',
        ]);

        Response::json(['success' => true, 'message' => t('Temp key created')]);
    }

    public function deleteTempKey(): void
    {
        if (!Csrf::validate($_POST['_csrf'] ?? '')) {
            Response::json(['success' => false, 'message' => t('Invalid request')]);
        }

        $userId = (int)Session::get('user_id');
        $keyId = (int)$_POST['key_id'] ?? 0;

        if (!$keyId) {
            Response::json(['success' => false, 'message' => t('Parameter error')]);
        }

        $stmt = $this->db->prepare('SELECT label FROM user_temp_keys WHERE id = :id AND user_id = :u LIMIT 1');
        $stmt->execute([':id' => $keyId, ':u' => $userId]);
        $keyLabel = (string)($stmt->fetchColumn() ?: '');

        $stmt = $this->db->prepare('DELETE FROM user_temp_keys WHERE id = :id AND user_id = :u');
        $stmt->execute([':id' => $keyId, ':u' => $userId]);

        if ($stmt->rowCount() === 0) {
            Response::json(['success' => false, 'message' => t('Key not found')]);
        }

        ActivityLog::record([
            'action'   => 'security.temp_key_delete',
            'category' => ActivityLog::CAT_SECURITY,
            'target_type' => 'temp_key',
            'target_id' => $keyId,
            'target_name' => $keyLabel,
            'summary'  => '删除临时密钥' . ($keyLabel !== '' ? '「' . $keyLabel . '」' : ''),
        ]);

        Response::json(['success' => true, 'message' => t('Temp key deleted')]);
    }

    public function generateTempKey(): void
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $key = '';
        for ($i = 0; $i < 16; $i++) {
            $key .= $chars[random_int(0, strlen($chars) - 1)];
        }
        Response::json(['success' => true, 'key' => $key]);
    }

    public function getBiometrics(): void
    {
        $userId = (int)Session::get('user_id');
        $stmt = $this->db->prepare(
            'SELECT id, device_type, created_at FROM user_biometrics 
             WHERE user_id = :u AND revoked = 0 ORDER BY created_at DESC'
        );
        $stmt->execute([':u' => $userId]);
        $credentials = Time::localizeRows($stmt->fetchAll(PDO::FETCH_ASSOC));

        Response::json([
            'success' => true,
            'credentials' => $credentials,
        ]);
    }

    public function deleteBiometric(): void
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if (!Csrf::validate($_POST['_csrf'] ?? '')) {
            Response::json(['success' => false, 'message' => t('Invalid request')]);
        }

        $userId = (int)Session::get('user_id');
        $credentialId = (int)$_POST['id'] ?? 0;

        if (!$credentialId) {
            Response::json(['success' => false, 'message' => t('Parameter error')]);
        }

        $stmt = $this->db->prepare('UPDATE user_biometrics SET revoked = 1 WHERE id = :id AND user_id = :u');
        $stmt->execute([':id' => $credentialId, ':u' => $userId]);

        if ($stmt->rowCount() === 0) {
            Response::json(['success' => false, 'message' => t('Credential not found')]);
        }

        ActivityLog::record([
            'action'   => 'security.biometric_remove',
            'category' => ActivityLog::CAT_SECURITY,
            'target_type' => 'biometric',
            'target_id' => $credentialId,
            'summary'  => '删除生物识别凭证',
        ]);

        Response::json(['success' => true, 'message' => t('Biometric credential deleted')]);
    }
}
