ALTER TABLE `users`
  ADD COLUMN `disabled_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `status`,
  ADD COLUMN `disabled_note` text COLLATE utf8mb4_unicode_ci AFTER `disabled_reason`,
  ADD COLUMN `disabled_at` datetime DEFAULT NULL AFTER `disabled_note`,
  ADD COLUMN `disabled_by` int unsigned DEFAULT NULL AFTER `disabled_at`;
