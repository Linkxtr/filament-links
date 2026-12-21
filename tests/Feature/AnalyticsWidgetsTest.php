<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Tables\Columns\TextColumn;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Tests\Fixtures\Models\Tenant;
use Linkxtr\FilamentLinks\Tests\Fixtures\Models\User;
use Linkxtr\FilamentLinks\Widgets\ClicksOverviewStatsWidget;
use Linkxtr\FilamentLinks\Widgets\ClicksTrendChartWidget;
use Linkxtr\FilamentLinks\Widgets\CountryLinkMatrixWidget;
use Linkxtr\FilamentLinks\Widgets\LinkPerformanceTableWidget;
use Linkxtr\FilamentLinks\Widgets\SourceDeviceChartWidget;
use Linkxtr\Links\Enums\DeviceType;
use Linkxtr\Links\Enums\LinkStatus;
use Linkxtr\Links\Facades\Links;
use Linkxtr\Links\Models\Link;
use Linkxtr\Links\Models\LinkCampaign;
use Linkxtr\Links\Models\LinkClick;

use function Pest\Livewire\livewire;

covers(
    ClicksOverviewStatsWidget::class,
    ClicksTrendChartWidget::class,
    SourceDeviceChartWidget::class,
    CountryLinkMatrixWidget::class,
    LinkPerformanceTableWidget::class,
);

beforeEach(function (): void {
    $user = User::query()->create(['name' => 'Analyst', 'email' => 'analyst@example.com']);
    $this->actingAs($user);
});

it('renders ClicksOverviewStatsWidget with exact stats, descriptions, colors, and expiry filtering', function (): void {
    $activeEternal = Link::factory()->create([
        'slug' => 'live-1',
        'status' => LinkStatus::Active,
        'expires_at' => null,
        'clicks_count' => 3,
    ]);
    $activeFuture = Link::factory()->create([
        'slug' => 'live-future',
        'status' => LinkStatus::Active,
        'expires_at' => now()->addDay(),
    ]);
    Link::factory()->create([
        'slug' => 'expired-active',
        'status' => LinkStatus::Active,
        'expires_at' => now()->subMinute(),
    ]);
    Link::factory()->create([
        'slug' => 'paused-1',
        'status' => LinkStatus::Paused,
    ]);

    LinkClick::factory()->create([
        'link_id' => $activeEternal->id,
        'ip_hash' => str_repeat('a', 64),
        'is_qr_scan' => true,
        'created_at' => now()->subHour(),
    ]);
    LinkClick::factory()->create([
        'link_id' => $activeEternal->id,
        'ip_hash' => str_repeat('a', 64),
        'is_qr_scan' => false,
        'created_at' => now()->subMinutes(30),
    ]);
    LinkClick::factory()->create([
        'link_id' => $activeFuture->id,
        'ip_hash' => str_repeat('b', 64),
        'is_qr_scan' => false,
        'created_at' => now()->subMinutes(10),
    ]);

    $widget = livewire(ClicksOverviewStatsWidget::class)
        ->assertSuccessful()
        ->assertSee('Link Analytics Overview')
        ->assertSee('Total Clicks')
        ->assertSee('All tracked link hits')
        ->assertSee('Unique Visitors')
        ->assertSee('Distinct anonymized IP hashes')
        ->assertSee('QR Scans')
        ->assertSee('2 direct clicks')
        ->assertSee('Active Links')
        ->assertSee('Live non-expired short links');

    /** @var list<Stat> $stats */
    $stats = Closure::bind(fn (): array => $this->getStats(), $widget->instance(), ClicksOverviewStatsWidget::class)();

    expect($stats)->toHaveCount(4)
        ->and($stats[0]->getValue())->toBe('3')
        ->and($stats[0]->getColor())->toBe('primary')
        ->and($stats[1]->getValue())->toBe('2')
        ->and($stats[1]->getColor())->toBe('info')
        ->and($stats[2]->getValue())->toBe('1')
        ->and($stats[2]->getDescription())->toBe('2 direct clicks')
        ->and($stats[2]->getColor())->toBe('success')
        ->and($stats[3]->getValue())->toBe('2')
        ->and($stats[3]->getColor())->toBe('warning');
});

