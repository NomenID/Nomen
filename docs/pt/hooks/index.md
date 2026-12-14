# Referência de hooks

As descrições dos hooks ficam em `docs-internal/docmeta/hooks.json`; esta página é gerada a partir desse arquivo, junto com os pontos de chamada no código. O `--check` verifica nos dois sentidos: hooks não encontrados no código e hooks presentes no código, mas não registrados — ambos geram erro.

| Hook | Tipo | Pontos de chamada |
|---|---|---|
| [auth.human_check](auth.md) | filter | 1 ponto |
| [auth.login.failed](auth.md) | run | 1 ponto |
| [auth.login.pre](auth.md) | filter | 1 ponto |
| [auth.notice](auth.md) | filter | 2 pontos |
| [auth.page](auth.md) | run | 3 pontos |
| [auth.register.pre](auth.md) | filter | 1 ponto |
| [user.avatar.changed](auth.md) | run | 1 ponto |
| [user.deleted](auth.md) | run | 2 pontos |
| [user.email.changed](auth.md) | run | 1 ponto |
| [user.login.succeeded](auth.md) | run | 1 ponto |
| [user.logout](auth.md) | run | 1 ponto |
| [user.password.change.pre](auth.md) | filter | 3 pontos |
| [user.password.changed](auth.md) | run | 3 pontos |
| [user.profile.changed](auth.md) | run | 1 ponto |
| [user.registered](auth.md) | run | 3 pontos |
| [oauth.authorize.approved](oauth.md) | run | 2 pontos |
| [oauth.authorize.quick](oauth.md) | filter | 1 ponto |
| [oauth.authorize.quick.settings](oauth.md) | filter | 1 ponto |
| [oauth.scopes](oauth.md) | filter | 1 ponto |
| [oauth.token.issued](oauth.md) | run | 2 pontos |
| [oauth.token.revoked](oauth.md) | run | 1 ponto |
| [oidc.claims](oauth.md) | filter | 1 ponto |
| [userinfo.claims](oauth.md) | filter | 1 ponto |
| [footer.html](render.md) | filter | 1 ponto |
| [footer.links](render.md) | filter | 1 ponto |
| [layout.body.end](render.md) | filter | lado da extensão |
| [layout.body.start](render.md) | filter | lado da extensão |
| [layout.head](render.md) | filter | lado da extensão |
| [meta.robots](render.md) | filter | 1 ponto |
| [meta.tags](render.md) | filter | 1 ponto |
| [nav.items](render.md) | filter | 1 ponto |
| [viewer.props](render.md) | filter | 1 ponto |
| [homepage.links](home.md) | filter | 1 ponto |
| [homepage.sections](home.md) | filter | 1 ponto |
| [admin.apps.detail](admin.md) | filter | 1 ponto |
| [admin.apps.list](admin.md) | filter | 1 ponto |
| [admin.dashboard.cards](admin.md) | filter | 1 ponto |
| [admin.dashboard.data](admin.md) | filter | 1 ponto |
| [admin.dashboard.news](admin.md) | filter | 1 ponto |
| [admin.dashboard.online](admin.md) | filter | 1 ponto |
| [admin.dashboard.recent_logs](admin.md) | filter | 1 ponto |
| [admin.dashboard.site](admin.md) | filter | 1 ponto |
| [admin.dashboard.stats](admin.md) | filter | 1 ponto |
| [admin.logs.rows](admin.md) | filter | 1 ponto |
| [admin.menu.items](admin.md) | filter | 1 ponto |
| [admin.mounts.list](admin.md) | filter | 1 ponto |
| [admin.permissions.grid](admin.md) | filter | 1 ponto |
| [admin.plugin.page.body](admin.md) | filter | 1 ponto |
| [admin.recovery.detail](admin.md) | filter | 1 ponto |
| [admin.settings.data](admin.md) | filter | 1 ponto |
| [admin.settings.saved](admin.md) | run | 1 ponto |
| [admin.shell.props](admin.md) | filter | 1 ponto |
| [admin.site_health.tests](admin.md) | filter | 1 ponto |
| [admin.user.created](admin.md) | run | 1 ponto |
| [admin.user.detail](admin.md) | filter | 1 ponto |
| [admin.user.groups_changed](admin.md) | run | 1 ponto |
| [admin.user.role_changed](admin.md) | run | 2 pontos |
| [admin.user.status_changed](admin.md) | run | 2 pontos |
| [admin.users.data](admin.md) | filter | 1 ponto |
| [admin.users.filters](admin.md) | filter | 1 ponto |
| [admin.users.query](admin.md) | filter | 1 ponto |
| [admin.users.rows](admin.md) | filter | 1 ponto |
| [admin.users.sorts](admin.md) | filter | 1 ponto |
| [request.before](lifecycle.md) | run | 1 ponto |
| [route.not_found](lifecycle.md) | run | 1 ponto |
| [activity.levels](content.md) | filter | 1 ponto |
| [api.request](content.md) | filter | 1 ponto |
| [api.response](content.md) | filter | 1 ponto |
| [api.siteinfo](content.md) | filter | 1 ponto |
| [bot.action](content.md) | filter | 1 ponto |
| [bot.action.approval](content.md) | filter | 2 pontos |
| [bot.approval.decide](content.md) | run | 1 ponto |
| [bot.approval.ttl](content.md) | filter | 1 ponto |
| [bot.clients](content.md) | filter | 1 ponto |
| [bot.event](content.md) | run | 1 ponto |
| [bot.key.create](content.md) | filter | 1 ponto |
| [bot.key.created](content.md) | run | 1 ponto |
| [bot.key.deleted](content.md) | run | 1 ponto |
| [bot.key.revoked](content.md) | run | 1 ponto |
| [bot.key.updated](content.md) | run | 1 ponto |
| [bot.resource.allowed](content.md) | filter | 1 ponto |
| [bot.resources](content.md) | filter | 1 ponto |
| [bot.scopes](content.md) | filter | 1 ponto |
| [bot.verify](content.md) | filter | 1 ponto |
| [gate.check](content.md) | filter | 1 ponto |
| [http.headers](content.md) | filter | 1 ponto |
| [login.methods](content.md) | filter | 1 ponto |
| [nomencode.cache.key](content.md) | filter | 1 ponto |
| [nomencode.cache.ttl](content.md) | filter | 1 ponto |
| [nomencode.directives](content.md) | filter | 1 ponto |
| [nomencode.functions](content.md) | filter | 1 ponto |
| [nomencode.link](content.md) | filter | 1 ponto |
| [nomencode.link.cache.key](content.md) | filter | 1 ponto |
| [nomencode.link.cache.ttl](content.md) | filter | 1 ponto |
| [nomencode.parse](content.md) | filter | 1 ponto |
| [nomencode.render](content.md) | filter | 1 ponto |
| [nomencode.render.cache.key](content.md) | filter | 1 ponto |
| [nomencode.render.cache.ttl](content.md) | filter | 1 ponto |
| [nomencode.tags](content.md) | filter | 1 ponto |
| [nomencode.template](content.md) | filter | 1 ponto |
| [nomencode.template.signature](content.md) | filter | 1 ponto |
| [pages.admin.editor.extras](content.md) | filter | lado da extensão |
| [pages.content.before_save](content.md) | filter | lado da extensão |
| [pages.content.deleted](content.md) | run | lado da extensão |
| [pages.content.saved](content.md) | run | lado da extensão |
| [plugin.disabled](content.md) | run | 1 ponto |
| [plugin.enabled](content.md) | run | 1 ponto |
| [plugin.installed](content.md) | run | 1 ponto |
| [plugin.settings.saved](content.md) | run | 1 ponto |
| [plugin.uninstalled](content.md) | run | 1 ponto |
| [plugin.upgraded](content.md) | run | 1 ponto |
| [recovery.review.pre](content.md) | filter | 1 ponto |
| [recovery.submit.pre](content.md) | filter | 1 ponto |
| [response.html](content.md) | filter | 1 ponto |
| [response.minify](content.md) | filter | 1 ponto |
| [robots.txt](content.md) | filter | 1 ponto |
| [schedule.budget](content.md) | filter | 1 ponto |
| [schedule.enqueued](content.md) | run | 1 ponto |
| [schedule.handlers](content.md) | filter | 1 ponto |
| [schedule.run.after](content.md) | run | 1 ponto |
| [schedule.run.before](content.md) | run | 1 ponto |
| [schedule.task.after](content.md) | run | 2 pontos |
| [schedule.task.before](content.md) | run | 2 pontos |
| [schedule.tasks](content.md) | filter | 1 ponto |
| [sitemap.xml](content.md) | filter | 1 ponto |
| [sudo.commands](content.md) | filter | 1 ponto |
| [update.completed](content.md) | run | 1 ponto |
| [update.preflight](content.md) | filter | 1 ponto |
| [email.sending](notify.md) | filter | 1 ponto |
| [email.sent](notify.md) | run | 1 ponto |
| [notification.created](notify.md) | run | 1 ponto |
