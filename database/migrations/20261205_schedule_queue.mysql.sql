-- 一次性的「下一分钟」任务队列，以及调度器最近跑过什么
CREATE TABLE IF NOT EXISTS `scheduled_queue` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task` varchar(64) NOT NULL,
  `payload` mediumtext NOT NULL,
  `due_at` bigint NOT NULL DEFAULT 0,
  `created_at` bigint NOT NULL DEFAULT 0,
  `claimed_until` bigint NOT NULL DEFAULT 0,
  `status` varchar(16) NOT NULL DEFAULT 'queued',
  `error` varchar(1000) NOT NULL DEFAULT '',
  `finished_at` bigint NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_scheduled_queue_due` (`status`, `due_at`),
  KEY `idx_scheduled_queue_task` (`task`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `scheduled_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task` varchar(64) NOT NULL,
  `kind` varchar(16) NOT NULL DEFAULT 'task',
  `started_at` bigint NOT NULL DEFAULT 0,
  `finished_at` bigint NOT NULL DEFAULT 0,
  `status` varchar(16) NOT NULL DEFAULT '',
  `output` varchar(1000) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_scheduled_runs_started` (`started_at`),
  KEY `idx_scheduled_runs_open` (`finished_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
