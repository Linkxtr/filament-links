<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks;

use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Linkxtr\FilamentLinks\Resources\CampaignResource;
use Linkxtr\FilamentLinks\Resources\LinkResource;
use Linkxtr\FilamentLinks\Resources\PixelResource;
use Linkxtr\FilamentLinks\Widgets\ClicksOverviewStatsWidget;
use Linkxtr\FilamentLinks\Widgets\ClicksTrendChartWidget;
use Linkxtr\FilamentLinks\Widgets\CountryLinkMatrixWidget;
use Linkxtr\FilamentLinks\Widgets\LinkPerformanceTableWidget;
use Linkxtr\FilamentLinks\Widgets\SourceDeviceChartWidget;

final class FilamentLinksPlugin implements Plugin
{
    /** @var array<string, bool> */
    private array $features = [];

    private ?string $navigationGroup = null;

    public static function make(): static
    {
        return app(self::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(self::class)->getId());

        return $plugin;
    }

    public static function find(): ?static
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $pluginId = app(self::class)->getId();

        if (! $panel instanceof Panel || ! $panel->hasPlugin($pluginId)) {
            return null;
        }

        /** @var static $plugin */
        $plugin = $panel->getPlugin($pluginId);

        return $plugin;
    }

    public function getId(): string
    {
        return 'filament-links';
    }

    public function links(bool $condition = true): static
    {
        $this->features['links'] = $condition;

        return $this;
    }

    public function hasLinks(): bool
    {
        return $this->features['links'] ?? true;
    }

    public function campaigns(bool $condition = true): static
    {
        $this->features['campaigns'] = $condition;

        return $this;
    }

    public function hasCampaigns(): bool
    {
        return $this->features['campaigns'] ?? true;
    }

    public function pixels(bool $condition = true): static
    {
        $this->features['pixels'] = $condition;

        return $this;
    }

    public function hasPixels(): bool
    {
        return $this->features['pixels'] ?? true;
    }

    public function analytics(bool $condition = true): static
    {
        $this->features['analytics'] = $condition;

        return $this;
    }

    public function hasAnalytics(): bool
    {
        return $this->features['analytics'] ?? true;
    }

    public function navigationGroup(?string $group = null): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function getNavigationGroup(): ?string
    {
        return $this->navigationGroup;
    }

    public function tenantAware(bool $condition = true): static
    {
        $this->features['tenant_aware'] = $condition;

        return $this;
    }

    public function isTenantAware(): bool
    {
        return $this->features['tenant_aware'] ?? true;
    }

    public function register(Panel $panel): void
    {
        $resources = [];

        if ($this->hasLinks()) {
            $resources[] = LinkResource::class;
        }

        if ($this->hasCampaigns()) {
            $resources[] = CampaignResource::class;
        }

        if ($this->hasPixels()) {
            $resources[] = PixelResource::class;
        }

        if ($resources !== []) {
            $panel->resources($resources);
        }

        if ($this->hasAnalytics()) {
            $panel->widgets([
                ClicksOverviewStatsWidget::class,
                ClicksTrendChartWidget::class,
                SourceDeviceChartWidget::class,
                CountryLinkMatrixWidget::class,
                LinkPerformanceTableWidget::class,
            ]);
        }
    }

    public function boot(Panel $panel): void {}
}
