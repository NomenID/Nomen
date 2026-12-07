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
 * sudo 模式：会话里的提权状态、密码复核、引导和审计。
 *
 * 判定只认能力 `sudo.access`（默认只有 superadmin 组有），所以站长可以通过权限网格
 * 把行政权精确授予别的组；这里不写死组名。
 *
 * 升级引导：库里一个能开 sudo 的账号都没有时，把 id 最小的活跃管理员提成 superadmin。
 * 没有可用管理员就跳过并 warning，下次再试——不要把“没有 root”记成已完成。
 */
final class Sudo
{
    private const SESSION_UID = 'sudo_uid';
    private const SESSION_UNTIL = 'sudo_until';
    private const SESSION_PENDING = 'sudo_pending';
    private const SESSION_AUTHORIZE = 'sudo_authorize';

    /** 验证链接的有效期：够用户切个标签页，又不至于放着不管。 */
    private const AUTHORIZE_TTL = 300;

    /** 终端多久没轮询就当作离线，链接作废；留够后台标签页被节流的余量。 */
    private const AUTHORIZE_GRACE = 180;

    public const BOOTSTRAP_KEY = 'sudo_bootstrapped';
    public const LECTURE_PREFIX = 'sudo.lecture.';

    /** 默认 15 分钟滑动窗口；config/sudo.php 可以改。 */
    public static function config(): array
    {
        $defaults = [
            'ttl'          => 900,
            'max_attempts' => 5,
            'window'       => 600,
            'lecture'      => 'until_success',
        ];

        $file = dirname(__DIR__) . '/config/sudo.php';
        $config = is_file($file) ? (array)require $file : [];
        $config = array_merge($defaults, $config);

        $config['ttl'] = max(60, (int)$config['ttl']);
        $config['max_attempts'] = max(1, (int)$config['max_attempts']);
        $config['window'] = max(60, (int)$config['window']);
        if (!in_array($config['lecture'], ['until_success', 'once', 'always', 'off'], true)) {
            $config['lecture'] = 'until_success';
        }

        return $config;
    }

    /** 能不能开 sudo（有 sudo.access 能力）。 */
    public static function isRoot(int $userId): bool
    {
        return $userId > 0 && Gate::userCan($userId, 'sudo.access');
    }

