# 钩子参考

钩子的说明写在 `docs-internal/docmeta/hooks.json`，本页由它和代码里的触发点一起生成。`--check` 会双向核对：代码里查不到的钩子、以及代码里有但没登记钩子的，都会报错。

| 钩子 | 类型 | 触发点 |
|---|---|---|
| [auth.human_check](auth.md) | filter | 1 处 |
| [auth.login.failed](auth.md) | run | 1 处 |
| [auth.login.pre](auth.md) | filter | 1 处 |
| [auth.notice](auth.md) | filter | 2 处 |
| [auth.page](auth.md) | run | 3 处 |
| [auth.register.pre](auth.md) | filter | 1 处 |
| [user.avatar.changed](auth.md) | run | 1 处 |
| [user.deleted](auth.md) | run | 2 处 |
| [user.email.changed](auth.md) | run | 1 处 |
| [user.login.succeeded](auth.md) | run | 1 处 |
| [user.logout](auth.md) | run | 1 处 |
| [user.password.change.pre](auth.md) | filter | 3 处 |
| [user.password.changed](auth.md) | run | 3 处 |
| [user.profile.changed](auth.md) | run | 1 处 |
| [user.registered](auth.md) | run | 3 处 |
| [oauth.authorize.approved](oauth.md) | run | 2 处 |
| [oauth.authorize.quick](oauth.md) | filter | 1 处 |
| [oauth.authorize.quick.settings](oauth.md) | filter | 1 处 |
| [oauth.scopes](oauth.md) | filter | 1 处 |
| [oauth.token.issued](oauth.md) | run | 2 处 |
| [oauth.token.revoked](oauth.md) | run | 1 处 |
| [oidc.claims](oauth.md) | filter | 1 处 |
| [userinfo.claims](oauth.md) | filter | 1 处 |
| [footer.html](render.md) | filter | 1 处 |
| [footer.links](render.md) | filter | 1 处 |
| [layout.body.end](render.md) | filter | 扩展侧 |
| [layout.body.start](render.md) | filter | 扩展侧 |
| [layout.head](render.md) | filter | 扩展侧 |
| [meta.robots](render.md) | filter | 1 处 |
| [meta.tags](render.md) | filter | 1 处 |
| [nav.items](render.md) | filter | 1 处 |
| [viewer.props](render.md) | filter | 1 处 |
| [homepage.links](home.md) | filter | 1 处 |
| [homepage.sections](home.md) | filter | 1 处 |
| [admin.apps.detail](admin.md) | filter | 1 处 |
| [admin.apps.list](admin.md) | filter | 1 处 |
| [admin.dashboard.cards](admin.md) | filter | 1 处 |
| [admin.dashboard.data](admin.md) | filter | 1 处 |
| [admin.dashboard.news](admin.md) | filter | 1 处 |
| [admin.dashboard.online](admin.md) | filter | 1 处 |
| [admin.dashboard.recent_logs](admin.md) | filter | 1 处 |
| [admin.dashboard.site](admin.md) | filter | 1 处 |
| [admin.dashboard.stats](admin.md) | filter | 1 处 |
| [admin.logs.rows](admin.md) | filter | 1 处 |
| [admin.menu.items](admin.md) | filter | 1 处 |
| [admin.mounts.list](admin.md) | filter | 1 处 |
| [admin.permissions.grid](admin.md) | filter | 1 处 |
| [admin.plugin.page.body](admin.md) | filter | 1 处 |
| [admin.recovery.detail](admin.md) | filter | 1 处 |
| [admin.settings.data](admin.md) | filter | 1 处 |
| [admin.settings.saved](admin.md) | run | 1 处 |
| [admin.shell.props](admin.md) | filter | 1 处 |
| [admin.site_health.tests](admin.md) | filter | 1 处 |
| [admin.user.created](admin.md) | run | 1 处 |
| [admin.user.detail](admin.md) | filter | 1 处 |
| [admin.user.groups_changed](admin.md) | run | 1 处 |
| [admin.user.role_changed](admin.md) | run | 2 处 |
| [admin.user.status_changed](admin.md) | run | 2 处 |
| [admin.users.data](admin.md) | filter | 1 处 |
| [admin.users.filters](admin.md) | filter | 1 处 |
| [admin.users.query](admin.md) | filter | 1 处 |
| [admin.users.rows](admin.md) | filter | 1 处 |
| [admin.users.sorts](admin.md) | filter | 1 处 |
| [request.before](lifecycle.md) | run | 1 处 |
| [route.not_found](lifecycle.md) | run | 1 处 |
| [activity.levels](content.md) | filter | 1 处 |
| [api.request](content.md) | filter | 1 处 |
| [api.response](content.md) | filter | 1 处 |
| [api.siteinfo](content.md) | filter | 1 处 |
| [bot.action](content.md) | filter | 1 处 |
| [bot.action.approval](content.md) | filter | 2 处 |
| [bot.approval.decide](content.md) | run | 1 处 |
| [bot.approval.ttl](content.md) | filter | 1 处 |
| [bot.clients](content.md) | filter | 1 处 |
| [bot.event](content.md) | run | 1 处 |
| [bot.key.create](content.md) | filter | 1 处 |
| [bot.key.created](content.md) | run | 1 处 |
| [bot.key.deleted](content.md) | run | 1 处 |
| [bot.key.revoked](content.md) | run | 1 处 |
| [bot.key.updated](content.md) | run | 1 处 |
| [bot.resource.allowed](content.md) | filter | 1 处 |
| [bot.resources](content.md) | filter | 1 处 |
| [bot.scopes](content.md) | filter | 1 处 |
| [bot.verify](content.md) | filter | 1 处 |
| [gate.check](content.md) | filter | 1 处 |
| [http.headers](content.md) | filter | 1 处 |
| [login.methods](content.md) | filter | 1 处 |
| [nomencode.cache.key](content.md) | filter | 1 处 |
| [nomencode.cache.ttl](content.md) | filter | 1 处 |
| [nomencode.directives](content.md) | filter | 1 处 |
| [nomencode.functions](content.md) | filter | 1 处 |
| [nomencode.link](content.md) | filter | 1 处 |
| [nomencode.link.cache.key](content.md) | filter | 1 处 |
| [nomencode.link.cache.ttl](content.md) | filter | 1 处 |
| [nomencode.parse](content.md) | filter | 1 处 |
| [nomencode.render](content.md) | filter | 1 处 |
| [nomencode.render.cache.key](content.md) | filter | 1 处 |
| [nomencode.render.cache.ttl](content.md) | filter | 1 处 |
| [nomencode.tags](content.md) | filter | 1 处 |
| [nomencode.template](content.md) | filter | 1 处 |
| [nomencode.template.signature](content.md) | filter | 1 处 |
| [pages.admin.editor.extras](content.md) | filter | 扩展侧 |
| [pages.content.before_save](content.md) | filter | 扩展侧 |
| [pages.content.deleted](content.md) | run | 扩展侧 |
| [pages.content.saved](content.md) | run | 扩展侧 |
| [plugin.disabled](content.md) | run | 1 处 |
| [plugin.enabled](content.md) | run | 1 处 |
| [plugin.installed](content.md) | run | 1 处 |
| [plugin.settings.saved](content.md) | run | 1 处 |
| [plugin.uninstalled](content.md) | run | 1 处 |
| [plugin.upgraded](content.md) | run | 1 处 |
| [recovery.review.pre](content.md) | filter | 1 处 |
| [recovery.submit.pre](content.md) | filter | 1 处 |
| [response.html](content.md) | filter | 1 处 |
| [response.minify](content.md) | filter | 1 处 |
| [robots.txt](content.md) | filter | 1 处 |
| [schedule.budget](content.md) | filter | 1 处 |
| [schedule.enqueued](content.md) | run | 1 处 |
| [schedule.handlers](content.md) | filter | 1 处 |
| [schedule.run.after](content.md) | run | 1 处 |
| [schedule.run.before](content.md) | run | 1 处 |
| [schedule.task.after](content.md) | run | 2 处 |
| [schedule.task.before](content.md) | run | 2 处 |
| [schedule.tasks](content.md) | filter | 1 处 |
| [sitemap.xml](content.md) | filter | 1 处 |
| [sudo.commands](content.md) | filter | 1 处 |
| [update.completed](content.md) | run | 1 处 |
| [update.preflight](content.md) | filter | 1 处 |
| [email.sending](notify.md) | filter | 1 处 |
| [email.sent](notify.md) | run | 1 处 |
| [notification.created](notify.md) | run | 1 处 |
