<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\DTOs;

final readonly class GeoLocation
{
    public function __construct(
        public ?string $countryCode,
        public ?string $city,
    ) {}
}
