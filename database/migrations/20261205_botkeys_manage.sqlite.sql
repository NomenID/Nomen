-- BotKey 管理能力：吊销原因 + 记录「哪把 key 建的开放平台应用」
ALTER TABLE bot_keys ADD COLUMN revoked_reason TEXT DEFAULT NULL;
ALTER TABLE oauth_clients ADD COLUMN created_by_bot_key TEXT DEFAULT NULL;
