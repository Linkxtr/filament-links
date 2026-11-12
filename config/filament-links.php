<?php

declare(strict_types=1);

return [
    /*
     * The URL prefix used for resolving short link redirections.
     * Example: https://domain.com/s/{slug}
     */
    'prefix' => env('FILAMENT_LINKS_PREFIX', 's'),

    /*
     * Optional dedicated domain or subdomain for short links.
     * When null, short links are bound to the default application domain.
     */
    'domain' => env('FILAMENT_LINKS_DOMAIN', null),

    /*
     * Default HTTP redirect status code when none is explicitly specified on the Link.
     * Supported: 301 (Moved Permanently), 302 (Found / Temporary), 307 (Temporary Redirect).
     */
    'default_redirect_type' => 302,

    /*
     * Cache configuration for zero-latency (< 5ms) short link resolution.
     */
    'cache' => [
        'enabled' => env('FILAMENT_LINKS_CACHE_ENABLED', true),
        'ttl' => 86400, // 24 hours in seconds
        'tag' => 'filament-links',
    ],

    /*
     * Queue configuration for asynchronous link click analytics processing.
     */
    'queue' => [
        'connection' => env('FILAMENT_LINKS_QUEUE_CONNECTION', null),
        'queue' => env('FILAMENT_LINKS_QUEUE', null),
    ],

    /*
     * Geo and user-agent detection drivers for privacy-first click analytics.
     */
    'detection' => [
        'geo_driver' => 'cloudflare',
        'device_driver' => 'lightweight',
    ],

    /*
     * Database table names configuration.
     */
    'table_names' => [
        'links' => 'links',
        'link_clicks' => 'link_clicks',
    ],
];
