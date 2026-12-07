-- 记录后台建号人：管理员只能删自己手动创建、创建未满 3 天的账号，其余走 sudo
ALTER TABLE users ADD COLUMN created_by INTEGER DEFAULT NULL;
CREATE INDEX IF NOT EXISTS idx_created_by ON users (created_by);