it('renders ClicksTrendChartWidget datasets, filters, and fallback window', function (): void {
    $link = Link::factory()->create(['slug' => 'trend-link']);

    $twoDaysAgo = now()->subDays(2);
    $today = now();

    LinkClick::factory()->create([
        'link_id' => $link->id,
        'ip_hash' => str_repeat('1', 64),
        'is_qr_scan' => true,
        'created_at' => $twoDaysAgo,
    ]);
    LinkClick::factory()->create([
        'link_id' => $link->id,
        'ip_hash' => str_repeat('2', 64),
        'is_qr_scan' => false,
        'created_at' => $today,
    ]);
    LinkClick::factory()->create([
        'link_id' => $link->id,
        'ip_hash' => str_repeat('2', 64),
        'is_qr_scan' => false,
        'created_at' => $today,
    ]);
    // Outside 7-day window
    LinkClick::factory()->create([
        'link_id' => $link->id,
        'ip_hash' => str_repeat('3', 64),
        'is_qr_scan' => false,
        'created_at' => now()->subDays(15),
    ]);

    // Boundary clicks for exact 30-day fallback window verification (kills 29 and 31 mutants)
    LinkClick::factory()->create([
        'link_id' => $link->id,
        'ip_hash' => str_repeat('4', 64),
        'is_qr_scan' => false,
        'created_at' => now()->startOfDay()->subDays(30)->addHour(),
    ]);
    LinkClick::factory()->create([
        'link_id' => $link->id,
        'ip_hash' => str_repeat('5', 64),
        'is_qr_scan' => false,
        'created_at' => now()->startOfDay()->subDays(30)->subHour(),
    ]);

    config()->set('filament-links.analytics.trend_days', 0);

    $widget = livewire(ClicksTrendChartWidget::class)
        ->assertSuccessful()
        ->assertSee('Clicks & Visitors Trend');

    $instance = $widget->instance();
    $type = Closure::bind(fn (): string => $this->getType(), $instance, ClicksTrendChartWidget::class)();
    $filters = Closure::bind(fn (): array => $this->getFilters(), $instance, ClicksTrendChartWidget::class)();
    $data30 = Closure::bind(fn (): array => $this->getData(), $instance, ClicksTrendChartWidget::class)();

    expect($type)->toBe('line')
        ->and($filters)->toBe([
            7 => 'Last 7 days',
            30 => 'Last 30 days',
            90 => 'Last 90 days',
        ])
        ->and($data30['labels'])->toHaveCount(4)
        ->and($data30['datasets'][0]['label'])->toBe('Total Clicks')
        ->and($data30['datasets'][0]['data'])->toBe([1, 1, 1, 2])
        ->and($data30['datasets'][0]['borderColor'])->toBe('#f59e0b')
        ->and($data30['datasets'][0]['backgroundColor'])->toBe('rgba(245, 158, 11, 0.15)')
        ->and($data30['datasets'][1]['label'])->toBe('Unique Visitors')
        ->and($data30['datasets'][1]['data'])->toBe([1, 1, 1, 1])
        ->and($data30['datasets'][1]['borderColor'])->toBe('#3b82f6')
        ->and($data30['datasets'][1]['backgroundColor'])->toBe('rgba(59, 130, 246, 0.15)')
        ->and($data30['datasets'][2]['label'])->toBe('QR Scans')
        ->and($data30['datasets'][2]['data'])->toBe([0, 0, 1, 0])
        ->and($data30['datasets'][2]['borderColor'])->toBe('#10b981')
        ->and($data30['datasets'][2]['backgroundColor'])->toBe('rgba(16, 185, 129, 0.15)');

    $widget->set('filter', '7')->assertSuccessful();
    $data7 = Closure::bind(fn (): array => $this->getData(), $widget->instance(), ClicksTrendChartWidget::class)();
    expect($data7['labels'])->toBe([
        $twoDaysAgo->toDateString(),
        $today->toDateString(),
    ]);

    $widget->set('filter', '1')->assertSuccessful();
    $data1 = Closure::bind(fn (): array => $this->getData(), $widget->instance(), ClicksTrendChartWidget::class)();
    expect($data1['labels'])->toBe([$today->toDateString()]);

    $widget->set('filter', '0')->assertSuccessful();
    $dataZero = Closure::bind(fn (): array => $this->getData(), $widget->instance(), ClicksTrendChartWidget::class)();
    expect($dataZero['labels'])->toHaveCount(4);

    $widget->set('filter', 'bad')->assertSuccessful();
    $dataBad = Closure::bind(fn (): array => $this->getData(), $widget->instance(), ClicksTrendChartWidget::class)();
    expect($dataBad['labels'])->toHaveCount(4);

    config()->set('filament-links.analytics.trend_days', 5);
    $widgetCustom = livewire(ClicksTrendChartWidget::class);
    $data5 = Closure::bind(fn (): array => $this->getData(), $widgetCustom->instance(), ClicksTrendChartWidget::class)();
    expect($data5['labels'])->toBe([
        $twoDaysAgo->toDateString(),
        $today->toDateString(),
    ]);
});

