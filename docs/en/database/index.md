# Data structure

The table structure follows `database/schema.sql`, which is what this page is generated from. The SQLite version is in `database/schema.sqlite.sql`; upgrades use the incremental scripts under `database/migrations/` (run by `php bin/nomen upgrade`).

| Group | Table | Description |
|---|---|---|
| Accounts and identity | [users](account.md) | Main accounts table. One row per account; the password hash, status, role and TOTP switch all live here. |
| Accounts and identity | [user_activity](account.md) | Last active time and IP. Written by signed-in requests at the throttle interval in `config/activity.php`; the admin online list also reads this table and does not touch `users.updated_at`. |
| Accounts and identity | [user_emails](account.md) | Emails under an account. An account can hold several emails, one of which is primary; sign-in, notifications and recovery all consult the verification status here. |
| Accounts and identity | [pending_registrations](account.md) | Registrations awaiting activation. Held here after the registration form is filled but before the activation link is clicked; cleared once activated or expired. |
| Accounts and identity | [user_devices](account.md) | Devices that have signed in. Distinguished by `device_id`; records the IP and UA, and a non-empty `trusted_at` means the site admin or the user has trusted this device. |
| Accounts and identity | [user_biometrics](account.md) | WebAuthn / biometric credentials. The public key is stored here, the private key stays on the user's device, and sign-in performs one signature verification. |
| Accounts and identity | [user_totp_secrets](account.md) | Secrets and enabled state for two-factor (TOTP). The secrets live in their own table; deleting a row is the same as turning off that account's two-factor. |
| Accounts and identity | [user_recovery_codes](account.md) | Backup recovery codes. Each code works once; a timestamp is marked after use, and when all are used up new ones must be generated. |
| Accounts and identity | [user_temp_keys](account.md) | Temporary keys. One-time credentials issued for situations where typing a password is inconvenient; they expire and stop working. |
| Accounts and identity | [user_groups](account.md) | Membership of users in permission groups. A user can be in several groups at once and abilities are the union; implicit groups (`*` / `user`) are not written here. |
| Accounts and identity | [group_rules](account.md) | Override rules written on the admin "Permissions" page; they take priority over the defaults in `config/permissions.php`, and deleting a row falls back to the config. |
| Accounts and identity | [permission_groups](account.md) | Custom permission groups created on the admin “Permissions” page; built-in groups are still defined in `config/permissions.php`. |
| OAuth and open platform | [oauth_clients](oauth.md) | OAuth apps. `client_id` / `client_secret`, the callback allowlist, the allowed scopes and the owning developer all live in this table. |
| OAuth and open platform | [oauth_authorization_codes](oauth.md) | One-time authorization codes. Valid for 10 minutes, voided immediately when exchanged for a token, and each code can only be exchanged once. |
| OAuth and open platform | [oauth_access_tokens](oauth.md) | Issued access tokens. The table only holds hashes; the plaintext is returned to the app only at issuance. |
| OAuth and open platform | [oauth_refresh_tokens](oauth.md) | Refresh tokens. Also stored as hashes only; refreshing once invalidates the old one immediately and issues a new one. |
| OAuth and open platform | [developers](oauth.md) | Developer profiles for apps. In the open platform one developer can own several apps, and apps point back through `developer_id`. |
| OAuth and open platform | [user_authorizations](oauth.md) | Records of a user's authorizations to apps. Used to decide "already authorized, no need to confirm again" and to let users revoke from the settings page. |
| OAuth and open platform | [user_app_subjects](oauth.md) | Mapping of app-scoped subjects. The OIDC `sub` is generated per app, so the same person gets different values from different apps. |
| Bot keys | [bot_keys](bot.md) | Main BotKey table. Only the SHA-256 hash of the raw key is stored; the platforms, scopes, resource allowlist and expiry time all live here. One key can cover several platforms at once. |
| Bot keys | [bot_approvals](bot.md) | Approval events for this site's BotKeys. The payload and hash are fixed at creation; what is executed after approval is exactly this copy. |
| Bot keys | [bot_events](bot.md) | Lightweight event log for BotKeys. Records key calls, approvals, execution results and source IPs; raw keys are never stored. |
| Third-party sign-in | [identity_providers](identity.md) | Provider configuration for third-party sign-in. GitHub / Google / Microsoft / CaelLabID come preconfigured, and you can add your own OAuth2 providers. |
| Third-party sign-in | [user_identities](identity.md) | Binding between users and third-party identities. An account can be bound to several providers; only verified emails are automatically merged into the account with the same email. |
| Account recovery and family | [account_recovery_requests](recovery.md) | Tickets for account recovery. The details the user filled in, the uploaded proof, the admin's review outcome and the one-time recovery token all live here. |
| Account recovery and family | [family_groups](recovery.md) | Family groups. Only used when the `guardians` optional feature is enabled; a minor account belongs to one family group. |
| Account recovery and family | [family_members](recovery.md) | Family members and guardianship. Records who is whose guardian, whether an invitation was accepted and whether the relationship has ended. |
| Site and content | [site_settings](site.md) | Site settings editable on the admin "Settings" page. Key-value storage that overrides same-named defaults under `config/`. |
| Site and content | [app_meta](site.md) | Site metadata. Records the installed version and upgrade state; `php bin/nomen upgrade` uses it to decide whether migrations need to run. |
| Site and content | [activity_logs](site.md) | Activity log. Sign-ins, password changes and admin actions are all recorded here; the admin area displays them by UNID and plugins write through `ActivityLog::record`. |
| Site and content | [notifications](site.md) | In-site notifications. Only after being stored does `notification.created` fire; whether email is sent is decided by the user's per-category switches. |
| Site and content | [user_notification_settings](site.md) | Switches for notification categories. No row means everything follows the defaults; a row is only stored for a category the user has changed. |
| Site and content | [cache_items](site.md) | Table used by the database cache driver. When Redis is not configured, the cache lands here, storing the expiry time and the serialized value per key. |
| Site and content | [scheduled_tasks](site.md) | Run state of scheduled tasks. One row per task, recording the interval, next run time, the claiming lock and the last result; the time columns are Unix timestamps. |
| Site and content | [scheduled_queue](site.md) | Queue for one-time tasks. `Schedule::soon()` writes the task id, payload and due time here, executed on the next heartbeat; callbacks are registered in `schedule.handlers` and closures are never stored. |
| Site and content | [scheduled_runs](site.md) | What the scheduler has run recently. Regular and queued tasks each get one row; `Schedule::recentRuns()` and `Schedule::running()` read this table, and rows older than 7 days are cleaned up by the heartbeat. |
| Site and content | [plugin_migrations](site.md) | Execution records of plugin migrations. `php bin/nomen plugins migrate` decides which have run by table and file name. |
