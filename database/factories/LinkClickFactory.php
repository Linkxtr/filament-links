<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Linkxtr\FilamentLinks\Enums\DeviceType;
use Linkxtr\FilamentLinks\Models\Link;
use Linkxtr\FilamentLinks\Models\LinkClick;

/**
 * @extends Factory<LinkClick>
 */
final class LinkClickFactory extends Factory
{
    protected $model = LinkClick::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'link_id' => Link::factory(),
            'ip_hash' => hash('sha256', (string) Str::uuid()),
            'country_code' => 'US',
            'city' => 'San Francisco',
            'device_type' => DeviceType::DESKTOP,
            'os' => 'macOS',
            'browser' => 'Chrome',
            'referrer_domain' => 'google.com',
            'referrer_url' => 'https://google.com/search?q=test',
            'is_robot' => false,
            'created_at' => now(),
        ];
    }
}
