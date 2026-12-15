-- 后台建的自定义权限组（内置组仍写在 config/permissions.php）
CREATE TABLE IF NOT EXISTS permission_groups (
  name TEXT NOT NULL PRIMARY KEY,
  label TEXT NOT NULL,
  created_by INTEGER NOT NULL DEFAULT 0,
  created_at INTEGER NOT NULL DEFAULT (strftime('%s','now'))
);
