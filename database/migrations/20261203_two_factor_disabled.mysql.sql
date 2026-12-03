ALTER TABLE `users` ADD COLUMN `two_factor_disabled` tinyint(1) NOT NULL DEFAULT '0' AFTER `two_factor_policy`;
