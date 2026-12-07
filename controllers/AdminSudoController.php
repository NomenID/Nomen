<?php
namespace Nomen\Controllers;

use Nomen\Src\Admin;
use Nomen\Src\Brand;
use Nomen\Src\Csrf;
use Nomen\Src\Database;
use Nomen\Src\Email;
use Nomen\Src\EmailSet;
use Nomen\Src\EmailTemplate;
use Nomen\Src\I18n;
use Nomen\Src\LoginMethods;
use Nomen\Src\RateLimiter;
use Nomen\Src\Response;
use Nomen\Src\Session;
use Nomen\Src\Sudo;
use Nomen\Src\Sudo\Commander;
use Nomen\Src\VerifyCode;
use lbuchs\WebAuthn\WebAuthn;

/**
 * 后台 sudo 终端的数据接口。
 *
 * 页面只做输入输出，真正的权限、复核、命令解析和审计都在 Sudo / Commander 里。
 * Web 终端不收密码：`sudo` 给一条 /admin/sudo/authorize 链接，验证页复核完，
 * 终端轮询到 sudo 已开启再把排队的那条命令接着跑。
 * 这里的每个方法都要求 admin.access + sudo.access；普通管理员连菜单都看不到。
 */
class AdminSudoController
{
    /** 首次打开终端 / 轮询：提示符、sudo 状态；只有轮询时才回传待验证的链接。 */
    public function state(): void
    {
        $admin = self::requireRoot();
        $commander = self::commander($admin);

        if (!empty($_GET['waiting'])) {
            Sudo::touchAuthorize((int)$admin['id']);
        }

        Response::json(self::payload(
            $admin,
            self::promptFor($commander->pending()),
            !empty($_GET['waiting'])
        ));
    }

    /** 验证链接打开时读状态：token 还有效吗、能用哪些方式。 */
    public function authorizeState(): void
    {
        $admin = self::requireRoot();
        $userId = (int)$admin['id'];

        if (Sudo::active($userId)) {
            Response::json(['success' => true, 'active' => true]);
        }

        $request = Sudo::authorizeRequest($userId);
        if ($request === null || !hash_equals((string)$request['token'], (string)($_GET['t'] ?? ''))) {
            Response::json(['success' => false, 'message' => I18n::t('The link expired. Run sudo again.')]);
        }

        Response::json([
            'success' => true,
            'active'  => false,
            'user'    => (string)$admin['username'],
            'host'    => Sudo::host(),
            'methods' => Sudo::authorizeMethods($userId),
        ]);
    }

    /** 验证页提交：TOTP 或密码。 */
    public function authorizeSubmit(): void
    {
        $admin = self::requireRoot();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $result = Sudo::verifyAuthorize(
            (int)$admin['id'],
            (string)($_POST['t'] ?? ''),
            (string)($_POST['method'] ?? ''),
            (string)($_POST['secret'] ?? ''),
            (string)($_SERVER['REMOTE_ADDR'] ?? '')
        );

        if (empty($result['ok'])) {
            Response::json([
                'success'    => false,
                'error'      => (string)($result['error'] ?? 'auth_failed'),
                'message'    => (string)($result['message'] ?? ''),
                'retryAfter' => (int)($result['retry_after'] ?? 0),
            ]);
        }

        Response::json(['success' => true]);
    }

