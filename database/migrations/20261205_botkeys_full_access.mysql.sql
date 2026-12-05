-- BotKey 完全访问：这把密钥的写操作不再逐次审批
ALTER TABLE `bot_keys`
  ADD COLUMN `full_access` tinyint(1) NOT NULL DEFAULT 0 AFTER `resources`;
