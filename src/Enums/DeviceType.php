<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Enums;

enum DeviceType: string
{
    case DESKTOP = 'desktop';
    case MOBILE = 'mobile';
    case TABLET = 'tablet';
    case BOT = 'bot';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::DESKTOP => 'Desktop',
            self::MOBILE => 'Mobile',
            self::TABLET => 'Tablet',
            self::BOT => 'Bot / Crawler',
            self::OTHER => 'Other',
        };
    }
}
