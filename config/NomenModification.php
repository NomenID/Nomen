<?php
/**
 * Site-local modifications: hooks, nav items, and extra OAuth scopes without a plugin.
 *
 * This file is maintained by the site owner and survives upgrades. It runs after
 * plugins are loaded, so Nomen\Src\Hooks and Nomen\Src\Nav are available.
 * Nav items are registered before the core navigation; a core item with the same
 * key wins. Use the `nav.items` hook to change core items.
 *
 * Examples (uncomment to enable):
 *
 * use Nomen\Src\Hooks;
 * use Nomen\Src\Nav;
 *
 * Hooks::add('oauth.scopes', static function (array $scopes): array {
 *     $scopes['bookmarks'] = 'Read and write your bookmarks';
 *     return $scopes;
 * });
 *
 * Nav::add('status', [
 *     'label' => 'Status',
 *     'href'  => '/special/status',
 *     'group' => 'main',
 *     'order' => 60,
 * ]);
 */
