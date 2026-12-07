<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\Sudo;

use Nomen\Src\ActivityLog;
use Nomen\Src\Hooks;
use Nomen\Src\I18n;
use Nomen\Src\Sudo;

/**
 * sudo 终端的命令引擎：解析、权限闸、确认 / 密钥输入、审计。
 *
 * Web 终端和 `php bin/nomen sudo` 共用这一个类；差别只在谁负责读写输入输出。
 * 危险操作（删号、清日志）先返回 confirm / secret 提示，下一步输入再执行。
 */
final class Commander
{
    /** 不需要先 sudo 就能用的命令 */
    public const PUBLIC_COMMANDS = ['help', 'whoami', 'exit', 'clear', 'sudo'];

    private ?array $pending = null;

    public function __construct(
        private readonly int $actorId,
        private readonly string $actorName = '',
        private readonly bool $elevated = false
    ) {
    }

    public function actorId(): int
    {
        return $this->actorId;
    }

    public function actorName(): string
    {
        return $this->actorName;
    }

    /** CLI 的 sudo REPL 进来时已经验过密码；Web 终端按会话里的 sudo 状态算。 */
    public function active(): bool
    {
        return $this->elevated || Sudo::active($this->actorId);
    }

    public function elevated(): bool
    {
        return $this->elevated;
    }

    public function pending(): ?array
    {
        return $this->pending;
    }

    public function setPending(?array $pending): void
    {
        $this->pending = $pending;
    }

    /** @return array{lines: array, prompt: ?array, clear: bool, close: bool, sudoRequired: bool} */
    public function run(string $line): array
    {
        // 二次输入（确认 / 密钥）必须仍在 sudo 会话里；过期就作废，不能靠旧提示改密码
        if (in_array($this->pending['kind'] ?? '', ['secret', 'confirm'], true) && !$this->active()) {
            $this->pending = null;
            return self::result(
                [self::line(I18n::t('Nomen Sudo Mode expired. Run sudo again.'), 'warn')],
                ['sudoRequired' => true]
            );
        }

        // 密钥输入：保留原样（密码里可以有空格），只去掉行尾
        if (($this->pending['kind'] ?? '') === 'secret') {
            $pending = $this->pending;
            $this->pending = null;

            return Commands::secretInput($this, $pending, rtrim($line, "\r\n"));
        }

        // 确认提示
        if (($this->pending['kind'] ?? '') === 'confirm') {
            $answer = strtolower(trim($line));
            if (in_array($answer, ['yes', 'y'], true)) {
                $pending = $this->pending;
                $this->pending = null;
                $flags = (array)($pending['flags'] ?? []);
                $flags['yes'] = true;

                return $this->dispatch((string)$pending['command'], (array)($pending['args'] ?? []), $flags);
            }
            if (in_array($answer, ['no', 'n'], true)) {
                $this->pending = null;
                return self::result([self::line(I18n::t('Cancelled.'), 'dim')]);
            }

            return self::result(
                [self::line(I18n::t('Type yes or no.'), 'warn')],
                ['prompt' => $this->pendingPrompt()]
            );
        }

        if (($this->pending['kind'] ?? '') === 'auth') {
            $this->pending = null;

            // 再敲一次 sudo 就是重新排队（可能换了命令）；别的输入算放弃这条待验证命令
            if (!preg_match('/^sudo(?:\s|$)/i', trim($line))) {
                return self::result(
                    [self::line(I18n::t('Nomen Sudo Mode is required. Run sudo first.'), 'warn')],
                    ['sudoRequired' => true]
                );
            }
        }

        $line = trim($line);
        if ($line === '') {
            return self::result([]);
        }

        if (preg_match('/[;|&<>`]/', $line)) {
            return self::error(I18n::t('Shell syntax is not supported here.'));
        }

        try {
            $tokens = self::tokenize($line);
        } catch (\InvalidArgumentException $e) {
            return self::error($e->getMessage());
        }
        if ($tokens === []) {
            return self::result([]);
        }

        $first = strtolower((string)array_shift($tokens));

        if ($first === 'sudo') {
            return $this->sudo($tokens, $line);
        }
        if ($first === 'exit' || $first === 'quit') {
            Sudo::stop();
            return self::result([self::line(I18n::t('Session closed.'), 'dim')], ['close' => true]);
        }
        if ($first === 'clear') {
            return self::result([], ['clear' => true]);
        }

        $registry = Commands::registry($this->actorId);
        [$name, $args] = self::resolve($registry, $first, $tokens);
        if ($name === null) {
            return self::error(I18n::t('Unknown command: {:name}. Type help to see the list.', ['name' => $first]));
        }

        $meta = $registry[$name];
        $public = !empty($meta['public']) || in_array($name, self::PUBLIC_COMMANDS, true);
        if (!$public && !$this->active()) {
            return self::result(
                [self::line(I18n::t('Nomen Sudo Mode is required. Run sudo first.'), 'warn')],
                ['sudoRequired' => true]
            );
        }

        [$positionals, $flags] = self::parseFlags($args);
        $result = $this->dispatch($name, $positionals, $flags);

        if (!$public && $this->active()) {
            Sudo::touch();
            self::audit($this->actorId, $name, $positionals, $result);
        }

        return $result;
    }

