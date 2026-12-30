ALTER TABLE `developers` ADD COLUMN `max_apps` int unsigned NOT NULL DEFAULT '15' AFTER `status`;
