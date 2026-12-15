<?php
/**
 * Sign-up policy. Site-private: updates keep an existing copy and only add the
 * file when it is missing. Values saved from the admin settings page override
 * these defaults (site_settings keys starting with "registration.").
 *
 * email_required
 *     Require an email address to finish signing up. When false, an adult account
 *     may be created without an email address (and then has no mailbox recovery).
 *
 * min_methods
 *     How many primary sign-in methods a new account must set up at sign-up.
 *     Primary methods are password, email code and third-party accounts; the
 *     authenticator app (TOTP) and recovery codes do not count.
 *
 * methods.password / methods.email / methods.oauth
 *     Which methods may be used at sign-up. The matching site-wide sign-in switch
 *     must also be on; email also needs outgoing mail to be configured.
 *
 * trust_oauth_email
 *     How far to trust the email address reported by a third-party provider:
 *     'never'    always verify it; never link an existing account by it
 *     'verified' trust the provider's email_verified flag
 *     'full'     trust any email address the provider returns
 */
return [
    // Require an email address to finish signing up.
    'email_required'    => true,
    // Minimum primary sign-in methods at sign-up (1-2).
    'min_methods'       => 1,
    'methods'           => [
        // Allow password sign-up.
        'password' => true,
        // Allow email-code sign-up (needs outgoing mail and email-code sign-in on).
        'email'    => true,
        // Allow creating new accounts with third-party sign-in.
        'oauth'    => true,
    ],
    // How far to trust a provider-reported email: never / verified / full.
    'trust_oauth_email' => 'never',
];
