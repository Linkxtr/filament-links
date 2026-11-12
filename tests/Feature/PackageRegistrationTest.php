<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Linkxtr\FilamentLinks\Contracts\DeviceDetectorInterface;
use Linkxtr\FilamentLinks\Contracts\GeoDetectorInterface;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Services\CloudflareGeoDetector;
use Linkxtr\FilamentLinks\Services\LightweightAgentDetector;
use Linkxtr\FilamentLinks\Services\LinkRedirectionEngine;

it('loads package configuration correctly', function (): void {
    expect(config('filament-links.prefix'))->toBe('s')
        ->and(config('filament-links.default_redirect_type'))->toBe(302)
        ->and(config('filament-links.cache.enabled'))->toBeTrue();
});

it('instantiates and provides the filament plugin id', function (): void {
    $plugin = FilamentLinksPlugin::make();

    expect($plugin)->toBeInstanceOf(FilamentLinksPlugin::class)
        ->and($plugin->getId())->toBe('filament-links');
});

it('migrates links and link_clicks database tables successfully', function (): void {
    expect(Schema::hasTable('links'))->toBeTrue()
        ->and(Schema::hasColumns('links', [
            'id', 'uuid', 'slug', 'destination_url', 'utm_params',
            'status', 'redirect_type', 'expires_at', 'max_clicks',
            'clicks_count', 'password_hash', 'qr_options', 'created_by',
        ]))->toBeTrue()
        ->and(Schema::hasTable('link_clicks'))->toBeTrue()
        ->and(Schema::hasColumns('link_clicks', [
            'id', 'link_id', 'ip_hash', 'country_code', 'city',
            'device_type', 'os', 'browser', 'referrer_domain',
            'referrer_url', 'is_robot', 'created_at',
        ]))->toBeTrue();
});

it('resolves redirection engine and detector contracts from container', function (): void {
    $engine = app(LinkRedirectionEngine::class);
    $geoDetector = app(GeoDetectorInterface::class);
    $deviceDetector = app(DeviceDetectorInterface::class);

    expect($engine)->toBeInstanceOf(LinkRedirectionEngine::class)
        ->and($geoDetector)->toBeInstanceOf(CloudflareGeoDetector::class)
        ->and($deviceDetector)->toBeInstanceOf(LightweightAgentDetector::class);
});
