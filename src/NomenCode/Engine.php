<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\NomenCode;

use Nomen\Src\Cache;
use Nomen\Src\NomenCode;

/**
 * 可选的 C 解析器。默认不启用；站长在 config/nomencode.php 里指到
 * 已安装的 nomencode 可执行文件（或常驻守护进程）才会走这条路，失败就回退 PHP。
 *
 * 守护进程优先：socket 指向 `nomencode daemon` 的 Unix socket，一次渲染就是
 * 一次本地往返，不用启动进程。连不上再用 binary 起子进程。
 * 子进程只用 --safe：不读站点配置、不展开文件模板、不执行 Module。
 * 链接、模板和缓存仍由 PHP 负责。
 */
final class Engine
{
    private static ?bool $active = null;

    private static bool $failed = false;

    public static function isActive(): bool
    {
        if (self::$failed) {
            return self::$active = false;
        }

        if (self::$active !== null) {
            return self::$active;
        }

        $endpoint = self::endpoint();
        if ($endpoint !== null) {
            // 标签和函数是 PHP 回调，C 进程执行不了；有就整段走 PHP
            if (NomenCode::tags() !== [] || NomenCode::functions() !== []) {
                return self::$active = false;
            }

            if (self::reachable($endpoint)) {
                return self::$active = true;
            }

            // 守护进程不在时，还能退回子进程
            $config = NomenCode::config();
            $binary = trim((string)($config['binary'] ?? ''));
            if ($binary !== '' && @is_file($binary) && function_exists('proc_open')) {
                return self::$active = true;
            }

            return self::$active = false;
        }

        $config = NomenCode::config();
        $engine = strtolower((string)($config['engine'] ?? 'php'));
        $binary = trim((string)($config['binary'] ?? ''));

        if ($engine === 'php' || $binary === '' || !@is_file($binary) || !function_exists('proc_open')) {
            return self::$active = false;
        }

        // 标签和函数是 PHP 回调，C 进程执行不了；有就整段走 PHP
        if (NomenCode::tags() !== [] || NomenCode::functions() !== []) {
            return self::$active = false;
        }

        return self::$active = true;
    }

    /**
     * 常驻守护进程的地址：socket 优先，其次 endpoint。没配置返回 null。
     */
    private static function endpoint(): ?string
    {
        $config = NomenCode::config();
        $engine = strtolower((string)($config['engine'] ?? 'php'));
        if ($engine === 'php') {
            return null;
        }

        $socket = trim((string)($config['socket'] ?? ''));
        if ($socket !== '') {
            return 'unix://' . $socket;
        }

        $endpoint = trim((string)($config['endpoint'] ?? ''));
        if ($endpoint !== '') {
            return 'tcp://' . $endpoint;
        }

        return null;
    }

    /**
     * 解析器自己的版本号（`nomencode version` 输出的 `3.4`）。
     * 换二进制就变：缓存键里带路径 / 大小 / mtime，读不到返回 null。
     */
    public static function version(): ?string
    {
        if (!self::isActive()) {
            return null;
        }

        $config = NomenCode::config();
        $binary = trim((string)($config['binary'] ?? ''));
        $endpoint = self::endpoint();
        if ($endpoint !== null) {
            $key = 'nomencode:daemon-version:' . sha1($endpoint);

            $cached = Cache::get($key);
            if (is_string($cached)) {
                return $cached !== '' ? $cached : null;
            }

            $response = self::daemonCall($endpoint, ['op' => 'version'], '', 2.0);
            if ($response !== null && $response['status'] === 0) {
                $body = trim($response['body']);
                if ($body !== '' && preg_match('/^[0-9][0-9A-Za-z.+-]*$/', $body) === 1) {
                    Cache::put($key, $body, 86400);

                    return $body;
                }
            }

            // 守护进程没给出结果时，还有二进制就看它
            if ($binary === '' || !@is_file($binary)) {
                return null;
            }
        }

        $stamp = (string)@filesize($binary) . ':' . (string)@filemtime($binary);
        $key = 'nomencode:binary-version:' . sha1($binary . '|' . $stamp);

        $cached = Cache::get($key);
        if (is_string($cached)) {
            return $cached !== '' ? $cached : null;
        }

        $out = self::run([$binary, 'version'], '', 2.0);
        $version = null;
        if (is_string($out) && preg_match('/\bnomencode\s+([0-9][0-9A-Za-z.+-]*)/i', $out, $match)) {
            $version = $match[1];
        }

        Cache::put($key, $version ?? '', 86400);

        return $version;
    }

    /** 守护进程能不能连上：连一下就关，不发帧。 */
    private static function reachable(string $endpoint): bool
    {
        $context = stream_context_create(['socket' => ['tcp_nodelay' => true]]);
        $stream = @stream_socket_client($endpoint, $errno, $errstr, 0.2, STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($stream)) {
            return false;
        }
        fclose($stream);

        return true;
    }

