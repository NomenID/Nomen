ALTER TABLE `account_recovery_requests` ADD COLUMN `skip_extra_methods` tinyint(1) NOT NULL DEFAULT 0 AFTER `admin_note`;
