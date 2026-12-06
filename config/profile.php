<?php
/**
 * Which profile fields users may change themselves.
 *
 * Administrators are not limited by this file; inside a family, a parent manages
 * a child's gender and date of birth. Site-private file; survives upgrades.
 */
return [
    'editable' => [
        // Whether regular users may change their own gender. Admins bypass this; parents manage children in a family.
        'gender'     => true,
        // Whether regular users may change their own date of birth. Admins bypass this; parents manage children in a family.
        'birth_date' => true,
    ],
];
