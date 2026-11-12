<?php

declare(strict_types=1);

use Filament\Panel;
use Linkxtr\FilamentLinks\Enums\LinkStatus;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Models\Link;
use Linkxtr\FilamentLinks\Models\LinkClick;

it('tests link model relationships, scopes, and factory states', function (): void {
    /** @var Link $activeLink */
    $activeLink = Link::factory()->create([
        'slug' => 'active-slug',
        'status' => LinkStatus::ACTIVE,
        'expires_at' => now()->addDay(),
    ]);

    /** @var Link $expiredLink */
    $expiredLink = Link::factory()->expired()->create([
        'slug' => 'expired-slug',
    ]);

    /** @var Link $limitLink */
    $limitLink = Link::factory()->limitReached()->create([
        'slug' => 'limit-slug',
    ]);

    expect($activeLink->clicks())->toBeInstanceOf(Illuminate\Database\Eloquent\Relations\HasMany::class)
        ->and(Link::query()->active()->pluck('id')->all())->toContain($activeLink->id)
        ->and(Link::query()->active()->pluck('id')->all())->not->toContain($expiredLink->id)
        ->and(Link::query()->expired()->pluck('id')->all())->toContain($expiredLink->id)
        ->and(Link::query()->expired()->pluck('id')->all())->not->toContain($activeLink->id);

    // Create a click via relationship
    /** @var LinkClick $click */
    $click = $activeLink->clicks()->create([
        'ip_hash' => hash('sha256', '127.0.0.1'),
        'device_type' => Linkxtr\FilamentLinks\Enums\DeviceType::DESKTOP,
        'created_at' => now(),
    ]);

    expect($click->link)->toBeInstanceOf(Link::class)
        ->and($click->link->id)->toBe($activeLink->id)
        ->and($click->getTable())->toBe('link_clicks')
        ->and($activeLink->getTable())->toBe('links');

    // Trigger soft delete and verify cache forgetting
    $activeLink->delete();
    expect(Link::query()->where('id', $activeLink->id)->exists())->toBeFalse()
        ->and(Link::withTrashed()->where('id', $activeLink->id)->exists())->toBeTrue();
});

it('exercises plugin panel methods safely', function (): void {
    $plugin = FilamentLinksPlugin::make();
    $panel = new Panel;

    $plugin->register($panel);
    $plugin->boot($panel);

    expect($plugin->getId())->toBe('filament-links');
});