it('renders SourceDeviceChartWidget for both device and utm source filters with sorting and palette wrap', function (): void {
    $sources = ['linkedin', 'twitter', 'newsletter', 'youtube', 'facebook', 'tiktok', 'reddit'];
    foreach ($sources as $idx => $source) {
        $link = Link::factory()->create([
            'slug' => "utm-{$source}",
            'utm_params' => ['utm_source' => $source],
        ]);
        LinkClick::factory()->count($idx + 1)->create([
            'link_id' => $link->id,
            'device_type' => $idx === 0 ? DeviceType::Desktop : DeviceType::Mobile,
        ]);
    }

    $emptySourceLink = Link::factory()->create([
        'slug' => 'empty-utm',
        'utm_params' => ['utm_source' => ''],
    ]);
    LinkClick::factory()->create([
        'link_id' => $emptySourceLink->id,
        'device_type' => DeviceType::Tablet,
    ]);

    $widget = livewire(SourceDeviceChartWidget::class)
        ->assertSuccessful()
        ->assertSee('Device & Traffic Source Breakdown');

    $instance = $widget->instance();
    $type = Closure::bind(fn (): string => $this->getType(), $instance, SourceDeviceChartWidget::class)();
    $filters = Closure::bind(fn (): array => $this->getFilters(), $instance, SourceDeviceChartWidget::class)();
    $deviceData = Closure::bind(fn (): array => $this->getData(), $instance, SourceDeviceChartWidget::class)();

    expect($type)->toBe('doughnut')
        ->and($filters)->toBe([
            'device' => 'By Device',
            'source' => 'By UTM Source',
        ])
        ->and($deviceData['labels'])->toBe(['Mobile', 'Desktop', 'Tablet'])
        ->and($deviceData['datasets'][0]['label'])->toBe('Clicks by Device')
        ->and($deviceData['datasets'][0]['data'])->toBe([27, 1, 1])
        ->and($deviceData['datasets'][0]['backgroundColor'])->toBe(['#f59e0b', '#3b82f6', '#10b981']);

    $widget->set('filter', 'source')->assertSuccessful();
    $sourceData = Closure::bind(fn (): array => $this->getData(), $widget->instance(), SourceDeviceChartWidget::class)();

    expect($sourceData['labels'][0])->toBe('reddit')
        ->and($sourceData['labels'])->toContain('Direct / None')
        ->and($sourceData['datasets'][0]['label'])->toBe('Clicks by UTM Source')
        ->and($sourceData['datasets'][0]['data'][0])->toBe(7)
        ->and($sourceData['datasets'][0]['backgroundColor'])->toHaveCount(8)
        ->and($sourceData['datasets'][0]['backgroundColor'][6])->toBe('#f59e0b');
});

