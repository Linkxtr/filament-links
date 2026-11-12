<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Services;

use Linkxtr\FilamentLinks\Contracts\GeoDetectorInterface;
use Linkxtr\FilamentLinks\DTOs\GeoLocation;

final class CloudflareGeoDetector implements GeoDetectorInterface
{
    /**
     * Detect country code and city from proxy/CDN headers (Cloudflare, CloudFront, etc.).
     *
     * @param  array<string, mixed>  $headers
     */
    public function detect(array $headers): GeoLocation
    {
        $normalizedHeaders = [];
        foreach ($headers as $key => $value) {
            $normalizedHeaders[strtolower($key)] = is_array($value) ? ($value[0] ?? null) : $value;
        }

        $country = $normalizedHeaders['cf-ipcountry']
            ?? $normalizedHeaders['cloudfront-viewer-country']
            ?? $normalizedHeaders['x-country-code']
            ?? null;

        $city = $normalizedHeaders['cf-ipcity']
            ?? $normalizedHeaders['cloudfront-viewer-city']
            ?? $normalizedHeaders['x-city']
            ?? null;

        $countryCode = is_string($country) && strlen($country) === 2
            ? strtoupper($country)
            : null;

        $cityName = is_string($city) && $city !== ''
            ? substr(trim($city), 0, 100)
            : null;

        return new GeoLocation($countryCode, $cityName);
    }
}
