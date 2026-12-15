<h1>The permission model</h1>

In Nomen, "who can do what" is a **group + ability** system; the decision only asks about abilities, never roles. Mixing them up easily leads to thinking "signed in means you can see it" or "a plugin can poke around admin pages at will".

It borrows one thing from each of three reference systems: ability checks from WordPress (`current_user_can`), group stacking from MediaWiki (`$wgGroupPermissions`), and plugin declaration from Flarum (extensions register abilities themselves).

## The three layers

| Layer | Where it lives | Who changes it |
| --- | --- | --- |
| Ability | Registered in code, e.g. `users.manage` | Core and plugins |
| Group | Built-in groups are declared in `config/permissions.php`; groups created in the admin area live in `permission_groups`; rule overrides go into the `group_rules` table | Site owner |
| Whose groups | The `user_groups` table | Admin user detail page / CLI |

A user can be in several groups at once; abilities take the union. The default groups are in `config/permissions.php`:

- `*`: the implicit group of every requester (including signed-out ones). Do not put sensitive abilities here.
- `user`: the implicit group; signed-in accounts in normal standing are automatically in it.
- `administrator`: administrators, `*` by default (every ability, including ones plugins register later).

`users.role` still exists, but only as a compatibility snapshot: decisions go by groups, and `role = 'admin'` counts as membership in the `administrator` group on old databases that have not run the migration. `user:promote` / `user:demote` and "grant administrator" in the admin area all change both sides together.

## Making a decision

```php
Gate::can('users.manage');                  // 当前会话
Gate::can('pages.edit', $page);             // 带上下文，走插件注册的 checker
Gate::allows('logs.view');                  // 模板友好别名
Gate::userCan($userId, 'logs.view');        // 指定用户（OAuth 令牌、CLI、后台）
Gate::userCanAny($userId, ['users.view', 'users.manage']); // any one of these abilities
```

The rules, in order:

1. Take the union of all the user's groups; **if any group explicitly denies the ability, it is refused**; otherwise, if any group allows it, it passes.
1. No group mentions the ability → refused by default.
1. For abilities with a registered checker, passing the group decision is not enough — the checker runs too ("is this record mine").
1. The `gate.check` filter hook gives plugins one last vote.

Decision results are cached per request, not in the session: **change a group or a rule and the current session takes effect immediately**, no sign-in needed again.

## Viewing and privacy

Viewing counts as a permission too; reads and writes are separate:

| Ability | What it gives |
| --- | --- |
| `users.view` | User list and basic profiles |
| `users.view.private` | Email, date of birth, country/region, gender, sign-in and activity IPs, sign-in methods, authorized apps, recovery history and family links |
| `users.manage` | Create, enable/disable, reset passwords, mail delivery and two-step verification policy |
| `users.groups` | Change a user's groups and administrator status |
| `permissions.manage` | View and change the permission grid and custom groups |

The user list and detail pages require any one of `users.view`, `users.manage` or `users.groups`. Without `users.view.private`, the server strips private fields and disables email search. Logs still require `logs.view`; the overview's logs, online users, Site Health, Redis and stat cards are also gated by their own abilities.

