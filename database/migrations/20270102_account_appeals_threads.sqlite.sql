ALTER TABLE users ADD COLUMN appeal_blocked_at TEXT DEFAULT NULL;
ALTER TABLE users ADD COLUMN appeal_blocked_by INTEGER DEFAULT NULL;
ALTER TABLE users ADD COLUMN appeal_block_reason TEXT DEFAULT NULL;

CREATE TABLE account_appeals_new (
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
  last_message_at TEXT DEFAULT NULL,
  CHECK (status IN ('pending','approved','rejected','closed'))
);
INSERT INTO account_appeals_new
  (id, unid, user_id, message, status, admin_reply, reviewed_by, reviewed_at,
   ip_address, user_agent, created_at, last_message_at)
SELECT id, unid, user_id, message, status, admin_reply, reviewed_by, reviewed_at,
       ip_address, user_agent, created_at, COALESCE(created_at, datetime('now'))
  FROM account_appeals;
DROP TABLE account_appeals;
ALTER TABLE account_appeals_new RENAME TO account_appeals;
CREATE INDEX idx_account_appeals_user ON account_appeals (user_id);
CREATE INDEX idx_account_appeals_status_created ON account_appeals (status, created_at);
CREATE UNIQUE INDEX idx_account_appeals_unid ON account_appeals (unid);
CREATE TRIGGER account_appeals__insert_defaults AFTER INSERT ON account_appeals
BEGIN
  UPDATE account_appeals SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END,
    last_message_at = CASE WHEN NEW.last_message_at IS NULL OR NEW.last_message_at = ''
      THEN (CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END)
      ELSE NEW.last_message_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TABLE account_appeal_messages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  unid TEXT NOT NULL,
  appeal_id INTEGER NOT NULL,
  user_id INTEGER NOT NULL,
  author_type TEXT NOT NULL DEFAULT 'user',
  author_id INTEGER DEFAULT NULL,
  author_name TEXT DEFAULT NULL,
  body TEXT NOT NULL,
  ip_address TEXT DEFAULT NULL,
  user_agent TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT '',
  CHECK (author_type IN ('user','admin','note'))
);
CREATE INDEX idx_account_appeal_messages_appeal ON account_appeal_messages (appeal_id, id);
CREATE INDEX idx_account_appeal_messages_user ON account_appeal_messages (user_id);
CREATE UNIQUE INDEX idx_account_appeal_messages_unid ON account_appeal_messages (unid);
CREATE TRIGGER account_appeal_messages__insert_defaults AFTER INSERT ON account_appeal_messages
BEGIN
  UPDATE account_appeal_messages SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;
