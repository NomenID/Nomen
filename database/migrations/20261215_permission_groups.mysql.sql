-- 后台建的自定义权限组（内置组仍写在 config/permissions.php）
CREATE TABLE IF NOT EXISTS `permission_groups` (
  `name` varchar(64) NOT NULL,
  `label` varchar(191) NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
