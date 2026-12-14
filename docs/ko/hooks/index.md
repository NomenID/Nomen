# 후크 참조

후크에 대한 설명은 `docs-internal/docmeta/hooks.json`에 작성되어 있으며, 이 페이지는 해당 파일과 코드의 트리거 지점에서 함께 생성됩니다. `--check`는 양방향으로 검증합니다. 코드에서 찾을 수 없는 후크와 코드에는 있지만 등록되지 않은 후크는 모두 오류로 보고됩니다.

| 후크 | 유형 | 트리거 지점 |
|---|---|---|
| [auth.human_check](auth.md) | filter | 1곳 |
| [auth.login.failed](auth.md) | run | 1곳 |
| [auth.login.pre](auth.md) | filter | 1곳 |
| [auth.notice](auth.md) | filter | 2곳 |
| [auth.page](auth.md) | run | 3곳 |
| [auth.register.pre](auth.md) | filter | 1곳 |
| [user.avatar.changed](auth.md) | run | 1곳 |
| [user.deleted](auth.md) | run | 2곳 |
| [user.email.changed](auth.md) | run | 1곳 |
| [user.login.succeeded](auth.md) | run | 1곳 |
| [user.logout](auth.md) | run | 1곳 |
| [user.password.change.pre](auth.md) | filter | 3곳 |
| [user.password.changed](auth.md) | run | 3곳 |
| [user.profile.changed](auth.md) | run | 1곳 |
| [user.registered](auth.md) | run | 3곳 |
| [oauth.authorize.approved](oauth.md) | run | 2곳 |
| [oauth.authorize.quick](oauth.md) | filter | 1곳 |
| [oauth.authorize.quick.settings](oauth.md) | filter | 1곳 |
| [oauth.scopes](oauth.md) | filter | 1곳 |
| [oauth.token.issued](oauth.md) | run | 2곳 |
| [oauth.token.revoked](oauth.md) | run | 1곳 |
| [oidc.claims](oauth.md) | filter | 1곳 |
| [userinfo.claims](oauth.md) | filter | 1곳 |
| [footer.html](render.md) | filter | 1곳 |
| [footer.links](render.md) | filter | 1곳 |
| [layout.body.end](render.md) | filter | 확장 측 |
| [layout.body.start](render.md) | filter | 확장 측 |
| [layout.head](render.md) | filter | 확장 측 |
| [meta.robots](render.md) | filter | 1곳 |
| [meta.tags](render.md) | filter | 1곳 |
| [nav.items](render.md) | filter | 1곳 |
| [viewer.props](render.md) | filter | 1곳 |
| [homepage.links](home.md) | filter | 1곳 |
| [homepage.sections](home.md) | filter | 1곳 |
| [admin.apps.detail](admin.md) | filter | 1곳 |
| [admin.apps.list](admin.md) | filter | 1곳 |
| [admin.dashboard.cards](admin.md) | filter | 1곳 |
| [admin.dashboard.data](admin.md) | filter | 1곳 |
| [admin.dashboard.news](admin.md) | filter | 1곳 |
| [admin.dashboard.online](admin.md) | filter | 1곳 |
| [admin.dashboard.recent_logs](admin.md) | filter | 1곳 |
| [admin.dashboard.site](admin.md) | filter | 1곳 |
| [admin.dashboard.stats](admin.md) | filter | 1곳 |
| [admin.logs.rows](admin.md) | filter | 1곳 |
| [admin.menu.items](admin.md) | filter | 1곳 |
| [admin.mounts.list](admin.md) | filter | 1곳 |
| [admin.permissions.grid](admin.md) | filter | 1곳 |
| [admin.plugin.page.body](admin.md) | filter | 1곳 |
| [admin.recovery.detail](admin.md) | filter | 1곳 |
| [admin.settings.data](admin.md) | filter | 1곳 |
| [admin.settings.saved](admin.md) | run | 1곳 |
| [admin.shell.props](admin.md) | filter | 1곳 |
| [admin.site_health.tests](admin.md) | filter | 1곳 |
| [admin.user.created](admin.md) | run | 1곳 |
| [admin.user.detail](admin.md) | filter | 1곳 |
| [admin.user.groups_changed](admin.md) | run | 1곳 |
| [admin.user.role_changed](admin.md) | run | 2곳 |
| [admin.user.status_changed](admin.md) | run | 2곳 |
| [admin.users.data](admin.md) | filter | 1곳 |
| [admin.users.filters](admin.md) | filter | 1곳 |
| [admin.users.query](admin.md) | filter | 1곳 |
| [admin.users.rows](admin.md) | filter | 1곳 |
| [admin.users.sorts](admin.md) | filter | 1곳 |
| [request.before](lifecycle.md) | run | 1곳 |
| [route.not_found](lifecycle.md) | run | 1곳 |
| [activity.levels](content.md) | filter | 1곳 |
| [api.request](content.md) | filter | 1곳 |
| [api.response](content.md) | filter | 1곳 |
| [api.siteinfo](content.md) | filter | 1곳 |
| [bot.action](content.md) | filter | 1곳 |
| [bot.action.approval](content.md) | filter | 2곳 |
| [bot.approval.decide](content.md) | run | 1곳 |
| [bot.approval.ttl](content.md) | filter | 1곳 |
| [bot.clients](content.md) | filter | 1곳 |
| [bot.event](content.md) | run | 1곳 |
| [bot.key.create](content.md) | filter | 1곳 |
| [bot.key.created](content.md) | run | 1곳 |
| [bot.key.deleted](content.md) | run | 1곳 |
| [bot.key.revoked](content.md) | run | 1곳 |
| [bot.key.updated](content.md) | run | 1곳 |
| [bot.resource.allowed](content.md) | filter | 1곳 |
| [bot.resources](content.md) | filter | 1곳 |
| [bot.scopes](content.md) | filter | 1곳 |
| [bot.verify](content.md) | filter | 1곳 |
| [gate.check](content.md) | filter | 1곳 |
| [http.headers](content.md) | filter | 1곳 |
| [login.methods](content.md) | filter | 1곳 |
| [nomencode.cache.key](content.md) | filter | 1곳 |
| [nomencode.cache.ttl](content.md) | filter | 1곳 |
| [nomencode.directives](content.md) | filter | 1곳 |
| [nomencode.functions](content.md) | filter | 1곳 |
| [nomencode.link](content.md) | filter | 1곳 |
| [nomencode.link.cache.key](content.md) | filter | 1곳 |
| [nomencode.link.cache.ttl](content.md) | filter | 1곳 |
| [nomencode.parse](content.md) | filter | 1곳 |
| [nomencode.render](content.md) | filter | 1곳 |
| [nomencode.render.cache.key](content.md) | filter | 1곳 |
| [nomencode.render.cache.ttl](content.md) | filter | 1곳 |
| [nomencode.tags](content.md) | filter | 1곳 |
| [nomencode.template](content.md) | filter | 1곳 |
| [nomencode.template.signature](content.md) | filter | 1곳 |
| [pages.admin.editor.extras](content.md) | filter | 확장 측 |
| [pages.content.before_save](content.md) | filter | 확장 측 |
| [pages.content.deleted](content.md) | run | 확장 측 |
| [pages.content.saved](content.md) | run | 확장 측 |
| [plugin.disabled](content.md) | run | 1곳 |
| [plugin.enabled](content.md) | run | 1곳 |
| [plugin.installed](content.md) | run | 1곳 |
| [plugin.settings.saved](content.md) | run | 1곳 |
| [plugin.uninstalled](content.md) | run | 1곳 |
| [plugin.upgraded](content.md) | run | 1곳 |
| [recovery.review.pre](content.md) | filter | 1곳 |
| [recovery.submit.pre](content.md) | filter | 1곳 |
| [response.html](content.md) | filter | 1곳 |
| [response.minify](content.md) | filter | 1곳 |
| [robots.txt](content.md) | filter | 1곳 |
| [schedule.budget](content.md) | filter | 1곳 |
| [schedule.enqueued](content.md) | run | 1곳 |
| [schedule.handlers](content.md) | filter | 1곳 |
| [schedule.run.after](content.md) | run | 1곳 |
| [schedule.run.before](content.md) | run | 1곳 |
| [schedule.task.after](content.md) | run | 2곳 |
| [schedule.task.before](content.md) | run | 2곳 |
| [schedule.tasks](content.md) | filter | 1곳 |
| [sitemap.xml](content.md) | filter | 1곳 |
| [sudo.commands](content.md) | filter | 1곳 |
| [update.completed](content.md) | run | 1곳 |
| [update.preflight](content.md) | filter | 1곳 |
| [email.sending](notify.md) | filter | 1곳 |
| [email.sent](notify.md) | run | 1곳 |
| [notification.created](notify.md) | run | 1곳 |
