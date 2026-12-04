<?php /*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */ ?>
<?php
$h = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<div class="container bot-page">
    <header class="bot-head">
        <h1><?= t('Bot keys') ?></h1>
        <p class="form-hint"><?= t('Keys let an AI tool or script act for you. Every write needs your approval.') ?></p>
    </header>

    <?php if ($success !== ''): ?><div class="bot-alert bot-alert--ok"><?= $h($success) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="bot-alert bot-alert--error"><?= $h($error) ?></div><?php endif; ?>

    <?php if ($newKey !== ''): ?>
        <section class="bot-section bot-key-once">
            <h2><?= t('Copy this key now') ?></h2>
            <p class="form-hint"><?= t('It is shown once. Store it in your AI tool, not in a repository.') ?></p>
            <div class="bot-key-line">
                <code id="bot-new-key"><?= $h($newKey) ?></code>
                <button type="button" class="btn btn-secondary btn-sm" data-copy-target="bot-new-key"><?= t('Copy') ?></button>
            </div>
            <p class="form-hint"><?= $h($newKeyName) ?> · <?= t('You can revoke it below at any time.') ?></p>
        </section>
    <?php endif; ?>

    <section class="bot-section">
        <h2><?= t('Create a key') ?></h2>
        <form method="post" action="/bot/keys" class="bot-form">
            <?= \Nomen\Src\Csrf::field() ?>
            <div class="form-group">
                <label for="bot-name"><?= t('Name') ?></label>
                <input id="bot-name" name="name" type="text" maxlength="80" required placeholder="<?= $h(t('e.g. Cursor on my laptop')) ?>">
            </div>

            <div class="form-group">
                <label for="bot-audience"><?= t('What can it control') ?></label>
                <select id="bot-audience" name="audience" data-bot-audience>
                    <?php foreach ($audiences as $id => $meta): ?>
                        <option value="<?= $h($id) ?>"><?= $h(t($meta['label'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php foreach ($audiences as $id => $meta): ?>
                <fieldset class="bot-audience" data-bot-panel="<?= $h($id) ?>">
                    <legend><?= $h(t($meta['label'])) ?></legend>
                    <div class="bot-scopes">
                        <?php foreach ($meta['scopes'] as $scopeId => $scope): ?>
                            <label class="bot-scope">
                                <input type="checkbox" name="scopes[]" value="<?= $h($scopeId) ?>">
                                <span>
                                    <strong><?= $h(t($scope['label'])) ?></strong>
                                    <?php if (!empty($scope['description'])): ?>
                                        <small><?= $h(t($scope['description'])) ?></small>
                                    <?php endif; ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <?php if (is_array($meta['resources'] ?? null)): ?>
                        <div class="bot-resources">
                            <h3><?= $h(t((string)($meta['resources']['label'] ?? 'Resources'))) ?></h3>
                            <?php if (($meta['resource_error'] ?? '') !== ''): ?>
                                <p class="bot-alert bot-alert--error"><?= $h($meta['resource_error']) ?></p>
                                <?php if (!empty($meta['site'])): ?>
                                    <p class="form-hint"><a href="<?= $h($meta['site']) ?>" rel="noopener"><?= t('Open the site to create the key there') ?></a></p>
                                <?php endif; ?>
                            <?php elseif (empty($meta['resources_list'])): ?>
                                <p class="form-hint"><?= t('No sites found. The key can still create a new one if you grant that scope.') ?></p>
                            <?php else: ?>
                                <div class="bot-site-list">
                                    <?php foreach ($meta['resources_list'] as $item): ?>
                                        <label class="bot-scope">
                                            <input type="checkbox" name="sites[]" value="<?= $h($item['id']) ?>">
                                            <span><strong><?= $h($item['name']) ?></strong></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </fieldset>
            <?php endforeach; ?>

            <div class="form-group">
                <label for="bot-ttl"><?= t('Expires in') ?></label>
                <select id="bot-ttl" name="expires_in_days">
                    <option value="7">7 <?= t('days') ?></option>
                    <option value="30" selected>30 <?= t('days') ?></option>
                    <option value="90">90 <?= t('days') ?></option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary"><?= t('Create key') ?></button>
        </form>
    </section>

    <section class="bot-section">
        <h2><?= t('Your keys') ?></h2>
        <?php if ($keys === []): ?>
            <p class="form-hint"><?= t('No keys yet.') ?></p>
        <?php else: ?>
            <div class="bot-table-wrap">
                <table class="table bot-table">
                    <thead>
                    <tr>
                        <th><?= t('Name') ?></th>
                        <th><?= t('Scope') ?></th>
                        <th><?= t('Last used') ?></th>
                        <th><?= t('Expires') ?></th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($keys as $key): ?>
                        <tr>
                            <td>
                                <strong><?= $h($key['name']) ?></strong>
                                <small class="bot-muted"><?= $h($key['prefix']) ?>… · <?= $h(t($audiences[$key['audience']]['label'] ?? $key['audience'])) ?></small>
                            </td>
                            <td>
                                <?php foreach ($key['scopes'] as $scope): ?>
                                    <span class="bot-tag"><?= $h($scope) ?></span>
                                <?php endforeach; ?>
                                <?php $sites = $key['resources']['sites'] ?? []; ?>
                                <?php if (is_array($sites) && $sites !== []): ?>
                                    <small class="bot-muted"><?= $h(t('Sites')) ?>: <?= $h(implode(', ', $sites)) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= $key['last_used_at'] ? $h(\Nomen\Src\Time::display((string)$key['last_used_at'])) : '—' ?></td>
                            <td><?= $h(\Nomen\Src\Time::display((string)$key['expires_at'])) ?></td>
                            <td class="bot-actions">
                                <?php if (empty($key['revoked_at'])): ?>
                                    <form method="post" action="/bot/keys/<?= $h($key['uid']) ?>/revoke">
                                        <?= \Nomen\Src\Csrf::field() ?>
                                        <button type="submit" class="btn btn-secondary btn-sm" data-confirm-label="<?= $h(t('Click again to revoke')) ?>"><?= t('Revoke') ?></button>
                                    </form>
                                <?php else: ?>
                                    <span class="bot-muted"><?= t('Revoked') ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="bot-section">
        <h2><?= t('Waiting for you') ?></h2>
        <?php if ($pending === []): ?>
            <p class="form-hint"><?= t('Nothing to approve.') ?></p>
        <?php else: ?>
            <div class="bot-table-wrap">
                <table class="table bot-table">
                    <thead>
                    <tr>
                        <th><?= t('Action') ?></th>
                        <th><?= t('Key') ?></th>
                        <th><?= t('Expires') ?></th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pending as $item): ?>
                        <tr>
                            <td><strong><?= $h($item['action']) ?></strong></td>
                            <td><?= $h($item['key_uid']) ?></td>
                            <td><?= $h(\Nomen\Src\Time::display((string)$item['expires_at'])) ?></td>
                            <td><a class="btn btn-secondary btn-sm" href="/bot/approvals/<?= $h($item['uid']) ?>"><?= t('Review') ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="bot-section">
        <h2><?= t('Recent activity') ?></h2>
        <?php if ($events === []): ?>
            <p class="form-hint"><?= t('No activity yet.') ?></p>
        <?php else: ?>
            <div class="bot-table-wrap">
                <table class="table bot-table">
                    <thead>
                    <tr>
                        <th><?= t('Time') ?></th>
                        <th><?= t('Action') ?></th>
                        <th><?= t('Status') ?></th>
                        <th><?= t('IP') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($events as $event): ?>
                        <tr>
                            <td><?= $h(\Nomen\Src\Time::display((string)$event['created_at'])) ?></td>
                            <td><code><?= $h($event['action']) ?></code></td>
                            <td><?= $h($event['status']) ?></td>
                            <td><?= $h($event['ip'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<script src="/js/bot.js?v=20261204" defer></script>