it('renders CountryLinkMatrixWidget backed by countryByLinkMatrix() with full span and columns', function (): void {
    $link = Link::factory()->create(['slug' => 'geo-link']);

    LinkClick::factory()->count(2)->create([
        'link_id' => $link->id,
        'country_code' => 'EG',
        'ip_hash' => str_repeat('c', 64),
    ]);
    LinkClick::factory()->create([
        'link_id' => $link->id,
        'country_code' => 'US',
        'ip_hash' => str_repeat('d', 64),
    ]);

    $widget = livewire(CountryLinkMatrixWidget::class)
        ->assertSuccessful()
        ->assertSee('Country × Link Attribution')
        ->assertSee('EG')
        ->assertSee('US')
        ->assertSee('geo-link')
        ->assertSee(Links::shortUrl('geo-link'))
        ->assertTableColumnExists('country_code', fn (TextColumn $column): bool => $column->getLabel() === 'Country' && $column->isBadge())
        ->assertTableColumnExists('slug', fn (TextColumn $column): bool => $column->getLabel() === 'Slug' && $column->isBadge() && $column->getColor('geo-link') === 'gray')
        ->assertTableColumnExists('short_url', fn (TextColumn $column): bool => $column->getLabel() === 'Short URL' && $column->isCopyable(Links::shortUrl('geo-link')))
        ->assertTableColumnExists('total_clicks', fn (TextColumn $column): bool => $column->getLabel() === 'Total Clicks' && $column->isNumeric())
        ->assertTableColumnExists('unique_visitors', fn (TextColumn $column): bool => $column->getLabel() === 'Unique Visitors' && $column->isNumeric());

    $table = $widget->instance()->getTable();
    $records = $table->getRecords();

    expect($widget->instance()->getColumnSpan())->toBe('full')
        ->and($table->isPaginated())->toBeFalse()
        ->and($records->get("EG:{$link->id}"))->toMatchArray([
            'country_code' => 'EG',
            'slug' => 'geo-link',
            'short_url' => Links::shortUrl('geo-link'),
            'total_clicks' => 2,
            'unique_visitors' => 1,
        ]);
});

it('renders LinkPerformanceTableWidget with top links, qr scan counts, limit, and quick BuildQrCodeAction', function (): void {
    $campaign = LinkCampaign::factory()->create(['name' => 'Hero Campaign']);
    $thirdLink = Link::factory()->create([
        'slug' => 'third-performer',
        'clicks_count' => 2,
    ]);
    $secondLink = Link::factory()->create([
        'slug' => 'second-performer',
        'campaign_id' => null,
        'clicks_count' => 10,
    ]);
    $topLink = Link::factory()->create([
        'slug' => 'top-performer',
        'campaign_id' => $campaign->id,
        'clicks_count' => 42,
    ]);

    LinkClick::factory()->count(2)->create(['link_id' => $topLink->id, 'is_qr_scan' => true]);
    LinkClick::factory()->create(['link_id' => $topLink->id, 'is_qr_scan' => false]);

    config()->set('filament-links.analytics.top_links_limit', 2);

    $widget = livewire(LinkPerformanceTableWidget::class)
        ->assertSuccessful()
        ->assertSee('Top Performing Links')
        ->assertCanSeeTableRecords([$topLink, $secondLink], inOrder: true)
        ->assertCanNotSeeTableRecords([$thirdLink])
        ->assertTableColumnExists('slug', fn (TextColumn $column): bool => $column->getLabel() === 'Short Link' && $column->isCopyable(Links::shortUrl('top-performer')), $topLink)
        ->assertTableColumnStateSet('slug', Links::shortUrl('top-performer'), $topLink)
        ->assertTableColumnExists('campaign.name', fn (TextColumn $column): bool => $column->getLabel() === 'Campaign'
            && $column->isBadge()
            && $column->getPlaceholder() === 'Direct', $topLink)
        ->assertTableColumnExists('clicks_count', fn (TextColumn $column): bool => $column->getLabel() === 'Total Clicks' && $column->isNumeric(), $topLink)
        ->assertTableColumnExists('qr_scans_count', fn (TextColumn $column): bool => $column->getLabel() === 'QR Scans' && $column->isNumeric(), $topLink)
        ->assertTableColumnStateSet('qr_scans_count', 2, $topLink)
        ->callAction(TestAction::make('buildQrCode')->table($topLink), data: ['format' => 'svg'])
        ->assertFileDownloaded('qr-top-performer.svg');

    expect($widget->instance()->getColumnSpan())->toBe('full')
        ->and($widget->instance()->getTable()->isPaginated())->toBeFalse();

    // Fallback limit to 10 when config is invalid (kills 9 and 11 mutants)
    Link::factory()->count(8)->create(['clicks_count' => 1]);
    config()->set('filament-links.analytics.top_links_limit', 'invalid');
    $fallbackWidget = livewire(LinkPerformanceTableWidget::class)
        ->assertCanSeeTableRecords([$topLink, $secondLink, $thirdLink], inOrder: true);
    expect($fallbackWidget->instance()->getTable()->getRecords())->toHaveCount(10);
});

