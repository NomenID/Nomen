# フックリファレンス

フックの説明は `docs-internal/docmeta/hooks.json` に書かれており、このページはそのファイルとコード内のトリガーポイントから生成されます。`--check` は双方向で照合します。コード内に見つからないフックと、コード内には存在するが登録されていないフックは、どちらもエラーとして報告されます。

| フック | 種類 | トリガーポイント |
|---|---|---|
| [auth.human_check](auth.md) | filter | 1 箇所 |
| [auth.login.failed](auth.md) | run | 1 箇所 |
| [auth.login.pre](auth.md) | filter | 1 箇所 |
| [auth.notice](auth.md) | filter | 2 箇所 |
| [auth.page](auth.md) | run | 3 箇所 |
| [auth.register.pre](auth.md) | filter | 1 箇所 |
| [user.avatar.changed](auth.md) | run | 1 箇所 |
| [user.deleted](auth.md) | run | 2 箇所 |
| [user.email.changed](auth.md) | run | 1 箇所 |
| [user.login.succeeded](auth.md) | run | 1 箇所 |
| [user.logout](auth.md) | run | 1 箇所 |
| [user.password.change.pre](auth.md) | filter | 3 箇所 |
| [user.password.changed](auth.md) | run | 3 箇所 |
| [user.profile.changed](auth.md) | run | 1 箇所 |
| [user.registered](auth.md) | run | 3 箇所 |
| [oauth.authorize.approved](oauth.md) | run | 2 箇所 |
| [oauth.authorize.quick](oauth.md) | filter | 1 箇所 |
| [oauth.authorize.quick.settings](oauth.md) | filter | 1 箇所 |
| [oauth.scopes](oauth.md) | filter | 1 箇所 |
| [oauth.token.issued](oauth.md) | run | 2 箇所 |
| [oauth.token.revoked](oauth.md) | run | 1 箇所 |
| [oidc.claims](oauth.md) | filter | 1 箇所 |
| [userinfo.claims](oauth.md) | filter | 1 箇所 |
| [footer.html](render.md) | filter | 1 箇所 |
| [footer.links](render.md) | filter | 1 箇所 |
| [layout.body.end](render.md) | filter | 拡張側 |
| [layout.body.start](render.md) | filter | 拡張側 |
| [layout.head](render.md) | filter | 拡張側 |
| [meta.robots](render.md) | filter | 1 箇所 |
| [meta.tags](render.md) | filter | 1 箇所 |
| [nav.items](render.md) | filter | 1 箇所 |
| [viewer.props](render.md) | filter | 1 箇所 |
| [homepage.links](home.md) | filter | 1 箇所 |
| [homepage.sections](home.md) | filter | 1 箇所 |
| [admin.apps.detail](admin.md) | filter | 1 箇所 |
| [admin.apps.list](admin.md) | filter | 1 箇所 |
| [admin.dashboard.cards](admin.md) | filter | 1 箇所 |
| [admin.dashboard.data](admin.md) | filter | 1 箇所 |
| [admin.dashboard.news](admin.md) | filter | 1 箇所 |
| [admin.dashboard.online](admin.md) | filter | 1 箇所 |
| [admin.dashboard.recent_logs](admin.md) | filter | 1 箇所 |
| [admin.dashboard.site](admin.md) | filter | 1 箇所 |
| [admin.dashboard.stats](admin.md) | filter | 1 箇所 |
| [admin.logs.rows](admin.md) | filter | 1 箇所 |
| [admin.menu.items](admin.md) | filter | 1 箇所 |
| [admin.mounts.list](admin.md) | filter | 1 箇所 |
| [admin.permissions.grid](admin.md) | filter | 1 箇所 |
| [admin.plugin.page.body](admin.md) | filter | 1 箇所 |
| [admin.recovery.detail](admin.md) | filter | 1 箇所 |
| [admin.settings.data](admin.md) | filter | 1 箇所 |
| [admin.settings.saved](admin.md) | run | 1 箇所 |
| [admin.shell.props](admin.md) | filter | 1 箇所 |
| [admin.site_health.tests](admin.md) | filter | 1 箇所 |
| [admin.user.created](admin.md) | run | 1 箇所 |
| [admin.user.detail](admin.md) | filter | 1 箇所 |
| [admin.user.groups_changed](admin.md) | run | 1 箇所 |
| [admin.user.role_changed](admin.md) | run | 2 箇所 |
| [admin.user.status_changed](admin.md) | run | 2 箇所 |
| [admin.users.data](admin.md) | filter | 1 箇所 |
| [admin.users.filters](admin.md) | filter | 1 箇所 |
| [admin.users.query](admin.md) | filter | 1 箇所 |
| [admin.users.rows](admin.md) | filter | 1 箇所 |
| [admin.users.sorts](admin.md) | filter | 1 箇所 |
| [request.before](lifecycle.md) | run | 1 箇所 |
| [route.not_found](lifecycle.md) | run | 1 箇所 |
| [activity.levels](content.md) | filter | 1 箇所 |
| [api.request](content.md) | filter | 1 箇所 |
| [api.response](content.md) | filter | 1 箇所 |
| [api.siteinfo](content.md) | filter | 1 箇所 |
| [bot.action](content.md) | filter | 1 箇所 |
| [bot.action.approval](content.md) | filter | 2 箇所 |
| [bot.approval.decide](content.md) | run | 1 箇所 |
| [bot.approval.ttl](content.md) | filter | 1 箇所 |
| [bot.clients](content.md) | filter | 1 箇所 |
| [bot.event](content.md) | run | 1 箇所 |
| [bot.key.create](content.md) | filter | 1 箇所 |
| [bot.key.created](content.md) | run | 1 箇所 |
| [bot.key.deleted](content.md) | run | 1 箇所 |
| [bot.key.revoked](content.md) | run | 1 箇所 |
| [bot.key.updated](content.md) | run | 1 箇所 |
| [bot.resource.allowed](content.md) | filter | 1 箇所 |
| [bot.resources](content.md) | filter | 1 箇所 |
| [bot.scopes](content.md) | filter | 1 箇所 |
| [bot.verify](content.md) | filter | 1 箇所 |
| [gate.check](content.md) | filter | 1 箇所 |
| [http.headers](content.md) | filter | 1 箇所 |
| [login.methods](content.md) | filter | 1 箇所 |
| [nomencode.cache.key](content.md) | filter | 1 箇所 |
| [nomencode.cache.ttl](content.md) | filter | 1 箇所 |
| [nomencode.directives](content.md) | filter | 1 箇所 |
| [nomencode.functions](content.md) | filter | 1 箇所 |
| [nomencode.link](content.md) | filter | 1 箇所 |
| [nomencode.link.cache.key](content.md) | filter | 1 箇所 |
| [nomencode.link.cache.ttl](content.md) | filter | 1 箇所 |
| [nomencode.parse](content.md) | filter | 1 箇所 |
| [nomencode.render](content.md) | filter | 1 箇所 |
| [nomencode.render.cache.key](content.md) | filter | 1 箇所 |
| [nomencode.render.cache.ttl](content.md) | filter | 1 箇所 |
| [nomencode.tags](content.md) | filter | 1 箇所 |
| [nomencode.template](content.md) | filter | 1 箇所 |
| [nomencode.template.signature](content.md) | filter | 1 箇所 |
| [pages.admin.editor.extras](content.md) | filter | 拡張側 |
| [pages.content.before_save](content.md) | filter | 拡張側 |
| [pages.content.deleted](content.md) | run | 拡張側 |
| [pages.content.saved](content.md) | run | 拡張側 |
| [plugin.disabled](content.md) | run | 1 箇所 |
| [plugin.enabled](content.md) | run | 1 箇所 |
| [plugin.installed](content.md) | run | 1 箇所 |
| [plugin.settings.saved](content.md) | run | 1 箇所 |
| [plugin.uninstalled](content.md) | run | 1 箇所 |
| [plugin.upgraded](content.md) | run | 1 箇所 |
| [recovery.review.pre](content.md) | filter | 1 箇所 |
| [recovery.submit.pre](content.md) | filter | 1 箇所 |
| [response.html](content.md) | filter | 1 箇所 |
| [response.minify](content.md) | filter | 1 箇所 |
| [robots.txt](content.md) | filter | 1 箇所 |
| [schedule.budget](content.md) | filter | 1 箇所 |
| [schedule.enqueued](content.md) | run | 1 箇所 |
| [schedule.handlers](content.md) | filter | 1 箇所 |
| [schedule.run.after](content.md) | run | 1 箇所 |
| [schedule.run.before](content.md) | run | 1 箇所 |
| [schedule.task.after](content.md) | run | 2 箇所 |
| [schedule.task.before](content.md) | run | 2 箇所 |
| [schedule.tasks](content.md) | filter | 1 箇所 |
| [sitemap.xml](content.md) | filter | 1 箇所 |
| [sudo.commands](content.md) | filter | 1 箇所 |
| [update.completed](content.md) | run | 1 箇所 |
| [update.preflight](content.md) | filter | 1 箇所 |
| [email.sending](notify.md) | filter | 1 箇所 |
| [email.sent](notify.md) | run | 1 箇所 |
| [notification.created](notify.md) | run | 1 箇所 |
