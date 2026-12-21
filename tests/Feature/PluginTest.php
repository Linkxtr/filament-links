<?php

declare(strict_types=1);

use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\FilamentManager;
use Filament\Panel;
use Illuminate\Support\ServiceProvider;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\FilamentLinksServiceProvider;
use Linkxtr\FilamentLinks\Resources\CampaignResource;
use Linkxtr\FilamentLinks\Resources\LinkResource;
use Linkxtr\FilamentLinks\Resources\PixelResource;
use Linkxtr\FilamentLinks\Widgets\ClicksOverviewStatsWidget;
use Linkxtr\FilamentLinks\Widgets\ClicksTrendChartWidget;
use Linkxtr\FilamentLinks\Widgets\CountryLinkMatrixWidget;
use Linkxtr\FilamentLinks\Widgets\LinkPerformanceTableWidget;
use Linkxtr\FilamentLinks\Widgets\SourceDeviceChartWidget;

covers(FilamentLinksPlugin::class, FilamentLinksServiceProvider::class);

it('implements filament plugin contract with fluent toggles and defaults', function (): void {
    $plugin = FilamentLinksPlugin::make();

    expect($plugin)->toBeInstanceOf(Plugin::class)
        ->and($plugin->getId())->toBe('filament-links')
        ->and($plugin->hasLinks())->toBeTrue()
        ->and($plugin->hasCampaigns())->toBeTrue()
        ->and($plugin->isCampaignsEnabled())->toBeTrue()
        ->and($plugin->hasPixels())->toBeTrue()
        ->and($plugin->isPixelsEnabled())->toBeTrue()
        ->and($plugin->isQrCodeEnabled())->toBeTrue()
        ->and($plugin->isExcludeBioPageLinksEnabled())->toBeFalse()
        ->and($plugin->hasAnalytics())->toBeTrue()
        ->and($plugin->getNavigationGroup())->toBeNull()
        ->and($plugin->isTenantAware())->toBeTrue()
        ->and($plugin->getTenantKeyAttribute())->toBeNull();

    expect(FilamentLinksPlugin::get())->toBeInstanceOf(FilamentLinksPlugin::class)
        ->and(FilamentLinksPlugin::find())->toBeInstanceOf(FilamentLinksPlugin::class);

    $fluent = $plugin
        ->links(false)
        ->campaigns(false)
        ->pixels(false)
        ->qrCode(false)
        ->excludeBioPageLinks(true)
        ->analytics(false)
        ->navigationGroup('Marketing')
        ->tenantAware(false)
        ->tenantKeyAttribute('uuid');

    expect($fluent)->toBe($plugin)
        ->and($plugin->hasLinks())->toBeFalse()
        ->and($plugin->hasCampaigns())->toBeFalse()
        ->and($plugin->isCampaignsEnabled())->toBeFalse()
        ->and($plugin->hasPixels())->toBeFalse()
        ->and($plugin->isPixelsEnabled())->toBeFalse()
        ->and($plugin->isQrCodeEnabled())->toBeFalse()
        ->and($plugin->isExcludeBioPageLinksEnabled())->toBeTrue()
        ->and($plugin->hasAnalytics())->toBeFalse()
        ->and($plugin->getNavigationGroup())->toBe('Marketing')
        ->and($plugin->isTenantAware())->toBeFalse()
        ->and($plugin->getTenantKeyAttribute())->toBe('uuid');

    $plugin
        ->links()
        ->campaigns()
        ->pixels()
        ->qrCode()
        ->excludeBioPageLinks()
        ->analytics()
        ->navigationGroup()
        ->tenantAware()
        ->tenantKeyAttribute();

    expect($plugin->hasLinks())->toBeTrue()
        ->and($plugin->hasCampaigns())->toBeTrue()
        ->and($plugin->isCampaignsEnabled())->toBeTrue()
        ->and($plugin->hasPixels())->toBeTrue()
        ->and($plugin->isPixelsEnabled())->toBeTrue()
        ->and($plugin->isQrCodeEnabled())->toBeTrue()
        ->and($plugin->isExcludeBioPageLinksEnabled())->toBeFalse()
        ->and($plugin->hasAnalytics())->toBeTrue()
        ->and($plugin->getNavigationGroup())->toBeNull()
        ->and($plugin->isTenantAware())->toBeTrue()
        ->and($plugin->getTenantKeyAttribute())->toBeNull();
});

it('registers enabled resources and analytics widgets on panel', function (): void {
    $plugin = FilamentLinksPlugin::make();
    $panel = Panel::make()
        ->id('full-panel')
        ->path('full-panel')
        ->plugin($plugin);

    $plugin->boot($panel);

    expect($panel->getResources())->toBe([
        LinkResource::class,
        CampaignResource::class,
        PixelResource::class,
    ])->and($panel->getWidgets())->toBe([
        ClicksOverviewStatsWidget::class,
        ClicksTrendChartWidget::class,
        SourceDeviceChartWidget::class,
        CountryLinkMatrixWidget::class,
        LinkPerformanceTableWidget::class,
    ]);

    $minimalPanel = Panel::make()
        ->id('minimal-panel')
        ->path('minimal-panel')
        ->plugin(
            FilamentLinksPlugin::make()
                ->links(false)
                ->campaigns(false)
                ->pixels(false)
                ->analytics(false),
        );

    expect($minimalPanel->getResources())->toBe([])
        ->and($minimalPanel->getWidgets())->toBe([]);

    $partialPanel = Panel::make()
        ->id('partial-panel')
        ->path('partial-panel')
        ->plugin(
            FilamentLinksPlugin::make()
                ->links(false)
                ->campaigns(true)
                ->pixels(true),
        );

    expect($partialPanel->getResources())->toBe([
        CampaignResource::class,
        PixelResource::class,
    ]);
});