## Route middleware

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);                 // 登录就行
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);       // 旧写法，等价 can:admin.access
```

Routes without middleware are public and anonymously accessible. A misspelled middleware name produces a 500, not a default allow. `can:pages.view|pages.manage` passes when any listed ability passes.

The admin area's own endpoints are split by ability: the user list and detail pages need `users.view`, `users.manage` or `users.groups`, the logs page `logs.view`, the settings page `settings.manage`, the permissions page `permissions.manage`... and the `/admin` shell itself only needs `admin.access`. The `administrator` group is `*`, so administrators see the same things as before.

## The site API

The third argument of `Api::action/list/meta/prop`:

| access | Who |
| --- | --- |
| `public` | Anonymously readable |
| `admin` | `admin.access`: an admin session, or an OAuth Bearer token of an **administrator** |
| An ability name, e.g. `users.manage` | The session or token's user holds that ability |

A misspelled access name produces a 500, not a default allow.

## OAuth / OIDC scopes

| scope | What it gives |
| --- | --- |
| `openid` | `sub` (the application-level identifier) |
| `profile` | Display name, avatar |
| `email` | The verified email |

**Scopes are for applications to read, not a permission surface for users**; they are two orthogonal dimensions to the ability system. What the user sees on the consent page is exactly these items; things like "can the user change their password" are none of a scope's business.

`sub` is generated per application (`user_app_subjects`), so the same user is a different identity in different applications — applications cannot correlate accounts across each other with it.

## Plugins: declare abilities, do not judge admin yourself

A plugin registers its own abilities (called in `boot()`):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',            // 词典键，后台网格里显示
    'description' => 'Create and edit documentation pages',
]);

// 带归属判定的能力：组授权通过后，还要过这个闭包
Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

For "only operate on your own content", use the ready-made `Permissions::owns()` instead of writing a closure. It compares the resource author by a field and can also let people with management rights through:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

When the second argument carries the management ability name, whoever holds it may also edit others' content; without it, only the author himself counts. `owns()` accepts both arrays and objects.

Then:

```php
Gate::can('pages.edit', $page)   // false：不是作者
```

The admin "Permissions" page automatically shows this column; whichever group the site owner ticks gets it — **the plugin neither changes the core nor adds an admin toggle**.

A plugin's own resources must still validate ownership itself. What `Gate` gives is "may you touch this kind of thing", not "is this particular record yours" — for the latter either use a checker or `WHERE user_id = :me` in the query:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    // 不是自己的：给 404 而不是 403，别让人试探出「这条存在」
    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**The most common unauthorized-access pattern** is fetching the id first and then deleting without checking ownership. The point of the snippet above is the `$row['user_id'] !== $userId` line.

Extension points for permissions:

- Admin pages take `ability` (manifest `adminPages.<slug>.ability` or `Admin::page()['ability']`); the menu, the data route and the controller all enforce it.
- Special pages accept `can:bookmarks.manage` (or `can:a|b`) as `access`, without hand-written sign-in or admin checks.
- In code use `Gate::canAny()` / `Gate::userCanAny()` for "any of these", and `Permissions::canManageTarget()` / `canGrantGroup()` for delegation limits.
- The `gate.groups` filter hook adds or removes groups before a decision (SSO mapping, external directories); `permissions.changed` fires after rule, role, custom group and membership changes so plugins can clear caches or sync external systems.
- Custom groups and rules can be changed through the admin endpoints or through `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()` (pass the acting user id to get the same checks as the admin area).

## Preset roles

The site owner does not tick abilities cell by cell. The `roles` section of `config/permissions.php` names common combinations (e.g. `moderator` = manage users + review recovery + view logs), and the admin "Permissions" page applies one in one click by picking a group and a role.

Applying writes the role's abilities into that group as allow rules, one by one, **add-only** — individual rules can still be changed afterwards. It goes through the same validation as the grid: implicit groups and the superadmin group are not applicable, and protected abilities still require sudo to grant. Changing a role definition only affects the next application; it does not retroactively change groups already applied.

## Custom groups

The admin Permissions page can create, rename and delete custom groups (stored in `permission_groups`); built-in groups stay in the config file. Only empty groups can be deleted, built-in groups and `superadmin` cannot. Rules still go into `group_rules`.

## Delegation limits

An administrator is not automatically a permission manager; each action checks both the ability and the scope:

- Changing the grid needs `permissions.manage`. An allow rule can only grant abilities the actor already holds (wildcards expand to every currently registered ability), and rules of a group that grants more than the actor holds cannot be changed. Protected abilities still require `sudo.access`.
- Changing groups needs `users.groups`. An actor can only add groups they cover, cannot modify an account with more abilities than their own (except a super administrator), cannot change their own groups, and the last root cannot be removed.
- Changing an account (password reset, two-step verification policy, disable, and so on) requires the target not to have abilities the actor lacks; deleting an administrator still needs `users.delete.any`.

## What users see

In "Settings → What I can do", users see the ability list they hold through their groups and learn what the account can do on this site. Abilities with ownership checks are marked "only for your own content" without expanding the details; protected abilities are not shown.

## Command line

```bash
php bin/nomen group:list                       # 组、成员数、各组生效能力
php bin/nomen group:list alice                 # 某人在哪些组
php bin/nomen group:assign alice support       # 加进组
php bin/nomen group:remove alice support       # 移出组
php bin/nomen perms:list                       # 全部已注册能力
php bin/nomen group:assign alice administrator # 把自己锁在门外时的救命命令
```

The admin grid lets you turn the `administrator` group into "allowed nothing" — that is the site owner's freedom. If you really lock yourself out, rescue yourself with the last command.

## Family and minors

Enabling the `guardians` feature adds a **relationship** layer, not an ability:

- A minor's account belongs to a family group; guardians can see parts of the child's information and consent on the child's behalf.
- When a child's account has no verified email of its own, a parent's confirmation (`consent_at`) also counts as passing the verification gate.
- This relationship lives in `family_members`; `FamilyHelper` has ready-made check functions.

If a plugin needs "visible only to guardians" behavior, use `FamilyHelper`; do not write your own SQL to determine relationships.

## What it is not

- **Hooks are not permissions**. A `run` hook returning `false` can stop later callbacks, but it cannot decide "may this person sign in".
- **Skins are not permissions**. A skin only decides how things look; the data a template gets is handed over by the controller. A skin can hide a button, but it cannot hide an endpoint.
- **Hiding a menu item is not a permission**. `menu => false` only keeps it out of the sidebar; the address is still reachable. To block it, add middleware or `access`.
- **`users.role` is not a permission source**. It is a compatibility snapshot; decisions look at groups. When the two disagree, the union of the group and `role` wins.

## Checklist

- [ ] Every route that changes data has `auth` (or stricter)
- [ ] Every POST calls `Csrf::verify()`
- [ ] Every id-based data fetch validates ownership
- [ ] Admin endpoints use middleware (`can:xxx` / `admin`), not a hand-written `if (!isAdmin()) return 404;` in the function
- [ ] Endpoints that expose private fields require `users.view.private`, not just "can enter the admin panel"
- [ ] Granting actions check both "does the actor hold this ability" and "is the target higher than the actor", not just the menu or role label
- [ ] New plugin features register abilities instead of leaving the site owner to configure
- [ ] Private resources return 404 on unauthorized access, not 403
