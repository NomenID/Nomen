# Referencia de hooks

Las descripciones de los hooks están escritas en `docs-internal/docmeta/hooks.json`; esta página se genera a partir de ese archivo y de los puntos de activación del código. `--check` verifica en ambas direcciones: los hooks que no se encuentran en el código y los hooks que existen en el código pero no están registrados se reportan ambos como errores.

| Hook | Tipo | Punto de activación |
|---|---|---|
| [auth.human_check](auth.md) | filter | 1 lugar |
| [auth.login.failed](auth.md) | run | 1 lugar |
| [auth.login.pre](auth.md) | filter | 1 lugar |
| [auth.notice](auth.md) | filter | 2 lugares |
| [auth.page](auth.md) | run | 3 lugares |
| [auth.register.pre](auth.md) | filter | 1 lugar |
| [user.avatar.changed](auth.md) | run | 1 lugar |
| [user.deleted](auth.md) | run | 2 lugares |
| [user.email.changed](auth.md) | run | 1 lugar |
| [user.login.succeeded](auth.md) | run | 1 lugar |
| [user.logout](auth.md) | run | 1 lugar |
| [user.password.change.pre](auth.md) | filter | 3 lugares |
| [user.password.changed](auth.md) | run | 3 lugares |
| [user.profile.changed](auth.md) | run | 1 lugar |
| [user.registered](auth.md) | run | 3 lugares |
| [oauth.authorize.approved](oauth.md) | run | 2 lugares |
| [oauth.authorize.quick](oauth.md) | filter | 1 lugar |
| [oauth.authorize.quick.settings](oauth.md) | filter | 1 lugar |
| [oauth.scopes](oauth.md) | filter | 1 lugar |
| [oauth.token.issued](oauth.md) | run | 2 lugares |
| [oauth.token.revoked](oauth.md) | run | 1 lugar |
| [oidc.claims](oauth.md) | filter | 1 lugar |
| [userinfo.claims](oauth.md) | filter | 1 lugar |
| [footer.html](render.md) | filter | 1 lugar |
| [footer.links](render.md) | filter | 1 lugar |
| [layout.body.end](render.md) | filter | lado de extensión |
| [layout.body.start](render.md) | filter | lado de extensión |
| [layout.head](render.md) | filter | lado de extensión |
| [meta.robots](render.md) | filter | 1 lugar |
| [meta.tags](render.md) | filter | 1 lugar |
| [nav.items](render.md) | filter | 1 lugar |
| [viewer.props](render.md) | filter | 1 lugar |
| [homepage.links](home.md) | filter | 1 lugar |
| [homepage.sections](home.md) | filter | 1 lugar |
| [admin.apps.detail](admin.md) | filter | 1 lugar |
| [admin.apps.list](admin.md) | filter | 1 lugar |
| [admin.dashboard.cards](admin.md) | filter | 1 lugar |
| [admin.dashboard.data](admin.md) | filter | 1 lugar |
| [admin.dashboard.news](admin.md) | filter | 1 lugar |
| [admin.dashboard.online](admin.md) | filter | 1 lugar |
| [admin.dashboard.recent_logs](admin.md) | filter | 1 lugar |
| [admin.dashboard.site](admin.md) | filter | 1 lugar |
| [admin.dashboard.stats](admin.md) | filter | 1 lugar |
| [admin.logs.rows](admin.md) | filter | 1 lugar |
| [admin.menu.items](admin.md) | filter | 1 lugar |
| [admin.mounts.list](admin.md) | filter | 1 lugar |
| [admin.permissions.grid](admin.md) | filter | 1 lugar |
| [admin.plugin.page.body](admin.md) | filter | 1 lugar |
| [admin.recovery.detail](admin.md) | filter | 1 lugar |
| [admin.settings.data](admin.md) | filter | 1 lugar |
| [admin.settings.saved](admin.md) | run | 1 lugar |
| [admin.shell.props](admin.md) | filter | 1 lugar |
| [admin.site_health.tests](admin.md) | filter | 1 lugar |
| [admin.user.created](admin.md) | run | 1 lugar |
| [admin.user.detail](admin.md) | filter | 1 lugar |
| [admin.user.groups_changed](admin.md) | run | 1 lugar |
| [admin.user.role_changed](admin.md) | run | 2 lugares |
| [admin.user.status_changed](admin.md) | run | 2 lugares |
| [admin.users.data](admin.md) | filter | 1 lugar |
| [admin.users.filters](admin.md) | filter | 1 lugar |
| [admin.users.query](admin.md) | filter | 1 lugar |
| [admin.users.rows](admin.md) | filter | 1 lugar |
| [admin.users.sorts](admin.md) | filter | 1 lugar |
| [request.before](lifecycle.md) | run | 1 lugar |
| [route.not_found](lifecycle.md) | run | 1 lugar |
| [activity.levels](content.md) | filter | 1 lugar |
| [api.request](content.md) | filter | 1 lugar |
| [api.response](content.md) | filter | 1 lugar |
| [api.siteinfo](content.md) | filter | 1 lugar |
| [bot.action](content.md) | filter | 1 lugar |
| [bot.action.approval](content.md) | filter | 2 lugares |
| [bot.approval.decide](content.md) | run | 1 lugar |
| [bot.approval.ttl](content.md) | filter | 1 lugar |
| [bot.clients](content.md) | filter | 1 lugar |
| [bot.event](content.md) | run | 1 lugar |
| [bot.key.create](content.md) | filter | 1 lugar |
| [bot.key.created](content.md) | run | 1 lugar |
| [bot.key.deleted](content.md) | run | 1 lugar |
| [bot.key.revoked](content.md) | run | 1 lugar |
| [bot.key.updated](content.md) | run | 1 lugar |
| [bot.resource.allowed](content.md) | filter | 1 lugar |
| [bot.resources](content.md) | filter | 1 lugar |
| [bot.scopes](content.md) | filter | 1 lugar |
| [bot.verify](content.md) | filter | 1 lugar |
| [gate.check](content.md) | filter | 1 lugar |
| [http.headers](content.md) | filter | 1 lugar |
| [login.methods](content.md) | filter | 1 lugar |
| [nomencode.cache.key](content.md) | filter | 1 lugar |
| [nomencode.cache.ttl](content.md) | filter | 1 lugar |
| [nomencode.directives](content.md) | filter | 1 lugar |
| [nomencode.functions](content.md) | filter | 1 lugar |
| [nomencode.link](content.md) | filter | 1 lugar |
| [nomencode.link.cache.key](content.md) | filter | 1 lugar |
| [nomencode.link.cache.ttl](content.md) | filter | 1 lugar |
| [nomencode.parse](content.md) | filter | 1 lugar |
| [nomencode.render](content.md) | filter | 1 lugar |
| [nomencode.render.cache.key](content.md) | filter | 1 lugar |
| [nomencode.render.cache.ttl](content.md) | filter | 1 lugar |
| [nomencode.tags](content.md) | filter | 1 lugar |
| [nomencode.template](content.md) | filter | 1 lugar |
| [nomencode.template.signature](content.md) | filter | 1 lugar |
| [pages.admin.editor.extras](content.md) | filter | lado de extensión |
| [pages.content.before_save](content.md) | filter | lado de extensión |
| [pages.content.deleted](content.md) | run | lado de extensión |
| [pages.content.saved](content.md) | run | lado de extensión |
| [plugin.disabled](content.md) | run | 1 lugar |
| [plugin.enabled](content.md) | run | 1 lugar |
| [plugin.installed](content.md) | run | 1 lugar |
| [plugin.settings.saved](content.md) | run | 1 lugar |
| [plugin.uninstalled](content.md) | run | 1 lugar |
| [plugin.upgraded](content.md) | run | 1 lugar |
| [recovery.review.pre](content.md) | filter | 1 lugar |
| [recovery.submit.pre](content.md) | filter | 1 lugar |
| [response.html](content.md) | filter | 1 lugar |
| [response.minify](content.md) | filter | 1 lugar |
| [robots.txt](content.md) | filter | 1 lugar |
| [schedule.budget](content.md) | filter | 1 lugar |
| [schedule.enqueued](content.md) | run | 1 lugar |
| [schedule.handlers](content.md) | filter | 1 lugar |
| [schedule.run.after](content.md) | run | 1 lugar |
| [schedule.run.before](content.md) | run | 1 lugar |
| [schedule.task.after](content.md) | run | 2 lugares |
| [schedule.task.before](content.md) | run | 2 lugares |
| [schedule.tasks](content.md) | filter | 1 lugar |
| [sitemap.xml](content.md) | filter | 1 lugar |
| [sudo.commands](content.md) | filter | 1 lugar |
| [update.completed](content.md) | run | 1 lugar |
| [update.preflight](content.md) | filter | 1 lugar |
| [email.sending](notify.md) | filter | 1 lugar |
| [email.sent](notify.md) | run | 1 lugar |
| [notification.created](notify.md) | run | 1 lugar |
