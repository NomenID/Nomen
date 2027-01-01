<?php
namespace Nomen\Controllers;

use Nomen\Src\{AccountAppeal, AccountPolicy, AccountStatus, ActivityLog, Brand, Csrf, RateLimiter, RecoveryHelper, Response, Session, Time};

class AccountDisabledController
{
    private function currentUser(): ?array
    {
        $userId = (int)Session::get('account_disabled_uid', 0);
        if ($userId <= 0) {
            return null;
        }

        $user = AccountStatus::find($userId);
        if ($user === null) {
            Session::remove('account_disabled_uid');
            Session::remove('account_disabled_at');
            return null;
        }

        if ((int)$user['status'] === 1) {
            Session::remove('account_disabled_uid');
            Session::remove('account_disabled_at');
            Session::flash('success', t('Account enabled'));
            Response::redirect('/login');
        }

        return $user;
    }

    public function show(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('X-Robots-Tag: noindex, nofollow');

        $user = $this->currentUser();
        if ($user === null) {
            Response::redirect('/login');
        }

        $appeal = AccountAppeal::latestFor((int)$user['id'], (string)($user['disabled_at'] ?? ''));
        $appealEnabled = AccountPolicy::appealEnabled();
        $showReason = AccountPolicy::showDisableReason() && trim((string)($user['disabled_reason'] ?? '')) !== '';

        $user = Time::localizeRow($user);
        $appeal = $appeal === null ? null : Time::localizeRow($appeal);
        $error = Session::getFlash('error');
        $success = Session::getFlash('success');

        $props = [
            'csrf'          => Csrf::getToken(),
            'brandLogo'     => (string)Brand::get('logo'),
            'username'      => (string)$user['username'],
            'maskedEmail'   => RecoveryHelper::maskEmail((string)($user['email'] ?? '')),
            'disabledAt'    => (string)($user['disabled_at'] ?? ''),
            'showReason'    => $showReason,
            'reason'        => $showReason ? (string)$user['disabled_reason'] : '',
            'appealEnabled' => $appealEnabled,
            'appeal'        => $appeal === null ? null : [
                'status'      => (string)$appeal['status'],
                'message'     => (string)$appeal['message'],
                'adminReply'  => (string)($appeal['admin_reply'] ?? ''),
                'createdAt'   => (string)$appeal['created_at'],
                'reviewedAt'  => (string)($appeal['reviewed_at'] ?? ''),
            ],
            'canAppeal'     => $appealEnabled && ($appeal === null || (string)$appeal['status'] === 'rejected'),
            'error'         => $error ?: '',
            'success'       => $success ?: '',
            'supportEmail'  => (string)Brand::get('support_email'),
            'appealUrl'     => '/account/appeal',
            'signInUrl'     => '/login',
        ];

        Response::view('account-disabled', ['props' => $props]);
    }

    public function submitAppeal(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            Response::redirect('/login');
        }
        if (!AccountPolicy::appealEnabled()) {
            Response::redirect('/account/disabled');
        }
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Session::flash('error', t('Invalid request, try again'));
            Response::redirect('/account/disabled');
        }

        $userId = (int)$user['id'];
        $message = AccountAppeal::normalizeMessage((string)($_POST['message'] ?? ''));
        if ($message === '') {
            Session::flash('error', t('Invalid request, try again'));
            Response::redirect('/account/disabled');
        }
        if (mb_strlen($message) > AccountAppeal::MESSAGE_MAX) {
            Session::flash('error', t('The description can\'t exceed 2000 characters'));
            Response::redirect('/account/disabled');
        }

        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $userRate = RateLimiter::check('account:appeal:user:' . $userId, 3, 86400);
        $ipRate = RateLimiter::check('account:appeal:ip:' . $ip, 10, 86400);
        if (!$userRate['allowed'] || !$ipRate['allowed']) {
            Session::flash('error', t('Too many requests, try again later'));
            Response::redirect('/account/disabled');
        }

        $result = AccountAppeal::submit(
            $userId,
            $message,
            $ip,
            (string)($_SERVER['HTTP_USER_AGENT'] ?? '')
        );
        if (!$result['ok']) {
            if ($result['error'] !== 'pending') {
                Session::flash('error', t('Operation failed'));
            }
            Response::redirect('/account/disabled');
        }

        ActivityLog::record([
            'action'         => 'account.appeal_submit',
            'category'       => ActivityLog::CAT_RECOVERY,
            'actor_type'     => 'user',
            'actor_id'       => $userId,
            'actor_username' => (string)$user['username'],
            'target_type'    => 'user',
            'target_id'      => $userId,
            'target_name'    => (string)$user['username'],
            'summary'        => t('Submit account appeal'),
        ]);

        Session::flash('success', t('Request submitted'));
        Response::redirect('/account/disabled');
    }
}