    /** 给验证页发一封邮箱验证码。 */
    public function emailCode(): void
    {
        $admin = self::requireRoot();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $userId = (int)$admin['id'];
        if (!in_array('email_code', Sudo::authorizeMethods($userId), true)) {
            Response::json(['success' => false, 'message' => I18n::t('Email code verification is unavailable right now')]);
        }

        $request = Sudo::authorizeRequest($userId);
        if ($request === null || !hash_equals((string)$request['token'], (string)($_POST['t'] ?? ''))) {
            Response::json(['success' => false, 'message' => I18n::t('The link expired. Run sudo again.')]);
        }

        $rate = RateLimiter::checkEmailRate($userId);
        if (empty($rate['allowed'])) {
            Response::json([
                'success'    => false,
                'message'    => (string)($rate['message'] ?? ''),
                'retryAfter' => (int)($rate['retry_after'] ?? 0),
            ]);
        }

        $stmt = Database::getInstance()->prepare('SELECT id, username, email FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $user = (array)($stmt->fetch() ?: []);
        $contact = $user !== [] ? EmailSet::resolveRecipient($user, null) : null;
        if ($contact === null) {
            Response::json(['success' => false, 'message' => I18n::t('The account has no usable mailbox — contact support')]);
        }

        $code = str_pad((string)mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
        if (!VerifyCode::issue(VerifyCode::SUDO, $userId, $code)) {
            Response::json(['success' => false, 'message' => I18n::t('Service temporarily unavailable, try again later')]);
        }

        $locale = I18n::locale();
        $subject = EmailTemplate::subjectPrefix() . I18n::tIn($locale, 'Nomen Sudo Mode code');
        if (!Email::send($contact, $subject, self::codeEmail($code, (string)$user['username'], $locale))) {
            Response::json(['success' => false, 'message' => I18n::t('Email failed to send')]);
        }

        Response::json(['success' => true, 'message' => I18n::t('Code sent (valid for 10 minutes)')]);
    }

    /** 生物验证的 challenge / allowCredentials。 */
    public function webauthnOptions(): void
    {
        $admin = self::requireRoot();
        $userId = (int)$admin['id'];

        $request = Sudo::authorizeRequest($userId);
        if ($request === null || !hash_equals((string)$request['token'], (string)($_GET['t'] ?? ''))) {
            Response::json(['success' => false, 'message' => I18n::t('The link expired. Run sudo again.')]);
        }
        if (!in_array('webauthn', Sudo::authorizeMethods($userId), true)) {
            Response::json(['success' => false, 'message' => I18n::t('This verification method is not available for this account')]);
        }

        $stmt = Database::getInstance()->prepare(
            'SELECT credential_id FROM user_biometrics WHERE user_id = :u AND revoked = 0'
        );
        $stmt->execute([':u' => $userId]);
        $ids = [];
        foreach ($stmt->fetchAll() as $row) {
            $id = base64_decode((string)$row['credential_id']);
            if (is_string($id) && $id !== '') {
                $ids[] = $id;
            }
        }
        if ($ids === []) {
            Response::json(['success' => false, 'message' => I18n::t('No biometrics bound to this account — bind one in account settings first')]);
        }

        $webauthn = self::webAuthn();
        $options = $webauthn->getGetArgs($ids, 60, true, true, true, true, true, true);
        Session::set('sudo_webauthn_challenge', $webauthn->getChallenge());
        Session::set('sudo_webauthn_token', (string)$request['token']);

        Response::json(['success' => true, 'options' => $options]);
    }

    /** 生物验证断言落地；成功后直接开 Nomen Sudo Mode。 */
    public function webauthnVerify(): void
    {
        $admin = self::requireRoot();

        if (!Csrf::validate($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $userId = (int)$admin['id'];
        $post = json_decode((string)file_get_contents('php://input'), true);
        $credential = is_array($post['credential'] ?? null) ? $post['credential'] : [];
        $challenge = Session::get('sudo_webauthn_challenge');
        $expectedToken = (string)Session::get('sudo_webauthn_token', '');
        Session::remove('sudo_webauthn_challenge');
        Session::remove('sudo_webauthn_token');

        $request = Sudo::authorizeRequest($userId);
        if ($request === null || $expectedToken === ''
            || !hash_equals((string)$request['token'], $expectedToken) || !is_string($challenge)) {
            Response::json(['success' => false, 'message' => I18n::t('The link expired. Run sudo again.')]);
        }

        $credentialId = str_replace(['-', '_'], ['+', '/'], (string)($credential['id'] ?? ''));
        while (strlen($credentialId) % 4) {
            $credentialId .= '=';
        }

        $stmt = Database::getInstance()->prepare(
            'SELECT id, public_key, sign_count FROM user_biometrics
              WHERE user_id = :u AND credential_id = :cid AND revoked = 0 LIMIT 1'
        );
        $stmt->execute([':u' => $userId, ':cid' => $credentialId]);
        $row = $stmt->fetch();
        if (!$row) {
            Response::json(['success' => false, 'message' => I18n::t('Biometric sign-in failed, try again')]);
        }

        $webauthn = self::webAuthn();
        try {
            $webauthn->processGet(
                base64_decode(str_replace(['-', '_'], ['+', '/'], (string)($credential['clientDataJSON'] ?? ''))),
                base64_decode(str_replace(['-', '_'], ['+', '/'], (string)($credential['authenticatorData'] ?? ''))),
                base64_decode(str_replace(['-', '_'], ['+', '/'], (string)($credential['signature'] ?? ''))),
                base64_decode((string)$row['public_key']),
                $challenge,
                (int)$row['sign_count'],
                true,
                true
            );
        } catch (\Throwable $e) {
            error_log('[sudo] WebAuthn 断言校验失败: ' . $e->getMessage());
            Response::json(['success' => false, 'message' => I18n::t('Biometric sign-in failed, try again')]);
        }

        $newSignCount = $webauthn->getSignatureCounter();
        if ($newSignCount > (int)$row['sign_count']) {
            Database::getInstance()->prepare('UPDATE user_biometrics SET sign_count = :sc WHERE id = :id')
                ->execute([':sc' => $newSignCount, ':id' => (int)$row['id']]);
        }

        Sudo::grantVerified($userId, 'webauthn');
        Response::json(['success' => true]);
    }

    /** 用户 Ctrl+C / 关页面：撤掉待验证请求。 */
    public function cancel(): void
    {
        $admin = self::requireRoot();
        $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

        if (!Csrf::validate($token)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $userId = (int)$admin['id'];
        Sudo::cancelAuthorize($userId);
        Sudo::stop();

        Response::json(['success' => true]);
    }

    /** 终端轮询到验证通过后调用：把之前排队的 `sudo <command>` 接着跑。 */
    public function resume(): void
    {
        $admin = self::requireRoot();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $userId = (int)$admin['id'];
        if (!Sudo::active($userId)) {
            Response::json(['success' => false, 'message' => I18n::t('Nomen Sudo Mode is required. Run sudo first.')], 403);
        }

        $lines = [];
        $prompt = null;
        $pending = Sudo::pending();
        Sudo::setPending(null);

        if (is_array($pending) && ($pending['kind'] ?? '') === 'auth') {
            $line = trim((string)($pending['line'] ?? ''));
            if ($line !== '') {
                $commander = new Commander($userId, (string)$admin['username']);
                $run = $commander->run($line);
                Sudo::setPending($commander->pending());
                $lines = (array)$run['lines'];
                $prompt = $run['prompt'];
            }
        }

        if ($lines === []) {
            $lines[] = ['text' => I18n::t('Nomen Sudo Mode: active'), 'class' => 'ok'];
        }

        $payload = self::payload($admin, $prompt);
        $payload['lines'] = $lines;

        Response::json($payload);
    }

    /** 一条普通命令，或者二次输入（confirm / secret）。 */
    public function run(): void
    {
        $admin = self::requireRoot();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        $commander = self::commander($admin);
        $result = $commander->run((string)($_POST['command'] ?? ''));
        Sudo::setPending($commander->pending());

        // `sudo` 本身只排队（sudoRequired 为 false），也要把验证链接发出去
        $needsAuth = !empty($result['sudoRequired']) || ($commander->pending()['kind'] ?? '') === 'auth';
        if ($needsAuth && !Sudo::active((int)$admin['id'])) {
            Sudo::requestAuthorize((int)$admin['id']);
        }

        $payload = self::payload($admin, $result['prompt'], $needsAuth);
        $payload['lines'] = $result['lines'];
        $payload['clear'] = $result['clear'];
        $payload['close'] = $result['close'];
        $payload['sudoRequired'] = $result['sudoRequired'];

        Response::json($payload);
    }

    /** `sudo -k` 的按钮版本。 */
    public function stop(): void
    {
        self::requireRoot();

        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => I18n::t('Invalid request')], 403);
        }

        Sudo::stop();
        Response::json(['success' => true]);
    }

    // =============== 内部 ===============

    private static function requireRoot(): array
    {
        $admin = Admin::requireAdmin();
        if (!Sudo::isRoot((int)$admin['id'])) {
            Response::json(['success' => false, 'message' => I18n::t('This account cannot use Nomen Sudo Mode.')], 403);
        }

        return $admin;
    }

    private static function commander(array $admin): Commander
    {
        $commander = new Commander((int)$admin['id'], (string)$admin['username']);
        $commander->setPending(Sudo::pending());

        return $commander;
    }

    private static function payload(array $admin, ?array $prompt, bool $withRequest = false): array
    {
        $userId = (int)$admin['id'];
        $active = Sudo::active($userId);
        $request = $withRequest && !$active ? Sudo::authorizeRequest($userId) : null;

        return [
            'success'     => true,
            'user'        => (string)$admin['username'],
            'host'        => Sudo::host(),
            'sudo'        => ['active' => $active],
            'sudoRequest' => $request === null ? null : [
                'url'     => (string)$request['url'],
                'expires' => (int)$request['expires'],
            ],
            'prompt'      => $prompt,
        ];
    }

    private static function promptFor(?array $pending): ?array
    {
        if (!is_array($pending)) {
            return null;
        }

        return match ($pending['kind'] ?? '') {
            'secret' => ['kind' => 'secret', 'label' => (string)($pending['label'] ?? '')],
            'confirm' => ['kind' => 'confirm', 'label' => (string)($pending['label'] ?? '')],
            default => null,
        };
    }

    private static function webAuthn(): WebAuthn
    {
        $config = require dirname(__DIR__) . '/config/app.php';
        $origin = (string)($config['webauthn_origin'] ?? Brand::get('base_url', 'http://localhost'));
        $parts = parse_url($origin);
        $rpId = (string)($parts['host'] ?? parse_url((string)Brand::get('base_url', 'http://localhost'), PHP_URL_HOST));

        return new WebAuthn(
            (string)($config['webauthn_rp_name'] ?? Brand::get('name', 'Nomen')),
            $rpId,
            null,
            true
        );
    }

    private static function codeEmail(string $code, string $username, string $locale): string
    {
        return EmailTemplate::render([
            'preheader' => I18n::tIn($locale, 'Your Nomen Sudo Mode code is {:code}. It is valid for 10 minutes.', ['code' => $code]),
            'badge'     => ['text' => 'Security verification', 'tone' => 'general'],
            'title'     => 'Nomen Sudo Mode',
            'subtitle'  => I18n::tIn($locale, 'A terminal is requesting Nomen Sudo Mode.'),
            'blocks'    => [
                ['type' => 'info', 'items' => [['label' => I18n::tIn($locale, 'Account'), 'value' => $username]]],
                ['type' => 'code', 'label' => 'Code', 'value' => $code],
                ['type' => 'alert', 'tone' => 'warning', 'text' => 'The code is valid for 10 minutes. If this wasn\'t you, ignore this email.'],
            ],
        ], $locale);
    }
}
