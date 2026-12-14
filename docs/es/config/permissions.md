# config/permissions.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — las ediciones manuales se sobrescriben.
>
> Fuente: `config/permissions.php`

17 elementos en total.

## moderator

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `roles.moderator.label` | — | Moderator | — |
| `roles.moderator.abilities` | — | logs.view | — |

## support

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `roles.support.label` | — | Support | — |
| `roles.support.abilities` | — | site-health.view | — |

## *

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `groups.*.label` | — | Everyone | every requester, including signed-out visitors |
| `groups.*.implicit` | — | true | implicit group: hidden from the admin grid and cannot be assigned |
| `groups.*.abilities` | — | matriz vacía | — |

## user

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `groups.user.label` | — | Signed-in users | signed-in, active accounts |
| `groups.user.implicit` | — | true | — |
| `groups.user.abilities` | — | matriz vacía | — |

## administrator

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `groups.administrator.label` | — | Administrators | legacy users.role = 'admin' |
| `groups.administrator.abilities` | — | * | every ability, equivalent to the old users.role = 'admin'. Protected abilities (sudo.access, updates.install, schedule.run, logs.clear, users.delete.any) are the exception: a wildcard never grants them, and with no exact rule they stay denied. A super administrator can grant one to this group on purpose from the Permissions page or with `sudo group assign`. |

## superadmin

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `groups.superadmin.label` | — | Super administrators | can open the sudo terminal and grant protected abilities |
| `groups.superadmin.abilities` | — | * | The group is fixed: it always has every ability and cannot be edited from the Permissions page. Membership is granted from a user's page (or `sudo user grant-superadmin`), never through the permission grid. |

## Example

a support group that can only view users and logs. Uncomment to use it, then assign people from the admin user page or `php bin/nomen group:assign`.

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `groups.support.label` | — | Support | — |

## abilities

- `users.manage`
- `logs.view`
