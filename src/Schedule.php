<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

use PDO;
use PDOException;
use Throwable;

/**
 * 定时任务：服务器上一条 crontab 每分钟调用 `php bin/nomen schedule run`，
 * 每个任务自己声明间隔，由这里决定这一分钟该跑谁。
 *
 * 没有 cron 的站点照常工作 —— 任务只是不按点跑，功能本身不依赖它们。
 */
final class Schedule
{
    /** 任务卡住多久之后允许重试（秒） */
    private const LOCK_TTL = 600;

    /** 一次性任务被领走之后多久没跑完就放回队列（秒） */
    private const QUEUE_LOCK_TTL = 600;

    /** 运行记录保留多久（秒） */
    private const RUN_TTL = 7 * 86400;

    /** 间隔下限，避免插件写 every => 1 把机器打满 */
    private const MIN_INTERVAL = 30;

    /** 心跳超过这么久没来就算 cron 没配（秒） */
    private const STALE_AFTER = 180;

    /**
     * 核心任务 + 插件通过 schedule.tasks 钩子追加的任务。
     * 同 id 先注册的生效，核心的不会被插件顶掉。
     *
     * @return array<string, array{id: string, label: string, owner: string, every: int, daily_at: ?string, run: callable}>
     */
    public static function tasks(): array
    {
        $all = [];

        $core = [
            [
                'id'    => 'core.tick',
                'label' => 'Scheduler heartbeat',
                'owner' => 'core',
                'every' => 60,
                'run'   => static function (): void {
                },
            ],
            [
                'id'    => 'update.check',
                'label' => 'Update check',
                'owner' => 'core',
                // 每小时问一次，AutoUpdate 自己按 config/autoupdate.php 的 interval / check_at 决定要不要真的查
                'every' => 3600,
                'run'   => static function (): void {
                    AutoUpdate::scheduled();
                },
            ],
            [
                'id'    => 'botkeys.expire',
                'label' => 'Expire bot keys and prune events',
                'owner' => 'core',
                // 到期未吊销的密钥每小时标一次 expired；校验本来就不认过期密钥，这步只让列表显示对。
                // 顺手按 events.retention_days 清旧事件（0 = 不清理），不然 bot_events 只增不减。
                'every' => 3600,
                'run'   => static function (): void {
                    if (!Features::enabled('botkeys')) {
                        return;
                    }

                    BotKeys::expireDue();

                    $days = BotScopes::retentionDays();
                    if ($days > 0) {
                        BotKeys::pruneEvents($days);
                    }
                },
            ],
            [
                'id'    => 'avatars.prune',
                'label' => 'Prune unused avatars',
                'owner' => 'core',
                'every' => 86400,
                'run'   => static function (): void {
                    $days = Avatars::retentionDays();
                    if ($days > 0) {
                        Avatars::prune($days, true);
                    }
                },
            ],
            [
                'id'    => 'update.manual',
                'label' => 'Manual update',
                'owner' => 'core',
                // 后台点「立即更新」后写一个标记，这里每分钟捡一次
                'every' => 60,
                'run'   => static function (): void {
                    AutoUpdate::runManualIfQueued();
                },
            ],
        ];

        foreach ($core as $task) {
            $task = self::normalize($task);
            if ($task !== null) {
                $all[$task['id']] = $task;
            }
        }

        $extra = Hooks::filter('schedule.tasks', []);
        if (is_array($extra)) {
            foreach ($extra as $task) {
                $task = self::normalize($task);
                if ($task !== null && !isset($all[$task['id']])) {
                    $all[$task['id']] = $task;
                }
            }
        }

        return $all;
    }

