<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Services;

use Linkxtr\FilamentLinks\Contracts\DeviceDetectorInterface;
use Linkxtr\FilamentLinks\DTOs\ClientDeviceProfile;
use Linkxtr\FilamentLinks\Enums\DeviceType;

final class LightweightAgentDetector implements DeviceDetectorInterface
{
    /**
     * Fast in-memory user-agent parser for OS, browser, device type, and bot detection.
     */
    public function detect(string $userAgent): ClientDeviceProfile
    {
        if ($userAgent === '') {
            return new ClientDeviceProfile(DeviceType::OTHER, null, null, false);
        }

        $isRobot = $this->isBot($userAgent);
        if ($isRobot) {
            return new ClientDeviceProfile(DeviceType::BOT, null, null, true);
        }

        $deviceType = $this->detectDeviceType($userAgent);
        $os = $this->detectOperatingSystem($userAgent);
        $browser = $this->detectBrowser($userAgent);

        return new ClientDeviceProfile($deviceType, $os, $browser, false);
    }

    private function isBot(string $ua): bool
    {
        $botRegex = '/(bot|crawler|spider|slurp|facebookexternalhit|twitterbot|slackbot|whatsapp|telegrambot|curl|wget|python|guzzle)/i';

        return (bool) preg_match($botRegex, $ua);
    }

    private function detectDeviceType(string $ua): DeviceType
    {
        if (preg_match('/(ipad|tablet|(android(?!.*mobile))|(windows(?!.*phone)(.*touch))|kindle|playbook|silk)/i', $ua)) {
            return DeviceType::TABLET;
        }

        if (preg_match('/(mobile|iphone|ipod|android.*mobile|blackberry|bb10|windows phone|opera mini|iemobile)/i', $ua)) {
            return DeviceType::MOBILE;
        }

        return DeviceType::DESKTOP;
    }

    private function detectOperatingSystem(string $ua): ?string
    {
        return match (true) {
            (bool) preg_match('/windows nt 10/i', $ua) => 'Windows 10/11',
            (bool) preg_match('/windows nt/i', $ua) => 'Windows',
            (bool) preg_match('/(iphone|ipad|ipod)/i', $ua) => 'iOS',
            (bool) preg_match('/android/i', $ua) => 'Android',
            (bool) preg_match('/macintosh|mac os x/i', $ua) => 'macOS',
            (bool) preg_match('/cros/i', $ua) => 'ChromeOS',
            (bool) preg_match('/linux/i', $ua) => 'Linux',
            default => null,
        };
    }

    private function detectBrowser(string $ua): ?string
    {
        return match (true) {
            (bool) preg_match('/edg/i', $ua) => 'Edge',
            (bool) preg_match('/opr|opera/i', $ua) => 'Opera',
            (bool) preg_match('/chrome|crios/i', $ua) => 'Chrome',
            (bool) preg_match('/firefox|fxios/i', $ua) => 'Firefox',
            (bool) preg_match('/safari/i', $ua) => 'Safari',
            default => null,
        };
    }
}
