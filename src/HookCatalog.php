<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

// 本文件由 code-scripts/docgen.php 从 docs-internal/docmeta/hooks.json 生成，别手改。
return array (
  'account.appeal.admin_replied' => 
  array (
    'type' => 'run',
    'args' => 'appealId, adminId, messageId, message',
  ),
  'account.appeal.admin_reply.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'account.appeal.approved' => 
  array (
    'type' => 'run',
    'args' => 'appealId, userId, adminId, reply',
  ),
  'account.appeal.block.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'account.appeal.blocked' => 
  array (
    'type' => 'run',
    'args' => 'userId, adminId, reason',
  ),
  'account.appeal.closed' => 
  array (
    'type' => 'run',
    'args' => 'appealId, userId, adminId, reply',
  ),
  'account.appeal.limit' => 
  array (
    'type' => 'filter',
    'args' => 'limit, userId, appealId',
  ),
  'account.appeal.note_added' => 
  array (
    'type' => 'run',
    'args' => 'appealId, adminId, messageId, note',
  ),
  'account.appeal.rejected' => 
  array (
    'type' => 'run',
    'args' => 'appealId, userId, adminId, reply',
  ),
  'account.appeal.replied' => 
  array (
    'type' => 'run',
    'args' => 'appealId, userId, messageId, message',
  ),
  'account.appeal.reply.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'account.appeal.review.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'account.appeal.submit.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'account.appeal.submitted' => 
  array (
    'type' => 'run',
    'args' => 'appealId, userId, unid',
  ),
  'account.appeal.unblocked' => 
  array (
    'type' => 'run',
    'args' => 'userId, adminId',
  ),
  'account.disable.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'account.disabled' => 
  array (
    'type' => 'run',
    'args' => 'userId, adminId, reason, note, source',
  ),
  'account.enable.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'account.enabled' => 
  array (
    'type' => 'run',
    'args' => 'userId, adminId, source',
  ),
  'activity.levels' => 
  array (
    'type' => 'filter',
    'args' => 'levels',
  ),
  'admin.appeals.data' => 
  array (
    'type' => 'filter',
    'args' => 'data, admin',
  ),
  'admin.appeals.rows' => 
  array (
    'type' => 'filter',
    'args' => 'rows',
  ),
  'admin.apps.detail' => 
  array (
    'type' => 'filter',
    'args' => 'app, clientId',
  ),
  'admin.apps.list' => 
  array (
    'type' => 'filter',
    'args' => 'apps',
  ),
  'admin.dashboard.cards' => 
  array (
    'type' => 'filter',
    'args' => 'cards, stats',
  ),
  'admin.dashboard.data' => 
  array (
    'type' => 'filter',
    'args' => 'data, admin',
  ),
  'admin.dashboard.news' => 
  array (
    'type' => 'filter',
    'args' => 'items, context',
  ),
  'admin.dashboard.online' => 
  array (
    'type' => 'filter',
    'args' => 'online',
  ),
  'admin.dashboard.recent_logs' => 
  array (
    'type' => 'filter',
    'args' => 'rows',
  ),
  'admin.dashboard.site' => 
  array (
    'type' => 'filter',
    'args' => 'site',
  ),
  'admin.dashboard.stats' => 
  array (
    'type' => 'filter',
    'args' => 'stats, context',
  ),
  'admin.logs.rows' => 
  array (
    'type' => 'filter',
    'args' => 'rows',
  ),
  'admin.menu.items' => 
  array (
    'type' => 'filter',
    'args' => 'items',
  ),
  'admin.mounts.list' => 
  array (
    'type' => 'filter',
    'args' => 'mounts',
  ),
  'admin.permissions.grid' => 
  array (
    'type' => 'filter',
    'args' => 'grid',
  ),
  'admin.plugin.page.body' => 
  array (
    'type' => 'filter',
    'args' => 'html, slug, page, tab',
  ),
  'admin.recovery.detail' => 
  array (
    'type' => 'filter',
    'args' => 'payload, request, user',
  ),
  'admin.settings.data' => 
  array (
    'type' => 'filter',
    'args' => 'payload',
  ),
  'admin.settings.saved' => 
  array (
    'type' => 'run',
    'args' => 'policy, backend, adminId, apiEnabled',
  ),
  'admin.shell.props' => 
  array (
    'type' => 'filter',
    'args' => 'props, adminId',
  ),
  'admin.site_health.tests' => 
  array (
    'type' => 'filter',
    'args' => 'tests, context',
  ),
  'admin.user.created' => 
  array (
    'type' => 'run',
    'args' => 'userId, adminId',
  ),
  'admin.user.detail' => 
  array (
    'type' => 'filter',
    'args' => 'payload, userId, user, admin',
  ),
  'admin.user.groups_changed' => 
  array (
    'type' => 'run',
    'args' => 'userId, groups, oldGroups, actorId',
  ),
  'admin.user.role_changed' => 
  array (
    'type' => 'run',
    'args' => 'userId, role, adminId',
  ),
  'admin.user.status_changed' => 
  array (
    'type' => 'run',
    'args' => 'userId, status, adminId',
  ),
  'admin.users.data' => 
  array (
    'type' => 'filter',
    'args' => 'data, admin',
  ),
  'admin.users.filters' => 
  array (
    'type' => 'filter',
    'args' => 'filters, context',
  ),
  'admin.users.query' => 
  array (
    'type' => 'filter',
    'args' => 'query, admin',
  ),
  'admin.users.rows' => 
  array (
    'type' => 'filter',
    'args' => 'rows',
  ),
  'admin.users.sorts' => 
  array (
    'type' => 'filter',
    'args' => 'sorts, context',
  ),
  'api.request' => 
  array (
    'type' => 'filter',
    'args' => 'params',
  ),
  'api.response' => 
  array (
    'type' => 'filter',
    'args' => 'data',
  ),
  'api.siteinfo' => 
  array (
    'type' => 'filter',
    'args' => 'info, siprops, params',
  ),
  'app.shell.props' => 
  array (
    'type' => 'filter',
    'args' => 'props, userId, page',
  ),
  'asset.base_url' => 
  array (
    'type' => 'filter',
    'args' => 'base, kind, config',
  ),
  'asset.deleted' => 
  array (
    'type' => 'run',
    'args' => 'kind, file, context',
  ),
  'asset.kinds' => 
  array (
    'type' => 'filter',
    'args' => 'kinds',
  ),
  'asset.stored' => 
  array (
    'type' => 'run',
    'args' => 'kind, file, context',
  ),
  'asset.url' => 
  array (
    'type' => 'filter',
    'args' => 'url, kind, path, context',
  ),
  'auth.2fa.factors' => 
  array (
    'type' => 'filter',
    'args' => 'factors, userId, firstFactor',
  ),
  'auth.human_check' => 
  array (
    'type' => 'filter',
    'args' => 'check, context',
  ),
  'auth.login.accounts' => 
  array (
    'type' => 'filter',
    'args' => 'accounts, identifier',
  ),
  'auth.login.addresses' => 
  array (
    'type' => 'filter',
    'args' => 'options, userId, context',
  ),
  'auth.login.candidates' => 
  array (
    'type' => 'filter',
    'args' => 'options, accounts, context',
  ),
  'auth.login.failed' => 
  array (
    'type' => 'run',
    'args' => 'message, userId, context',
  ),
  'auth.login.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'auth.notice' => 
  array (
    'type' => 'filter',
    'args' => 'html',
  ),
  'auth.page' => 
  array (
    'type' => 'run',
    'args' => 'page, context',
  ),
  'auth.register.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'bot.action' => 
  array (
    'type' => 'filter',
    'args' => 'actions',
  ),
  'bot.action.approval' => 
  array (
    'type' => 'filter',
    'args' => 'needs, action, key, input',
  ),
  'bot.approval.decide' => 
  array (
    'type' => 'run',
    'args' => 'approval, approved',
  ),
  'bot.approval.ttl' => 
  array (
    'type' => 'filter',
    'args' => 'seconds, key, scope, action',
  ),
  'bot.clients' => 
  array (
    'type' => 'filter',
    'args' => 'clients',
  ),
  'bot.event' => 
  array (
    'type' => 'run',
    'args' => 'event',
  ),
  'bot.key.create' => 
  array (
    'type' => 'filter',
    'args' => 'plan, user, clientId',
  ),
  'bot.key.created' => 
  array (
    'type' => 'run',
    'args' => 'key, user',
  ),
  'bot.key.deleted' => 
  array (
    'type' => 'run',
    'args' => 'key, userId',
  ),
  'bot.key.revoked' => 
  array (
    'type' => 'run',
    'args' => 'key',
  ),
  'bot.key.updated' => 
  array (
    'type' => 'run',
    'args' => 'key, before, userId',
  ),
  'bot.resource.allowed' => 
  array (
    'type' => 'filter',
    'args' => 'allowed, key, resource, audience',
  ),
  'bot.resources' => 
  array (
    'type' => 'filter',
    'args' => 'items, audience, user, meta',
  ),
  'bot.scopes' => 
  array (
    'type' => 'filter',
    'args' => 'audiences',
  ),
  'bot.verify' => 
  array (
    'type' => 'filter',
    'args' => 'result, key, client',
  ),
  'brand.data' => 
  array (
    'type' => 'filter',
    'args' => 'data',
  ),
  'email.recipients' => 
  array (
    'type' => 'filter',
    'args' => 'to, subject',
  ),
  'email.sending' => 
  array (
    'type' => 'filter',
    'args' => 'payload（to / subject / body）, embedded',
  ),
  'email.sent' => 
  array (
    'type' => 'run',
    'args' => 'to, subject, ok, error',
  ),
  'email.template.data' => 
  array (
    'type' => 'filter',
    'args' => 'opts, locale',
  ),
  'error.page' => 
  array (
    'type' => 'filter',
    'args' => 'html, code, message, id',
  ),
  'footer.html' => 
  array (
    'type' => 'filter',
    'args' => 'html, layout, brand, links',
  ),
  'footer.links' => 
  array (
    'type' => 'filter',
    'args' => 'links, brand, layout',
  ),
  'gate.check' => 
  array (
    'type' => 'filter',
    'args' => 'allowed, ability, userId, context',
  ),
  'gate.groups' => 
  array (
    'type' => 'filter',
    'args' => 'groups, userId',
  ),
  'homepage.links' => 
  array (
    'type' => 'filter',
    'args' => 'links',
  ),
  'homepage.sections' => 
  array (
    'type' => 'filter',
    'args' => 'sections, home',
  ),
  'http.headers' => 
  array (
    'type' => 'filter',
    'args' => 'headers, kind',
  ),
  'login.methods' => 
  array (
    'type' => 'filter',
    'args' => 'methods',
  ),
  'meta.robots' => 
  array (
    'type' => 'filter',
    'args' => 'directives, layout, path',
  ),
  'meta.tags' => 
  array (
    'type' => 'filter',
    'args' => 'tags, layout',
  ),
  'mobile.status' => 
  array (
    'type' => 'filter',
    'args' => 'sections, context（user_id / scopes / via / client_id / user_agent / ip）',
  ),
  'nav.items' => 
  array (
    'type' => 'filter',
    'args' => 'items, userId',
  ),
  'nomencode.cache.key' => 
  array (
    'type' => 'filter',
    'args' => 'key, text, context',
  ),
  'nomencode.cache.ttl' => 
  array (
    'type' => 'filter',
    'args' => 'ttl, context',
  ),
  'nomencode.directives' => 
  array (
    'type' => 'filter',
    'args' => 'directives',
  ),
  'nomencode.functions' => 
  array (
    'type' => 'filter',
    'args' => 'functions',
  ),
  'nomencode.link' => 
  array (
    'type' => 'filter',
    'args' => 'url, target, context',
  ),
  'nomencode.link.cache.key' => 
  array (
    'type' => 'filter',
    'args' => 'key, target, context',
  ),
  'nomencode.link.cache.ttl' => 
  array (
    'type' => 'filter',
    'args' => 'ttl, target, context',
  ),
  'nomencode.parse' => 
  array (
    'type' => 'filter',
    'args' => 'parsed, context',
  ),
  'nomencode.render' => 
  array (
    'type' => 'filter',
    'args' => 'html, context',
  ),
  'nomencode.render.cache.key' => 
  array (
    'type' => 'filter',
    'args' => 'key, text, context',
  ),
  'nomencode.render.cache.ttl' => 
  array (
    'type' => 'filter',
    'args' => 'ttl, context',
  ),
  'nomencode.tags' => 
  array (
    'type' => 'filter',
    'args' => 'tags',
  ),
  'nomencode.template' => 
  array (
    'type' => 'filter',
    'args' => 'template, name, context',
  ),
  'nomencode.template.signature' => 
  array (
    'type' => 'filter',
    'args' => 'signature',
  ),
  'notification.created' => 
  array (
    'type' => 'run',
    'args' => 'userId, category, title, body, notificationId',
  ),
  'notification.recipient' => 
  array (
    'type' => 'filter',
    'args' => 'to, userId, context',
  ),
  'oauth.authorize.approved' => 
  array (
    'type' => 'run',
    'args' => 'userId, clientId, scope, silent',
  ),
  'oauth.authorize.quick' => 
  array (
    'type' => 'filter',
    'args' => 'null, userId, client, scopes',
  ),
  'oauth.authorize.quick.settings' => 
  array (
    'type' => 'filter',
    'args' => '\'\', userId, client',
  ),
  'oauth.scopes' => 
  array (
    'type' => 'filter',
    'args' => 'scopes',
  ),
  'oauth.token.issued' => 
  array (
    'type' => 'run',
    'args' => 'userId, clientId, scopes, grantType',
  ),
  'oauth.token.revoked' => 
  array (
    'type' => 'run',
    'args' => 'tokenTypeHint',
  ),
  'oidc.claims' => 
  array (
    'type' => 'filter',
    'args' => 'claims, user, scopes',
  ),
  'permissions.changed' => 
  array (
    'type' => 'run',
    'args' => 'event, context',
  ),
  'plugin.disabled' => 
  array (
    'type' => 'run',
    'args' => 'slug, manifest',
  ),
  'plugin.enabled' => 
  array (
    'type' => 'run',
    'args' => 'slug, manifest, firstTime',
  ),
  'plugin.installed' => 
  array (
    'type' => 'run',
    'args' => 'slug, manifest',
  ),
  'plugin.settings.saved' => 
  array (
    'type' => 'run',
    'args' => 'slug, changed, before',
  ),
  'plugin.uninstalled' => 
  array (
    'type' => 'run',
    'args' => 'slug, purge',
  ),
  'plugin.upgraded' => 
  array (
    'type' => 'run',
    'args' => 'slug, from, to, manifest',
  ),
  'recovery.review.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'recovery.submit.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'registration.countries' => 
  array (
    'type' => 'filter',
    'args' => 'countries',
  ),
  'request.before' => 
  array (
    'type' => 'run',
    'args' => 'method, path',
  ),
  'response.html' => 
  array (
    'type' => 'filter',
    'args' => 'html, layout',
  ),
  'response.json' => 
  array (
    'type' => 'filter',
    'args' => 'data, status, context',
  ),
  'response.minify' => 
  array (
    'type' => 'filter',
    'args' => 'enabled, layout',
  ),
  'response.redirect' => 
  array (
    'type' => 'filter',
    'args' => 'url, status, context',
  ),
  'robots.txt' => 
  array (
    'type' => 'filter',
    'args' => 'body',
  ),
  'route.not_found' => 
  array (
    'type' => 'run',
    'args' => 'method, path',
  ),
  'schedule.budget' => 
  array (
    'type' => 'filter',
    'args' => 'budget',
  ),
  'schedule.enqueued' => 
  array (
    'type' => 'run',
    'args' => 'id, payload, dueAt, rowId',
  ),
  'schedule.handlers' => 
  array (
    'type' => 'filter',
    'args' => 'handlers',
  ),
  'schedule.run.after' => 
  array (
    'type' => 'run',
    'args' => 'lines',
  ),
  'schedule.run.before' => 
  array (
    'type' => 'run',
    'args' => 'budget',
  ),
  'schedule.task.after' => 
  array (
    'type' => 'run',
    'args' => 'id, source, status, error, seconds',
  ),
  'schedule.task.before' => 
  array (
    'type' => 'run',
    'args' => 'id, source, payload',
  ),
  'schedule.tasks' => 
  array (
    'type' => 'filter',
    'args' => 'tasks',
  ),
  'site.settings.get' => 
  array (
    'type' => 'filter',
    'args' => 'value, key, default',
  ),
  'sitemap.xml' => 
  array (
    'type' => 'filter',
    'args' => 'xml',
  ),
  'sudo.commands' => 
  array (
    'type' => 'filter',
    'args' => 'commands, actorId',
  ),
  'update.completed' => 
  array (
    'type' => 'run',
    'args' => 'from, to, info',
  ),
  'update.preflight' => 
  array (
    'type' => 'filter',
    'args' => 'reason, offer, current',
  ),
  'upload.allowed_mimes' => 
  array (
    'type' => 'filter',
    'args' => 'mimes, kind, context',
  ),
  'upload.max_bytes' => 
  array (
    'type' => 'filter',
    'args' => 'bytes, kind, context',
  ),
  'user.avatar.changed' => 
  array (
    'type' => 'run',
    'args' => 'userId, oldAvatar, newAvatar',
  ),
  'user.delete.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'user.deleted' => 
  array (
    'type' => 'run',
    'args' => 'userId, username, email',
  ),
  'user.email.changed' => 
  array (
    'type' => 'run',
    'args' => 'userId, oldEmail, newEmail',
  ),
  'user.login.succeeded' => 
  array (
    'type' => 'run',
    'args' => 'userId, username',
  ),
  'user.logout' => 
  array (
    'type' => 'run',
    'args' => 'userId, username',
  ),
  'user.password.change.pre' => 
  array (
    'type' => 'filter',
    'args' => 'screen, context',
  ),
  'user.password.changed' => 
  array (
    'type' => 'run',
    'args' => 'userId, source',
  ),
  'user.profile.changed' => 
  array (
    'type' => 'run',
    'args' => 'userId, profile, before',
  ),
  'user.registered' => 
  array (
    'type' => 'run',
    'args' => 'userId, username, email（可能为 null）',
  ),
  'userinfo.claims' => 
  array (
    'type' => 'filter',
    'args' => 'claims, user, scopes',
  ),
  'view.data' => 
  array (
    'type' => 'filter',
    'args' => 'data, template, layout',
  ),
  'viewer.props' => 
  array (
    'type' => 'filter',
    'args' => 'viewer, userId, user',
  ),
);
