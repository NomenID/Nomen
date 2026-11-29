CREATE TABLE IF NOT EXISTS user_activity (
  user_id INTEGER PRIMARY KEY,
  last_active_at TEXT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_user_activity_last_active ON user_activity (last_active_at);
