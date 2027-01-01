CREATE TABLE account_appeals (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  unid TEXT NOT NULL,
  user_id INTEGER NOT NULL,
  message TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'pending',
  admin_reply TEXT DEFAULT NULL,
  reviewed_by INTEGER DEFAULT NULL,
  reviewed_at TEXT DEFAULT NULL,
  ip_address TEXT DEFAULT NULL,
  user_agent TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT '',
  CHECK (status IN ('pending','approved','rejected'))
);
CREATE INDEX idx_account_appeals_user ON account_appeals (user_id);
CREATE INDEX idx_account_appeals_status_created ON account_appeals (status, created_at);
CREATE UNIQUE INDEX idx_account_appeals_unid ON account_appeals (unid);
CREATE TRIGGER account_appeals__insert_defaults AFTER INSERT ON account_appeals
BEGIN
  UPDATE account_appeals SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;
