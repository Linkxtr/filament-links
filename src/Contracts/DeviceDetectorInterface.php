<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Contracts;

use Linkxtr\FilamentLinks\DTOs\ClientDeviceProfile;

interface DeviceDetectorInterface
{
    public function detect(string $userAgent): ClientDeviceProfile;
}
