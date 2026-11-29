<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;
use Throwable;

/**
 * 时间口径：库里一律 UTC，PHP 默认也 UTC；只有给人看的时候才转站点 / 用户时区。
 *
 * 站点时区来自 config/time.php，用户时区存在 users.timezone（可为空 = 跟随站点）。
 * CLI、定时任务、维护窗口没有登录用户，统一用站点时区。
 */
final class Time
{
    public const UTC_FORMAT = 'Y-m-d H:i:s';

    /** @var array<string, mixed>|null */
    private static ?array $config = null;

    private static ?DateTimeZone $siteZone = null;

    /** @var array<int, string> */
    private static array $storedUserZones = [];

    /** @var array<int, DateTimeZone> */
    private static array $userZones = [];

    /** @var array<int, string> */
    private static array $storedUserZonesLoaded = [];

    /** @var string[]|null 下拉列表用的规范名 */
    private static ?array $canonicalZoneNames = null;

    /** @var string[]|null 校验时连兼容别名一起认 */
    private static ?array $allZoneNames = null;

    /** PHP 启动前的默认时区：老站升级时没配 legacy_timezone 的最后兜底 */
    private static ?string $systemZoneName = null;

    public static function boot(): void
    {
        self::$systemZoneName ??= date_default_timezone_get();
        date_default_timezone_set('UTC');
    }

    public static function systemZoneName(): ?string
    {
        return self::$systemZoneName;
    }

    /** @return array<string, mixed> */
    public static function config(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        $defaults = [
            'timezone'        => 'UTC',
            'user_timezone'   => true,
            'legacy_timezone' => null,
            'resolver'        => null,
        ];

        $file = dirname(__DIR__) . '/config/time.php';
        $loaded = is_file($file) ? require $file : [];

        return self::$config = array_merge($defaults, is_array($loaded) ? $loaded : []);
    }

    /** 测试用：清掉请求内缓存 */
    public static function flush(): void
    {
        self::$config = null;
        self::$siteZone = null;
        self::$storedUserZones = [];
        self::$userZones = [];
        self::$storedUserZonesLoaded = [];
        self::$canonicalZoneNames = null;
        self::$allZoneNames = null;
    }

    public static function userTimeZoneAllowed(): bool
    {
        return filter_var(self::config()['user_timezone'] ?? true, FILTER_VALIDATE_BOOLEAN);
    }

    public static function siteZone(): DateTimeZone
    {
        $config = self::config();
        $resolver = $config['resolver'] ?? null;

        if (is_callable($resolver)) {
            try {
                $zone = self::zoneFrom($resolver(new DateTimeImmutable('now', new DateTimeZone('UTC'))));
                if ($zone !== null) {
                    return $zone;
                }
                error_log('[time] resolver 返回了非法时区，回退到 config/time.php 的 timezone');
            } catch (Throwable $e) {
                error_log('[time] resolver 执行失败：' . $e->getMessage());
            }
        }

        if (self::$siteZone === null) {
            self::$siteZone = self::zoneFrom($config['timezone'] ?? '') ?? new DateTimeZone('UTC');
        }

        return self::$siteZone;
    }

    public static function siteZoneName(): string
    {
        return self::siteZone()->getName();
    }

    /**
     * 当前请求该用的时区：登录用户选了就用用户的，否则站点时区。
     */
    public static function zoneFor(?int $userId = null): DateTimeZone
    {
        $userId ??= (int)($_SESSION['user_id'] ?? 0);

        if ($userId <= 0 || !self::userTimeZoneAllowed()) {
            return self::siteZone();
        }

        if (isset(self::$userZones[$userId])) {
            return self::$userZones[$userId];
        }

        self::loadUserZone($userId);
        $stored = self::$storedUserZones[$userId] ?? '';
        $zone = $stored !== '' ? self::zoneFrom($stored) : null;

        return self::$userZones[$userId] = $zone ?? self::siteZone();
    }

    /** 用户改完时区后清掉请求内缓存 */
    public static function forgetUserZone(int $userId): void
    {
        unset(self::$storedUserZones[$userId], self::$storedUserZonesLoaded[$userId], self::$userZones[$userId]);
    }

    /** 用户在设置里选的值；空字符串 = 跟随站点 */
    public static function storedZoneName(int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }

        self::loadUserZone($userId);

