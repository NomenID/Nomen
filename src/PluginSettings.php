<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

/**
 * 插件设置：清单里声明字段，核心负责校验、存盘和给后台读。
 *
 * 不做全局表单，值存在站点自己的 config/plugins/<slug>.settings.json 里，升级插件不会覆盖。
 *
 * 清单写法：
 *   "settings": {
 *       "endpoint": {"type": "url", "default": "", "label": "API endpoint"},
 *       "retries":  {"type": "int", "default": 3, "min": 0, "max": 20},
 *       "token":    {"type": "string", "default": "", "secret": true}
 *   }
 *
 * 插件用 PluginSettings::get('slug', 'retries') 读，后台页用 export() 拿 schema + 当前值自己渲染表单，
 * 提交时调 save()：未知键、类型不对的值不会被写进去。
 */
final class PluginSettings
{
    /** @var array<string, array<string, array>> slug => key => 规范化后的字段 */
    private static array $schemas = [];

    private const TYPES = ['string', 'text', 'bool', 'int', 'float', 'enum', 'list', 'url', 'email'];

    /** 清单里的 settings 段：只做规范化，不碰磁盘。 */
    public static function register(string $slug, mixed $raw): void
    {
        if ($raw === null || $raw === []) {
            return;
        }
        if (!is_array($raw)) {
            error_log('[PluginSettings] ' . $slug . ' 的 settings 必须是对象');
            return;
        }

        $schema = [];
        foreach ($raw as $key => $descriptor) {
            $key = (string)$key;
            if (!preg_match('/^[a-z][a-z0-9._-]{0,63}$/', $key)) {
                error_log('[PluginSettings] ' . $slug . ' 的设置键不合法：' . $key);
                continue;
            }
            if (!is_array($descriptor)) {
                error_log('[PluginSettings] ' . $slug . '.' . $key . ' 的说明必须是对象');
                continue;
            }

            $schema[$key] = self::normalizeField($slug, $key, $descriptor);
        }

        self::$schemas[$slug] = $schema;
    }

    /** @return array<string, array> */
    public static function schema(string $slug): array
    {
        return self::$schemas[$slug] ?? [];
    }

    /** @return array<string, array<string, array>> */
    public static function schemas(): array
    {
        return self::$schemas;
    }

    /** 当前生效的值：清单默认值 + 站点存的值。 */
    public static function values(string $slug): array
    {
        $schema = self::schema($slug);
        $stored = self::read($slug);
        $values = [];

        foreach ($schema as $key => $field) {
            $values[$key] = array_key_exists($key, $stored)
                ? self::cast($field, $stored[$key], $error)
                : $field['default'];
        }

        return $values;
    }

    public static function get(string $slug, string $key, mixed $fallback = null): mixed
    {
        $values = self::values($slug);

        return array_key_exists($key, $values) ? $values[$key] : $fallback;
    }

    /**
     * 写设置。只收清单里声明过的键；有错就整批不写，免得存进半套。
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, saved: string[], errors: string[]}
     */
    public static function save(string $slug, array $input): array
    {
        $schema = self::schema($slug);
        $before = self::values($slug);
        $saved = [];
        $errors = [];

        foreach ($input as $key => $value) {
            $key = (string)$key;
            if (!isset($schema[$key])) {
                $errors[] = 'Unknown setting: ' . $key;
                continue;
            }

            $cast = self::cast($schema[$key], $value, $error);
            if ($error !== null) {
                $errors[] = $key . ': ' . $error;
                continue;
            }

            if ($schema[$key]['required'] && ($cast === '' || $cast === [])) {
                $errors[] = $key . ': required';
                continue;
            }

            $saved[$key] = $cast;
        }

        if ($errors !== []) {
            return ['ok' => false, 'saved' => [], 'errors' => $errors];
        }

        $merged = array_replace($before, $saved);
        if (!self::write($slug, $merged)) {
            return ['ok' => false, 'saved' => [], 'errors' => ['Could not write the settings file']];
        }

        $changed = [];
        foreach ($saved as $key => $value) {
            if (($before[$key] ?? null) !== $value) {
                $changed[$key] = $value;
            }
        }

        if ($changed !== []) {
            Hooks::run('plugin.settings.saved', [$slug, $changed, $before]);
        }

        return ['ok' => true, 'saved' => array_keys($saved), 'errors' => []];
    }

