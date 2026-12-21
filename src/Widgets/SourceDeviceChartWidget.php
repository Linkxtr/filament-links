<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Tenancy\PanelTenantResolver;
use Linkxtr\Links\Models\LinkClick;

final class SourceDeviceChartWidget extends ChartWidget
{
    protected ?string $heading = 'Device & Traffic Source Breakdown';

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array<string, string>
     */
    protected function getFilters(): array
    {
        return [
            'device' => 'By Device',
            'source' => 'By UTM Source',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $tenantId = PanelTenantResolver::resolveTenantId();
        $breakdown = $this->filter === 'source'
            ? $this->aggregateByUtmSource($tenantId)
            : $this->aggregateByDevice($tenantId);

        $palette = ['#f59e0b', '#3b82f6', '#10b981', '#8b5cf6', '#6b7280', '#ec4899'];
        $paletteSize = count($palette);
        $colors = [];

        foreach (array_keys($breakdown) as $index => $unusedLabel) {
            $colors[] = $palette[$index % $paletteSize];
        }

        return [
            'labels' => array_keys($breakdown),
            'datasets' => [
                [
                    'label' => $this->filter === 'source' ? 'Clicks by UTM Source' : 'Clicks by Device',
                    'data' => array_values($breakdown),
                    'backgroundColor' => $colors,
                ],
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function aggregateByDevice(?string $tenantId): array
    {
        $clicks = $this->clicksQuery($tenantId)
            ->get(['device_type']);

        /** @var array<string, int> $counts */
        $counts = [];

        foreach ($clicks as $click) {
            $label = $click->device_type->label();
            $counts[$label] = ($counts[$label] ?? 0) + 1;
        }

        arsort($counts);

        return $counts;
    }

    /**
     * @return array<string, int>
     */
    private function aggregateByUtmSource(?string $tenantId): array
    {
        $clicks = $this->clicksQuery($tenantId)
            ->with('link:id,utm_params')
            ->get(['link_id']);

        /** @var array<string, int> $counts */
        $counts = [];

        foreach ($clicks as $click) {
            $utmParams = $click->link->utm_params ?? [];
            $source = $utmParams['utm_source'] ?? null;
            $label = is_string($source) && $source !== '' ? $source : 'Direct / None';
            $counts[$label] = ($counts[$label] ?? 0) + 1;
        }

        arsort($counts);

        return $counts;
    }

    /**
     * @return Builder<LinkClick>
     */
    private function clicksQuery(?string $tenantId): Builder
    {
        $query = LinkClick::applyTenantFilter(LinkClick::query(), $tenantId);

        if (FilamentLinksPlugin::find()?->isExcludeBioPageLinksEnabled() ?? false) {
            $query->whereHas('link', static fn (Builder $linkQuery): Builder => $linkQuery->where('slug', 'not like', 'bp-%'));
        }

        return $query;
    }
}
