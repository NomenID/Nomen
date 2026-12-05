-- 活动日志的颜色分级；新记录由 ActivityLog::levelFor() 写入
ALTER TABLE `activity_logs` ADD COLUMN `level` VARCHAR(16) NOT NULL DEFAULT 'blue' AFTER `category`;
CREATE INDEX `idx_activity_logs_level` ON `activity_logs` (`level`);

UPDATE `activity_logs` SET `level` = 'white' WHERE `action` IN (
  'auth.login', 'auth.logout', 'auth.register', 'auth.2fa_passed',
  'oauth.authorize_silent', 'oauth.token_issued',
  'pages.redirect', 'system.update_success', 'system.update_manual_success',
  'family.invite_expired', 'newyear.seen'
);

UPDATE `activity_logs` SET `level` = 'amber' WHERE `action` IN (
  'auth.login_failed', 'auth.2fa_failed',
  'security.email_change_requested', 'security.email_changed', 'security.email_removed',
  'security.totp_disable', 'security.recovery_code_used', 'security.recovery_codes_delete',
  'security.2fa_policy', 'security.temp_key_used',
  'recovery.submit', 'recovery.approved', 'recovery.rejected', 'recovery.completed',
  'account.delete',
  'admin.user_disable', 'admin.user_mail_policy', 'admin.user_2fa_policy', 'admin.password_reset',
  'admin.app_reset_secret',
  'system.update_failed', 'system.update_manual_failed'
);

UPDATE `activity_logs` SET `level` = 'red' WHERE `action` IN (
  'admin.user_delete', 'admin.role_grant', 'admin.role_revoke'
);
