ALTER TABLE `users` ADD COLUMN `email_send_disabled` tinyint(1) NOT NULL DEFAULT '0' AFTER `email_verified`;
