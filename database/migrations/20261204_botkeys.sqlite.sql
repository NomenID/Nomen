CREATE TABLE IF NOT EXISTS bot_keys (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  key_uid TEXT NOT NULL UNIQUE,
  token_hash TEXT NOT NULL UNIQUE,
  token_prefix TEXT NOT NULL,
  user_id INTEGER NOT NULL,
  name TEXT NOT NULL,
  audience TEXT NOT NULL,
  scopes TEXT NOT NULL,
  resources TEXT DEFAULT NULL,
  created_by_client_id TEXT DEFAULT NULL,
  expires_at TEXT NOT NULL,
  last_used_at TEXT DEFAULT NULL,
  last_ip TEXT DEFAULT NULL,
  revoked_at TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_bot_keys_user ON bot_keys (user_id);
CREATE INDEX IF NOT EXISTS idx_bot_keys_expires ON bot_keys (expires_at);

CREATE TABLE IF NOT EXISTS bot_approvals (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  approval_uid TEXT NOT NULL UNIQUE,
  key_id INTEGER NOT NULL,
  key_uid TEXT NOT NULL,
  user_id INTEGER NOT NULL,
  audience TEXT NOT NULL,
  scope TEXT NOT NULL,
  action TEXT NOT NULL,
  summary TEXT NOT NULL,
  payload TEXT NOT NULL,
  payload_hash TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'pending',
  ip TEXT DEFAULT NULL,
  user_agent TEXT DEFAULT NULL,
  expires_at TEXT NOT NULL,
  decided_at TEXT DEFAULT NULL,
  decided_ip TEXT DEFAULT NULL,
  executed_at TEXT DEFAULT NULL,
  result TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_bot_approvals_key ON bot_approvals (key_id);
CREATE INDEX IF NOT EXISTS idx_bot_approvals_user_status ON bot_approvals (user_id, status);
CREATE INDEX IF NOT EXISTS idx_bot_approvals_hash ON bot_approvals (payload_hash);
CREATE INDEX IF NOT EXISTS idx_bot_approvals_expires ON bot_approvals (expires_at);

CREATE TABLE IF NOT EXISTS bot_events (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  key_id INTEGER DEFAULT NULL,
  key_uid TEXT DEFAULT NULL,
  user_id INTEGER DEFAULT NULL,
  audience TEXT NOT NULL DEFAULT '',
  scope TEXT NOT NULL DEFAULT '',
  action TEXT NOT NULL DEFAULT '',
  status TEXT NOT NULL DEFAULT '',
  detail TEXT DEFAULT NULL,
  ip TEXT DEFAULT NULL,
  user_agent TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_bot_events_user ON bot_events (user_id);
CREATE INDEX IF NOT EXISTS idx_bot_events_key ON bot_events (key_id);
CREATE INDEX IF NOT EXISTS idx_bot_events_created ON bot_events (created_at);
