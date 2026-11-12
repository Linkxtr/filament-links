<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Enums;

enum LinkStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case EXPIRED = 'expired';
    case LIMIT_REACHED = 'limit_reached';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::EXPIRED => 'Expired',
            self::LIMIT_REACHED => 'Limit Reached',
        };
    }
}
