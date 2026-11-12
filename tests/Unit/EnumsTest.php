<?php

declare(strict_types=1);

use Linkxtr\FilamentLinks\Enums\DeviceType;
use Linkxtr\FilamentLinks\Enums\LinkStatus;
use Linkxtr\FilamentLinks\Enums\RedirectType;

it('provides readable labels for all enums', function (): void {
    expect(LinkStatus::ACTIVE->label())->toBe('Active')
        ->and(LinkStatus::INACTIVE->label())->toBe('Inactive')
        ->and(LinkStatus::EXPIRED->label())->toBe('Expired')
        ->and(LinkStatus::LIMIT_REACHED->label())->toBe('Limit Reached')
        ->and(RedirectType::PERMANENT->label())->toContain('301')
        ->and(RedirectType::FOUND->label())->toContain('302')
        ->and(RedirectType::TEMPORARY->label())->toContain('307')
        ->and(DeviceType::DESKTOP->label())->toBe('Desktop')
        ->and(DeviceType::MOBILE->label())->toBe('Mobile')
        ->and(DeviceType::TABLET->label())->toBe('Tablet')
        ->and(DeviceType::BOT->label())->toBe('Bot / Crawler')
        ->and(DeviceType::OTHER->label())->toBe('Other');
});
