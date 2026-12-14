# config/permissions.php

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· αναδημιουργήστε την μετά από αλλαγή κώδικα — οι χειροκίνητες επεξεργασίες αντικαθίστανται.
>
> Πηγή: `config/permissions.php`

Σύνολο 17 στοιχεία.

## moderator

| Κλειδί | Μεταβλητή περιβάλλοντος | Προεπιλογή | Περιγραφή |
|---|---|---|---|
| `roles.moderator.label` | — | Moderator | — |
| `roles.moderator.abilities` | — | logs.view | — |

## support

| Κλειδί | Μεταβλητή περιβάλλοντος | Προεπιλογή | Περιγραφή |
|---|---|---|---|
| `roles.support.label` | — | Support | — |
| `roles.support.abilities` | — | site-health.view | — |

## *

| Κλειδί | Μεταβλητή περιβάλλοντος | Προεπιλογή | Περιγραφή |
|---|---|---|---|
| `groups.*.label` | — | Everyone | every requester, including signed-out visitors |
| `groups.*.implicit` | — | true | implicit group: hidden from the admin grid and cannot be assigned |
| `groups.*.abilities` | — | κενός πίνακας | — |

## user

| Κλειδί | Μεταβλητή περιβάλλοντος | Προεπιλογή | Περιγραφή |
|---|---|---|---|
| `groups.user.label` | — | Signed-in users | signed-in, active accounts |
| `groups.user.implicit` | — | true | — |
| `groups.user.abilities` | — | κενός πίνακας | — |

## administrator

| Κλειδί | Μεταβλητή περιβάλλοντος | Προεπιλογή | Περιγραφή |
|---|---|---|---|
| `groups.administrator.label` | — | Administrators | legacy users.role = 'admin' |
| `groups.administrator.abilities` | — | * | every ability, equivalent to the old users.role = 'admin'. Protected abilities (sudo.access, updates.install, schedule.run, logs.clear, users.delete.any) are the exception: a wildcard never grants them, and with no exact rule they stay denied. A super administrator can grant one to this group on purpose from the Permissions page or with `sudo group assign`. |

## superadmin

| Κλειδί | Μεταβλητή περιβάλλοντος | Προεπιλογή | Περιγραφή |
|---|---|---|---|
| `groups.superadmin.label` | — | Super administrators | can open the sudo terminal and grant protected abilities |
| `groups.superadmin.abilities` | — | * | The group is fixed: it always has every ability and cannot be edited from the Permissions page. Membership is granted from a user's page (or `sudo user grant-superadmin`), never through the permission grid. |

## Example

a support group that can only view users and logs. Uncomment to use it, then assign people from the admin user page or `php bin/nomen group:assign`.

| Κλειδί | Μεταβλητή περιβάλλοντος | Προεπιλογή | Περιγραφή |
|---|---|---|---|
| `groups.support.label` | — | Support | — |

## abilities

- `users.manage`
- `logs.view`