    /**
     * 把正文交给 C 解析器。返回 null 表示这次不能用它，调用方回退 PHP。
     *
     * @param array<string, string|null> $links
     */
    public static function render(string $text, array $links = []): ?string
    {
        if (!self::isActive()) {
            return null;
        }

        $config = NomenCode::config();
        $binary = trim((string)($config['binary'] ?? ''));
        $timeout = max(0.2, min(10.0, (float)($config['timeout'] ?? 1.5)));

        $endpoint = self::endpoint();
        if ($endpoint !== null) {
            $html = self::daemonRender($endpoint, $text, $links, $timeout);
            if ($html !== null) {
                return $html;
            }

            error_log('[nomencode] render daemon failed, falling back to '
                . ($binary !== '' && @is_file($binary) ? 'the binary' : 'PHP'));

            if ($binary === '' || !@is_file($binary)) {
                self::$failed = true;

                return null;
            }
        }

        $args = [$binary, 'render', '-', '--safe'];
        $linksFile = null;
        if ($links !== []) {
            $json = json_encode($links, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!is_string($json)) {
                return null;
            }
            $linksFile = tempnam(sys_get_temp_dir(), 'nomencode-links-');
            if ($linksFile === false || file_put_contents($linksFile, $json) === false) {
                if (is_string($linksFile)) {
                    @unlink($linksFile);
                }

                return null;
            }
            @chmod($linksFile, 0600);
            $args[] = '--links';
            $args[] = $linksFile;
        }

        try {
            $html = self::run($args, $text, $timeout);
        } finally {
            if (is_string($linksFile)) {
                @unlink($linksFile);
            }
        }

        if ($html === null) {
            self::$failed = true;
            error_log('[nomencode] C parser failed, falling back to PHP');

            return null;
        }

        return $html;
    }

    /**
     * 找出需要 PHP 解析的站内链接，交给 C 直接写成 href。
     *
     * @param array<string, mixed> $context
     * @return array<string, string|null>
     */
    public static function linkMap(string $text, array $context = []): array
    {
        if (!preg_match_all('/\{link:\s*([^}|]+)/u', $text, $matches)) {
            return [];
        }

        $map = [];
        foreach (array_unique($matches[1]) as $target) {
            $target = trim($target);
            if ($target === ''
                || str_starts_with($target, '/')
                || str_starts_with($target, '#')
                || str_starts_with($target, '?')
                || preg_match('/^plugin:/i', $target)) {
                continue;
            }
            $map[$target] = NomenCode::resolveLink($target, $context);
        }

        return $map;
    }

    /**
     * 常驻守护进程渲染。status 非 0 和连不上都返回 null，交给下一层。
     *
     * @param array<string, string|null> $links
     */
    private static function daemonRender(string $endpoint, string $text, array $links, float $timeout): ?string
    {
        $header = ['op' => 'render'];
        if ($links !== []) {
            $header['links'] = $links;
        }

        $response = self::daemonCall($endpoint, $header, $text, $timeout);
        if ($response === null || $response['status'] !== 0) {
            return null;
        }

        return $response['body'];
    }

    /**
     * 一帧请求：magic + header JSON + 正文。返回 status 和正文。
     *
     * @param array<string, mixed> $header
     * @return array{status: int, body: string}|null
     */
    private static function daemonCall(string $endpoint, array $header, string $body, float $timeout): ?array
    {
        $json = json_encode($header, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json) || strlen($json) > 1048576 || strlen($body) > 16777216) {
            return null;
        }

        $context = stream_context_create(['socket' => ['tcp_nodelay' => true]]);
        $stream = @stream_socket_client($endpoint, $errno, $errstr, 0.3, STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($stream)) {
            return null;
        }

        stream_set_timeout($stream, (int)max(1, (int)ceil($timeout)));

        $frame = pack('N', 0x4E433031) . pack('N', strlen($json)) . $json
            . pack('N', strlen($body)) . $body;

        try {
            if (!self::writeAll($stream, $frame)) {
                return null;
            }

            $head = self::readExact($stream, 12);
            if ($head === null) {
                return null;
            }
            $parts = unpack('Nmagic/Nstatus/Nlength', $head);
            if (!is_array($parts) || (int)($parts['magic'] ?? 0) !== 0x4E433031) {
                return null;
            }

            $length = (int)($parts['length'] ?? 0);
            if ($length < 0 || $length > 67108864) {
                return null;
            }

            $payload = $length > 0 ? self::readExact($stream, $length) : '';
            if ($payload === null) {
                return null;
            }

            return ['status' => (int)($parts['status'] ?? 0), 'body' => $payload];
        } finally {
            fclose($stream);
        }
    }

    /** @param resource $stream */
    private static function writeAll($stream, string $data): bool
    {
        $offset = 0;
        $total = strlen($data);
        while ($offset < $total) {
            $written = @fwrite($stream, substr($data, $offset));
            if ($written === false || $written === 0) {
                return false;
            }
            $offset += $written;
        }

        return true;
    }

    /** @param resource $stream */
    private static function readExact($stream, int $length): ?string
    {
        $data = '';
        while (strlen($data) < $length) {
            $chunk = @fread($stream, $length - strlen($data));
            if ($chunk === false || $chunk === '') {
                return null;
            }
            $data .= $chunk;
        }

        return $data;
    }

    /** @param array<int, string> $args */
    private static function run(array $args, string $text, float $timeout): ?string
    {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = @proc_open($args, $descriptors, $pipes);
        if (!is_resource($process)) {
            return null;
        }

        fwrite($pipes[0], $text);
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $deadline = microtime(true) + $timeout;
        $timedOut = false;
        $code = -1;

        while (true) {
            $stdout .= (string)stream_get_contents($pipes[1]);
            $stderr .= (string)stream_get_contents($pipes[2]);
            $status = proc_get_status($process);
            if (!$status['running']) {
                $code = (int)($status['exitcode'] ?? -1);
                break;
            }
            if (microtime(true) >= $deadline) {
                $timedOut = true;
                proc_terminate($process);
                break;
            }
            usleep(5000);
        }

        $stdout .= (string)stream_get_contents($pipes[1]);
        $stderr .= (string)stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        if ($timedOut || $code !== 0) {
            if ($stderr !== '') {
                error_log('[nomencode] ' . trim(mb_substr($stderr, 0, 400)));
            }

            return null;
        }

        return str_replace("\r\n", "\n", $stdout);
    }
}
