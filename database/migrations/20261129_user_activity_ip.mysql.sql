ALTER TABLE `user_activity` ADD COLUMN `last_active_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `last_active_at`;
