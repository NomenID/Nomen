<?php
/**
 * Special:Version display options. Site-private: updates keep an existing copy
 * and only add the file when it is missing.
 */
return [
    // List loaded PHP extensions and their versions on the version page and in the SBOM.
    // Off by default: extensions belong to the host, and the version page already
    // reports PHP and the database.
    'show_php_extensions' => false,
];
