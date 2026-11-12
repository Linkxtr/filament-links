<?php

declare(strict_types=1);

use Linkxtr\FilamentLinks\Enums\DeviceType;
use Linkxtr\FilamentLinks\Services\LightweightAgentDetector;

it('detects desktop macos chrome profile', function (): void {
    $detector = new LightweightAgentDetector;
    $ua = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    $profile = $detector->detect($ua);

    expect($profile->deviceType)->toBe(DeviceType::DESKTOP)
        ->and($profile->os)->toBe('macOS')
        ->and($profile->browser)->toBe('Chrome')
        ->and($profile->isRobot)->toBeFalse();
});

it('detects mobile ios safari profile', function (): void {
    $detector = new LightweightAgentDetector;
    $ua = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

    $profile = $detector->detect($ua);

    expect($profile->deviceType)->toBe(DeviceType::MOBILE)
        ->and($profile->os)->toBe('iOS')
        ->and($profile->browser)->toBe('Safari')
        ->and($profile->isRobot)->toBeFalse();
});

it('detects tablet profile', function (): void {
    $detector = new LightweightAgentDetector;
    $ua = 'Mozilla/5.0 (iPad; CPU OS 16_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.5 Mobile/15E148 Safari/604.1';

    $profile = $detector->detect($ua);

    expect($profile->deviceType)->toBe(DeviceType::TABLET)
        ->and($profile->isRobot)->toBeFalse();
});

it('detects search engine bot and crawlers', function (): void {
    $detector = new LightweightAgentDetector;
    $ua = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

    $profile = $detector->detect($ua);

    expect($profile->deviceType)->toBe(DeviceType::BOT)
        ->and($profile->isRobot)->toBeTrue();
});

it('handles empty user agent', function (): void {
    $detector = new LightweightAgentDetector;

    $profile = $detector->detect('');

    expect($profile->deviceType)->toBe(DeviceType::OTHER)
        ->and($profile->os)->toBeNull()
        ->and($profile->browser)->toBeNull()
        ->and($profile->isRobot)->toBeFalse();
});
