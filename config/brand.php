<?php
$installed = is_file(__DIR__ . '/installed.php') ? require __DIR__ . '/installed.php' : [];
$app = $installed['app'] ?? [];

return [
    'name'               => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
    'base_url'           => rtrim(\Nomen\Src\Env::get('APP_URL') ?: ($app['base_url'] ?? 'http://localhost:8080'), '/'),
    'support_email'      => \Nomen\Src\Env::get('SUPPORT_EMAIL') ?: ($app['support_email'] ?? ''),
    'admin_notify_email' => \Nomen\Src\Env::get('ADMIN_NOTIFY_EMAIL') ?: ($app['admin_notify_email'] ?? ''),
    'session_name'       => \Nomen\Src\Env::get('SESSION_NAME') ?: 'NOMEN_SESSION',

    // Site icon: used in the header, favicon, and footer. Empty = the bundled Nomen icon.
    'logo'               => \Nomen\Src\Env::get('BRAND_LOGO') ?: (($app['logo'] ?? '') ?: '/assets/brand/nomen-icon.svg'),

    // Social preview image (og:image). Many platforms reject SVG, so this is separate from the site icon.
    // Defaults to the bundled 1200x630 cover; set your own image, or leave empty to omit og:image.
    'og_image'           => \Nomen\Src\Env::get('BRAND_OG_IMAGE') ?: '/assets/brand/nomen-og.png',

    // Use the site icon as the first-paint loading mark. Default false: always use the bundled
    // Nomen mark, so the loading animation stays recognizable after replacing the site icon.
    'loading_logo'       => false,

    // Footer copyright line, filled in by the site owner. Empty = hidden. Links use [text](https://example.com).
    'copyright'          => \Nomen\Src\Env::get('BRAND_COPYRIGHT') ?: ($app['copyright'] ?? ''),

    // Public policy pages and developer guidelines; empty values hide the corresponding links.
    'privacy_url'        => \Nomen\Src\Env::get('BRAND_PRIVACY_URL') ?: ($app['privacy_url'] ?? ''),
    'terms_url'          => \Nomen\Src\Env::get('BRAND_TERMS_URL') ?: ($app['terms_url'] ?? ''),
    'developer_guidelines_url' => \Nomen\Src\Env::get('BRAND_DEVELOPER_GUIDELINES_URL') ?: ($app['developer_guidelines_url'] ?? ''),

    // Site policies, up to three. role is privacy / terms / other and decides how the item is used
    // by the sign-up checkbox and policy links; label may be empty for privacy / terms (dictionary
    // keys are used) but is required for other; an empty url hides the item.
    // The database wins once the admin settings page has been used; these are defaults.
    'policies'           => [],

    // Additional terms: any number of items, rendered as a separate group without using the three policy slots.
    // Each item: ['label' => ..., 'url' => ...]
    'additional_terms'   => [],

    // Legal links on auth pages (sign-in / temp key), each ['label' => ..., 'url' => ...].
    // Labels are shown as written; dictionary keys such as 'Privacy Policy' are translated.
    // Empty = fall back to privacy_url / terms_url / developer_guidelines_url in that order.
    'legal_links'        => [],

    // Support team name used on sign-in and recovery pages; empty = "Support team".
    'support_name'       => \Nomen\Src\Env::get('BRAND_SUPPORT_NAME') ?: ($app['support_name'] ?? ''),

    // Footer links, add as needed: ['label' => 'Privacy', 'url' => '/privacy']
    // When the Pages plugin is enabled, Brand::footerLinks() also adds a docs entry.
    'footer_links'       => [],

    // Footer attribution. Optional: disabling it does not affect any license (NOTICE is advisory).
    // When enabled it links to /special/version; without JS the href points straight at the version page.
    'powered_by'         => true,
];
