<?php
/**
 * Security requirements after account recovery. Site-private file; upgrades and
 * automatic updates never overwrite it.
 *
 * extra_methods accepts:
 *   'off'      do not require (default)
 *   'advise'   show the suggestion but do not block
 *   'require'  must reach min_methods
 *   3          number: same as require + min_methods = 3; 0 / false disables
 *   ['mode' => 'require', 'min' => 3]
 *   function (array $user, array $context): mixed { ... }
 *              $user is basic account data; $context has methods, count, request
 *              (the recovery ticket, possibly null)
 */
return [
    // Require a password change, or a newly added and verified email, after recovery. false disables.
    'require_reset' => true,
    // Requirement for extra sign-in methods; see above.
    'extra_methods' => 'off',
    // Minimum number of sign-in methods under require (password / email / recovery codes / authenticator).
    'min_methods' => 3,
];
