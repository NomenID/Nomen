# مرجع الخطافات

أوصاف الخطافات مكتوبة في `docs-internal/docmeta/hooks.json`، وتُنشأ هذه الصفحة من هذا الملف ومن نقاط التشغيل في الكود معًا. يتحقق `--check` في الاتجاهين: الخطافات التي لا يمكن العثور عليها في الكود، وكذلك الخطافات الموجودة في الكود لكنها غير مسجَّلة، تُبلَّغ كلها كأخطاء.

| الخطاف | النوع | نقطة التشغيل |
|---|---|---|
| [auth.human_check](auth.md) | filter | نقطة واحدة |
| [auth.login.failed](auth.md) | run | نقطة واحدة |
| [auth.login.pre](auth.md) | filter | نقطة واحدة |
| [auth.notice](auth.md) | filter | نقطتان |
| [auth.page](auth.md) | run | 3 نقاط |
| [auth.register.pre](auth.md) | filter | نقطة واحدة |
| [user.avatar.changed](auth.md) | run | نقطة واحدة |
| [user.deleted](auth.md) | run | نقطتان |
| [user.email.changed](auth.md) | run | نقطة واحدة |
| [user.login.succeeded](auth.md) | run | نقطة واحدة |
| [user.logout](auth.md) | run | نقطة واحدة |
| [user.password.change.pre](auth.md) | filter | 3 نقاط |
| [user.password.changed](auth.md) | run | 3 نقاط |
| [user.profile.changed](auth.md) | run | نقطة واحدة |
| [user.registered](auth.md) | run | 3 نقاط |
| [oauth.authorize.approved](oauth.md) | run | نقطتان |
| [oauth.authorize.quick](oauth.md) | filter | نقطة واحدة |
| [oauth.authorize.quick.settings](oauth.md) | filter | نقطة واحدة |
| [oauth.scopes](oauth.md) | filter | نقطة واحدة |
| [oauth.token.issued](oauth.md) | run | نقطتان |
| [oauth.token.revoked](oauth.md) | run | نقطة واحدة |
| [oidc.claims](oauth.md) | filter | نقطة واحدة |
| [userinfo.claims](oauth.md) | filter | نقطة واحدة |
| [footer.html](render.md) | filter | نقطة واحدة |
| [footer.links](render.md) | filter | نقطة واحدة |
| [layout.body.end](render.md) | filter | جانب الامتدادات |
| [layout.body.start](render.md) | filter | جانب الامتدادات |
| [layout.head](render.md) | filter | جانب الامتدادات |
| [meta.robots](render.md) | filter | نقطة واحدة |
| [meta.tags](render.md) | filter | نقطة واحدة |
| [nav.items](render.md) | filter | نقطة واحدة |
| [viewer.props](render.md) | filter | نقطة واحدة |
| [homepage.links](home.md) | filter | نقطة واحدة |
| [homepage.sections](home.md) | filter | نقطة واحدة |
| [admin.apps.detail](admin.md) | filter | نقطة واحدة |
| [admin.apps.list](admin.md) | filter | نقطة واحدة |
| [admin.dashboard.cards](admin.md) | filter | نقطة واحدة |
| [admin.dashboard.data](admin.md) | filter | نقطة واحدة |
| [admin.dashboard.news](admin.md) | filter | نقطة واحدة |
| [admin.dashboard.online](admin.md) | filter | نقطة واحدة |
| [admin.dashboard.recent_logs](admin.md) | filter | نقطة واحدة |
| [admin.dashboard.site](admin.md) | filter | نقطة واحدة |
| [admin.dashboard.stats](admin.md) | filter | نقطة واحدة |
| [admin.logs.rows](admin.md) | filter | نقطة واحدة |
| [admin.menu.items](admin.md) | filter | نقطة واحدة |
| [admin.mounts.list](admin.md) | filter | نقطة واحدة |
| [admin.permissions.grid](admin.md) | filter | نقطة واحدة |
| [admin.plugin.page.body](admin.md) | filter | نقطة واحدة |
| [admin.recovery.detail](admin.md) | filter | نقطة واحدة |
| [admin.settings.data](admin.md) | filter | نقطة واحدة |
| [admin.settings.saved](admin.md) | run | نقطة واحدة |
| [admin.shell.props](admin.md) | filter | نقطة واحدة |
| [admin.site_health.tests](admin.md) | filter | نقطة واحدة |
| [admin.user.created](admin.md) | run | نقطة واحدة |
| [admin.user.detail](admin.md) | filter | نقطة واحدة |
| [admin.user.groups_changed](admin.md) | run | نقطة واحدة |
| [admin.user.role_changed](admin.md) | run | نقطتان |
| [admin.user.status_changed](admin.md) | run | نقطتان |
| [admin.users.data](admin.md) | filter | نقطة واحدة |
| [admin.users.filters](admin.md) | filter | نقطة واحدة |
| [admin.users.query](admin.md) | filter | نقطة واحدة |
| [admin.users.rows](admin.md) | filter | نقطة واحدة |
| [admin.users.sorts](admin.md) | filter | نقطة واحدة |
| [request.before](lifecycle.md) | run | نقطة واحدة |
| [route.not_found](lifecycle.md) | run | نقطة واحدة |
| [activity.levels](content.md) | filter | نقطة واحدة |
| [api.request](content.md) | filter | نقطة واحدة |
| [api.response](content.md) | filter | نقطة واحدة |
| [api.siteinfo](content.md) | filter | نقطة واحدة |
| [asset.base_url](content.md) | filter | نقطة واحدة |
| [asset.deleted](content.md) | run | نقطة واحدة |
| [asset.kinds](content.md) | filter | نقطة واحدة |
| [asset.stored](content.md) | run | نقطة واحدة |
| [asset.url](content.md) | filter | نقطة واحدة |
| [bot.action](content.md) | filter | نقطة واحدة |
| [bot.action.approval](content.md) | filter | نقطتان |
| [bot.approval.decide](content.md) | run | نقطة واحدة |
| [bot.approval.ttl](content.md) | filter | نقطة واحدة |
| [bot.clients](content.md) | filter | نقطة واحدة |
| [bot.event](content.md) | run | نقطة واحدة |
| [bot.key.create](content.md) | filter | نقطة واحدة |
| [bot.key.created](content.md) | run | نقطة واحدة |
| [bot.key.deleted](content.md) | run | نقطة واحدة |
| [bot.key.revoked](content.md) | run | نقطة واحدة |
| [bot.key.updated](content.md) | run | نقطة واحدة |
| [bot.resource.allowed](content.md) | filter | نقطة واحدة |
| [bot.resources](content.md) | filter | نقطة واحدة |
| [bot.scopes](content.md) | filter | نقطة واحدة |
| [bot.verify](content.md) | filter | نقطة واحدة |
| [gate.check](content.md) | filter | نقطة واحدة |
| [http.headers](content.md) | filter | نقطة واحدة |
| [login.methods](content.md) | filter | نقطة واحدة |
| [nomencode.cache.key](content.md) | filter | نقطة واحدة |
| [nomencode.cache.ttl](content.md) | filter | نقطة واحدة |
| [nomencode.directives](content.md) | filter | نقطة واحدة |
| [nomencode.functions](content.md) | filter | نقطة واحدة |
| [nomencode.link](content.md) | filter | نقطة واحدة |
| [nomencode.link.cache.key](content.md) | filter | نقطة واحدة |
| [nomencode.link.cache.ttl](content.md) | filter | نقطة واحدة |
| [nomencode.parse](content.md) | filter | نقطة واحدة |
| [nomencode.render](content.md) | filter | نقطة واحدة |
| [nomencode.render.cache.key](content.md) | filter | نقطة واحدة |
| [nomencode.render.cache.ttl](content.md) | filter | نقطة واحدة |
| [nomencode.tags](content.md) | filter | نقطة واحدة |
| [nomencode.template](content.md) | filter | نقطة واحدة |
| [nomencode.template.signature](content.md) | filter | نقطة واحدة |
| [pages.admin.editor.extras](content.md) | filter | جانب الامتدادات |
| [pages.content.before_save](content.md) | filter | جانب الامتدادات |
| [pages.content.deleted](content.md) | run | جانب الامتدادات |
| [pages.content.saved](content.md) | run | جانب الامتدادات |
| [plugin.disabled](content.md) | run | نقطة واحدة |
| [plugin.enabled](content.md) | run | نقطة واحدة |
| [plugin.installed](content.md) | run | نقطة واحدة |
| [plugin.settings.saved](content.md) | run | نقطة واحدة |
| [plugin.uninstalled](content.md) | run | نقطة واحدة |
| [plugin.upgraded](content.md) | run | نقطة واحدة |
| [recovery.review.pre](content.md) | filter | نقطة واحدة |
| [recovery.submit.pre](content.md) | filter | نقطة واحدة |
| [response.html](content.md) | filter | نقطة واحدة |
| [response.minify](content.md) | filter | نقطة واحدة |
| [robots.txt](content.md) | filter | نقطة واحدة |
| [schedule.budget](content.md) | filter | نقطة واحدة |
| [schedule.enqueued](content.md) | run | نقطة واحدة |
| [schedule.handlers](content.md) | filter | نقطة واحدة |
| [schedule.run.after](content.md) | run | نقطة واحدة |
| [schedule.run.before](content.md) | run | نقطة واحدة |
| [schedule.task.after](content.md) | run | نقطتان |
| [schedule.task.before](content.md) | run | نقطتان |
| [schedule.tasks](content.md) | filter | نقطة واحدة |
| [sitemap.xml](content.md) | filter | نقطة واحدة |
| [sudo.commands](content.md) | filter | نقطة واحدة |
| [update.completed](content.md) | run | نقطة واحدة |
| [update.preflight](content.md) | filter | نقطة واحدة |
| [email.sending](notify.md) | filter | نقطة واحدة |
| [email.sent](notify.md) | run | نقطة واحدة |
| [notification.created](notify.md) | run | نقطة واحدة |