it('scopes analytics widgets when tenantAware is enabled', function (): void {
    $tenant = Tenant::query()->create(['name' => 'Tenant A', 'slug' => 'tenant-a']);
    $panel = Panel::make()
        ->id('analytics-tenant')
        ->path('analytics-tenant')
        ->tenant(Tenant::class)
        ->plugin(FilamentLinksPlugin::make()->tenantAware(true));

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    $mine = Link::factory()->create(['slug' => 'mine-stat', 'tenant_id' => (string) $tenant->id, 'clicks_count' => 5]);
    $theirs = Link::factory()->create(['slug' => 'theirs-stat', 'tenant_id' => '999', 'clicks_count' => 99]);
    LinkClick::factory()->create(['link_id' => $mine->id, 'tenant_id' => (string) $tenant->id]);
    LinkClick::factory()->count(4)->create(['link_id' => $theirs->id, 'tenant_id' => '999']);

    $widget = livewire(ClicksOverviewStatsWidget::class);
    /** @var list<Stat> $stats */
    $stats = Closure::bind(fn (): array => $this->getStats(), $widget->instance(), ClicksOverviewStatsWidget::class)();

    expect($stats[0]->getValue())->toBe('1')
        ->and($stats[3]->getValue())->toBe('1');
});

it('excludes bio-page links and respects lazy qrCode and campaigns toggles in analytics widgets', function (): void {
    $panel = Panel::make()
        ->id('analytics-exclude-bp')
        ->path('analytics-exclude-bp')
        ->plugin(
            FilamentLinksPlugin::make()
                ->excludeBioPageLinks(static fn (): bool => true)
                ->qrCode(static fn (): bool => false)
                ->campaigns(static fn (): bool => false),
        );

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    $normal = Link::factory()->create([
        'slug' => 'regular-hit',
        'status' => LinkStatus::Active,
        'clicks_count' => 1,
        'utm_params' => ['utm_source' => 'newsletter'],
    ]);
    $bioPage = Link::factory()->create([
        'slug' => 'bp-hidden-hit',
        'status' => LinkStatus::Active,
        'clicks_count' => 5,
        'utm_params' => ['utm_source' => 'bio-page'],
    ]);

    LinkClick::factory()->create([
        'link_id' => $normal->id,
        'country_code' => 'EG',
        'device_type' => DeviceType::Desktop,
        'ip_hash' => str_repeat('a', 64),
    ]);
    LinkClick::factory()->create([
        'link_id' => $bioPage->id,
        'country_code' => 'US',
        'device_type' => DeviceType::Mobile,
        'ip_hash' => str_repeat('b', 64),
    ]);

    $overview = livewire(ClicksOverviewStatsWidget::class);
    /** @var list<Stat> $stats */
    $stats = Closure::bind(fn (): array => $this->getStats(), $overview->instance(), ClicksOverviewStatsWidget::class)();
    expect($stats[0]->getValue())->toBe('1')
        ->and($stats[3]->getValue())->toBe('1');

    $deviceWidget = livewire(SourceDeviceChartWidget::class);
    $deviceData = Closure::bind(fn (): array => $this->getData(), $deviceWidget->instance(), SourceDeviceChartWidget::class)();
    expect($deviceData['labels'])->toBe(['Desktop']);

    $matrixWidget = livewire(CountryLinkMatrixWidget::class);
    $matrixRecords = $matrixWidget->instance()->getTable()->getRecords();
    expect($matrixRecords)->toHaveCount(1)
        ->and($matrixRecords->has("EG:{$normal->id}"))->toBeTrue();

    livewire(LinkPerformanceTableWidget::class)
        ->assertCanSeeTableRecords([$normal])
        ->assertCanNotSeeTableRecords([$bioPage])
        ->assertTableColumnHidden('campaign.name')
        ->assertActionHidden(TestAction::make('buildQrCode')->table($normal));
});