        return self::$storedUserZones[$userId] ?? '';
    }

    /** 把时区显示成「Asia/Shanghai (UTC+08:00)」 */
    public static function zoneLabel(DateTimeZone|string|null $zone = null): string
    {
        $zone = is_string($zone) ? (self::zoneFrom($zone) ?? new DateTimeZone('UTC')) : ($zone ?? self::siteZone());
        $offset = $zone->getOffset(new DateTimeImmutable('now', new DateTimeZone('UTC')));

        return $zone->getName() . ' (UTC' . self::offsetLabel($offset) . ')';
    }

    public static function offsetLabel(int $offsetSeconds): string
    {
        $sign = $offsetSeconds < 0 ? '-' : '+';
        $offsetSeconds = abs($offsetSeconds);
        $hours = intdiv($offsetSeconds, 3600);
        $minutes = intdiv($offsetSeconds % 3600, 60);

        return sprintf('%s%02d:%02d', $sign, $hours, $minutes);
    }

    /** 当前 UTC 时间，写库用 */
    public static function now(): string
    {
        return gmdate(self::UTC_FORMAT);
    }

    public static function nowPlus(int $seconds): string
    {
        return gmdate(self::UTC_FORMAT, time() + $seconds);
    }

    /** 站点本地日期（用于生日上限、按天统计） */
    public static function siteDate(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->setTimezone(self::siteZone())
            ->format('Y-m-d');
    }

    /** 站点本地时间，CLI / 文件名 / 日志展示用 */
    public static function localNow(string $format = self::UTC_FORMAT): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->setTimezone(self::siteZone())
            ->format($format);
    }

    /** 站点本地当前分钟数（0-1439），维护窗口判定用 */
    public static function siteMinutesNow(): int
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->setTimezone(self::siteZone());

        return (int)$now->format('G') * 60 + (int)$now->format('i');
    }

    /**
     * 站点本地某一天的 00:00 对应的 UTC 字符串（含）。
     * 例：Asia/Shanghai 的 2026-11-29 → 2026-11-28 16:00:00
     */
    public static function siteDayStartUtc(?string $date = null): string
    {
        if ($date === null) {
            $date = self::siteDate();
        }

        return self::dayStartUtc($date, self::siteZone());
    }

    /** 指定时区某一天的 00:00 对应的 UTC 字符串（含） */
    public static function dayStartUtc(string $date, DateTimeZone|string|null $zone = null): string
    {
        $zone = self::resolveZone($zone);

        return (new DateTimeImmutable($date . ' 00:00:00', $zone))
            ->setTimezone(new DateTimeZone('UTC'))
            ->format(self::UTC_FORMAT);
    }

    /** 指定时区某一天的次日 00:00 对应的 UTC 字符串（不含，查询用 `<`） */
    public static function dayEndUtc(string $date, DateTimeZone|string|null $zone = null): string
    {
        $zone = self::resolveZone($zone);

        return (new DateTimeImmutable($date . ' 00:00:00', $zone))
            ->modify('+1 day')
            ->setTimezone(new DateTimeZone('UTC'))
            ->format(self::UTC_FORMAT);
    }

    public static function resolveZone(DateTimeZone|string|null $zone = null): DateTimeZone
    {
        if ($zone === null) {
            return self::siteZone();
        }
        if ($zone instanceof DateTimeZone) {
            return $zone;
        }

        return self::zoneFrom($zone) ?? self::siteZone();
    }

    /** 把一个 UTC 时间字符串转成当前用户看到的本地时间 */
    public static function display(?string $utc, string $format = 'Y-m-d H:i', ?int $userId = null): string
    {
        if ($utc === null || trim($utc) === '') {
            return '';
        }

        try {
            $dt = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
        } catch (Throwable) {
            return $utc;
        }

        return $dt->setTimezone(self::zoneFor($userId))->format($format);
    }

    /** 先加减一段时间再显示（例如设备信任期 +90 天） */
    public static function displayShifted(
        ?string $utc,
        string $modifier,
        string $format = 'Y-m-d H:i',
        ?int $userId = null
    ): string {
        if ($utc === null || trim($utc) === '') {
            return '';
        }

        try {
            $dt = (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->modify($modifier);
        } catch (Throwable) {
            return $utc;
        }

        return $dt->setTimezone(self::zoneFor($userId))->format($format);
    }

    public static function displayEpoch(int $timestamp, string $format = 'Y-m-d H:i', ?int $userId = null): string
    {
        return (new DateTimeImmutable('@' . $timestamp))
            ->setTimezone(self::zoneFor($userId))
            ->format($format);
    }

    /** 纯函数版本，测试 / 明确指定时区时用 */
    public static function formatIn(string $utc, string $format, DateTimeZone $zone): string
    {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($zone)->format($format);
    }

    /**
     * 把用户输入的本地时间（datetime-local / 'Y-m-d H:i:s'）转成 UTC 字符串。
     * 解析失败返回 null。
     */
    public static function parseLocal(?string $input, ?int $userId = null): ?string
    {
        if ($input === null) {
            return null;
        }

        return self::parseIn($input, self::zoneFor($userId));
    }

    public static function parseIn(string $input, DateTimeZone $zone): ?string
    {
        $input = trim(str_replace('T', ' ', $input));
        if ($input === '') {
            return null;
        }

        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $dt = DateTimeImmutable::createFromFormat('!' . $format, $input, $zone);
            if ($dt instanceof DateTimeImmutable) {
                return $dt->setTimezone(new DateTimeZone('UTC'))->format(self::UTC_FORMAT);
            }
        }

        return null;
    }

    /**
     * 把一行数据里所有 *_at 的 UTC 时间转成本地时间，供后台 / API 直接展示。
     * 只动形如 '2026-11-29 12:34:56' 的值，日期列（birth_date）和 epoch 不受影响。
     *
     * @param array<string, mixed> $row
     * @param string[]|null $keys 指定只转哪些键；null = 所有以 _at 结尾的键
     * @return array<string, mixed>
     */
    public static function localizeRow(array $row, ?array $keys = null, ?int $userId = null): array
    {
        foreach ($row as $key => $value) {
            if (!is_string($value) || $value === '') {
                continue;
            }
            if ($keys === null ? !str_ends_with((string)$key, '_at') : !in_array($key, $keys, true)) {
                continue;
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value) !== 1) {
                continue;
            }
            $row[$key] = self::display($value, 'Y-m-d H:i', $userId);
        }

        return $row;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param string[]|null $keys
     * @return array<int, array<string, mixed>>
     */
    public static function localizeRows(array $rows, ?array $keys = null, ?int $userId = null): array
    {
        return array_map(
            static fn(array $row): array => self::localizeRow($row, $keys, $userId),
            $rows
        );
    }

    /**
     * 设置页的时区下拉数据，按地区分组。
     *
     * @return array<int, array{label: string, zones: array<int, array{name: string, label: string}>}>
     */
    public static function timezoneOptions(): array
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $groups = [];

        foreach (self::canonicalZoneNames() as $name) {
            $zone = new DateTimeZone($name);
            $region = str_contains($name, '/') ? explode('/', $name, 2)[0] : 'Other';
            $groups[$region][] = [
                'name'  => $name,
                'label' => str_replace('_', ' ', $name) . ' (UTC' . self::offsetLabel($zone->getOffset($now)) . ')',
            ];
        }

        ksort($groups);
        $out = [];
        foreach ($groups as $region => $zones) {
            usort($zones, static fn(array $a, array $b): int => strcmp($a['name'], $b['name']));
            $out[] = ['label' => $region, 'zones' => $zones];
        }

        return $out;
    }

    public static function isValidZone(string $value): bool
    {
        return self::zoneFrom($value) !== null;
    }

    /** @return string[] 下拉列表只放规范名，别把 PRC / Factory 这类历史别名堆进去 */
    private static function canonicalZoneNames(): array
    {
        if (self::$canonicalZoneNames === null) {
            $names = DateTimeZone::listIdentifiers(DateTimeZone::ALL);
            sort($names);
            self::$canonicalZoneNames = $names;
        }

        return self::$canonicalZoneNames;
    }

    /** @return string[] 校验时兼容旧别名，已经存下来的值不会失效 */
    private static function allZoneNames(): array
    {
        if (self::$allZoneNames === null) {
            $names = DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC);
            sort($names);
            self::$allZoneNames = $names;
        }

        return self::$allZoneNames;
    }

    private static function zoneFrom(mixed $value): ?DateTimeZone
    {
        if ($value instanceof DateTimeZone) {
            return $value;
        }
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^[+-]\d{2}:\d{2}$/', $value) === 1) {
            try {
                return new DateTimeZone($value);
            } catch (Throwable) {
                return null;
            }
        }

        if (in_array($value, self::allZoneNames(), true)) {
            try {
                return new DateTimeZone($value);
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    private static function loadUserZone(int $userId): void
    {
        if (isset(self::$storedUserZonesLoaded[$userId])) {
            return;
        }

        self::$storedUserZonesLoaded[$userId] = '1';
        self::$storedUserZones[$userId] = '';

        try {
            $stmt = Database::getInstance()->prepare('SELECT timezone FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
            $value = $stmt->fetchColumn();
            if (is_string($value)) {
                self::$storedUserZones[$userId] = trim($value);
            }
        } catch (Throwable) {
            // 迁移还没跑（没有 users.timezone 列）或者库不可用：按站点时区走
        }
    }

    // ========== 旧数据转 UTC ==========

    public static function legacyConversionNeeded(PDO $pdo): bool
    {
        try {
            $stmt = $pdo->prepare('SELECT v FROM app_meta WHERE k = ?');
            $stmt->execute(['time_utc_at']);

            return $stmt->fetchColumn() === false;
        } catch (PDOException) {
            return true;
        }
    }

    /** config/time.php 里给旧数据用的时区；非法时返回 null */
    public static function legacyZone(): ?DateTimeZone
    {
        $config = self::config();
        $value = trim((string)($config['legacy_timezone'] ?? ''));
        if ($value === '') {
            $value = trim((string)($config['timezone'] ?? ''));
        }
        // 还是没配（默认 UTC）就用 PHP 启动前的默认时区：多数老站的旧数据就是它写的。
        // MySQL 的服务器时区如果和 PHP 不一致，站长要显式写 legacy_timezone。
        if ($value === '' || $value === 'UTC') {
            $value = self::$systemZoneName ?? 'UTC';
        }

        return self::zoneFrom($value);
    }

    public static function markLegacyConverted(PDO $pdo, int $rows = 0, string $zone = 'UTC'): void
    {
        try {
            $pdo->exec('CREATE TABLE IF NOT EXISTS app_meta (k varchar(64) NOT NULL, v text NOT NULL, PRIMARY KEY (k))');
        } catch (PDOException) {
            // 建不了就算了，下面插入会再报一次
        }

        $value = (string)json_encode([
            'at'   => self::now(),
            'zone' => $zone,
            'rows' => $rows,
        ], JSON_UNESCAPED_UNICODE);

        try {
            if (Database::dialectFor($pdo)->isSqlite()) {
                $sql = 'INSERT INTO app_meta (k, v) VALUES (?, ?) ON CONFLICT (k) DO UPDATE SET v = excluded.v';
            } else {
                $sql = 'INSERT INTO app_meta (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)';
            }
            $pdo->prepare($sql)->execute(['time_utc_at', $value]);
        } catch (PDOException $e) {
            error_log('[time] 记录 UTC 转换标记失败：' . $e->getMessage());
        }
    }

    /**
     * 把旧库里的 datetime 列从 $from 时区转成 UTC。
     *
     * MySQL 的 timestamp 列本身按 UTC 存，不在这里动；只处理 datetime。
     * SQLite 没有类型，按 *_at 列名 + 值格式识别。
     *
     * @param callable(string):void|null $log
     */
    public static function convertLegacy(PDO $pdo, DateTimeZone $from, ?callable $log = null): int
    {
        $utc = new DateTimeZone('UTC');
        $dialect = Database::dialectFor($pdo);
        $isSqlite = $dialect->isSqlite();
        $tables = self::legacyColumns($pdo, $isSqlite);
        $total = 0;

        foreach ($tables as $table => $columns) {
            $pk = self::primaryKey($pdo, $table, $isSqlite);
            if ($pk === null) {
                if ($log !== null) {
                    $log('跳过 ' . $table . '：没有单列主键');
                }
                continue;
            }

            $hasUpdatedAt = in_array('updated_at', $columns, true)
                || self::hasColumn($pdo, $table, 'updated_at', $isSqlite);
            $select = array_values(array_unique(array_merge([$pk], $columns)));
            $selectSql = implode(', ', array_map([self::class, 'quoteIdentifier'], $select));
            $tableSql = self::quoteIdentifier($table);
            $pkSql = self::quoteIdentifier($pk);

            $last = null;
            $changed = 0;

            while (true) {
                $sql = 'SELECT ' . $selectSql . ' FROM ' . $tableSql;
                $params = [];
                if ($last !== null) {
                    $sql .= ' WHERE ' . $pkSql . ' > :last';
                    $params[':last'] = $last;
                }
                $sql .= ' ORDER BY ' . $pkSql . ' LIMIT 500';

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($rows === []) {
                    break;
                }

                $updates = [];
                foreach ($rows as $row) {
                    $last = $row[$pk];
                    $sets = [];
                    $values = [];
                    $i = 0;

                    foreach ($columns as $column) {
                        $value = $row[$column] ?? null;
                        if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value) !== 1) {
                            continue;
                        }

                        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, $from);
                        if (!$dt instanceof DateTimeImmutable) {
                            continue;
                        }

                        $converted = $dt->setTimezone($utc)->format(self::UTC_FORMAT);
                        if ($converted === $value) {
                            continue;
                        }

                        $sets[] = self::quoteIdentifier($column) . ' = :v' . $i;
                        $values[':v' . $i] = $converted;
                        $i++;
                    }

                    if ($sets === []) {
                        continue;
                    }

                    // MySQL 的 ON UPDATE CURRENT_TIMESTAMP / SQLite 的 updated_at 触发器
                    // 都会在「别的列变了」时顺手改 updated_at；显式写回原值把它按住。
                    if ($hasUpdatedAt && !in_array('updated_at', $columns, true)) {
                        $sets[] = self::quoteIdentifier('updated_at') . ' = ' . self::quoteIdentifier('updated_at');
                    }

                    $values[':pk'] = $row[$pk];
                    $updates[] = [$sets, $values];
                }

                if ($updates !== []) {
                    $pdo->beginTransaction();
                    try {
                        foreach ($updates as [$sets, $values]) {
                            $sql = 'UPDATE ' . $tableSql . ' SET ' . implode(', ', $sets)
                                . ' WHERE ' . $pkSql . ' = :pk';
                            $pdo->prepare($sql)->execute($values);
                        }
                        $pdo->commit();
                    } catch (Throwable $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        throw $e;
                    }
                }

                $changed += count($updates);
            }

            if ($changed > 0) {
                $total += $changed;
                if ($log !== null) {
                    $log($table . '：' . $changed . ' 行');
                }
            }
        }

        return $total;
    }

    /**
     * @return array<string, string[]>
     */
    private static function legacyColumns(PDO $pdo, bool $isSqlite): array
    {
        $out = [];

        if ($isSqlite) {
            $tables = $pdo->query(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
            )->fetchAll(PDO::FETCH_COLUMN);

            foreach ($tables as $table) {
                $info = $pdo->query('PRAGMA table_info(' . self::quoteIdentifier((string)$table) . ')')
                    ->fetchAll(PDO::FETCH_ASSOC);
                $columns = [];
                foreach ($info as $column) {
                    $name = (string)($column['name'] ?? '');
                    if (str_ends_with($name, '_at')) {
                        $columns[] = $name;
                    }
                }
                if ($columns !== []) {
                    $out[(string)$table] = $columns;
                }
            }

            return $out;
        }

        $stmt = $pdo->query(
            "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE = 'datetime'
              ORDER BY TABLE_NAME, ORDINAL_POSITION"
        );
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[(string)$row['TABLE_NAME']][] = (string)$row['COLUMN_NAME'];
        }

        return $out;
    }

    private static function primaryKey(PDO $pdo, string $table, bool $isSqlite): ?string
    {
        if ($isSqlite) {
            $info = $pdo->query('PRAGMA table_info(' . self::quoteIdentifier($table) . ')')
                ->fetchAll(PDO::FETCH_ASSOC);
            foreach ($info as $column) {
                if ((int)($column['pk'] ?? 0) === 1) {
                    return (string)$column['name'];
                }
            }

            return null;
        }

        return self::hasColumn($pdo, $table, 'id', false) ? 'id' : null;
    }

    private static function hasColumn(PDO $pdo, string $table, string $column, bool $isSqlite): bool
    {
        if ($isSqlite) {
            $info = $pdo->query('PRAGMA table_info(' . self::quoteIdentifier($table) . ')')
                ->fetchAll(PDO::FETCH_ASSOC);
            foreach ($info as $row) {
                if ((string)($row['name'] ?? '') === $column) {
                    return true;
                }
            }

            return false;
        }

        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);

        return $stmt->fetchColumn() !== false;
    }

    private static function quoteIdentifier(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }
}
