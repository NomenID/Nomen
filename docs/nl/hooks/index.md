# Hooks-referentie

De beschrijvingen van de hooks staan in `docs-internal/docmeta/hooks.json`; deze pagina wordt daaruit gegenereerd, samen met de aanroepspunten in de code. `--check` controleert in beide richtingen: hooks die niet in de code te vinden zijn, en hooks die wel in de code staan maar niet zijn aangemeld, leveren allebei een fout op.

| Hook | Type | Aanroepspunten |
|---|---|---|
| [auth.human_check](auth.md) | filter | 1 plaats |
| [auth.login.failed](auth.md) | run | 1 plaats |
| [auth.login.pre](auth.md) | filter | 1 plaats |
| [auth.notice](auth.md) | filter | 2 plaatsen |
| [auth.page](auth.md) | run | 3 plaatsen |
| [auth.register.pre](auth.md) | filter | 1 plaats |
| [user.avatar.changed](auth.md) | run | 1 plaats |
| [user.deleted](auth.md) | run | 2 plaatsen |
| [user.email.changed](auth.md) | run | 1 plaats |
| [user.login.succeeded](auth.md) | run | 1 plaats |
| [user.logout](auth.md) | run | 1 plaats |
| [user.password.change.pre](auth.md) | filter | 3 plaatsen |
| [user.password.changed](auth.md) | run | 3 plaatsen |
| [user.profile.changed](auth.md) | run | 1 plaats |
| [user.registered](auth.md) | run | 3 plaatsen |
| [oauth.authorize.approved](oauth.md) | run | 2 plaatsen |
| [oauth.authorize.quick](oauth.md) | filter | 1 plaats |
| [oauth.authorize.quick.settings](oauth.md) | filter | 1 plaats |
| [oauth.scopes](oauth.md) | filter | 1 plaats |
| [oauth.token.issued](oauth.md) | run | 2 plaatsen |
| [oauth.token.revoked](oauth.md) | run | 1 plaats |
| [oidc.claims](oauth.md) | filter | 1 plaats |
| [userinfo.claims](oauth.md) | filter | 1 plaats |
| [footer.html](render.md) | filter | 1 plaats |
| [footer.links](render.md) | filter | 1 plaats |
| [layout.body.end](render.md) | filter | extensiezijde |
| [layout.body.start](render.md) | filter | extensiezijde |
| [layout.head](render.md) | filter | extensiezijde |
| [meta.robots](render.md) | filter | 1 plaats |
| [meta.tags](render.md) | filter | 1 plaats |
| [nav.items](render.md) | filter | 1 plaats |
| [viewer.props](render.md) | filter | 1 plaats |
| [homepage.links](home.md) | filter | 1 plaats |
| [homepage.sections](home.md) | filter | 1 plaats |
| [admin.apps.detail](admin.md) | filter | 1 plaats |
| [admin.apps.list](admin.md) | filter | 1 plaats |
| [admin.dashboard.cards](admin.md) | filter | 1 plaats |
| [admin.dashboard.data](admin.md) | filter | 1 plaats |
| [admin.dashboard.news](admin.md) | filter | 1 plaats |
| [admin.dashboard.online](admin.md) | filter | 1 plaats |
| [admin.dashboard.recent_logs](admin.md) | filter | 1 plaats |
| [admin.dashboard.site](admin.md) | filter | 1 plaats |
| [admin.dashboard.stats](admin.md) | filter | 1 plaats |
| [admin.logs.rows](admin.md) | filter | 1 plaats |
| [admin.menu.items](admin.md) | filter | 1 plaats |
| [admin.mounts.list](admin.md) | filter | 1 plaats |
| [admin.permissions.grid](admin.md) | filter | 1 plaats |
| [admin.plugin.page.body](admin.md) | filter | 1 plaats |
| [admin.recovery.detail](admin.md) | filter | 1 plaats |
| [admin.settings.data](admin.md) | filter | 1 plaats |
| [admin.settings.saved](admin.md) | run | 1 plaats |
| [admin.shell.props](admin.md) | filter | 1 plaats |
| [admin.site_health.tests](admin.md) | filter | 1 plaats |
| [admin.user.created](admin.md) | run | 1 plaats |
| [admin.user.detail](admin.md) | filter | 1 plaats |
| [admin.user.groups_changed](admin.md) | run | 1 plaats |
| [admin.user.role_changed](admin.md) | run | 2 plaatsen |
| [admin.user.status_changed](admin.md) | run | 2 plaatsen |
| [admin.users.data](admin.md) | filter | 1 plaats |
| [admin.users.filters](admin.md) | filter | 1 plaats |
| [admin.users.query](admin.md) | filter | 1 plaats |
| [admin.users.rows](admin.md) | filter | 1 plaats |
| [admin.users.sorts](admin.md) | filter | 1 plaats |
| [request.before](lifecycle.md) | run | 1 plaats |
| [route.not_found](lifecycle.md) | run | 1 plaats |
| [activity.levels](content.md) | filter | 1 plaats |
| [api.request](content.md) | filter | 1 plaats |
| [api.response](content.md) | filter | 1 plaats |
| [api.siteinfo](content.md) | filter | 1 plaats |
| [bot.action](content.md) | filter | 1 plaats |
| [bot.action.approval](content.md) | filter | 2 plaatsen |
| [bot.approval.decide](content.md) | run | 1 plaats |
| [bot.approval.ttl](content.md) | filter | 1 plaats |
| [bot.clients](content.md) | filter | 1 plaats |
| [bot.event](content.md) | run | 1 plaats |
| [bot.key.create](content.md) | filter | 1 plaats |
| [bot.key.created](content.md) | run | 1 plaats |
| [bot.key.deleted](content.md) | run | 1 plaats |
| [bot.key.revoked](content.md) | run | 1 plaats |
| [bot.key.updated](content.md) | run | 1 plaats |
| [bot.resource.allowed](content.md) | filter | 1 plaats |
| [bot.resources](content.md) | filter | 1 plaats |
| [bot.scopes](content.md) | filter | 1 plaats |
| [bot.verify](content.md) | filter | 1 plaats |
| [gate.check](content.md) | filter | 1 plaats |
| [http.headers](content.md) | filter | 1 plaats |
| [login.methods](content.md) | filter | 1 plaats |
| [nomencode.cache.key](content.md) | filter | 1 plaats |
| [nomencode.cache.ttl](content.md) | filter | 1 plaats |
| [nomencode.directives](content.md) | filter | 1 plaats |
| [nomencode.functions](content.md) | filter | 1 plaats |
| [nomencode.link](content.md) | filter | 1 plaats |
| [nomencode.link.cache.key](content.md) | filter | 1 plaats |
| [nomencode.link.cache.ttl](content.md) | filter | 1 plaats |
| [nomencode.parse](content.md) | filter | 1 plaats |
| [nomencode.render](content.md) | filter | 1 plaats |
| [nomencode.render.cache.key](content.md) | filter | 1 plaats |
| [nomencode.render.cache.ttl](content.md) | filter | 1 plaats |
| [nomencode.tags](content.md) | filter | 1 plaats |
| [nomencode.template](content.md) | filter | 1 plaats |
| [nomencode.template.signature](content.md) | filter | 1 plaats |
| [pages.admin.editor.extras](content.md) | filter | extensiezijde |
| [pages.content.before_save](content.md) | filter | extensiezijde |
| [pages.content.deleted](content.md) | run | extensiezijde |
| [pages.content.saved](content.md) | run | extensiezijde |
| [plugin.disabled](content.md) | run | 1 plaats |
| [plugin.enabled](content.md) | run | 1 plaats |
| [plugin.installed](content.md) | run | 1 plaats |
| [plugin.settings.saved](content.md) | run | 1 plaats |
| [plugin.uninstalled](content.md) | run | 1 plaats |
| [plugin.upgraded](content.md) | run | 1 plaats |
| [recovery.review.pre](content.md) | filter | 1 plaats |
| [recovery.submit.pre](content.md) | filter | 1 plaats |
| [response.html](content.md) | filter | 1 plaats |
| [response.minify](content.md) | filter | 1 plaats |
| [robots.txt](content.md) | filter | 1 plaats |
| [schedule.budget](content.md) | filter | 1 plaats |
| [schedule.enqueued](content.md) | run | 1 plaats |
| [schedule.handlers](content.md) | filter | 1 plaats |
| [schedule.run.after](content.md) | run | 1 plaats |
| [schedule.run.before](content.md) | run | 1 plaats |
| [schedule.task.after](content.md) | run | 2 plaatsen |
| [schedule.task.before](content.md) | run | 2 plaatsen |
| [schedule.tasks](content.md) | filter | 1 plaats |
| [sitemap.xml](content.md) | filter | 1 plaats |
| [sudo.commands](content.md) | filter | 1 plaats |
| [update.completed](content.md) | run | 1 plaats |
| [update.preflight](content.md) | filter | 1 plaats |
| [email.sending](notify.md) | filter | 1 plaats |
| [email.sent](notify.md) | run | 1 plaats |
| [notification.created](notify.md) | run | 1 plaats |
