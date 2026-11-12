<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Enums;

enum RedirectType: int
{
    case PERMANENT = 301;
    case FOUND = 302;
    case TEMPORARY = 307;

    public function label(): string
    {
        return match ($this) {
            self::PERMANENT => '301 - Permanent Redirect',
            self::FOUND => '302 - Temporary Redirect (Found)',
            self::TEMPORARY => '307 - Temporary Redirect (Method Preserved)',
        };
    }
}
