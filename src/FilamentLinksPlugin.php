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

    private ?string $tenantKeyAttribute = null;

    /** Instantiate the plugin from the service container. */
    public static function make(): static
    {
        return app(self::class);
    }

    /** Retrieve the active plugin instance from the current Filament panel. */
    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(self::class)->getId());

        return $plugin;
    }

    /** Find the plugin instance on the given or current/default panel. */
    public static function find(?Panel $panel = null): ?static
    {
        $panel ??= Filament::getCurrentOrDefaultPanel();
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

    /** Set the tenant model attribute used as the stored tenant key. */
    public function tenantKeyAttribute(?string $attribute = null): static
    {
        $this->tenantKeyAttribute = $attribute;

        return $this;
    }

    /** Get the configured tenant model attribute used as the stored tenant key. */
    public function getTenantKeyAttribute(): ?string
    {
        return $this->tenantKeyAttribute;
    }

    /** Register enabled plugin resources and analytics widgets on the panel. */
    public function register(Panel $panel): void
    {
        $resources = $this->enabledResources();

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

    /** Boot panel-scoped tenancy hooks for enabled resources when tenant-aware. */
    public function boot(Panel $panel): void
    {
        if (! $this->isTenantAware()) {
            return;
        }

        foreach ($this->enabledResources() as $resource) {
            $resource::observeTenancyModelCreation($panel);

            if ($panel->hasTenancy()) {
                $resource::registerTenancyModelGlobalScope($panel);
            }
        }
    }

    /**
     * @return list<class-string<LinkResource|CampaignResource|PixelResource>>
     */
    private function enabledResources(): array
    {
        return array_values(array_filter([
            $this->hasLinks() ? LinkResource::class : null,
            $this->hasCampaigns() ? CampaignResource::class : null,
            $this->hasPixels() ? PixelResource::class : null,
        ]));
    }
}
