<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks;

use Closure;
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

    private bool|Closure $campaigns = true;

    private bool|Closure $pixels = true;

    private bool|Closure $qrCode = true;

    private bool|Closure $excludeBioPageLinks = false;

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

    /** Enable or disable campaigns lazily at navigation/render time. */
    public function campaigns(bool|Closure $condition = true): static
    {
        $this->campaigns = $condition;

        return $this;
    }

    /** Alias for isCampaignsEnabled() retained for backward compatibility. */
    public function hasCampaigns(): bool
    {
        return $this->isCampaignsEnabled();
    }

    /** Evaluate whether campaigns are currently enabled. */
    public function isCampaignsEnabled(): bool
    {
        return $this->evaluateToggle($this->campaigns);
    }

    /** Enable or disable retargeting pixels lazily at navigation/render time. */
    public function pixels(bool|Closure $condition = true): static
    {
        $this->pixels = $condition;

        return $this;
    }

    /** Alias for isPixelsEnabled() retained for backward compatibility. */
    public function hasPixels(): bool
    {
        return $this->isPixelsEnabled();
    }

    /** Evaluate whether retargeting pixels are currently enabled. */
    public function isPixelsEnabled(): bool
    {
        return $this->evaluateToggle($this->pixels);
    }

    /** Enable or disable QR code columns and actions lazily at render time. */
    public function qrCode(bool|Closure $condition = true): static
    {
        $this->qrCode = $condition;

        return $this;
    }

    /** Evaluate whether QR code columns and actions are currently enabled. */
    public function isQrCodeEnabled(): bool
    {
        return $this->evaluateToggle($this->qrCode);
    }

    /** Exclude auto-generated bio-page short links (bp-*) lazily at query time. */
    public function excludeBioPageLinks(bool|Closure $condition = false): static
    {
        $this->excludeBioPageLinks = $condition;

        return $this;
    }

    /** Evaluate whether auto-generated bio-page short links are excluded. */
    public function isExcludeBioPageLinksEnabled(): bool
    {
        return $this->evaluateToggle($this->excludeBioPageLinks);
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
     * Register resources unless statically disabled via bool false so lazy closures remain routable.
     *
     * @return list<class-string<LinkResource|CampaignResource|PixelResource>>
     */
    private function enabledResources(): array
    {
        return array_values(array_filter([
            $this->hasLinks() ? LinkResource::class : null,
            $this->shouldRegisterFeature($this->campaigns) ? CampaignResource::class : null,
            $this->shouldRegisterFeature($this->pixels) ? PixelResource::class : null,
        ]));
    }

    private function shouldRegisterFeature(bool|Closure $condition): bool
    {
        return $condition instanceof Closure || $condition;
    }

    private function evaluateToggle(bool|Closure $condition): bool
    {
        return $condition instanceof Closure ? (bool) $condition() : $condition;
    }
}