    /**
     * 给后台页 / CLI 用：schema + 当前值 + 默认值。secret 字段只报「有没有值」，不回显。
     *
     * @return array{schema: array, values: array, defaults: array}
     */
    public static function export(string $slug): array
    {
        $schema = self::schema($slug);
        $values = self::values($slug);
        $defaults = [];
        $public = [];

        foreach ($schema as $key => $field) {
            if ($field['secret']) {
                $defaults[$key] = '';
                $field['default'] = '';
            } else {
                $defaults[$key] = $field['default'];
            }

            $public[$key] = $field;

            if ($field['secret']) {
                $values[$key] = $values[$key] === '' ? '' : '••••••';
            }
        }

        return ['schema' => $public, 'values' => $values, 'defaults' => $defaults];
    }

    /** 存盘路径；文档和排错会说这个文件。 */
    public static function storageFile(string $slug): string
    {
        return dirname(__DIR__) . '/config/plugins/' . $slug . '.settings.json';
    }

    // =============== 内部 ===============

    /** @return array<string, mixed> */
    private static function read(string $slug): array
    {
        $file = self::storageFile($slug);
        if (!is_file($file)) {
            return [];
        }

        $data = json_decode((string)file_get_contents($file), true);
        if (!is_array($data)) {
            error_log('[PluginSettings] 配置文件不是 JSON 对象：' . $file);
            return [];
        }

        return $data;
    }

    /** @param array<string, mixed> $values */
    private static function write(string $slug, array $values): bool
    {
        $file = self::storageFile($slug);
        $dir = dirname($file);

        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        $json = json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }

        $ok = file_put_contents($file, $json . "\n") !== false;
        if ($ok) {
            @chmod($file, 0600);
        }