    /** @param array{lines: array, prompt: ?array, clear: bool, close: bool, sudoRequired: bool} $result */
    public static function result(array $lines, array $extra = []): array
    {
        return array_merge([
            'lines'        => $lines,
            'prompt'       => null,
            'clear'        => false,
            'close'        => false,
            'sudoRequired' => false,
        ], $extra);
    }

    public static function line(string $text, string $class = 'out'): array
    {
        return ['text' => $text, 'class' => $class];
    }

    /** 多行文本拆成逐行输出，保留空行。 */
    public static function text(string $text, string $class = 'out'): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $out[] = self::line($line, $class);
        }

        return $out;
    }

    public static function error(string $message): array
    {
        return self::result([self::line($message, 'err')]);
    }

    // =============== 内部 ===============

    /** @return array{0: ?string, 1: array} */
    private static function resolve(array $registry, string $first, array $tokens): array
    {
        $first = ['users' => 'user', 'groups' => 'group', 'tasks' => 'schedule'][$first] ?? $first;
        $second = strtolower((string)($tokens[0] ?? ''));

        if ($second !== '' && !str_starts_with($second, '-') && isset($registry[$first . '.' . $second])) {
            array_shift($tokens);
            return [$first . '.' . $second, $tokens];
        }
        if (isset($registry[$first])) {
            return [$first, $tokens];
        }

        return [null, $tokens];
    }

    /** @return array{0: array, 1: array} */
    private static function parseFlags(array $tokens): array
    {
        $args = [];
        $flags = [];

        foreach ($tokens as $token) {
            if (str_starts_with($token, '--')) {
                $body = substr($token, 2);
                if ($body === '') {
                    continue;
                }
                [$key, $value] = array_pad(explode('=', $body, 2), 2, true);
                $flags[strtolower($key)] = $value;
                continue;
            }
            $args[] = $token;
        }

        return [$args, $flags];
    }

    private function dispatch(string $name, array $args, array $flags): array
    {
        $registry = Commands::registry($this->actorId);
        if (!isset($registry[$name])) {
            return self::error(I18n::t('Unknown command: {:name}', ['name' => $name]));
        }

        $handler = $registry[$name]['run'] ?? null;
        if (!is_callable($handler)) {
            return self::error(I18n::t('Command is not available: {:name}', ['name' => $name]));
        }

        try {
            return $handler($this, $args, $flags);
        } catch (\Throwable $e) {
            error_log('[sudo] command ' . $name . ' failed: ' . $e->getMessage());

            return self::error(I18n::t('Command failed: {:message}', ['message' => $e->getMessage()]));
        }
    }

    private function sudo(array $tokens, string $originalLine): array
    {
        $flag = strtolower((string)($tokens[0] ?? ''));

        if (in_array($flag, ['-k', '-K', '--reset-timestamp'], true)) {
            Sudo::stop();
            return self::result([self::line(I18n::t('Nomen Sudo Mode ended.'), 'dim')]);
        }

        if ($this->active()) {
            Sudo::touch();

            if ($tokens === [] || in_array($flag, ['-v', '--validate'], true)) {
                return self::result([self::line(I18n::t('Nomen Sudo Mode is already active.'), 'ok')]);
            }

            // 已提权：把 sudo 后面的命令原样再跑一遍
            $rest = trim(substr($originalLine, 4));
            return $rest === '' ? self::result([]) : $this->run($rest);
        }

        // 还没提权：记下要跑的命令，密码验证通过后由控制器继续
        $rest = !empty($tokens) && in_array($flag, ['-v', '--validate'], true)
            ? ''
            : trim(substr($originalLine, 4));
        $this->pending = ['kind' => 'auth', 'line' => $rest];

        $lines = [];
        if (Sudo::shouldLecture($this->actorId)) {
            foreach (Sudo::lectureLines() as $text) {
                $lines[] = self::line($text, 'dim');
            }
            Sudo::markLectureShown($this->actorId);
        }

        return self::result(
            $lines,
            ['prompt' => $this->pendingPrompt()]
        );
    }

    private function pendingPrompt(): ?array
    {
        if ($this->pending === null) {
            return null;
        }

        return match ($this->pending['kind'] ?? '') {
            // Web 终端不用在这里收密码：验证走 /admin/sudo/authorize 的链接，CLI 进来时已经验过
            'auth' => null,
            'secret' => ['kind' => 'secret', 'label' => (string)($this->pending['label'] ?? '')],
            'confirm' => ['kind' => 'confirm', 'label' => (string)($this->pending['label'] ?? I18n::t('Type yes to continue.'))],
            default => null,
        };
    }

    private static function audit(int $actorId, string $name, array $args, array $result): void
    {
        $summary = trim($name . ' ' . implode(' ', $args));
        if (function_exists('mb_substr')) {
            $summary = mb_substr($summary, 0, 240);
        } else {
            $summary = substr($summary, 0, 240);
        }

        $failed = false;
        foreach (($result['lines'] ?? []) as $line) {
            if (($line['class'] ?? '') === 'err') {
                $failed = true;
                break;
            }
        }

        Sudo::audit('sudo.run', $actorId, $summary, [
            'command' => $name,
            'args'    => $args,
            'result'  => $failed ? 'error' : 'ok',
        ], ActivityLog::CAT_ADMIN);
    }

    /**
     * 拆命令：支持单双引号、反斜杠转义；不做变量展开、管道、重定向。
     *
     * @return string[]
     */
    public static function tokenize(string $line): array
    {
        $tokens = [];
        $buffer = '';
        $quote = null;
        $length = strlen($line);

        for ($i = 0; $i < $length; $i++) {
            $ch = $line[$i];

            if ($quote !== null) {
                if ($ch === $quote) {
                    $quote = null;
                    continue;
                }
                if ($ch === '\\' && $i + 1 < $length) {
                    $buffer .= $line[++$i];
                    continue;
                }
                $buffer .= $ch;
                continue;
            }

            if ($ch === '"' || $ch === "'") {
                $quote = $ch;
                continue;
            }
            if (ctype_space($ch)) {
                if ($buffer !== '') {
                    $tokens[] = $buffer;
                    $buffer = '';
                }
                continue;
            }
            $buffer .= $ch;
        }

        if ($quote !== null) {
            throw new \InvalidArgumentException(I18n::t('Unclosed quote.'));
        }
        if ($buffer !== '') {
            $tokens[] = $buffer;
        }

        return $tokens;
    }
}
