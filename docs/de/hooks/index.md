# Hook-Referenz

Die Beschreibungen der Hooks stehen in `docs-internal/docmeta/hooks.json`; diese Seite wird daraus zusammen mit den Triggerpunkten im Code erzeugt. `--check` prüft in beide Richtungen: Hooks, die im Code nicht gefunden werden, und Hooks, die im Code vorhanden, aber nicht registriert sind, melden jeweils einen Fehler.

| Hook | Typ | Triggerpunkt |
|---|---|---|
| [auth.human_check](auth.md) | filter | 1 Stelle |
| [auth.login.failed](auth.md) | run | 1 Stelle |
| [auth.login.pre](auth.md) | filter | 1 Stelle |
| [auth.notice](auth.md) | filter | 2 Stellen |
| [auth.page](auth.md) | run | 3 Stellen |
| [auth.register.pre](auth.md) | filter | 1 Stelle |
| [user.avatar.changed](auth.md) | run | 1 Stelle |
| [user.deleted](auth.md) | run | 2 Stellen |
| [user.email.changed](auth.md) | run | 1 Stelle |
| [user.login.succeeded](auth.md) | run | 1 Stelle |
| [user.logout](auth.md) | run | 1 Stelle |
| [user.password.change.pre](auth.md) | filter | 3 Stellen |
| [user.password.changed](auth.md) | run | 3 Stellen |
| [user.profile.changed](auth.md) | run | 1 Stelle |
| [user.registered](auth.md) | run | 3 Stellen |
| [oauth.authorize.approved](oauth.md) | run | 2 Stellen |
| [oauth.authorize.quick](oauth.md) | filter | 1 Stelle |
| [oauth.authorize.quick.settings](oauth.md) | filter | 1 Stelle |
| [oauth.scopes](oauth.md) | filter | 1 Stelle |
| [oauth.token.issued](oauth.md) | run | 2 Stellen |
| [oauth.token.revoked](oauth.md) | run | 1 Stelle |
| [oidc.claims](oauth.md) | filter | 1 Stelle |
| [userinfo.claims](oauth.md) | filter | 1 Stelle |
| [footer.html](render.md) | filter | 1 Stelle |
| [footer.links](render.md) | filter | 1 Stelle |
| [layout.body.end](render.md) | filter | Erweiterungsseite |
| [layout.body.start](render.md) | filter | Erweiterungsseite |
| [layout.head](render.md) | filter | Erweiterungsseite |
| [meta.robots](render.md) | filter | 1 Stelle |
| [meta.tags](render.md) | filter | 1 Stelle |
| [nav.items](render.md) | filter | 1 Stelle |
| [viewer.props](render.md) | filter | 1 Stelle |
| [homepage.links](home.md) | filter | 1 Stelle |
| [homepage.sections](home.md) | filter | 1 Stelle |
| [admin.apps.detail](admin.md) | filter | 1 Stelle |
| [admin.apps.list](admin.md) | filter | 1 Stelle |
| [admin.dashboard.cards](admin.md) | filter | 1 Stelle |
| [admin.dashboard.data](admin.md) | filter | 1 Stelle |
| [admin.dashboard.news](admin.md) | filter | 1 Stelle |
| [admin.dashboard.online](admin.md) | filter | 1 Stelle |
| [admin.dashboard.recent_logs](admin.md) | filter | 1 Stelle |
| [admin.dashboard.site](admin.md) | filter | 1 Stelle |
| [admin.dashboard.stats](admin.md) | filter | 1 Stelle |
| [admin.logs.rows](admin.md) | filter | 1 Stelle |
| [admin.menu.items](admin.md) | filter | 1 Stelle |
| [admin.mounts.list](admin.md) | filter | 1 Stelle |
| [admin.permissions.grid](admin.md) | filter | 1 Stelle |
| [admin.plugin.page.body](admin.md) | filter | 1 Stelle |
| [admin.recovery.detail](admin.md) | filter | 1 Stelle |
| [admin.settings.data](admin.md) | filter | 1 Stelle |
| [admin.settings.saved](admin.md) | run | 1 Stelle |
| [admin.shell.props](admin.md) | filter | 1 Stelle |
| [admin.site_health.tests](admin.md) | filter | 1 Stelle |
| [admin.user.created](admin.md) | run | 1 Stelle |
| [admin.user.detail](admin.md) | filter | 1 Stelle |
| [admin.user.groups_changed](admin.md) | run | 1 Stelle |
| [admin.user.role_changed](admin.md) | run | 2 Stellen |
| [admin.user.status_changed](admin.md) | run | 2 Stellen |
| [admin.users.data](admin.md) | filter | 1 Stelle |
| [admin.users.filters](admin.md) | filter | 1 Stelle |
| [admin.users.query](admin.md) | filter | 1 Stelle |
| [admin.users.rows](admin.md) | filter | 1 Stelle |
| [admin.users.sorts](admin.md) | filter | 1 Stelle |
| [request.before](lifecycle.md) | run | 1 Stelle |
| [route.not_found](lifecycle.md) | run | 1 Stelle |
| [activity.levels](content.md) | filter | 1 Stelle |
| [api.request](content.md) | filter | 1 Stelle |
| [api.response](content.md) | filter | 1 Stelle |
| [api.siteinfo](content.md) | filter | 1 Stelle |
| [bot.action](content.md) | filter | 1 Stelle |
| [bot.action.approval](content.md) | filter | 2 Stellen |
| [bot.approval.decide](content.md) | run | 1 Stelle |
| [bot.approval.ttl](content.md) | filter | 1 Stelle |
| [bot.clients](content.md) | filter | 1 Stelle |
| [bot.event](content.md) | run | 1 Stelle |
| [bot.key.create](content.md) | filter | 1 Stelle |
| [bot.key.created](content.md) | run | 1 Stelle |
| [bot.key.deleted](content.md) | run | 1 Stelle |
| [bot.key.revoked](content.md) | run | 1 Stelle |
| [bot.key.updated](content.md) | run | 1 Stelle |
| [bot.resource.allowed](content.md) | filter | 1 Stelle |
| [bot.resources](content.md) | filter | 1 Stelle |
| [bot.scopes](content.md) | filter | 1 Stelle |
| [bot.verify](content.md) | filter | 1 Stelle |
| [gate.check](content.md) | filter | 1 Stelle |
| [http.headers](content.md) | filter | 1 Stelle |
| [login.methods](content.md) | filter | 1 Stelle |
| [nomencode.cache.key](content.md) | filter | 1 Stelle |
| [nomencode.cache.ttl](content.md) | filter | 1 Stelle |
| [nomencode.directives](content.md) | filter | 1 Stelle |
| [nomencode.functions](content.md) | filter | 1 Stelle |
| [nomencode.link](content.md) | filter | 1 Stelle |
| [nomencode.link.cache.key](content.md) | filter | 1 Stelle |
| [nomencode.link.cache.ttl](content.md) | filter | 1 Stelle |
| [nomencode.parse](content.md) | filter | 1 Stelle |
| [nomencode.render](content.md) | filter | 1 Stelle |
| [nomencode.render.cache.key](content.md) | filter | 1 Stelle |
| [nomencode.render.cache.ttl](content.md) | filter | 1 Stelle |
| [nomencode.tags](content.md) | filter | 1 Stelle |
| [nomencode.template](content.md) | filter | 1 Stelle |
| [nomencode.template.signature](content.md) | filter | 1 Stelle |
| [pages.admin.editor.extras](content.md) | filter | Erweiterungsseite |
| [pages.content.before_save](content.md) | filter | Erweiterungsseite |
| [pages.content.deleted](content.md) | run | Erweiterungsseite |
| [pages.content.saved](content.md) | run | Erweiterungsseite |
| [plugin.disabled](content.md) | run | 1 Stelle |
| [plugin.enabled](content.md) | run | 1 Stelle |
| [plugin.installed](content.md) | run | 1 Stelle |
| [plugin.settings.saved](content.md) | run | 1 Stelle |
| [plugin.uninstalled](content.md) | run | 1 Stelle |
| [plugin.upgraded](content.md) | run | 1 Stelle |
| [recovery.review.pre](content.md) | filter | 1 Stelle |
| [recovery.submit.pre](content.md) | filter | 1 Stelle |
| [response.html](content.md) | filter | 1 Stelle |
| [response.minify](content.md) | filter | 1 Stelle |
| [robots.txt](content.md) | filter | 1 Stelle |
| [schedule.budget](content.md) | filter | 1 Stelle |
| [schedule.enqueued](content.md) | run | 1 Stelle |
| [schedule.handlers](content.md) | filter | 1 Stelle |
| [schedule.run.after](content.md) | run | 1 Stelle |
| [schedule.run.before](content.md) | run | 1 Stelle |
| [schedule.task.after](content.md) | run | 2 Stellen |
| [schedule.task.before](content.md) | run | 2 Stellen |
| [schedule.tasks](content.md) | filter | 1 Stelle |
| [sitemap.xml](content.md) | filter | 1 Stelle |
| [sudo.commands](content.md) | filter | 1 Stelle |
| [update.completed](content.md) | run | 1 Stelle |
| [update.preflight](content.md) | filter | 1 Stelle |
| [email.sending](notify.md) | filter | 1 Stelle |
| [email.sent](notify.md) | run | 1 Stelle |
| [notification.created](notify.md) | run | 1 Stelle |