    /**
     * 插件交上来的任务长这样：
     * ['id' => 'pages.sitemap', 'label' => 'Sitemap', 'every' => 600, 'run' => fn() => ...]
     * 或者用 'daily_at' => '03:10' 代替 'every'（按 PHP 时区算）。
     *
     * @return array{id: string, label: string, owner: string, every: int, daily_at: ?string, run: callable}|null
     */
    private static function normalize(mixed $task): ?array
    {
        if (!is_array($task) || !is_callable($task['run'] ?? null)) {
            return null;
        }

        $id = (string)($task['id'] ?? '');
        if (preg_match('/^[a-z][a-z0-9._-]{0,63}$/i', $id) !== 1) {
            error_log('[schedule] 任务 id 不合法，已忽略: ' . $id);
            return null;
        }

        $dailyAt = trim((string)($task['daily_at'] ?? ''));
        if ($dailyAt !== '') {
            if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $dailyAt, $m) !== 1) {
                error_log('[schedule] ' . $id . ' 的 daily_at 不是 HH:MM，已忽略');
                return null;
            }
            $dailyAt = sprintf('%02d:%02d', (int)$m[1], (int)$m[2]);
        }

        return [
            'id'       => $id,
            'label'    => (string)($task['label'] ?? $id),
            'owner'    => (string)($task['owner'] ?? ''),
            'every'    => $dailyAt === '' ? max(self::MIN_INTERVAL, (int)($task['every'] ?? 300)) : 86400,
            'daily_at' => $dailyAt === '' ? null : $dailyAt,
            'run'      => $task['run'],
        ];
    }

    /** 下一次该跑的时间（Unix 时间戳） */
    public static function nextRunAt(array $task, int $now): int
    {
        if (!empty($task['daily_at'])) {
            [$hour, $minute] = array_map('intval', explode(':', (string)$task['daily_at']));
            $zone = Time::siteZone();
            $at = (new \DateTimeImmutable('@' . $now))->setTimezone($zone)->setTime($hour, $minute);

            return $at->getTimestamp() > $now ? $at->getTimestamp() : $at->modify('+1 day')->getTimestamp();
        }

        return $now + max(self::MIN_INTERVAL, (int)($task['every'] ?? 300));
    }

    /**
     * 跑这一分钟到点的任务。返回要打印的日志行。
     *
     * @return string[]
     */
    public static function run(int $budget = 45): array
    {
        $out = [];
        $db = Database::getInstance();
        $budget = max(5, (int)Hooks::filter('schedule.budget', $budget));
        $deadline = time() + $budget;
        Hooks::run('schedule.run.before', [$budget]);

        self::runQueue($db, $deadline, $out);
        self::pruneRuns($db);

        foreach (self::tasks() as $task) {
            if (time() >= $deadline) {
                $out[] = '时间预算用完，剩下的任务下一次心跳继续';
                break;
            }

            self::ensureRow($db, $task);
            if (!self::claim($db, $task['id'])) {
                continue;
            }

            $started = microtime(true);
            $status = 'ok';
            $error = '';
            $runId = self::startRun($db, $task['id'], 'task');

            try {
                if (Hooks::run('schedule.task.before', [$task['id'], 'task', []]) === false) {
                    $status = 'skipped';
                } else {
                    ($task['run'])();
                }
            } catch (Throwable $e) {
                $status = 'error';
                $error = mb_substr($e->getMessage(), 0, 1000);
                error_log('[schedule] ' . $task['id'] . ' 失败: ' . $e->getMessage());
            }

            self::finish($db, $task, $status, $error);
            $elapsed = microtime(true) - $started;
            self::finishRun($db, $runId, $status, $error, $elapsed);
            Hooks::run('schedule.task.after', [$task['id'], 'task', $status, $error, $elapsed]);

            $out[] = sprintf(
                '%s %s %s (%.2fs)',
                Time::localNow(),
                $task['id'],
                $status,
                $elapsed
            );
        }

        Hooks::run('schedule.run.after', [$out]);

        return $out;
    }

    /**
     * 把一次性任务排到下一分钟。插件通过 schedule.handlers 注册 task => callable，
     * 之后在任何钩子里调用这里就能让它在下次心跳跑起来（没有 cron 的站会等下一次请求）。
     *
     * @param array<string, mixed> $payload
     */
    public static function soon(string $task, array $payload = [], ?int $dueAt = null): bool
    {
        $task = strtolower(trim($task));
        if (!preg_match('/^[a-z][a-z0-9._-]{0,63}$/', $task)) {
            error_log('[schedule] 排入队列的任务 id 不合法：' . $task);
            return false;
        }
        if (!isset(self::handlers()[$task])) {
            error_log('[schedule] 排入队列失败，没有注册 handler：' . $task);
            return false;
        }
        if (!self::readyTable('scheduled_queue')) {
            return false;
        }

        $dueAt ??= self::nextMinute();

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare(
                'INSERT INTO scheduled_queue (task, payload, due_at, created_at, claimed_until, status)
                 VALUES (:task, :payload, :due, :created, 0, :status)'
            );
            $stmt->execute([
                ':task'    => $task,
                ':payload' => (string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':due'     => $dueAt,
                ':created' => time(),
                ':status'  => 'queued',
            ]);

            Hooks::run('schedule.enqueued', [$task, $payload, $dueAt, (int)$db->lastInsertId()]);

            return true;
        } catch (Throwable $e) {
            error_log('[schedule] 排入队列失败：' . $e->getMessage());

            return false;
        }
    }

    /** 下一分钟的起点（Unix 时间戳）。 */
    public static function nextMinute(?int $now = null): int
    {
        $now ??= time();

        return (intdiv($now, 60) + 1) * 60;
    }

    /**
     * 插件注册的一次性任务：id => callable(array $payload)。
     *
     * @return array<string, callable>
     */
    public static function handlers(): array
    {
        $out = [];
        $provided = Hooks::filter('schedule.handlers', []);

        foreach ((array)$provided as $id => $handler) {
            $id = strtolower(trim((string)$id));
            if ($id === '' || !preg_match('/^[a-z][a-z0-9._-]{0,63}$/', $id) || !is_callable($handler)) {
                continue;
            }
            $out[$id] = $handler;
        }

        return $out;
    }

    /** 正在跑的任务（最近 10 分钟内有开始、还没结束的记录）。 */
    public static function running(): array
    {
        if (!self::readyTable('scheduled_runs')) {
            return [];
        }

        try {
            $stmt = Database::getInstance()->prepare(
                'SELECT * FROM scheduled_runs WHERE finished_at = 0 AND started_at >= :since ORDER BY started_at ASC'
            );
            $stmt->execute([':since' => time() - 600]);

            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log('[schedule] 读取运行状态失败：' . $e->getMessage());

            return [];
        }
    }

    /** 最近的运行记录，新的在前。 */
    public static function recentRuns(int $limit = 50): array
    {
        if (!self::readyTable('scheduled_runs')) {
            return [];
        }

        try {
            $stmt = Database::getInstance()->prepare(
                'SELECT * FROM scheduled_runs ORDER BY id DESC LIMIT :limit'
            );
            $stmt->bindValue(':limit', max(1, min(200, $limit)), PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log('[schedule] 读取运行记录失败：' . $e->getMessage());

            return [];
        }
    }

    /** @return array{pending: int, running: int, done: int, error: int} */
    public static function queueStats(): array
    {
        $out = ['pending' => 0, 'running' => 0, 'done' => 0, 'error' => 0];
        if (!self::readyTable('scheduled_queue')) {
            return $out;
        }

        try {
            foreach (Database::getInstance()->query(
                'SELECT status, COUNT(*) AS n FROM scheduled_queue GROUP BY status'
            )->fetchAll() ?: [] as $row) {
                $status = (string)($row['status'] ?? '');
                $count = (int)($row['n'] ?? 0);
                if ($status === 'queued') {
                    $out['pending'] += $count;
                } elseif ($status === 'running') {
                    $out['running'] += $count;
                } elseif ($status === 'done' || $status === 'ok' || $status === 'skipped') {
                    $out['done'] += $count;
                } else {
                    $out['error'] += $count;
                }
            }
        } catch (PDOException $e) {
            error_log('[schedule] 读取队列状态失败：' . $e->getMessage());
        }

        return $out;
    }

    /**
     * 跑队列里到点的一次性任务。
     *
     * @param string[] $out
     */
    private static function runQueue(PDO $db, int $deadline, array &$out): void
    {
        if (!self::readyTable('scheduled_queue')) {
            return;
        }

        $handlers = self::handlers();
        $limit = 50;

        while ($limit-- > 0 && time() < $deadline) {
            $now = time();

            try {
                $stmt = $db->prepare(
                    'SELECT * FROM scheduled_queue
                     WHERE status = :queued AND due_at <= :now AND claimed_until < :now2
                     ORDER BY due_at ASC, id ASC LIMIT 1'
                );
                $stmt->execute([':queued' => 'queued', ':now' => $now, ':now2' => $now]);
                $row = $stmt->fetch();
                if (!$row) {
                    return;
                }

                $claim = $db->prepare(
                    'UPDATE scheduled_queue SET status = :running, claimed_until = :until
                     WHERE id = :id AND status = :queued2'
                );
                $claim->execute([
                    ':running' => 'running',
                    ':until'   => $now + self::QUEUE_LOCK_TTL,
                    ':id'      => (int)$row['id'],
                    ':queued2' => 'queued',
                ]);
                if ($claim->rowCount() !== 1) {
                    continue;
                }
            } catch (PDOException $e) {
                error_log('[schedule] 读取队列失败：' . $e->getMessage());
                return;
            }

            $task = (string)$row['task'];
            $payload = json_decode((string)($row['payload'] ?? ''), true);
            $payload = is_array($payload) ? $payload : [];

            $started = microtime(true);
            $status = 'ok';
            $error = '';
            $runId = self::startRun($db, $task, 'queue');

            $handler = $handlers[$task] ?? null;
            if (!is_callable($handler)) {
                $status = 'error';
                $error = '没有注册 schedule.handlers：' . $task;
            } elseif (Hooks::run('schedule.task.before', [$task, 'queue', $payload]) === false) {
                $status = 'skipped';
            } else {
                try {
                    $handler($payload);
                } catch (Throwable $e) {
                    $status = 'error';
                    $error = mb_substr($e->getMessage(), 0, 1000);
                    error_log('[schedule] queue:' . $task . ' 失败: ' . $e->getMessage());
                }
            }

            $elapsed = microtime(true) - $started;
            self::finishQueue($db, (int)$row['id'], $status, $error);
            self::finishRun($db, $runId, $status, $error, $elapsed);
            Hooks::run('schedule.task.after', [$task, 'queue', $status, $error, $elapsed]);

            $out[] = sprintf('%s queue:%s %s (%.2fs)', Time::localNow(), $task, $status, $elapsed);
        }
    }

    private static function finishQueue(PDO $db, int $id, string $status, string $error): void
    {
        try {
            $stmt = $db->prepare(
                'UPDATE scheduled_queue SET status = :status, error = :error, finished_at = :now, claimed_until = 0
                 WHERE id = :id'
            );
            $stmt->execute([
                ':status' => $status,
                ':error'  => $error,
                ':now'    => time(),
                ':id'     => $id,
            ]);
        } catch (PDOException $e) {
            error_log('[schedule] 写回队列状态失败：' . $e->getMessage());
        }
    }

    private static function startRun(PDO $db, string $task, string $kind): int
    {
        if (!self::readyTable('scheduled_runs')) {
            return 0;
        }

        try {
            $stmt = $db->prepare(
                'INSERT INTO scheduled_runs (task, kind, started_at, finished_at, status, output)
                 VALUES (:task, :kind, :started, 0, :status, :output)'
            );
            $stmt->execute([
                ':task'    => $task,
                ':kind'    => $kind,
                ':started' => time(),
                ':status'  => 'running',
                ':output'  => '',
            ]);

            return (int)$db->lastInsertId();
        } catch (PDOException $e) {
            error_log('[schedule] 写运行记录失败：' . $e->getMessage());

            return 0;
        }
    }

    private static function finishRun(PDO $db, int $id, string $status, string $error, float $elapsed): void
    {
        if ($id <= 0) {
            return;
        }

        try {
            $stmt = $db->prepare(
                'UPDATE scheduled_runs SET finished_at = :now, status = :status, output = :output WHERE id = :id'
            );
            $stmt->execute([
                ':now'    => time(),
                ':status' => $status,
                ':output' => mb_substr(sprintf('%s (%.2fs)', $error, $elapsed), 0, 1000),
                ':id'     => $id,
            ]);
        } catch (PDOException $e) {
            error_log('[schedule] 写回运行记录失败：' . $e->getMessage());
        }
    }

    private static function pruneRuns(PDO $db): void
    {
        if (!self::readyTable('scheduled_runs')) {
            return;
        }

        try {
            $cutoff = time() - self::RUN_TTL;
            $stmt = $db->prepare('DELETE FROM scheduled_runs WHERE started_at < :cutoff');
            $stmt->execute([':cutoff' => $cutoff]);

            if (self::readyTable('scheduled_queue')) {
                $queue = $db->prepare(
                    'DELETE FROM scheduled_queue WHERE status NOT IN (:queued, :running) AND finished_at < :cutoff'
                );
                $queue->execute([':queued' => 'queued', ':running' => 'running', ':cutoff' => $cutoff]);
            }
        } catch (PDOException $e) {
            error_log('[schedule] 清理运行记录失败：' . $e->getMessage());
        }
    }

    /** 任务第一次出现时补一行；间隔改了跟着更新 */
    private static function ensureRow(PDO $db, array $task): void
    {
        $db->prepare(Database::dialectFor($db)->insertIgnore(
            'INSERT IGNORE INTO scheduled_tasks (name, interval_seconds, next_run_at) VALUES (:name, :every, 0)'
        ))->execute([':name' => $task['id'], ':every' => $task['every']]);

        $db->prepare(
            'UPDATE scheduled_tasks SET interval_seconds = :every WHERE name = :name AND interval_seconds <> :every2'
        )->execute([':every' => $task['every'], ':name' => $task['id'], ':every2' => $task['every']]);
    }

    /** 一条 UPDATE 抢任务：next_run_at 到点、而且没被别人占着 */
    private static function claim(PDO $db, string $id): bool
    {
        $now = time();
        $stmt = $db->prepare(
            'UPDATE scheduled_tasks SET running_until = :until, last_run_at = :now, last_status = :running '
            . 'WHERE name = :name AND next_run_at <= :now2 AND running_until < :now3'
        );
        $stmt->execute([
            ':until'   => $now + self::LOCK_TTL,
            ':now'     => $now,
            ':running' => 'running',
            ':name'    => $id,
            ':now2'    => $now,
            ':now3'    => $now,
        ]);

        return $stmt->rowCount() === 1;
    }

    private static function finish(PDO $db, array $task, string $status, string $error): void
    {
        $now = time();
        $stmt = $db->prepare(
            'UPDATE scheduled_tasks SET running_until = 0, last_finished_at = :now, last_status = :status, '
            . 'last_error = :error, next_run_at = :next, '
            . 'failures = CASE WHEN :is_error = 1 THEN failures + 1 ELSE 0 END '
            . 'WHERE name = :name'
        );
        $stmt->execute([
            ':now'      => $now,
            ':status'   => $status,
            ':error'    => $error,
            ':next'     => self::nextRunAt($task, $now),
            ':is_error' => $status === 'error' ? 1 : 0,
            ':name'     => $task['id'],
        ]);
    }

    /** 表在不在：老站还没跑 upgrade 时后台只提示，不炸 */
    public static function ready(): bool
    {
        return self::readyTable('scheduled_tasks');
    }

    private static function readyTable(string $table): bool
    {
        try {
            $db = Database::getInstance();

            return Database::dialectFor($db)->tableExists($db, $table);
        } catch (Throwable) {
            return false;
        }
    }

    /** 后台「设置」页用：任务清单 + 库里记录的状态 */
    public static function status(): array
    {
        $rows = [];
        if (self::ready()) {
            try {
                foreach (Database::getInstance()->query('SELECT * FROM scheduled_tasks')->fetchAll() ?: [] as $row) {
                    $rows[(string)$row['name']] = $row;
                }
            } catch (PDOException $e) {
                error_log('[schedule] 读取任务状态失败: ' . $e->getMessage());
            }
        }

        $tasks = [];
        foreach (self::tasks() as $id => $task) {
            $row = $rows[$id] ?? [];
            $tasks[] = [
                'id'        => $id,
                'label'     => $task['label'],
                'owner'     => $task['owner'],
                'every'     => $task['every'],
                'dailyAt'   => $task['daily_at'],
                'lastRun'   => (int)($row['last_run_at'] ?? 0),
                'nextRun'   => (int)($row['next_run_at'] ?? 0),
                'status'    => (string)($row['last_status'] ?? ''),
                'error'     => (string)($row['last_error'] ?? ''),
                'failures'  => (int)($row['failures'] ?? 0),
                'running'   => (int)($row['running_until'] ?? 0) > time(),
            ];
        }

        return [
            'ready'       => self::ready(),
            'crontab'     => self::crontab(),
            'lastTick'    => (int)($rows['core.tick']['last_run_at'] ?? 0),
            'tasks'       => $tasks,
            'queue'       => self::queueStats(),
            'handlers'    => array_keys(self::handlers()),
            'running'     => self::running(),
            'recentRuns'  => self::recentRuns(20),
            'nextMinute'  => self::nextMinute(),
        ];
    }

    /** 后台顶部提示用：cron 有没有在跑 */
    public static function banner(): array
    {
        if (!self::ready()) {
            return ['ready' => false, 'stale' => false, 'lastTick' => 0];
        }

        try {
            $stmt = Database::getInstance()->prepare('SELECT last_run_at FROM scheduled_tasks WHERE name = :name');
            $stmt->execute([':name' => 'core.tick']);
            $last = (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            $last = 0;
        }

        return [
            'ready'    => true,
            'stale'    => $last === 0 || time() - $last > self::STALE_AFTER,
            'lastTick' => $last,
        ];
    }

    /** 后台「立即运行」：只把 next_run_at 拨到现在，真正执行交给下一次心跳 */
    public static function requestNow(string $id): bool
    {
        if (!isset(self::tasks()[$id]) || !self::ready()) {
            return false;
        }

        $stmt = Database::getInstance()->prepare('UPDATE scheduled_tasks SET next_run_at = 0 WHERE name = :name');
        $stmt->execute([':name' => $id]);

        return true;
    }

    /** 文档和后台里给站长抄的那一条 */
    public static function crontab(): string
    {
        $root = dirname(__DIR__);
        $bin = $root . '/bin/nomen';
        if (str_contains($bin, ' ')) {
            $bin = "'" . $bin . "'";
        }

        return '* * * * * php ' . $bin . ' schedule run >/dev/null 2>&1';
    }
}
