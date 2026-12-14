ALTER TABLE `users` ADD COLUMN `dashboard_hidden` text COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `dashboard_order`;
