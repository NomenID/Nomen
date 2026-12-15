<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

class SpecialPages
{
    /** @var array<string, array> */
    private static array $pages = [];

    /**
     * @param array $def title / handler / access(public|auth|admin|can:ability[|ability...]) / styles
     *                    slug 可以带斜杠（pages/allpages），地址就是 /special/pages/allpages
     */
    public static function add(string $slug, array $def): void
    {
        $slug = trim(strtolower($slug), '/');
        if ($slug === '') {
            return;
        }

        self::$pages[$slug] = $def + [
            'title' => $slug,
            'access' => 'public',
            'handler' => null,
            'styles' => [],
        ];
    }

    public static function has(string $slug): bool
    {
        return isset(self::$pages[strtolower(trim($slug, '/'))]);
    }

    /** @return array<string, array> */
    public static function all(): array
    {
        return self::$pages;
    }

    public static function render(string $slug): void
    {
        $page = self::$pages[strtolower(trim($slug, '/'))] ?? null;
        if ($page === null) {
            Response::error(404);
            return;
        }

        $access = (string)($page['access'] ?? 'public');
        if (str_starts_with($access, 'can:')) {
            if (!Session::get('user_id')) {
                Response::redirect('/login?redirect_to=' . urlencode($_SERVER['REQUEST_URI']));
                return;
            }
            $abilities = array_values(array_filter(
                array_map('trim', explode('|', substr($access, 4))),
                static fn(string $ability): bool => $ability !== ''
            ));
            if ($abilities === [] || !Gate::canAny($abilities)) {
                Response::error(403);
                return;
            }
        } elseif ($access === 'admin') {
            if (!Session::get('user_id')) {
                Response::redirect('/login?redirect_to=' . urlencode($_SERVER['REQUEST_URI']));
                return;
            }
            if (!Router::isAdmin()) {
                Response::error(403);
                return;
            }
        } elseif ($access === 'auth' && !Session::get('user_id')) {
            Response::redirect('/login?redirect_to=' . urlencode($_SERVER['REQUEST_URI']));
            return;
        }

        if (!is_callable($page['handler'])) {
            Response::error(500, '这个特殊页面没有处理函数');
            return;
        }

        Response::view('special', [
            'title' => t((string)$page['title']),
            'body' => (string)call_user_func($page['handler']),
            'extraCss' => array_values((array)($page['styles'] ?? [])),
        ]);
    }
}