        return $ok;
    }

    /** @return array<string, mixed> */
    private static function normalizeField(string $slug, string $key, array $descriptor): array
    {
        $type = strtolower((string)($descriptor['type'] ?? 'string'));
        if (!in_array($type, self::TYPES, true)) {
            error_log('[PluginSettings] ' . $slug . '.' . $key . ' 的类型不支持：' . $type);
            $type = 'string';
        }

        $field = [
            'type'        => $type,
            'label'       => (string)($descriptor['label'] ?? $key),
            'description' => (string)($descriptor['description'] ?? ''),
            'default'     => $descriptor['default'] ?? null,
            'secret'      => !empty($descriptor['secret']),
            'required'    => !empty($descriptor['required']),
            'min'         => isset($descriptor['min']) ? (float)$descriptor['min'] : null,
            'max'         => isset($descriptor['max']) ? (float)$descriptor['max'] : null,
            'max_length'  => isset($descriptor['max_length']) ? max(1, (int)$descriptor['max_length']) : null,
            'pattern'     => isset($descriptor['pattern']) && is_string($descriptor['pattern']) ? $descriptor['pattern'] : null,
            'options'     => [],
        ];

        if ($type === 'enum') {
            foreach ((array)($descriptor['options'] ?? $descriptor['enum'] ?? []) as $option) {
                if (is_string($option) || is_int($option) || is_float($option)) {
                    $field['options'][] = (string)$option;
                }
            }
            if ($field['options'] === []) {
                error_log('[PluginSettings] ' . $slug . '.' . $key . ' 是 enum 但没有 options');
                $field['options'] = [''];
            }
        }

        $field['default'] = self::cast($field, $field['default'], $error);
        if ($error !== null) {
            error_log('[PluginSettings] ' . $slug . '.' . $key . ' 的默认值不合法（' . $error . '），改用类型默认值');
            $field['default'] = self::typeDefault($field);
        }

        return $field;
    }

    private static function cast(array $field, mixed $value, ?string &$error): mixed
    {
        $error = null;
        $type = (string)$field['type'];

        if ($value === null) {
            return self::typeDefault($field);
        }

        switch ($type) {
            case 'bool':
                if (is_bool($value)) {
                    return $value;
                }
                $normalized = strtolower(trim((string)$value));
                if (in_array($normalized, ['1', 'true', 'on', 'yes'], true)) {
                    return true;
                }
                if (in_array($normalized, ['0', 'false', 'off', 'no', ''], true)) {
                    return false;
                }
                $error = 'expected a boolean';
                return self::typeDefault($field);

            case 'int':
                if (is_int($value)) {
                    $number = $value;
                } elseif (is_string($value) && preg_match('/^-?\d+$/', trim($value)) === 1) {
                    $number = (int)trim($value);
                } else {
                    $error = 'expected an integer';
                    return self::typeDefault($field);
                }
                return self::clampNumber($field, (float)$number, true, $error);

            case 'float':
                if (!is_numeric($value)) {
                    $error = 'expected a number';
                    return self::typeDefault($field);
                }
                return self::clampNumber($field, (float)$value, false, $error);

            case 'enum':
                $candidate = (string)$value;
                if (!in_array($candidate, $field['options'], true)) {
                    $error = 'must be one of: ' . implode(', ', $field['options']);
                    return self::typeDefault($field);
                }
                return $candidate;

            case 'list':
                $items = is_array($value) ? $value : explode(',', (string)$value);
                $out = [];
                foreach ($items as $item) {
                    if (!is_scalar($item)) {
                        $error = 'expected a list of strings';
                        return [];
                    }
                    $item = trim((string)$item);
                    if ($item !== '' && !in_array($item, $out, true)) {
                        $out[] = $item;
                    }
                }
                return $out;

            case 'url':
                $candidate = trim((string)$value);
                if ($candidate === '') {
                    return '';
                }
                if (filter_var($candidate, FILTER_VALIDATE_URL) === false) {
                    $error = 'expected a URL';
                }
                return $candidate;

            case 'email':
                $candidate = trim((string)$value);
                if ($candidate === '') {
                    return '';
                }
                if (filter_var($candidate, FILTER_VALIDATE_EMAIL) === false) {
                    $error = 'expected an email address';
                }
                return $candidate;

            case 'text':
            case 'string':
            default:
                if (is_array($value) || is_object($value)) {
                    $error = 'expected a string';
                    return '';
                }
                $candidate = (string)$value;
                if ($field['max_length'] !== null) {
                    $candidate = mb_substr($candidate, 0, (int)$field['max_length']);
                }
                if ($candidate !== '' && $field['pattern'] !== null) {
                    $matched = @preg_match($field['pattern'], $candidate);
                    if ($matched === 0) {
                        $error = 'does not match the required format';
                    } elseif ($matched === false) {
                        error_log('[PluginSettings] 字段正则不合法：' . $field['pattern']);
                    }
                }
                return $candidate;
        }
    }

    /** 数字字段的上下限；$integer 决定返回值是 int 还是 float。 */
    private static function clampNumber(array $field, float $number, bool $integer, ?string &$error): int|float
    {
        if ($field['min'] !== null && $number < $field['min']) {
            $error = 'must be at least ' . self::numberText($field['min']);
        } elseif ($field['max'] !== null && $number > $field['max']) {
            $error = 'must be at most ' . self::numberText($field['max']);
        }

        return $integer ? (int)$number : $number;
    }

    private static function numberText(float $number): string
    {
        return rtrim(rtrim(number_format($number, 4, '.', ''), '0'), '.');
    }

    private static function typeDefault(array $field): mixed
    {
        return match ((string)$field['type']) {
            'bool'  => false,
            'int'   => (int)($field['min'] ?? 0),
            'float' => (float)($field['min'] ?? 0),
            'enum'  => (string)($field['options'][0] ?? ''),
            'list'  => [],
            default => '',
        };
    }
}
