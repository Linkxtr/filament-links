<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Linkxtr\FilamentLinks\Enums\LinkStatus;
use Linkxtr\FilamentLinks\Enums\RedirectType;
use Linkxtr\FilamentLinks\Models\Link;

/**
 * @extends Factory<Link>
 */
final class LinkFactory extends Factory
{
    protected $model = Link::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'slug' => Str::lower(Str::random(8)),
            'destination_url' => 'https://example.com/'.Str::random(5),
            'utm_params' => null,
            'status' => LinkStatus::ACTIVE,
            'redirect_type' => RedirectType::FOUND,
            'expires_at' => null,
            'max_clicks' => null,
            'clicks_count' => 0,
            'password_hash' => null,
            'qr_options' => null,
            'created_by' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LinkStatus::EXPIRED,
            'expires_at' => now()->subDay(),
        ]);
    }

    public function limitReached(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LinkStatus::LIMIT_REACHED,
            'max_clicks' => 10,
            'clicks_count' => 10,
        ]);
    }
}
