<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\Special;

use Nomen\Src\Captcha;
use Nomen\Src\NomenCode;
use Nomen\Src\Plugins as PluginRegistry;

class Plugins
{
    public static function render(): string
    {
        $all = PluginRegistry::all();
        $loaded = PluginRegistry::loaded();
        $enabled = PluginRegistry::enabled();

        $html = '<table class="table plugin-table"><tr><th>' . t('Plugins') . '</th><th>' . t('Version')
            . '</th><th>' . t('Requirements') . '</th><th>' . t('Status') . '</th></tr>';
        foreach ($all as $slug => $manifest) {
            if (isset($loaded[$slug])) {
                $status = t('Running');
            } elseif (in_array($slug, $enabled, true)) {
                $status = t('Failed to enable (dependencies missing — see error_log)');
            } else {
                $status = t('Not enabled');
            }

            $dependencies = PluginRegistry::dependencyReport($slug);
            $message = $manifest['requires']['message'] ?? '';
            $message = is_string($message) ? trim($message) : '';
            $requirements = '';

            if ($dependencies !== []) {
                $requirements .= '<div class="plugin-deps">';
                foreach ($dependencies as $dependency) {
                    $label = $dependency['name'];
                    if ($dependency['constraint'] !== '') {
                        $label .= ' ' . $dependency['constraint'];
                    }
                    if ($dependency['homepage'] !== '') {
                        $label = '<a href="' . htmlspecialchars($dependency['homepage']) . '">'
                            . htmlspecialchars($label) . '</a>';
                    } else {
                        $label = htmlspecialchars($label);
                    }

                    $requirements .= '<span class="plugin-dep plugin-dep--'
                        . htmlspecialchars($dependency['state']) . '" title="'
                        . htmlspecialchars(self::dependencyStateLabel($dependency['state'])) . '">'
                        . $label . '</span>';
                }
                $requirements .= '</div>';
            }

            if ($message !== '') {
                $requirements .= '<div class="nc">'
                    . NomenCode::render(t($message), ['plugin' => $slug]) . '</div>';
            } elseif ($dependencies === []) {
                $requirements = '<span class="form-hint">' . t('No plugin prerequisites.') . '</span>';
            }

            $name = htmlspecialchars((string)$manifest['name']);
            if (!empty($manifest['homepage'])) {
                $name = '<a href="' . htmlspecialchars((string)$manifest['homepage']) . '">' . $name . '</a>';
            }

            $html .= '<tr id="plugin-' . htmlspecialchars($slug) . '"><td>' . $name
                . '<br><span class="form-hint">' . htmlspecialchars(t((string)($manifest['description'] ?? ''))) . '</span></td>'
                . '<td>' . htmlspecialchars((string)($manifest['version'] ?? '')) . '</td>'
                . '<td>' . $requirements . '</td>'
                . '<td>' . htmlspecialchars($status) . '</td></tr>';
        }
        $html .= '</table>';

        $html .= '<p class="form-hint">' . t('To enable a plugin, add its directory name to <code>enabled</code> in <code>config/plugins.php</code>. GeoIP additionally needs <code>composer require geoip2/geoip2</code> and its data file.') . '</p>';

        $caps = [
            ['gd', t('CAPTCHA images for sign-in, thumbnails for appeal screenshots'), Captcha::available()],
            ['fileinfo', t('Avatar and app icon uploads'), function_exists('finfo_open')],
            ['redis', t('Rate limiting, signing out other devices (degrades gracefully without it)'), extension_loaded('redis')],
        ];

        $html .= '<h2>' . t('PHP extensions') . '</h2><table class="table"><tr><th>' . t('Extension') . '</th><th>' . t('Used for') . '</th><th>' . t('Status') . '</th></tr>';
        foreach ($caps as [$ext, $what, $ok]) {
            $html .= '<tr><td>' . htmlspecialchars($ext) . '</td><td>' . htmlspecialchars($what) . '</td>'
                . '<td>' . ($ok ? t('Available') : t('Missing')) . '</td></tr>';
        }
        $html .= '</table>';

        return $html;
    }

    private static function dependencyStateLabel(string $state): string
    {
        return match ($state) {
            'ok'       => t('Available'),
            'missing'  => t('Not installed'),
            'disabled' => t('Not enabled'),
            'version'  => t('Version too low'),
            'failed'   => t('Failed to load'),
            default    => $state,
        };
    }
}
