<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Navigation Settings
    |--------------------------------------------------------------------------
    |
    | Default navigation group and base sort order for Filament Links resources.
    | Can be overridden fluently per panel via FilamentLinksPlugin::make()->navigationGroup(...).
    |
    */
    'navigation' => [
        'group' => env('FILAMENT_LINKS_NAVIGATION_GROUP', 'Links'),
        'sort' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Slug Generation
    |--------------------------------------------------------------------------
    |
    | Default character length when generating random slugs in LinkResource.
    |
    */
    'slug_length' => (int) env('FILAMENT_LINKS_SLUG_LENGTH', 6),

    /*
    |--------------------------------------------------------------------------
    | QR Code Builder Defaults
    |--------------------------------------------------------------------------
    |
    | Preview and export defaults used by LinkResource's QrCodeColumn and
    | BuildQrCodeAction modal.
    |
    */
    'qr' => [
        'preview_size' => (int) env('FILAMENT_LINKS_QR_PREVIEW_SIZE', 240),
        'download_size' => (int) env('FILAMENT_LINKS_QR_DOWNLOAD_SIZE', 1024),
        'margin' => (int) env('FILAMENT_LINKS_QR_MARGIN', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics Widgets
    |--------------------------------------------------------------------------
    |
    | Default time windows and limits for the Filament Links dashboard widgets.
    |
    */
    'analytics' => [
        'trend_days' => (int) env('FILAMENT_LINKS_ANALYTICS_TREND_DAYS', 30),
        'top_links_limit' => (int) env('FILAMENT_LINKS_TOP_LINKS_LIMIT', 10),
    ],
];
