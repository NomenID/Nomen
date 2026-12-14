# 鉤子參考

鉤子的說明寫在 `docs-internal/docmeta/hooks.json`，本頁由它和程式碼裡的觸發點一起產生。`--check` 會雙向核對：程式碼裡查不到的鉤子、以及程式碼裡有但沒登記鉤子的，都會報錯。

| 鉤子 | 類型 | 觸發點 |
|---|---|---|
| [auth.human_check](auth.md) | filter | 1 處 |
| [auth.login.failed](auth.md) | run | 1 處 |
| [auth.login.pre](auth.md) | filter | 1 處 |
| [auth.notice](auth.md) | filter | 2 處 |
| [auth.page](auth.md) | run | 3 處 |
| [auth.register.pre](auth.md) | filter | 1 處 |
| [user.avatar.changed](auth.md) | run | 1 處 |
| [user.deleted](auth.md) | run | 2 處 |
| [user.email.changed](auth.md) | run | 1 處 |
| [user.login.succeeded](auth.md) | run | 1 處 |
| [user.logout](auth.md) | run | 1 處 |
| [user.password.change.pre](auth.md) | filter | 3 處 |
| [user.password.changed](auth.md) | run | 3 處 |
| [user.profile.changed](auth.md) | run | 1 處 |
| [user.registered](auth.md) | run | 3 處 |
| [oauth.authorize.approved](oauth.md) | run | 2 處 |
| [oauth.authorize.quick](oauth.md) | filter | 1 處 |
| [oauth.authorize.quick.settings](oauth.md) | filter | 1 處 |
| [oauth.scopes](oauth.md) | filter | 1 處 |
| [oauth.token.issued](oauth.md) | run | 2 處 |
| [oauth.token.revoked](oauth.md) | run | 1 處 |
| [oidc.claims](oauth.md) | filter | 1 處 |
| [userinfo.claims](oauth.md) | filter | 1 處 |
| [footer.html](render.md) | filter | 1 處 |
| [footer.links](render.md) | filter | 1 處 |
| [layout.body.end](render.md) | filter | 擴充側 |
| [layout.body.start](render.md) | filter | 擴充側 |
| [layout.head](render.md) | filter | 擴充側 |
| [meta.robots](render.md) | filter | 1 處 |
| [meta.tags](render.md) | filter | 1 處 |
| [nav.items](render.md) | filter | 1 處 |
| [viewer.props](render.md) | filter | 1 處 |
| [homepage.links](home.md) | filter | 1 處 |
| [homepage.sections](home.md) | filter | 1 處 |
| [admin.apps.detail](admin.md) | filter | 1 處 |
| [admin.apps.list](admin.md) | filter | 1 處 |
| [admin.dashboard.cards](admin.md) | filter | 1 處 |
| [admin.dashboard.data](admin.md) | filter | 1 處 |
| [admin.dashboard.news](admin.md) | filter | 1 處 |
| [admin.dashboard.online](admin.md) | filter | 1 處 |
| [admin.dashboard.recent_logs](admin.md) | filter | 1 處 |
| [admin.dashboard.site](admin.md) | filter | 1 處 |
| [admin.dashboard.stats](admin.md) | filter | 1 處 |
| [admin.logs.rows](admin.md) | filter | 1 處 |
| [admin.menu.items](admin.md) | filter | 1 處 |
| [admin.mounts.list](admin.md) | filter | 1 處 |
| [admin.permissions.grid](admin.md) | filter | 1 處 |
| [admin.plugin.page.body](admin.md) | filter | 1 處 |
| [admin.recovery.detail](admin.md) | filter | 1 處 |
| [admin.settings.data](admin.md) | filter | 1 處 |
| [admin.settings.saved](admin.md) | run | 1 處 |
| [admin.shell.props](admin.md) | filter | 1 處 |
| [admin.site_health.tests](admin.md) | filter | 1 處 |
| [admin.user.created](admin.md) | run | 1 處 |
| [admin.user.detail](admin.md) | filter | 1 處 |
| [admin.user.groups_changed](admin.md) | run | 1 處 |
| [admin.user.role_changed](admin.md) | run | 2 處 |
| [admin.user.status_changed](admin.md) | run | 2 處 |
| [admin.users.data](admin.md) | filter | 1 處 |
| [admin.users.filters](admin.md) | filter | 1 處 |
| [admin.users.query](admin.md) | filter | 1 處 |
| [admin.users.rows](admin.md) | filter | 1 處 |
| [admin.users.sorts](admin.md) | filter | 1 處 |
| [request.before](lifecycle.md) | run | 1 處 |
| [route.not_found](lifecycle.md) | run | 1 處 |
| [activity.levels](content.md) | filter | 1 處 |
| [api.request](content.md) | filter | 1 處 |
| [api.response](content.md) | filter | 1 處 |
| [api.siteinfo](content.md) | filter | 1 處 |
| [bot.action](content.md) | filter | 1 處 |
| [bot.action.approval](content.md) | filter | 2 處 |
| [bot.approval.decide](content.md) | run | 1 處 |
| [bot.approval.ttl](content.md) | filter | 1 處 |
| [bot.clients](content.md) | filter | 1 處 |
| [bot.event](content.md) | run | 1 處 |
| [bot.key.create](content.md) | filter | 1 處 |
| [bot.key.created](content.md) | run | 1 處 |
| [bot.key.deleted](content.md) | run | 1 處 |
| [bot.key.revoked](content.md) | run | 1 處 |
| [bot.key.updated](content.md) | run | 1 處 |
| [bot.resource.allowed](content.md) | filter | 1 處 |
| [bot.resources](content.md) | filter | 1 處 |
| [bot.scopes](content.md) | filter | 1 處 |
| [bot.verify](content.md) | filter | 1 處 |
| [gate.check](content.md) | filter | 1 處 |
| [http.headers](content.md) | filter | 1 處 |
| [login.methods](content.md) | filter | 1 處 |
| [nomencode.cache.key](content.md) | filter | 1 處 |
| [nomencode.cache.ttl](content.md) | filter | 1 處 |
| [nomencode.directives](content.md) | filter | 1 處 |
| [nomencode.functions](content.md) | filter | 1 處 |
| [nomencode.link](content.md) | filter | 1 處 |
| [nomencode.link.cache.key](content.md) | filter | 1 處 |
| [nomencode.link.cache.ttl](content.md) | filter | 1 處 |
| [nomencode.parse](content.md) | filter | 1 處 |
| [nomencode.render](content.md) | filter | 1 處 |
| [nomencode.render.cache.key](content.md) | filter | 1 處 |
| [nomencode.render.cache.ttl](content.md) | filter | 1 處 |
| [nomencode.tags](content.md) | filter | 1 處 |
| [nomencode.template](content.md) | filter | 1 處 |
| [nomencode.template.signature](content.md) | filter | 1 處 |
| [pages.admin.editor.extras](content.md) | filter | 擴充側 |
| [pages.content.before_save](content.md) | filter | 擴充側 |
| [pages.content.deleted](content.md) | run | 擴充側 |
| [pages.content.saved](content.md) | run | 擴充側 |
| [plugin.disabled](content.md) | run | 1 處 |
| [plugin.enabled](content.md) | run | 1 處 |
| [plugin.installed](content.md) | run | 1 處 |
| [plugin.settings.saved](content.md) | run | 1 處 |
| [plugin.uninstalled](content.md) | run | 1 處 |
| [plugin.upgraded](content.md) | run | 1 處 |
| [recovery.review.pre](content.md) | filter | 1 處 |
| [recovery.submit.pre](content.md) | filter | 1 處 |
| [response.html](content.md) | filter | 1 處 |
| [response.minify](content.md) | filter | 1 處 |
| [robots.txt](content.md) | filter | 1 處 |
| [schedule.budget](content.md) | filter | 1 處 |
| [schedule.enqueued](content.md) | run | 1 處 |
| [schedule.handlers](content.md) | filter | 1 處 |
| [schedule.run.after](content.md) | run | 1 處 |
| [schedule.run.before](content.md) | run | 1 處 |
| [schedule.task.after](content.md) | run | 2 處 |
| [schedule.task.before](content.md) | run | 2 處 |
| [schedule.tasks](content.md) | filter | 1 處 |
| [sitemap.xml](content.md) | filter | 1 處 |
| [sudo.commands](content.md) | filter | 1 處 |
| [update.completed](content.md) | run | 1 處 |
| [update.preflight](content.md) | filter | 1 處 |
| [email.sending](notify.md) | filter | 1 處 |
| [email.sent](notify.md) | run | 1 處 |
| [notification.created](notify.md) | run | 1 處 |
