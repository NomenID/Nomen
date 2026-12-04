<?php /*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */ ?>
<?php
$h = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$pretty = static fn($v): string => (string)json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
$status = (string)$approval['status'];
?>
<div class="container bot-page bot-approval">
    <p class="form-hint"><a href="/settings/bot">← <?= t('Bot keys') ?></a></p>
    <h1><?= t('Review a bot action') ?></h1>

    <?php if ($success !== ''): ?><div class="bot-alert bot-alert--ok"><?= $h($success) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="bot-alert bot-alert--error"><?= $h($error) ?></div><?php endif; ?>

    <section class="bot-section">
        <dl class="bot-facts">
            <dt><?= t('Action') ?></dt><dd><code><?= $h($approval['action']) ?></code></dd>
            <dt><?= t('Scope') ?></dt><dd><code><?= $h($approval['scope']) ?></code></dd>
            <dt><?= t('Status') ?></dt><dd><span class="bot-status bot-status--<?= $h($status) ?>"><?= $h($status) ?></span></dd>
            <dt><?= t('Key') ?></dt>
            <dd>
                <?php if ($key): ?>
                    <?= $h($key['name']) ?> <small class="bot-muted"><?= $h($key['prefix']) ?>…</small>
                <?php else: ?>
                    <span class="bot-muted"><?= t('Key no longer exists') ?></span>
                <?php endif; ?>
            </dd>
            <dt><?= t('Requested from') ?></dt><dd><?= $h($approval['ip'] ?: '—') ?></dd>
            <dt><?= t('Expires') ?></dt><dd><?= $h(\Nomen\Src\Time::display((string)$approval['expires_at'])) ?></dd>
        </dl>
    </section>

    <section class="bot-section">
        <h2><?= t('What it wants to do') ?></h2>
        <dl class="bot-facts">
            <?php foreach ($approval['summary'] as $label => $value): ?>
                <dt><?= $h($label) ?></dt>
                <dd><?= is_scalar($value) || $value === null ? $h((string)$value) : '<pre class="bot-pre">' . $h($pretty($value)) . '</pre>' ?></dd>
            <?php endforeach; ?>
        </dl>
    </section>

    <section class="bot-section">
        <h2><?= t('Request body') ?></h2>
        <pre class="bot-pre"><?= $h($pretty($approval['payload'])) ?></pre>
    </section>

    <?php if ($status === 'pending'): ?>
        <?php if (!$fresh): ?>
            <section class="bot-section bot-gate">
                <p><?= t('Confirm it is you before approving.') ?></p>
                <a class="btn btn-primary" href="<?= $h($verifyUrl) ?>"><?= t('Verify and continue') ?></a>
            </section>
        <?php else: ?>
            <section class="bot-section bot-decision">
                <form method="post" action="/bot/approvals/<?= $h($approval['uid']) ?>/decide">
                    <?= \Nomen\Src\Csrf::field() ?>
                    <button type="submit" name="decision" value="approve" class="btn btn-primary"><?= t('Approve') ?></button>
                    <button type="submit" name="decision" value="reject" class="btn btn-secondary"><?= t('Reject') ?></button>
                </form>
                <p class="form-hint"><?= t('Approving runs the stored request exactly as shown above.') ?></p>
            </section>
        <?php endif; ?>
    <?php elseif ($approval['result'] !== null): ?>
        <section class="bot-section">
            <h2><?= t('Result') ?></h2>
            <pre class="bot-pre"><?= $h($pretty($approval['result'])) ?></pre>
        </section>
    <?php endif; ?>
</div>
