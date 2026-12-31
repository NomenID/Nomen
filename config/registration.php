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
 * email_optional_confirm
 *     When email_required is false, ask for an explicit confirmation before the
 *     email is skipped, listing what the user loses. Turn off for a one-click skip.
 *
 * email_required_for_privileged
 *     Administrators and members of any assigned group must own a verified email.
 *     Without one, their group-derived abilities are denied until they verify one;
 *     they can still sign in and add an email from their account settings.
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
    // Confirm the consequences before an optional email is skipped.
    'email_optional_confirm' => true,
    // Require a verified email for administrators and privileged accounts.
    'email_required_for_privileged' => true,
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
