CREATE TABLE IF NOT EXISTS `user_activity` (
  `user_id` int unsigned NOT NULL,
  `last_active_at` datetime NOT NULL,
  PRIMARY KEY (`user_id`),
  KEY `idx_last_active` (`last_active_at`),
  CONSTRAINT `user_activity_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
