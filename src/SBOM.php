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
 * 版本页的 SBOM：核心、依赖库、插件和皮肤，按 CycloneDX 1.6 输出。
 */
final class SBOM
{
    public static function generate(bool $showPhpExtensions = false): array
    {
        $config = require dirname(__DIR__) . '/config/app.php';

        return [
            '$schema' => 'http://cyclonedx.org/schema/bom-1.6.schema.json',
            'bomFormat' => 'CycloneDX',
            'specVersion' => '1.6',
            'serialNumber' => 'urn:uuid:' . self::uuid(),
            'version' => 1,
            'metadata' => [
                'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            ],
            'components' => array_merge(
                self::platformComponents($showPhpExtensions),
                [self::nomenComponent($config)],
                self::extensionComponents(Plugins::loaded()),
                self::extensionComponents(Skins::all())
            ),
        ];
    }

    private static function platformComponents(bool $showPhpExtensions = false): array
    {
        $php = [
            'type' => 'platform',
            'name' => 'PHP',
            'version' => PHP_VERSION,
        ];

        if ($showPhpExtensions) {
            $extensions = array_filter(
                get_loaded_extensions(),
                static fn(string $name): bool => $name !== 'Core'
            );
            sort($extensions, SORT_NATURAL | SORT_FLAG_CASE);
            $php['components'] = array_map(static fn(string $extension): array => [
                'type' => 'library',
                'name' => $extension,
                'version' => (string)phpversion($extension),
            ], array_values($extensions));
        }

        $components = [$php];

        if (defined('INTL_ICU_VERSION')) {
            $components[] = [
                'type' => 'library',
                'name' => 'ICU',
                'version' => (string)INTL_ICU_VERSION,
            ];
        }

        try {
            $db = Database::getInstance();
            $version = $db->dialect()->serverVersion($db);
            $components[] = [
                'type' => 'platform',
                'name' => stripos($version, 'sqlite') === 0 ? 'SQLite' : (stripos($version, 'mariadb') !== false ? 'MariaDB' : 'MySQL'),
                'version' => $version,
            ];
        } catch (\Throwable) {
        }

        return $components;
    }

    private static function nomenComponent(array $config): array
    {
        $subComponents = array_merge(
            self::composerComponents(dirname(__DIR__)),
            self::clientComponents()
        );
        $subComponents[] = [
            'type' => 'library',
            'name' => 'NomenCode',
            'version' => \Nomen\Src\NomenCode::versionLabel(),
        ];

        return [
            'type' => 'application',
            'name' => 'Nomen',
            'version' => (string)($config['version'] ?? ''),
            'licenses' => [['license' => ['name' => 'GPL-3.0-only']]],
            'components' => $subComponents,
        ];
    }

    private static function composerComponents(string $path): array
    {
        $file = $path . '/vendor/composer/installed.json';
        if (!is_file($file)) {
            return [];
        }

        $data = json_decode((string)file_get_contents($file), true);
        if (!is_array($data)) {
            return [];
        }

        $packages = $data['packages'] ?? $data;
        $dev = array_flip((array)($data['dev-package-names'] ?? []));
        $components = [];
        foreach ($packages as $package) {
            if (!is_array($package) || empty($package['name']) || isset($dev[$package['name']])) {
                continue;
            }
            $component = [
                'type' => 'library',
                'name' => (string)$package['name'],
                'version' => (string)($package['version'] ?? ''),
            ];
            self::addLicenses($component, $package['license'] ?? null);
            if (!empty($package['description'])) {
                $component['description'] = (string)$package['description'];
            }
            if (!empty($package['authors']) && is_array($package['authors'])) {
                $authors = [];
                foreach ($package['authors'] as $author) {
                    if (!is_array($author) || empty($author['name'])) {
                        continue;
                    }
                    $entry = ['name' => (string)$author['name']];
                    if (!empty($author['email'])) {
                        $entry['email'] = (string)$author['email'];
                    }
                    $authors[] = $entry;
                }
                if ($authors !== []) {
                    $component['authors'] = $authors;
                }
            }
            $components[] = $component;
        }

        return $components;
    }

    private static function clientComponents(): array
    {
        $file = dirname(__DIR__) . '/frontend/package-lock.json';
        if (!is_file($file)) {
            return [];
        }

        $data = json_decode((string)file_get_contents($file), true);
        $dependencies = $data['packages']['']['dependencies'] ?? null;
        if (!is_array($dependencies)) {
            return [];
        }

        $components = [];
        foreach (array_keys($dependencies) as $name) {
            $package = $data['packages']['node_modules/' . $name] ?? null;
            if (!is_array($package)) {
                continue;
            }
            $component = [
                'type' => 'library',
                'name' => (string)$name,
                'version' => (string)($package['version'] ?? ''),
            ];
            self::addLicenses($component, $package['license'] ?? null);
            $components[] = $component;
        }

        return $components;
    }

    /**
     * @param array<string, array> $manifests slug => manifest
     */
    private static function extensionComponents(array $manifests): array
    {
        ksort($manifests);
        $components = [];
        foreach ($manifests as $slug => $manifest) {
            $name = (string)($manifest['name'] ?? $slug);
            if ($name === '') {
                continue;
            }
            $component = [
                'type' => 'application',
                'name' => $name,
            ];
            if (isset($manifest['version'])) {
                $component['version'] = (string)$manifest['version'];
            }
            self::addLicenses($component, $manifest['license'] ?? null);
            if (!empty($manifest['description'])) {
                $component['description'] = (string)$manifest['description'];
            }
            if (!empty($manifest['homepage'])) {
                $component['externalReferences'] = [[
                    'type' => 'website',
                    'url' => (string)$manifest['homepage'],
                ]];
            }
            $authors = [];
            foreach ((array)($manifest['author'] ?? []) as $author) {
                if (is_array($author)) {
                    $author = $author['name'] ?? '';
                }
                $author = trim((string)$author);
                if ($author !== '') {
                    $authors[] = ['name' => $author];
                }
            }
            if ($authors !== []) {
                $component['authors'] = $authors;
            }
            $components[] = $component;
        }

        return $components;
    }

    private static function addLicenses(array &$component, mixed $licenses): void
    {
        if (is_string($licenses)) {
            $licenses = [$licenses];
        }
        if (!is_array($licenses)) {
            return;
        }

        $list = [];
        foreach ($licenses as $license) {
            $license = trim((string)$license);
            if ($license !== '') {
                $list[] = ['license' => ['name' => $license]];
            }
        }
        if ($list !== []) {
            $component['licenses'] = $list;
        }
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
