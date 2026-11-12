<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Contracts;

use Linkxtr\FilamentLinks\DTOs\GeoLocation;

interface GeoDetectorInterface
{
    /**
     * @param  array<string, mixed>  $headers
     */
    public function detect(array $headers): GeoLocation;
}
