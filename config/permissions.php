<?php
/*
 * Default permission configuration (modeled on MediaWiki's $wgGroupPermissions).
 *
 * This file defines which groups exist and which abilities they get by default.
 * Abilities are registered by core and plugins; the site owner decides which
 * groups receive them.
 *
 * Three rules:
 * 1. A user can belong to several groups; abilities are the union of all groups.
 * 2. When an ability conflicts across groups, any `deny` wins: deny overrides every allow.
 * 3. Rules saved from the admin Permissions page override these defaults; removing
 *    the admin rules falls back to this file.
 *
 * Special groups:
 * - '*'     implicit group containing every requester (including signed-out visitors).
 *           Do not put sensitive abilities here.
 * - 'user'  implicit group containing every signed-in, active account. Cannot be assigned manually.
 *
 * An ability entry may be:
 * - a concrete name, such as 'users.manage'
 * - a prefix wildcard, such as 'users.*' (matches every ability under that prefix)
 * - '*' (the group has every ability, including ones plugins register later)
 *
 * Add a group by copying a block under groups; revoke an ability by writing
 * 'group' => [.., 'ability' => false]. Upgrades never overwrite this file.
 * New core abilities go to the administrator group by default (it uses '*').
 *
 * Roles are named ability bundles shown on the Permissions page for one-click
 * apply. Applying a role writes its abilities to the target group as allow
 * rules; it never removes existing rules. Protected abilities still require
 * sudo access to apply. Edit these to match how your site is run.
 */
return [
    'roles' => [
        'moderator' => [
            'label' => 'Moderator',
            'abilities' => ['users.manage', 'recovery.review', 'logs.view'],
        ],
        'support' => [
            'label' => 'Support',
            'abilities' => ['users.manage', 'logs.view', 'site-health.view'],
        ],
    ],

    'groups' => [
        '*' => [
            'label' => 'Everyone',          // every requester, including signed-out visitors
            // implicit group: hidden from the admin grid and cannot be assigned
            'implicit' => true,
            'abilities' => [],
        ],

        'user' => [
            'label' => 'Signed-in users',   // signed-in, active accounts
            'implicit' => true,
            'abilities' => [],
        ],

        'administrator' => [
            'label' => 'Administrators',    // legacy users.role = 'admin'
            // every ability, equivalent to the old users.role = 'admin'.
            // Protected abilities (sudo.access, updates.install, schedule.run,
            // logs.clear, users.delete.any) are the exception: a wildcard never
            // grants them, and with no exact rule they stay denied. A super
            // administrator can grant one to this group on purpose from the
            // Permissions page or with `sudo group assign`.
            'abilities' => ['*'],
        ],

        'superadmin' => [
            'label' => 'Super administrators', // can open the sudo terminal and grant protected abilities
            // The group is fixed: it always has every ability and cannot be
            // edited from the Permissions page. Membership is granted from a
            // user's page (or `sudo user grant-superadmin`), never through the
            // permission grid.
            'abilities' => ['*'],
        ],

        // Example: a support group that can only view users and logs. Uncomment to use it,
        // then assign people from the admin user page or `php bin/nomen group:assign`.
        /*
        'support' => [
            'label' => 'Support',
            'abilities' => [
                'users.manage',
                'logs.view',
            ],
        ],
        */
    ],
];
