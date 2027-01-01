<?php
namespace Nomen\Controllers;

use Nomen\Src\{AccountAppeal, AccountBlocked, AccountPolicy, AccountStatus, ActivityLog, Brand, Csrf, RateLimiter, RecoveryHelper, Response, Session, Time};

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

        $userId = (int)$user['id'];
        $appeal = AccountAppeal::latestFor($userId, (string)($user['disabled_at'] ?? ''));
        $appealEnabled = AccountPolicy::appealEnabled();
        $repliesEnabled = AccountPolicy::appealUserReplies();
        $blocked = ($user['appeal_blocked_at'] ?? null) !== null;
        $showReason = AccountPolicy::showDisableReason() && trim((string)($user['disabled_reason'] ?? '')) !== '';

        $messageLimit = $appeal === null
            ? AccountPolicy::appealMessageLimit()
            : AccountAppeal::messageLimit($userId, (int)$appeal['id']);
        $used = $appeal === null ? 0 : AccountAppeal::roundUsed((int)$appeal['id']);
        $status = (string)($appeal['status'] ?? '');
        $pending = $status === 'pending';

        $thread = [];
        if ($appeal !== null) {
            $appeal['username'] = (string)$user['username'];
            $thread = AccountAppeal::threadFor($appeal, false);
        }

        $canAppeal = $appealEnabled && !$blocked
            && ($appeal === null || in_array($status, ['rejected', 'closed'], true));
        $canReply = $appealEnabled && $repliesEnabled && !$blocked && $pending
            && ($messageLimit === 0 || $used < $messageLimit);
        $limitReached = $appealEnabled && $repliesEnabled && !$blocked && $pending
            && $messageLimit > 0 && $used >= $messageLimit;

        $user = Time::localizeRow($user);
        $appeal = $appeal === null ? null : Time::localizeRow($appeal);
        $thread = Time::localizeRows($thread);

        $props = [
            'csrf'             => Csrf::getToken(),
            'brandLogo'        => (string)Brand::get('logo'),
            'username'         => (string)$user['username'],
            'maskedEmail'      => RecoveryHelper::maskEmail((string)($user['email'] ?? '')),
            'disabledAt'       => (string)($user['disabled_at'] ?? ''),
            'showReason'       => $showReason,
            'reason'           => $showReason ? (string)$user['disabled_reason'] : '',
            'appealEnabled'    => $appealEnabled,
            'appealBlocked'    => $blocked,
            'appeal'           => $appeal === null ? null : [
                'unid'       => (string)$appeal['unid'],
                'status'     => $status,
                'createdAt'  => (string)$appeal['created_at'],
                'reviewedAt' => (string)($appeal['reviewed_at'] ?? ''),
                'messages'   => array_map(static fn(array $message): array => [
                    'id'         => $message['id'] ?? null,
                    'authorType' => (string)$message['author_type'],
                    'authorName' => (string)($message['author_name'] ?? ''),
                    'body'       => (string)$message['body'],
                    'createdAt'  => (string)($message['created_at'] ?? ''),
                    'initial'    => !empty($message['initial']),
                ], $thread),
            ],
            'canAppeal'        => $canAppeal,
            'canReply'         => $canReply,
            'limitReached'     => $limitReached,
            'messageLimit'     => $messageLimit,
            'userMessageCount' => $used,
            'error'            => (string)(Session::getFlash('error') ?: ''),
            'success'          => (string)(Session::getFlash('success') ?: ''),
            'supportEmail'     => (string)Brand::get('support_email'),
            'appealUrl'        => '/account/appeal',
            'replyUrl'         => '/account/appeal/reply',
            'signInUrl'        => '/login',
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

        try {
            $result = AccountAppeal::submit(
                $userId,
                $message,
                $ip,
                (string)($_SERVER['HTTP_USER_AGENT'] ?? '')
            );
        } catch (AccountBlocked $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/account/disabled');
        }

        if (!$result['ok']) {
            if ($result['error'] === 'blocked') {
                Session::flash('error', t('Appeals are disabled for this account.'));
            } elseif ($result['error'] !== 'pending') {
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

    public function replyAppeal(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            Response::redirect('/login');
        }
        if (!AccountPolicy::appealEnabled() || !AccountPolicy::appealUserReplies()) {
            Response::redirect('/account/disabled');
        }
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Session::flash('error', t('Invalid request, try again'));
            Response::redirect('/account/disabled');
        }

        $appealUnid = trim((string)($_POST['appeal_unid'] ?? ''));
        $message = AccountAppeal::normalizeMessage((string)($_POST['message'] ?? ''));
        if ($appealUnid === '' || $message === '') {
            Session::flash('error', t('Invalid request, try again'));
            Response::redirect('/account/disabled');
        }
        if (mb_strlen($message) > AccountAppeal::MESSAGE_MAX) {
            Session::flash('error', t('The description can\'t exceed 2000 characters'));
            Response::redirect('/account/disabled');
        }

        try {
            $result = AccountAppeal::reply(
                $appealUnid,
                (int)$user['id'],
                $message,
                (string)($_SERVER['REMOTE_ADDR'] ?? ''),
                (string)($_SERVER['HTTP_USER_AGENT'] ?? '')
            );
        } catch (AccountBlocked $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/account/disabled');
        }

        if (!$result['ok']) {
            if ($result['error'] === 'blocked') {
                Session::flash('error', t('Appeals are disabled for this account.'));
            } elseif ($result['error'] === 'limit') {
                Session::flash('error', t('You have reached the message limit. Wait for an administrator to reply.'));
            } elseif ($result['error'] !== 'disabled') {
                Session::flash('error', t('Operation failed'));
            }
            Response::redirect('/account/disabled');
        }

        Session::flash('success', t('Request submitted'));
        Response::redirect('/account/disabled');
    }
}
