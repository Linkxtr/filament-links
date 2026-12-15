<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Widgets;

use Filament\Widgets\ChartWidget;
use Linkxtr\FilamentLinks\Config\PluginConfig;
use Linkxtr\FilamentLinks\Tenancy\PanelTenantResolver;
use Linkxtr\Links\DTOs\DailyClicksPoint;
use Linkxtr\Links\Facades\Links;

final class ClicksTrendChartWidget extends ChartWidget
{
    protected ?string $heading = 'Clicks & Visitors Trend';

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<int, string>
     */
    protected function getFilters(): array
    {
        return [
            '7' => 'Last 7 days',
            '30' => 'Last 30 days',
            '90' => 'Last 90 days',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $days = $this->resolveDaysWindow();
        $points = Links::analytics()->clicksPerDay(
            from: now()->subDays($days)->startOfDay(),
            to: now(),
            tenantId: PanelTenantResolver::resolveTenantId(),
        );

        return [
            'labels' => $points->map(static fn (DailyClicksPoint $point): string => $point->date)->all(),
            'datasets' => [
                [
                    'label' => 'Total Clicks',
                    'data' => $points->map(static fn (DailyClicksPoint $point): int => $point->totalClicks)->all(),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.15)',
                ],
                [
                    'label' => 'Unique Visitors',
                    'data' => $points->map(static fn (DailyClicksPoint $point): int => $point->uniqueVisitors)->all(),
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.15)',
                ],
                [
                    'label' => 'QR Scans',
                    'data' => $points->map(static fn (DailyClicksPoint $point): int => $point->qrScans)->all(),
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.15)',
                ],
            ],
        ];
    }

    private function resolveDaysWindow(): int
    {
        return PluginConfig::resolvePositiveInt(
            $this->filter,
            PluginConfig::positiveInt('filament-links.analytics.trend_days', 30),
        );
    }
}
