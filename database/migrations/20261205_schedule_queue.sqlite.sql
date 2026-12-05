-- 一次性的「下一分钟」任务队列，以及调度器最近跑过什么
CREATE TABLE IF NOT EXISTS scheduled_queue (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  task TEXT NOT NULL,
  payload TEXT NOT NULL DEFAULT '',
  due_at INTEGER NOT NULL DEFAULT 0,
  created_at INTEGER NOT NULL DEFAULT 0,
  claimed_until INTEGER NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT 'queued',
  error TEXT NOT NULL DEFAULT '',
  finished_at INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS idx_scheduled_queue_due ON scheduled_queue (status, due_at);
CREATE INDEX IF NOT EXISTS idx_scheduled_queue_task ON scheduled_queue (task);

CREATE TABLE IF NOT EXISTS scheduled_runs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  task TEXT NOT NULL,
  kind TEXT NOT NULL DEFAULT 'task',
  started_at INTEGER NOT NULL DEFAULT 0,
  finished_at INTEGER NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT '',
  output TEXT NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS idx_scheduled_runs_started ON scheduled_runs (started_at);
CREATE INDEX IF NOT EXISTS idx_scheduled_runs_open ON scheduled_runs (finished_at);
