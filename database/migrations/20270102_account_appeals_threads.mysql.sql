ALTER TABLE `users`
  ADD COLUMN `appeal_blocked_at` datetime DEFAULT NULL AFTER `disabled_by`,
  ADD COLUMN `appeal_blocked_by` int unsigned DEFAULT NULL AFTER `appeal_blocked_at`,
  ADD COLUMN `appeal_block_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `appeal_blocked_by`;

ALTER TABLE `account_appeals`
  MODIFY COLUMN `status` enum('pending','approved','rejected','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  ADD COLUMN `last_message_at` datetime DEFAULT NULL AFTER `created_at`;

UPDATE `account_appeals` SET `last_message_at` = `created_at` WHERE `last_message_at` IS NULL;

CREATE TABLE `account_appeal_messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `unid` char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `appeal_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `author_type` enum('user','admin','note') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `author_id` int unsigned DEFAULT NULL,
  `author_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_unid` (`unid`),
  KEY `idx_appeal` (`appeal_id`,`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
