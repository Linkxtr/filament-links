<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\DTOs;

use Linkxtr\FilamentLinks\Enums\DeviceType;

final readonly class ClientDeviceProfile
{
    public function __construct(
        public DeviceType $deviceType,
        public ?string $os,
        public ?string $browser,
        public bool $isRobot,
    ) {}
}