it('registers lazy closure resources without invoking closures at register or boot time', function (): void {
    $calls = 0;
    $campaignsEnabled = false;
    $pixelsEnabled = false;
    $qrEnabled = false;
    $excludeBioPageLinks = true;

    $plugin = FilamentLinksPlugin::make()
        ->campaigns(static function () use (&$calls, &$campaignsEnabled): bool {
            ++$calls;

            return $campaignsEnabled;
        })
        ->pixels(static function () use (&$calls, &$pixelsEnabled): bool {
            ++$calls;

            return $pixelsEnabled;
        })
        ->qrCode(static function () use (&$calls, &$qrEnabled): bool {
            ++$calls;

            return $qrEnabled;
        })
        ->excludeBioPageLinks(static function () use (&$calls, &$excludeBioPageLinks): bool {
            ++$calls;

            return $excludeBioPageLinks;
        });

    $panel = Panel::make()
        ->id('lazy-links-panel')
        ->path('lazy-links-panel')
        ->plugin($plugin);

    $plugin->boot($panel);

    expect($calls)->toBe(0)
        ->and($panel->getResources())->toBe([
            LinkResource::class,
            CampaignResource::class,
            PixelResource::class,
        ])
        ->and($plugin->hasCampaigns())->toBeFalse()
        ->and($plugin->isCampaignsEnabled())->toBeFalse()
        ->and($plugin->hasPixels())->toBeFalse()
        ->and($plugin->isPixelsEnabled())->toBeFalse()
        ->and($plugin->isQrCodeEnabled())->toBeFalse()
        ->and($plugin->isExcludeBioPageLinksEnabled())->toBeTrue()
        ->and($calls)->toBe(6);

    $campaignsEnabled = true;
    $pixelsEnabled = true;
    $qrEnabled = true;
    $excludeBioPageLinks = false;

    expect($plugin->isCampaignsEnabled())->toBeTrue()
        ->and($plugin->isPixelsEnabled())->toBeTrue()
        ->and($plugin->isQrCodeEnabled())->toBeTrue()
        ->and($plugin->isExcludeBioPageLinksEnabled())->toBeFalse()
        ->and($calls)->toBe(10);
});

it('returns null from find() when plugin is not registered or panel is null', function (): void {
    $panel = Panel::make()->id('bare')->path('bare');
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect(FilamentLinksPlugin::find())->toBeNull();

    $original = Filament::getFacadeRoot();
    $manager = Mockery::mock(FilamentManager::class);
    $manager->shouldReceive('getCurrentOrDefaultPanel')->once()->andReturnNull();
    Filament::swap($manager);

    try {
        expect(FilamentLinksPlugin::find())->toBeNull();
    } finally {
        Filament::swap($original);
    }
});

it('merges default package configuration, loads views, and registers publishable tags', function (): void {
    expect(config('filament-links.navigation.group'))->toBe('Links')
        ->and(config('filament-links.navigation.sort'))->toBe(10)
        ->and(config('filament-links.slug_length'))->toBe(6)
        ->and(config('filament-links.qr.preview_size'))->toBe(240)
        ->and(config('filament-links.qr.download_size'))->toBe(1024)
        ->and(config('filament-links.qr.margin'))->toBe(2)
        ->and(config('filament-links.analytics.trend_days'))->toBe(30)
        ->and(config('filament-links.analytics.top_links_limit'))->toBe(10);

    $hints = app('view')->getFinder()->getHints();
    expect($hints)->toHaveKey('filament-links')
        ->and(realpath($hints['filament-links'][0]))->toBe(realpath(__DIR__.'/../../resources/views'));

    $expectedConfig = realpath(__DIR__.'/../../config/filament-links.php');
    $expectedViews = realpath(__DIR__.'/../../resources/views');

    $configPublishes = ServiceProvider::pathsToPublish(FilamentLinksServiceProvider::class, 'filament-links-config');
    $configKey = (string) array_key_first($configPublishes);
    expect(realpath($configKey))->toBe($expectedConfig)
        ->and($configPublishes[$configKey])->toBe(config_path('filament-links.php'));

    $viewsPublishes = ServiceProvider::pathsToPublish(FilamentLinksServiceProvider::class, 'filament-links-views');
    $viewsKey = (string) array_key_first($viewsPublishes);
    expect(realpath($viewsKey))->toBe($expectedViews)
        ->and($viewsPublishes[$viewsKey])->toBe(resource_path('views/vendor/filament-links'));

    $combined = ServiceProvider::pathsToPublish(FilamentLinksServiceProvider::class, 'filament-links');
    $realCombined = [];
    foreach ($combined as $src => $dest) {
        $realCombined[realpath((string) $src)] = $dest;
    }

    expect($realCombined)->toBe([
        $expectedConfig => config_path('filament-links.php'),
        $expectedViews => resource_path('views/vendor/filament-links'),
    ]);
});
