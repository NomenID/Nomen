-- BotKey 管理能力：吊销原因 + 记录「哪把 key 建的开放平台应用」
ALTER TABLE `bot_keys`
  ADD COLUMN `revoked_reason` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'manual=人工吊销, expired=到期' AFTER `revoked_at`;

ALTER TABLE `oauth_clients`
  ADD COLUMN `created_by_bot_key` char(26) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL COMMENT '由哪把 BotKey 创建（own 权限用）' AFTER `developer_id`;
