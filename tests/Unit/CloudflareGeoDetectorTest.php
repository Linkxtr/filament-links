<?php

declare(strict_types=1);

use Linkxtr\FilamentLinks\Services\CloudflareGeoDetector;

it('detects country code and city from cloudflare headers', function (): void {
    $detector = new CloudflareGeoDetector;

    $geo = $detector->detect([
        'CF-IPCountry' => 'DE',
        'CF-IPCity' => 'Berlin',
    ]);

    expect($geo->countryCode)->toBe('DE')
        ->and($geo->city)->toBe('Berlin');
});

it('detects country and city from cloudfront headers as fallback', function (): void {
    $detector = new CloudflareGeoDetector;

    $geo = $detector->detect([
        'CloudFront-Viewer-Country' => 'EG',
        'CloudFront-Viewer-City' => 'Cairo',
    ]);

    expect($geo->countryCode)->toBe('EG')
        ->and($geo->city)->toBe('Cairo');
});

it('handles missing headers gracefully', function (): void {
    $detector = new CloudflareGeoDetector;

    $geo = $detector->detect([]);

    expect($geo->countryCode)->toBeNull()
        ->and($geo->city)->toBeNull();
});