    /**
     * 升级 / 首次进后台时调用一次：没有 root 就把 id 最小的活跃管理员提成 superadmin。
     * 幂等；没有可用管理员时不写完成标记，下次还会再试。
     *
     * @return array{status: string, promoted: ?array, error?: string}
     */
    public static function bootstrap(PDO $pdo): array
    {
        try {
            $stmt = $pdo->prepare('SELECT v FROM app_meta WHERE k = ?');
            $stmt->execute([self::BOOTSTRAP_KEY]);
            if ($stmt->fetchColumn() !== false) {
                return ['status' => 'done', 'promoted' => null];
            }

            // Permissions::activeRootUserIds() 走 Database::getInstance()，CLI 里要先对齐连接
            Database::setInstance($pdo);

            if (Permissions::activeRootUserIds() !== []) {
                self::markBootstrapped($pdo);
                return ['status' => 'exists', 'promoted' => null];
            }

            $stmt = $pdo->query(
                "SELECT u.id, u.username FROM users u
                 WHERE u.status = 1 AND (
                     u.role = 'admin' OR EXISTS (
                         SELECT 1 FROM user_groups g WHERE g.user_id = u.id AND g.grp = 'administrator'
                     )
                 )
                 ORDER BY u.id ASC LIMIT 1"
            );
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$admin) {
                try {
                    ActivityLog::record([
                        'action'     => 'sudo.bootstrap_skipped',
                        'category'   => ActivityLog::CAT_SYSTEM,
                        'actor_type' => 'system',
                        'summary'    => 'No active administrator found; super administrator was not created',
                    ]);
                } catch (\Throwable $e) {
                    // 日志表还没有也不能挡住引导
                }

                error_log('[sudo] no active administrator: super administrator was not created; promote an administrator and run migrate again');

                return ['status' => 'no_admin', 'promoted' => null];
            }

            $userId = (int)$admin['id'];
            self::insertGroup($pdo, $userId, Permissions::SUPERADMIN_GROUP, 0);
            $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$userId]);
            self::markBootstrapped($pdo);

            ActivityLog::record([
                'action'        => 'sudo.bootstrap',
                'category'      => ActivityLog::CAT_SYSTEM,
                'actor_type'    => 'system',
                'target_type'   => 'user',
                'target_id'     => $userId,
                'target_name'   => (string)$admin['username'],
                'summary'       => 'Bootstrapped super administrator: ' . $admin['username'],
                'changes'       => ['superadmin' => ['old' => null, 'new' => (string)$admin['username']]],
            ]);

            return ['status' => 'promoted', 'promoted' => $admin];
        } catch (\Throwable $e) {
            error_log('[sudo] bootstrap failed: ' . $e->getMessage());
            return ['status' => 'error', 'promoted' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * 第一次运行 sudo 时念一遍，照 Linux 的老规矩。念几次由 config/sudo.php 的
     * `lecture` 决定：until_success（默认）/ once / always / off。
     *
     * @return string[]
     */
    public static function lectureLines(): array
    {
        return [
            I18n::t('We trust you have received the usual lecture from the site administrator.'),
            I18n::t('It usually boils down to these three things:'),
            '',
            I18n::t('#1) Respect the privacy of others.'),
            I18n::t('#2) Think before you type.'),
            I18n::t('#3) With great power comes great responsibility.'),
        ];
    }

    public static function lectureMode(): string
    {
        return (string)self::config()['lecture'];
    }

    public static function shouldLecture(int $userId): bool
    {
        $mode = self::lectureMode();
        if ($mode === 'off') {
            return false;
        }
        if ($mode === 'always') {
            return true;
        }

        return !self::lectureSeen($userId);
    }

    /** once：念过就算数，不再等成功。 */
    public static function markLectureShown(int $userId): void
    {
        if (self::lectureMode() === 'once') {
            self::markLectureSeen($userId);
        }
    }

    /** until_success：第一次验证通过之后才不再念。 */
    public static function markLectureSuccess(int $userId): void
    {
        if (self::lectureMode() === 'until_success') {
            self::markLectureSeen($userId);
        }
    }

    public static function lectureSeen(int $userId): bool
    {
        try {
            $stmt = Database::getInstance()->prepare('SELECT v FROM app_meta WHERE k = ?');
            $stmt->execute([self::LECTURE_PREFIX . $userId]);
            return $stmt->fetchColumn() !== false;
        } catch (\Throwable $e) {
            return true;
        }
    }

    public static function markLectureSeen(int $userId): void
    {
        try {
            self::putMeta(Database::getInstance(), self::LECTURE_PREFIX . $userId, '1');
        } catch (\Throwable $e) {
            // 标记失败不影响 sudo
        }
    }

    /**
     * 给 Web 终端发一条验证链接。没被用掉的链接原样复用，免得每敲一条命令就换一个。
     *
     * @return array{token: string, url: string, expires: int}
     */
    public static function requestAuthorize(int $userId): array
    {
        $current = self::authorizeRequest($userId);
        if ($current !== null) {
            self::touchAuthorize($userId);
            return $current;
        }

        $token = bin2hex(random_bytes(16));
        $expires = time() + self::AUTHORIZE_TTL;
        Session::set(self::SESSION_AUTHORIZE, [
            'user'    => $userId,
            'token'   => $token,
            'expires' => $expires,
            'seen'    => time(),
        ]);
        self::audit('sudo.authorize_requested', $userId, 'sudo verification link issued');

        return self::authorizePayload($token, $expires);
    }

    /** 当前会话里还没过期、终端也还在线的验证请求。 */
    public static function authorizeRequest(int $userId): ?array
    {
        $request = Session::get(self::SESSION_AUTHORIZE);
        if (!is_array($request)) {
            return null;
        }
        if ((int)($request['user'] ?? 0) !== $userId || (int)($request['expires'] ?? 0) <= time()) {
            return self::expireAuthorize($userId);
        }

        $seen = (int)($request['seen'] ?? 0);
        if ($seen > 0 && time() - $seen > self::AUTHORIZE_GRACE) {
            return self::expireAuthorize($userId);
        }

        $token = (string)($request['token'] ?? '');
        if ($token === '') {
            return self::expireAuthorize($userId);
        }

        return self::authorizePayload($token, (int)$request['expires']);
    }

    /** 终端还在轮询：续上在线时间。 */
    public static function touchAuthorize(int $userId): void
    {
        $request = Session::get(self::SESSION_AUTHORIZE);
        if (!is_array($request) || (int)($request['user'] ?? 0) !== $userId) {
            return;
        }
        if ((int)($request['expires'] ?? 0) <= time()) {
            return;
        }
        $request['seen'] = time();
        Session::set(self::SESSION_AUTHORIZE, $request);
    }

    /** 用户 Ctrl+C / 关页面：撤掉待验证请求并记一条。 */
    public static function cancelAuthorize(int $userId): bool
    {
        $request = Session::get(self::SESSION_AUTHORIZE);
        if (!is_array($request) || (int)($request['user'] ?? 0) !== $userId) {
            return false;
        }

        Session::remove(self::SESSION_AUTHORIZE);
        self::audit('sudo.authorize_cancelled', $userId, 'sudo verification cancelled');

        return true;
    }

    /**
     * 验证页能用哪些方式：生物验证 / TOTP / 邮箱验证码 / 密码，按强度排。
     *
     * @return string[]
     */
    public static function authorizeMethods(int $userId): array
    {
        $user = self::userRow($userId);
        if (!$user || (int)$user['status'] !== 1) {
            return [];
        }

        $methods = [];
        if (self::hasWebAuthn($userId)) {
            $methods[] = 'webauthn';
        }
        if (self::totpSecret($userId) !== '') {
            $methods[] = 'totp';
        }
        if (self::emailCodeAvailable($user)) {
            $methods[] = 'email_code';
        }
        if ((string)($user['password_hash'] ?? '') !== '') {
            $methods[] = 'password';
        }

        return $methods;
    }

    /**
     * 验证链接上的复核：TOTP 或密码，成功就开 sudo 会话。
     * 失败和 `sudo` 密码共用一套限流，别留第二条爆破通道。
     *
     * @return array{ok: bool, error?: string, message?: string, retry_after?: int}
     */
    public static function verifyAuthorize(int $userId, string $token, string $method, string $secret, string $client = ''): array
    {
        $request = self::authorizeRequest($userId);
        if ($request === null || !hash_equals((string)$request['token'], $token)) {
            return ['ok' => false, 'error' => 'no_request', 'message' => I18n::t('The link expired. Run sudo again.')];
        }
        if (!in_array($method, self::authorizeMethods($userId), true) || $method === 'webauthn') {
            return ['ok' => false, 'error' => 'bad_method', 'message' => I18n::t('Sorry, try again.')];
        }

        $config = self::config();
        $rate = RateLimiter::check(
            self::rateKey($userId, $client),
            (int)$config['max_attempts'],
            (int)$config['window']
        );
        if (empty($rate['allowed'])) {
            self::audit('sudo.rate_limited', $userId, 'sudo verification try rate limited');
            return [
                'ok'          => false,
                'error'       => 'rate_limited',
                'message'     => I18n::t('Too many attempts. Try again later.'),
                'retry_after' => (int)($rate['retry_after'] ?? 60),
            ];
        }

        $passed = match ($method) {
            'totp' => self::totpSecret($userId) !== ''
                && TOTP::verify(self::totpSecret($userId), trim($secret)),
            'email_code' => self::verifyEmailCode($userId, $secret),
            default => self::verifyPassword($userId, $secret),
        };

        if (!$passed) {
            self::audit('sudo.auth_failed', $userId, 'sudo verification check failed');
            return ['ok' => false, 'error' => 'bad_password', 'message' => I18n::t('Sorry, try again.')];
        }

        self::grant($userId, $method);

        return ['ok' => true];
    }

    /** @return array{token: string, url: string, expires: int} */
    private static function authorizePayload(string $token, int $expires): array
    {
        return [
            'token'   => $token,
            'url'     => Url::absolute('/admin/sudo/authorize?t=' . rawurlencode($token)),
            'expires' => $expires,
        ];
    }

    /** 复核通过后统一从这里开 sudo 会话。 */
    private static function grant(int $userId, string $method): int
    {
        $until = time() + (int)self::config()['ttl'];
        Session::set(self::SESSION_UID, $userId);
        Session::set(self::SESSION_UNTIL, $until);
        Session::remove(self::SESSION_AUTHORIZE);
        self::markLectureSuccess($userId);
        self::audit('sudo.auth', $userId, 'sudo session opened (' . $method . ')');

        return $until;
    }

    private static function totpSecret(int $userId): string
    {
        try {
            $stmt = Database::getInstance()->prepare(
                'SELECT secret FROM user_totp_secrets WHERE user_id = :u AND verified = 1 LIMIT 1'
            );
            $stmt->execute([':u' => $userId]);
            return (string)($stmt->fetchColumn() ?: '');
        } catch (\Throwable $e) {
            return '';
        }
    }

    private static function rateKey(int $userId, string $client): string
    {
        return 'sudo:' . $userId . ':' . ($client !== '' ? $client : 'web');
    }

    /** WebAuthn 断言通过后由控制器调用。 */
    public static function grantVerified(int $userId, string $method): void
    {
        self::grant($userId, $method);
    }

    private static function expireAuthorize(int $userId): ?array
    {
        Session::remove(self::SESSION_AUTHORIZE);
        self::audit('sudo.authorize_expired', $userId, 'sudo verification link expired');

        return null;
    }

    private static function userRow(int $userId): array
    {
        try {
            $stmt = Database::getInstance()->prepare(
                'SELECT id, username, email, password_hash, status FROM users WHERE id = :id LIMIT 1'
            );
            $stmt->execute([':id' => $userId]);

            return (array)($stmt->fetch() ?: []);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private static function hasWebAuthn(int $userId): bool
    {
        if (!LoginMethods::on('biometric') || !class_exists(\lbuchs\WebAuthn\WebAuthn::class)) {
            return false;
        }

        try {
            $stmt = Database::getInstance()->prepare(
                'SELECT COUNT(*) FROM user_biometrics WHERE user_id = :u AND revoked = 0'
            );
            $stmt->execute([':u' => $userId]);

            return (int)$stmt->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private static function emailCodeAvailable(array $user): bool
    {
        if (!LoginMethods::on('email_code') || !Email::isConfigured()) {
            return false;
        }

        try {
            return EmailSet::resolveRecipient($user, null) !== null;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private static function verifyEmailCode(int $userId, string $code): bool
    {
        if (VerifyCode::check(VerifyCode::SUDO, $userId, trim($code)) !== 'ok') {
            return false;
        }

        VerifyCode::clear(VerifyCode::SUDO, $userId);

        return true;
    }

    public static function verifyPassword(int $userId, string $password): bool
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT password_hash, status FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if (!$user || (int)$user['status'] !== 1 || (string)$user['password_hash'] === '') {
            return false;
        }

        $config = require dirname(__DIR__) . '/config/app.php';
        $pepper = (string)($config['pepper'] ?? '');
        $checked = Password::check($password, (string)$user['password_hash'], $pepper);
        if (empty($checked['ok'])) {
            return false;
        }

        // 老 bcrypt / 旧 pepper 的哈希：登录时会升级，sudo 也顺手升级
        if (!empty($checked['upgrade'])) {
            try {
                Database::getInstance()->prepare('UPDATE users SET password_hash = :p WHERE id = :id')
                    ->execute([':p' => Password::hash($password, $pepper), ':id' => $userId]);
            } catch (\Throwable $e) {
                // 升级失败不影响这次 sudo
            }
        }

        return true;
    }

    public static function active(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }
        if ((int)Session::get(self::SESSION_UID, 0) !== $userId) {
            return false;
        }
        if ((int)Session::get(self::SESSION_UNTIL, 0) <= time()) {
            self::stop();
            return false;
        }

        return true;
    }

    /** 每执行一条命令就把窗口往后推，15 分钟无操作才过期。 */
    public static function touch(): void
    {
        if ((int)Session::get(self::SESSION_UID, 0) <= 0) {
            return;
        }
        Session::set(self::SESSION_UNTIL, time() + (int)self::config()['ttl']);
    }

    public static function stop(): void
    {
        Session::remove(self::SESSION_UID);
        Session::remove(self::SESSION_UNTIL);
        Session::remove(self::SESSION_PENDING);
        Session::remove(self::SESSION_AUTHORIZE);
    }

    public static function pending(): ?array
    {
        $pending = Session::get(self::SESSION_PENDING);
        return is_array($pending) ? $pending : null;
    }

    public static function setPending(?array $pending): void
    {
        if ($pending === null) {
            Session::remove(self::SESSION_PENDING);
            return;
        }
        Session::set(self::SESSION_PENDING, $pending);
    }

    /** 提示符里的主机名：优先取站点 base_url。 */
    public static function host(): string
    {
        $base = (string)Brand::get('base_url');
        $host = parse_url($base, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            $host = (string)($_SERVER['HTTP_HOST'] ?? '');
        }
        $host = strtolower(trim(explode(':', $host)[0]));
        $host = (string)preg_replace('/[^a-z0-9.-]/', '', $host);

        return $host !== '' ? $host : 'nomen';
    }

    /** 写一条 sudo 审计；密码、密钥一律不进 summary。 */
    public static function audit(string $action, int $userId, string $summary, array $changes = [], string $category = ActivityLog::CAT_SECURITY): void
    {
        $username = '';
        try {
            $stmt = Database::getInstance()->prepare('SELECT username FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
            $username = (string)($stmt->fetchColumn() ?: '');
        } catch (\Throwable $e) {
        }

        try {
            ActivityLog::record([
                'action'         => $action,
                'category'       => $category,
                'actor_type'     => 'admin',
                'actor_id'       => $userId,
                'actor_username' => $username,
                'summary'        => $summary,
                'changes'        => $changes,
            ]);
        } catch (\Throwable $e) {
            // 日志失败不能把 sudo 命令本身带崩
        }
    }

    // =============== 内部 ===============

    private static function markBootstrapped(PDO $pdo): void
    {
        self::putMeta($pdo, self::BOOTSTRAP_KEY, gmdate('c'));
    }

    private static function putMeta(PDO $pdo, string $key, string $value): void
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $pdo->prepare(
                'INSERT INTO app_meta (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)'
            )->execute([$key, $value]);
            return;
        }

        $pdo->prepare(
            'INSERT INTO app_meta (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v'
        )->execute([$key, $value]);
    }

    private static function insertGroup(PDO $pdo, int $userId, string $group, int $grantedBy): void
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $pdo->prepare(
                'INSERT INTO user_groups (user_id, grp, granted_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE grp = grp'
            )->execute([$userId, $group, $grantedBy]);
            return;
        }

        $pdo->prepare(
            'INSERT INTO user_groups (user_id, grp, granted_by) VALUES (?, ?, ?) ON CONFLICT(user_id, grp) DO NOTHING'
        )->execute([$userId, $group, $grantedBy]);
    }
}
